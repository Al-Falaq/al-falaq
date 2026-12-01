<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ReferenceCategory;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\Tolerance;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationComparator;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationFinding;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationReporter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Categorized comparison harness: field errors, finding guards and reporting.
 */
final class ValidationHarnessTest extends TestCase
{
    /**
     * A failing field carries the first failing field name and both error kinds.
     *
     * The errors are compared with a tight delta because binary floating point
     * makes abs(100.6 - 100.0) slightly smaller than the decimal 0.6; the
     * harness must not round it away before deciding tolerance containment.
     */
    public function testComparatorReportsFirstFailingFieldWithAbsoluteAndRelativeError(): void
    {
        $result = (new ValidationComparator())->compare('prayer.pin.fajr', 'fajr', ReferenceCategory::PIN_PARITY, 100.0, 100.6, new Tolerance('minute', 0.5, null, 'abs_le'));

        self::assertSame('prayer.pin.fajr', $result->vectorId);
        self::assertSame('fail', $result->status);
        self::assertSame('fajr', $result->firstFailingField);
        self::assertEqualsWithDelta(abs(100.6 - 100.0), $result->absoluteError, 0.0);
        self::assertEqualsWithDelta(0.6, $result->absoluteError, 1.0e-12);
        self::assertEqualsWithDelta(0.006, $result->relativeError, 1.0e-12);
        self::assertSame(100.0, $result->expected);
        self::assertSame(100.6, $result->actual);
        self::assertSame(ReferenceCategory::PIN_PARITY, $result->category);
    }

    /**
     * A matched field passes with no failing field name.
     */
    public function testComparatorReportsPassWithEmptyFailingField(): void
    {
        $result = (new ValidationComparator())->compare('prayer.pin.fajr.within', 'fajr', ReferenceCategory::PIN_PARITY, 100.0, 100.4, new Tolerance('minute', 0.5, null, 'abs_le'));

        self::assertSame('prayer.pin.fajr.within', $result->vectorId);
        self::assertSame('pass', $result->status);
        self::assertSame('', $result->firstFailingField);
        self::assertEqualsWithDelta(0.4, $result->absoluteError, 1.0e-12);
        self::assertEqualsWithDelta(0.004, $result->relativeError, 1.0e-12);
    }

    /**
     * A zero expectation reports an infinite relative error instead of dividing by zero.
     */
    public function testComparatorReportsInfiniteRelativeErrorForZeroExpectation(): void
    {
        $result = (new ValidationComparator())->compare('moon.pin.delta', 'delta', ReferenceCategory::PIN_PARITY, 0.0, 0.5, new Tolerance('raw', 1.0, null, 'abs_le'));

        self::assertSame('moon.pin.delta', $result->vectorId);
        self::assertSame(INF, $result->relativeError);
        self::assertSame(0.5, $result->absoluteError);
    }

    /**
     * A NAN live value fails its field instead of throwing from the finding.
     */
    public function testComparatorReportsNanActualAsFailure(): void
    {
        $result = (new ValidationComparator())->compare('moon.pin.nan', 'moonset_julian_day', ReferenceCategory::PIN_PARITY, 100.0, NAN, new Tolerance('raw', 1.0, null, 'abs_le'));

        self::assertSame('moon.pin.nan', $result->vectorId);
        self::assertSame('fail', $result->status);
        self::assertSame('moonset_julian_day', $result->firstFailingField);
        self::assertSame(INF, $result->absoluteError);
        self::assertSame(INF, $result->relativeError);
    }

    /**
     * A policy difference is a finding status of its own, never a pass or fail.
     */
    public function testPolicyDifferenceIsReportedSeparately(): void
    {
        $finding = new ValidationFinding(
            'hijri.authority.month-start',
            'policy_difference',
            'hijri_date',
            1.0,
            0.0,
            1.0,
            2.0,
            ReferenceCategory::AUTHORITY_ANNOUNCEMENT,
            'docs/artifacts/2026-12-01-validation-gaps-adr.md',
            'Authority announcement differs by one day.',
        );

        self::assertSame('policy_difference', $finding->status);
        self::assertSame(ReferenceCategory::AUTHORITY_ANNOUNCEMENT, $finding->category);
        self::assertSame(1.0, $finding->expected);
        self::assertSame(2.0, $finding->actual);
    }

    /**
     * The reporter groups by status and prints full shuffled findings with provenance.
     */
    public function testReporterGroupsByCategoryAndNeverCallsAPolicyDifferenceAPass(): void
    {
        $report = ValidationReporter::report([
            new ValidationFinding('hijri.vector', 'policy_difference', 'hijri_date', 1.0, 0.0, 1.0, 2.0, ReferenceCategory::AUTHORITY_ANNOUNCEMENT, 'adr', 'announced date differs'),
            new ValidationFinding('prayer.vector', 'pass', 'fajr', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'ok'),
        ]);

        self::assertStringStartsWith("pass: 1\nfail: 0\npolicy_difference: 1\nskipped_with_adr: 0\n", $report);
        self::assertStringContainsString('- hijri.vector [policy_difference] category=authority_announcement field=hijri_date expected=1 actual=2 absolute=1 relative=0 adr=adr announced date differs', $report);
        self::assertStringContainsString('- prayer.vector [pass] category=pin_parity field=fajr expected=1 actual=1 absolute=0 relative=0 ok', $report);
    }

