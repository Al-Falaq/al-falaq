<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Tools;

use PHPUnit\Framework\TestCase;

final class BenchmarkReportTest extends TestCase
{
    public function testReportDeclaresEveryScenarioAndTwoBudgetClasses(): void
    {
        $report = json_decode((string) file_get_contents(__DIR__ . '/../../docs/artifacts/benchmark-report.json'), true, 512, JSON_THROW_ON_ERROR);

        foreach (['cold_start', 'warm_single_day', 'monthly', 'yearly', 'batch_yearly', 'multi_location', 'moon', 'qibla_spherical', 'qibla_wgs84', 'hijri_table', 'hijri_tabular'] as $scenario) {
            self::assertArrayHasKey($scenario, $report['scenarios']);
            self::assertArrayHasKey('median_ms', $report['scenarios'][$scenario]);
            self::assertArrayHasKey('p95_ms', $report['scenarios'][$scenario]);
            self::assertArrayHasKey('peak_memory_bytes', $report['scenarios'][$scenario]);
            self::assertGreaterThan(0, $report['scenarios'][$scenario]['peak_memory_bytes']);
        }

        self::assertSame('1.0', $report['report_version']);
        self::assertTrue($report['budget_classes']['tripwire_enforced']);
        self::assertFalse($report['budget_classes']['aspirational_enforced']);
    }
}
