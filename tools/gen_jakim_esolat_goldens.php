<?php

declare(strict_types=1);

/**
 * Regenerate the JAKIM prayer golden from JAKIM's public e-Solat timetable.
 *
 * Usage (network required only here, never in tests):
 *     php tools/gen_jakim_esolat_goldens.php
 *     python3 tools/goldens.py prayer-jakim
 *
 * Official values from the reference points are written verbatim; a cell is
 * empty only for an unpublished or invalid marker (never for a model
 * disagreement). The exact allow-list lines are printed to STDERR for
 * transfer into PrayerGoldensTest.
 */

require __DIR__ . '/../vendor/autoload.php';

use AlFalaq\AlFalaq\Prayer\Enums\Prayer;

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

/**
 * Official zone reference points (westmost town per zone) from JAKIM's
 * Penyelarasan Zon-Zon Waktu Solat Seluruh Malaysia:
 * https://www.e-solat.gov.my/portalassets/files/Penyelarasan-Zon-Waktu-Solat.pdf
 *
 * @var array<string, array{0: float, 1: float, 2: string}> Zone => [lat, lon, town].
 */
$zones = [
    'WLY01' => [3.7333, 101.3833, 'Kg. Gedangsa'],
    'SGR01' => [3.7333, 101.3833, 'Kg. Gedangsa'],
    'JHR02' => [1.7167, 103.5333, 'Kg. Sedenak'],
    'PNG01' => [5.4167, 100.2000, 'Pantai Acheh'],
    'PRK02' => [4.7667, 100.9333, 'Kuala Kangsar'],
    'PHG02' => [3.0833, 102.7833, 'Cempaka'],
    'KTN01' => [6.0167, 101.9833, 'Rantau Panjang'],
    'SWK08' => [1.8167, 109.7667, 'Sematan'],
];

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

    // With ignore_errors the body is returned even on 4xx/5xx; the final
    // status line (last across redirects) must still be a success code.
    $statusCode = 0;

    foreach ($http_response_header ?? [] as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $match) === 1) {
            $statusCode = (int) $match[1];
        }
    }

    if ($statusCode < 200 || $statusCode > 299) {
        throw new RuntimeException(sprintf('e-Solat HTTP status %d for zone %s', $statusCode, $zone));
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
        $row = ['jakim', $iso, sprintf('%.4F', $lat), sprintf('%.4F', $lon)];

        foreach (Prayer::cases() as $prayer) {
            $key = $prayer->value;

            if ($key === Prayer::SUNRISE->value) {
                $row[] = '';
                $allowList[sprintf('jakim|%s|%.4F|%.4F|%s', $iso, $lat, $lon, $key)] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'unpublished by e-Solat (syuruk is the published sunrise alias)',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                );

                continue;
            }

            if ($key === Prayer::ISHRAQ->value) {
                $row[] = '';
                $allowList[sprintf('jakim|%s|%.4F|%.4F|%s', $iso, $lat, $lon, $key)] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'unpublished by e-Solat',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                );

                continue;
            }

            $apiKey = match ($prayer) {
                Prayer::IMSAK => 'imsak',
                Prayer::FAJR => 'fajr',
                Prayer::SYURUK => 'syuruk',
                Prayer::DHUHA => 'dhuha',
                Prayer::DHUHR => 'dhuhr',
                Prayer::ASR => 'asr',
                Prayer::MAGHRIB => 'maghrib',
                Prayer::ISHA => 'isha',
            };

            if ($apiKey === 'dhuha' && ($entry[$apiKey] ?? null) === '00:00:00') {
                $row[] = '';
                $allowList[sprintf('jakim|%s|%.4F|%.4F|%s', $iso, $lat, $lon, $key)] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'invalid dhuha 00:00:00 published by e-Solat for this zone',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                );

                continue;
            }

            $apiTime = (string) ($entry[$apiKey] ?? '');

            if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $apiTime) !== 1) {
                throw new RuntimeException(sprintf('Malformed %s time "%s" for zone %s on %s', $apiKey, $apiTime, $zone, $iso));
            }

            [$hh, $mm, $ss] = array_map('intval', explode(':', $apiTime));

            if ($hh > 23 || $mm > 59 || $ss > 59) {
                throw new RuntimeException(sprintf('Out-of-range %s time "%s" for zone %s on %s', $apiKey, $apiTime, $zone, $iso));
            }

            $local = (new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d), $myt))->setTime($hh, $mm, $ss);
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

fwrite(STDERR, "JAKIM allow-list entries:\n" . implode("\n", array_values($allowList)) . "\n");
echo 'wrote ' . $path . PHP_EOL;
