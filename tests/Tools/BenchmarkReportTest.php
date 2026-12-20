<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Tools;

use PHPUnit\Framework\TestCase;

final class BenchmarkReportTest extends TestCase
{
    public function testReportDeclaresEveryScenarioAndTwoBudgetClasses(): void
    {
        $path = __DIR__ . '/../../docs/artifacts/benchmark-report.json';
        self::assertFileExists($path);

        $report = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($report)) {
            throw new \RuntimeException('Benchmark report root must decode to an array.');
        }

        $scenarios = $report['scenarios'];

        if (!is_array($scenarios)) {
            throw new \RuntimeException('Benchmark report "scenarios" must be an array.');
        }

        $locked = ['cold_start', 'warm_single_day', 'monthly', 'yearly', 'batch_yearly', 'multi_location', 'moon', 'qibla_spherical', 'qibla_wgs84', 'hijri_table', 'hijri_tabular'];
        $actual = array_keys($scenarios);
        sort($locked);
        sort($actual);
        self::assertSame($locked, $actual);

        foreach ($locked as $scenario) {
            self::assertArrayHasKey($scenario, $scenarios);

            $row = $scenarios[$scenario];

            if (!is_array($row)) {
                throw new \RuntimeException(sprintf('Benchmark scenario "%s" must be an array.', $scenario));
            }

            self::assertArrayHasKey('median_ms', $row);
            self::assertTrue(is_int($row['median_ms']) || is_float($row['median_ms']), 'median_ms must be a JSON number.');
            self::assertGreaterThanOrEqual(0, $row['median_ms']);
            self::assertArrayHasKey('p95_ms', $row);
            self::assertTrue(is_int($row['p95_ms']) || is_float($row['p95_ms']), 'p95_ms must be a JSON number.');
            self::assertGreaterThanOrEqual(0, $row['p95_ms']);
            self::assertArrayHasKey('peak_memory_bytes', $row);
            self::assertGreaterThan(0, $row['peak_memory_bytes']);
            self::assertArrayHasKey('iterations', $row);
            self::assertIsInt($row['iterations']);
            self::assertGreaterThan(0, $row['iterations']);
        }

        self::assertSame('1.0', $report['report_version']);

        $budgetClasses = $report['budget_classes'];

        if (!is_array($budgetClasses)) {
            throw new \RuntimeException('Benchmark report "budget_classes" must be an array.');
        }

        self::assertTrue($budgetClasses['tripwire_enforced']);
        self::assertFalse($budgetClasses['aspirational_enforced']);

        $environment = $report['environment'];

        if (!is_array($environment)) {
            throw new \RuntimeException('Benchmark report "environment" must be an array.');
        }

        foreach (['generated_at', 'php', 'os', 'cpu', 'timezone_leg', 'library_version', 'datasets'] as $field) {
            self::assertArrayHasKey($field, $environment);
        }

        self::assertIsString($environment['generated_at']);
        self::assertMatchesRegularExpression('/\+00:00$/', $environment['generated_at']);
    }
}
