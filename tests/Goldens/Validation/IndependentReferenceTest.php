<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\Astro\Services\KarneyInverse;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ReferenceCategory;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationComparator;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationFinding;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationLedger;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationReporter;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationVector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * C2 independent reference family: GeographicLib's published geodesic test set
 * compared through the categorized harness against the library's numeric seam.
 */
final class IndependentReferenceTest extends TestCase
{
    private const LEDGER = __DIR__ . '/../validation-ledger.json';
    private const FIXTURE = __DIR__ . '/../validation/qibla_geodtest_inverse.csv';

    /**
     * The shipped ledger carries a reviewed independent Qibla family, not a gap.
     */
    public function testLedgerHasIndependentQiblaFamily(): void
    {
        $ledger = ValidationLedger::load(self::LEDGER);
        $ledger->assertValid();

        self::assertTrue($ledger->hasCoverage('qibla'));

        $independent = [];

        foreach ($ledger->vectors as $vector) {
            if ($vector->context === 'qibla' && $vector->isIndependentEvidence()) {
                $independent[] = $vector;
                self::assertSame(ReferenceCategory::REFERENCE_IMPLEMENTATION, $vector->category);
            }
        }

        self::assertGreaterThanOrEqual(2, count($independent));

        foreach ($ledger->documentedGaps as $gap) {
            self::assertNotSame('qibla', $gap['context']);
        }
    }

    /**
     * Every published row stays within its vector's bound tolerance.
     *
     * @param string $vectorId Ledger vector id to compare against.
     * @param array<string, string> $row One verbatim published source row.
     */
    #[DataProvider('inverseCaseProvider')]
    public function testPublishedGeodtestRowsPassTheirBoundTolerance(string $vectorId, array $row): void
    {
        $finding = self::finding($vectorId, $row);

        self::assertSame('pass', $finding->status, $finding->explanation);
        self::assertSame('', $finding->firstFailingField);
    }

    /**
     * The categorized report is deterministic and counts all published rows as passes.
     */
    public function testReportIsDeterministicAndShowsEveryIndependentVector(): void
    {
        $findings = [];

        foreach (self::rows() as $row) {
            $findings[] = self::finding('qibla.geodtest.direction', $row);
            $findings[] = self::finding('qibla.geodtest.distance', $row);
        }

        $report = ValidationReporter::reportWithBindings($findings, self::bindings());

        self::assertSame(16, count($findings));
        self::assertStringStartsWith("pass: 16\nfail: 0\npolicy_difference: 0\nskipped_with_adr: 0\n", $report);
        self::assertStringContainsString('qibla.geodtest.direction', $report);
        self::assertStringContainsString('qibla.geodtest.distance', $report);
        self::assertStringContainsString('category=reference_implementation', $report);
        self::assertStringContainsString('unit=degree tolerance=abs_le:1.0e-9', $report);
        self::assertStringContainsString('unit=raw tolerance=abs_le:0.001', $report);
    }

    /**
     * A perturbed published value fails through the same comparator, so the
     * bound tolerances are not vacuous.
     */
    public function testPerturbedPublishedValueFailsThroughComparator(): void
    {
        $row = self::rows()[0];
        $vector = self::vector('qibla.geodtest.direction');
        $solved = (new KarneyInverse())->inverse(
            (float) $row['lat1'],
            (float) $row['lon1'],
            (float) $row['lat2'],
            (float) $row['lon2'],
        );

        $finding = (new ValidationComparator())->compare(
            $vector->id,
            $vector->outputField,
            $vector->category,
            (float) $row['azi1'] + 1.0,
            $solved['direction'],
            $vector->tolerance,
        );

        self::assertSame('fail', $finding->status);
        self::assertSame('direction', $finding->firstFailingField);
        self::assertEqualsWithDelta(1.0, $finding->absoluteError, 1.0e-9);
    }

    /**
     * Build the caller-supplied unit/tolerance binding map from the checked-in vectors.
     *
     * @return array<string, array{unit: string, tolerance: string}> Bindings keyed by vector id.
     */
    private static function bindings(): array
    {
        $bindings = [];
        $ledger = ValidationLedger::load(self::LEDGER);

        foreach ($ledger->vectors as $vector) {
            $bound = $vector->tolerance->absolute ?? $vector->tolerance->relative;
            $bindings[$vector->id] = [
                'unit' => $vector->tolerance->unit,
                'tolerance' => sprintf('%s:%s', $vector->tolerance->rule, sprintf('%.12g', (float) $bound)),
            ];
        }

        return $bindings;
    }

    /**
     * Supply each published row once per independent output field.
     *
     * @return iterable<string, array{string, array<string, string>}> Vector id and row pairs.
     */
    public static function inverseCaseProvider(): iterable
    {
        foreach (self::rows() as $index => $row) {
            yield sprintf('row-%d-direction', $index) => ['qibla.geodtest.direction', $row];
            yield sprintf('row-%d-distance', $index) => ['qibla.geodtest.distance', $row];
        }
    }

    /**
     * Compare one published row against the live numeric seam through the harness.
     *
     * @param string $vectorId Ledger vector id to compare against.
     * @param array<string, string> $row One verbatim published source row.
     * @return ValidationFinding Categorized comparison result.
     */
    private static function finding(string $vectorId, array $row): ValidationFinding
    {
        $vector = self::vector($vectorId);
        $solved = (new KarneyInverse())->inverse(
            (float) $row['lat1'],
            (float) $row['lon1'],
            (float) $row['lat2'],
            (float) $row['lon2'],
        );

        [$expected, $actual] = $vector->outputField === 'direction'
            ? [(float) $row['azi1'], $solved['direction']]
            : [(float) $row['s12_m'], $solved['distanceKm'] * 1000.0];

        return (new ValidationComparator())->compare(
            $vector->id,
            $vector->outputField,
            $vector->category,
            $expected,
            $actual,
            $vector->tolerance,
        );
    }

    /**
     * Load a checked-in vector by its stable id.
     *
     * @param string $id Stable vector id.
     * @return ValidationVector The matching checked-in vector.
     */
    private static function vector(string $id): ValidationVector
    {
        $ledger = ValidationLedger::load(self::LEDGER);

        foreach ($ledger->vectors as $vector) {
            if ($vector->id === $id) {
                return $vector;
            }
        }

        self::fail(sprintf('Validation vector %s is not checked in.', $id));
    }

    /**
     * Read the verbatim published inverse rows from the checked-in fixture.
     *
     * @return list<array<string, string>> Published rows keyed by CSV header.
     */
    private static function rows(): array
    {
        $handle = fopen(self::FIXTURE, 'rb');

        if ($handle === false) {
            self::fail('Cannot open the Qibla validation fixture.');
        }

        try {
            /** @var list<string> $header */
            $header = (array) fgetcsv($handle, escape: '\\');
            $rows = [];

            while (($fields = fgetcsv($handle, escape: '\\')) !== false) {
                /** @var list<string> $fields */
                $rows[] = array_combine($header, $fields);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
