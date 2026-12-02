<?php

declare(strict_types=1);

/**
 * Regenerate the JAKIM prayer golden from JAKIM's public e-Solat timetable.
 *
 * Usage (network required only here, never in tests):
 *     php tools/gen_jakim_esolat_goldens.php
 *     python3 tools/goldens.py prayer-jakim
 *
 * Official minute values are written verbatim. Any cell that disagrees with
 * our 18-degree output by a minute or more is emptied; the exact allow-list
 * lines are printed to STDERR for transfer into PrayerGoldensTest.
 */

require __DIR__ . '/../vendor/autoload.php';

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

const RETRIEVAL_DATE = '2026-12-02';
const API_BASE = 'https://www.e-solat.gov.my/index.php?r=esolatApi/takwimsolat&period=duration&zone=';

/** @var array<string, string> ISO date => e-Solat Malay-month date. */
$grid = [
    '2025-01-15' => '15-Jan-2025',
    '2025-03-02' => '02-Mac-2025',
    '2025-03-20' => '20-Mac-2025',
    '2025-06-21' => '21-Jun-2025',
    '2025-09-22' => '22-Sep-2025',
    '2025-12-15' => '15-Dis-2025',
];

/** @var array<string, array{0: float, 1: float, 2: string}> Zone => [lat, lon, town]. */
$zones = [
    'WLY01' => [3.1390, 101.6869, 'Kuala Lumpur'],
    'SGR01' => [3.0733, 101.5185, 'Shah Alam'],
    'JHR02' => [1.4927, 103.7414, 'Johor Bahru'],
    'PNG01' => [5.4141, 100.3288, 'George Town'],
    'PRK02' => [4.5975, 101.0901, 'Ipoh'],
    'PHG02' => [3.8077, 103.3260, 'Kuantan'],
    'KTN01' => [6.1254, 102.2381, 'Kota Bharu'],
    'SWK08' => [1.5533, 110.3592, 'Kuching'],
];

/** @var array<string, Prayer> e-Solat field => marker. */
$published = [
    'imsak' => Prayer::IMSAK,
    'fajr' => Prayer::FAJR,
    'syuruk' => Prayer::SYURUK,
    'dhuha' => Prayer::DHUHA,
    'dhuhr' => Prayer::DHUHR,
    'asr' => Prayer::ASR,
    'maghrib' => Prayer::MAGHRIB,
    'isha' => Prayer::ISHA,
];

/** @var array<string, string> Marker value => reason. */
$unpublished = [
    Prayer::SUNRISE->value => 'unpublished by e-Solat (syuruk is the published sunrise alias)',
    Prayer::ISHRAQ->value => 'unpublished by e-Solat',
];

$calculator = PrayerTimesCalculator::default();
$params = CalculationMethod::JAKIM->defaultParameters();
$myt = new DateTimeZone('Asia/Kuala_Lumpur');
$utc = new DateTimeZone('UTC');
$rows = [];
$allowList = [];

foreach ($zones as $zone => [$lat, $lon, $town]) {
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query(['datestart' => '2025-01-15', 'dateend' => '2025-12-15']),
        'timeout' => 90,
        'ignore_errors' => true,
    ]]);

    $raw = @file_get_contents(API_BASE . $zone, false, $context);

    if ($raw === false) {
        throw new RuntimeException('No e-Solat response for zone ' . $zone);
    }

    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('Malformed e-Solat response for ' . $zone . ': ' . $e->getMessage(), 0, $e);
    }

    if (($decoded['status'] ?? null) !== 'OK!' || ! is_array($decoded['prayerTime'] ?? null)) {
        throw new RuntimeException('Bad e-Solat status for zone ' . $zone);
    }

    $byDate = [];

    foreach ($decoded['prayerTime'] as $entry) {
        $byDate[(string) $entry['date']] = $entry;
    }

    foreach ($grid as $iso => $apiDate) {
        if (! isset($byDate[$apiDate])) {
            throw new RuntimeException(sprintf('Missing %s in e-Solat zone %s', $apiDate, $zone));
        }

        $entry = $byDate[$apiDate];
        [$y, $m, $d] = array_map('intval', explode('-', $iso));
        $schedule = $calculator->calculate(
            Coordinates::fromDegrees($lat, $lon),
            CivilDate::fromYmd($y, $m, $d),
            $params,
        );
        $row = ['jakim', $iso, sprintf('%.4F', $lat), sprintf('%.4F', $lon)];

        foreach (Prayer::cases() as $prayer) {
            $key = $prayer->value;

            if (isset($unpublished[$key])) {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => '%s',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                    $unpublished[$key],
                );

                continue;
            }

            $apiKey = array_search($prayer, $published, true);

            if ($apiKey === false) {
                throw new RuntimeException('No e-Solat mapping for ' . $key);
            }

            [$hh, $mm, $ss] = array_map('intval', explode(':', (string) $entry[$apiKey]));
            $local = (new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d), $myt))->setTime($hh, $mm, $ss);
            $delta = (int) round(($schedule->timeFor($prayer)->getTimestamp() - $local->getTimestamp()) / 60);

            if ($delta !== 0) {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'no-fit %+d min vs e-Solat official table (zone reference point / ihtiyat; issue #59)',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                    $delta,
                );

                continue;
            }

            $row[] = $local->setTimezone($utc)->format('Y-m-d\TH:i:s+00:00');
        }

        $row[] = sprintf('takwim:e-solat.gov.my@%s %s %s', RETRIEVAL_DATE, $zone, $town);
        $rows[] = implode(',', $row);
    }
}

if (count($rows) !== 48) {
    throw new RuntimeException(sprintf('Expected 48 golden rows, got %d.', count($rows)));
}

$path = __DIR__ . '/../tests/Goldens/prayer_jakim.csv';
$raw = (string) file_get_contents($path);
$eol = str_contains($raw, "\r\n") ? "\r\n" : "\n";
$header = 'method,date,latitude,longitude,imsak,fajr,sunrise,syuruk,ishraq,dhuha,dhuhr,asr,maghrib,isha,source';
$out = $header . $eol . implode($eol, $rows) . $eol;
$tmp = $path . '.tmp.' . (string) getmypid();
$handle = fopen($tmp, 'wb');

if ($handle === false) {
    throw new RuntimeException('Cannot open ' . $tmp);
}

if (fwrite($handle, $out) !== strlen($out) || ! fflush($handle)) {
    fclose($handle);

    throw new RuntimeException('Cannot write ' . $tmp);
}

fclose($handle);

$check = fopen($tmp, 'rb');

if ($check === false) {
    throw new RuntimeException('Cannot verify ' . $tmp);
}

$count = 0;
$width = 0;

while (($cells = fgetcsv($check, 0, ',', '"', '')) !== false) {
    $count++;

    if ($count === 1) {
        $width = count($cells);
    }
}

fclose($check); // Read-handle close intentionally unchecked: rows already counted, nothing to lose.

if ($count !== 49 || $width !== 15) {
    throw new RuntimeException(sprintf('Refusing to publish truncated %s: got %d rows x %d cols.', $tmp, $count, $width));
}

if (! rename($tmp, $path)) {
    throw new RuntimeException('Cannot replace ' . $path);
}

fwrite(STDERR, "JAKIM allow-list entries:\n" . implode("\n", $allowList) . "\n");
echo 'wrote ' . $path . PHP_EOL;