    /**
     * The bound report adds caller-supplied unit/tolerance columns without changing counts.
     */
    public function testReportWithBindingsAddsUnitAndToleranceColumns(): void
    {
        $findings = [
            new ValidationFinding('qibla.direction', 'pass', '', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::REFERENCE_IMPLEMENTATION, null, 'ok'),
            new ValidationFinding('qibla.unbound', 'fail', 'f', 1.0, 1.0, 1.0, 2.0, ReferenceCategory::REFERENCE_IMPLEMENTATION, null, 'why'),
        ];

        $report = ValidationReporter::reportWithBindings($findings, [
            'qibla.direction' => ['unit' => 'degree', 'tolerance' => 'abs_le:1e-9'],
        ]);

        self::assertStringStartsWith("pass: 1\nfail: 1\npolicy_difference: 0\nskipped_with_adr: 0\n", $report);
        self::assertStringContainsString('qibla.direction [pass]', $report);
        self::assertStringContainsString('unit=degree tolerance=abs_le:1e-9 ok', $report);
        self::assertStringContainsString('qibla.unbound [fail]', $report);
        self::assertStringContainsString('unit=- tolerance=- why', $report);
    }

    /**
     * A skipped finding stays outside the pass count on the bound report path.
     */
    public function testBoundReportNeverCountsSkippedWithAdrAsPass(): void
    {
        $report = ValidationReporter::reportWithBindings([
            new ValidationFinding('moon.skipped', 'skipped_with_adr', 'visibility', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::OBSERVATION_REPORT, 'docs/artifacts/2026-12-01-reference-evidence-adr.md', 'No source accepted.'),
        ], []);

        self::assertStringStartsWith("pass: 0\nfail: 0\npolicy_difference: 0\nskipped_with_adr: 1\n", $report);
        self::assertStringContainsString('adr=docs/artifacts/2026-12-01-reference-evidence-adr.md', $report);
    }

    /**
     * Ill-formed findings are rejected rather than silently misreported.
     *
     * @param array{string, string, string, float, float, float, float, ReferenceCategory, string|null, string} $args Constructor arguments.
     */
    #[DataProvider('invalidFindingProvider')]
    public function testFindingRejectsInvalidInputs(array $args): void
    {
        $this->expectException(ValidationException::class);

        new ValidationFinding(...$args);
    }

    /**
     * Invalid status, error, explanation, failing-field and ADR combinations.
     *
     * @return iterable<string, array{array{string, string, string, float, float, float, float, ReferenceCategory, string|null, string}}>
     */
    public static function invalidFindingProvider(): iterable
    {
        yield 'unknown status' => [['v', 'unknown', 'f', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'negative absolute error' => [['v', 'pass', '', -1.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'negative relative error' => [['v', 'pass', '', 0.0, -1.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'nan absolute error' => [['v', 'pass', '', NAN, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'nan relative error' => [['v', 'pass', '', 0.0, NAN, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'blank explanation' => [['v', 'pass', '', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, '   ']];
        yield 'fail without failing field' => [['v', 'fail', '', 1.0, 0.0, 1.0, 2.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'policy difference without failing field' => [['v', 'policy_difference', '', 1.0, 0.0, 1.0, 2.0, ReferenceCategory::AUTHORITY_ANNOUNCEMENT, 'adr', 'why']];
        yield 'policy difference without adr' => [['v', 'policy_difference', 'field', 1.0, 0.0, 1.0, 2.0, ReferenceCategory::AUTHORITY_ANNOUNCEMENT, null, 'why']];
        yield 'policy difference with blank adr' => [['v', 'policy_difference', 'field', 1.0, 0.0, 1.0, 2.0, ReferenceCategory::AUTHORITY_ANNOUNCEMENT, '   ', 'why']];
        yield 'skipped without failing field' => [['v', 'skipped_with_adr', '', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, 'adr', 'why']];
        yield 'skipped without adr' => [['v', 'skipped_with_adr', 'field', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, null, 'why']];
        yield 'skipped with blank adr' => [['v', 'skipped_with_adr', 'field', 0.0, 0.0, 1.0, 1.0, ReferenceCategory::PIN_PARITY, '   ', 'why']];
    }

    /**
     * A skipped finding with a real ADR id is accepted.
     */
    public function testSkippedWithAdrIsAcceptedWhenAdrIsPresent(): void
    {
        $finding = new ValidationFinding(
            'moon.skipped',
            'skipped_with_adr',
            'visibility',
            0.0,
            0.0,
            1.0,
            1.0,
            ReferenceCategory::PIN_PARITY,
            'docs/artifacts/2026-12-01-validation-gaps-adr.md',
            'No independent moon vector is checked in.',
        );

        self::assertSame('skipped_with_adr', $finding->status);
        self::assertSame('docs/artifacts/2026-12-01-validation-gaps-adr.md', $finding->adr);
    }
}
