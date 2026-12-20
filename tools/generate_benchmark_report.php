<?php

declare(strict_types=1);

// tools/generate_benchmark_report.php
$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/** @param callable():mixed $scenario */
$measure = static function (callable $scenario, int $iterations = 25): array {
    $samples = [];
    $peakBytes = 0;

    for ($i = 0; $i < $iterations; ++$i) {
        // Reset before each sample so peak memory is per-scenario, not the
        // process-wide high-water mark inherited from earlier scenarios.
        memory_reset_peak_usage();
        $start = hrtime(true);
        $scenario();
        $samples[] = (hrtime(true) - $start) / 1_000_000;
        $peakBytes = max($peakBytes, memory_get_peak_usage(true));
    }

    sort($samples);
    $median = $samples[intdiv(count($samples), 2)];
    $p95 = $samples[(int) ceil(count($samples) * 0.95) - 1];

    return [
        'median_ms' => round($median, 3),
        'p95_ms' => round($p95, 3),
        'peak_memory_bytes' => $peakBytes,
        'iterations' => $iterations,
    ];
};

$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2026, 12, 14);
$parameters = \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters();
$calculator = PrayerTimesCalculator::defaultFor($parameters);
$timetable = TimetableService::default();

$yearly = static function () use ($timetable, $coordinates, $parameters): void {
    for ($month = 1; $month <= 12; ++$month) {
        $timetable->monthly($coordinates, 2026, $month, $parameters);
    }
};
$batchYearly = static function () use ($coordinates, $parameters): void {
    $batch = \AlFalaq\AlFalaq\Prayer\Services\BatchTimetableService::default();

    for ($month = 1; $month <= 12; ++$month) {
        $batch->monthly($coordinates, 2026, $month, $parameters);
    }
};
$coldStart = static function () use ($root): array {
    $start = hrtime(true);
    $code = 'require ' . var_export($root . '/vendor/autoload.php', true) . '; \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()->calculate(\AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390,101.6869), \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate::fromYmd(2026,12,14), \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters()); echo json_encode(["peak" => memory_get_peak_usage(true)]);';
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code), $output, $status);

    if ($status !== 0) {
        throw new \RuntimeException('cold-start subprocess failed');
    }

    $decoded = json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);

    return ['ms' => (hrtime(true) - $start) / 1_000_000, 'peak' => (int) $decoded['peak']];
};
$coldSamples = [];

for ($i = 0; $i < 3; ++$i) {
    $coldSamples[] = $coldStart();
}

usort($coldSamples, static fn(array $a, array $b): int => $a['ms'] <=> $b['ms']);

$scenarios = [
    'warm_single_day' => $measure(static fn() => $calculator->calculate($coordinates, $date, $parameters)),
    'monthly' => $measure(static fn() => $timetable->monthly($coordinates, 2026, 12, $parameters), 10),
    'yearly' => $measure($yearly, 5),
    'batch_yearly' => $measure($batchYearly, 5),
    'multi_location' => $measure(static fn() => $calculator->calculate(Coordinates::fromDegrees(51.5074, -0.1278), $date, $parameters)),
    'moon' => $measure(static fn() => \AlFalaq\AlFalaq\Moon\Services\CrescentCalculator::default()->evaluate($coordinates, $date)),
    'qibla_spherical' => $measure(static fn() => \AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator::default()->calculate($coordinates)),
    'qibla_wgs84' => $measure(static fn() => \AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator::wgs84()->calculate($coordinates)),
    'hijri_table' => $measure(static fn() => \AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter::default()->convert(new DateTimeImmutable('2026-12-14 12:00:00', new DateTimeZone('UTC')), \AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry::default()->get('uqu'))),
    'hijri_tabular' => $measure(static fn() => \AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter::default()->convert(new DateTimeImmutable('2026-12-14 12:00:00', new DateTimeZone('UTC')), \AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry::default()->get('tabular'))),
    'cold_start' => [
        'median_ms' => round($coldSamples[1]['ms'], 3),
        'p95_ms' => round($coldSamples[2]['ms'], 3),
        'peak_memory_bytes' => $coldSamples[1]['peak'],
        'iterations' => 3,
    ],
];

$report = [
    'report_version' => '1.0',
    'environment' => [
        // UTC generation instant, captured at the process edge; this is a tools/ script, never src/.
        'generated_at' => gmdate(DATE_ATOM),
        'php' => PHP_VERSION,
        'os' => PHP_OS_FAMILY,
        // CPU is architecture-only (a portable, process-edge value); shipped dataset ids carry their vN revision.
        'cpu' => php_uname('m'),
        'timezone_leg' => date_default_timezone_get(),
        'library_version' => \AlFalaq\AlFalaq\SharedKernel\ValueObjects\LibraryVersion::CURRENT,
        'datasets' => \AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry::default()->keys(),
    ],
    'budget_classes' => ['tripwire_enforced' => true, 'aspirational_enforced' => false],
    'scenarios' => $scenarios,
];

$path = $root . '/docs/artifacts/benchmark-report.json';
$json = json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT) . "\n";
$directory = dirname($path);

// Write atomically: build in a temp file in the target directory, then rename.
$tmp = tempnam($directory, '.benchmark-report-');

if ($tmp === false) {
    fwrite(STDERR, sprintf("Could not create a temporary file for the benchmark report: %s\n", $path));
    exit(1);
}

// tempnam() falls back to the system temp dir when the target is unwritable;
// a cross-filesystem rename() could then truncate the committed artifact.
if (dirname($tmp) !== $directory) {
    unlink($tmp);
    fwrite(STDERR, sprintf("Temporary file for the benchmark report was created outside %s: %s\n", $directory, $tmp));
    exit(1);
}

if (file_put_contents($tmp, $json) !== strlen($json) || ! rename($tmp, $path)) {
    if (is_file($tmp)) {
        unlink($tmp);
    }

    fwrite(STDERR, sprintf("Could not write benchmark report: %s\n", $path));
    exit(1);
}
