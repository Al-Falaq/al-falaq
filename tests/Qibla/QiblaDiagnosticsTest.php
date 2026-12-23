<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\Contracts\GeodesyCalculator;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationMetadata;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationOutcome;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaDiagnostics;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Additive Qibla diagnostics derived from the shared solve trace.
 */
final class QiblaDiagnosticsTest extends TestCase
{
    public function testToArrayKeepsResultBlockAndAddsDiagnostics(): void
    {
        $outcome = self::outcome();
        self::assertSame(['direction_degrees', 'distance_km'], array_keys($outcome->toArray()['result']));
        self::assertSame('true_north', $outcome->toArray()['metadata']['heading_reference']);
        self::assertNull($outcome->toArray()['metadata']['magnetic_declination_degrees']);
        self::assertArrayHasKey('diagnostics', $outcome->toArray());
    }

    public function testDiagnosticsToArrayKeepsExactKeyOrderAndDefaultPrecision(): void
    {
        $diagnostics = new QiblaDiagnostics(0.0, false);

        self::assertSame([
            'convergence_degrees' => 0.0,
            'near_antipodal' => false,
            'bearing_precision_degrees' => 1e-9,
        ], $diagnostics->toArray());
        self::assertSame(
            ['convergence_degrees', 'near_antipodal', 'bearing_precision_degrees'],
            array_keys($diagnostics->toArray()),
        );
    }

    public function testDiagnosticsToArrayPreservesExplicitValues(): void
    {
        $diagnostics = new QiblaDiagnostics(0.25, true, 1e-6);

        self::assertSame([
            'convergence_degrees' => 0.25,
            'near_antipodal' => true,
            'bearing_precision_degrees' => 1e-6,
        ], $diagnostics->toArray());
    }

    /**
     * @return iterable<string, array{float, float, bool}>
     */
    public static function nearAntipodalCases(): iterable
    {
        yield 'Makkah antipode' => [-21.4225241, -140.1738182, true];
        yield 'Kuala Lumpur' => [3.1390, 101.6869, false];
        yield 'Makkah self' => [21.4225241, 39.8261818, false];
    }

    #[DataProvider('nearAntipodalCases')]
    public function testNearAntipodalFlagTracksTheSolvedDistance(float $latitude, float $longitude, bool $expected): void
    {
        $coordinates = Coordinates::fromDegrees($latitude, $longitude);

        foreach ([QiblaCalculator::default(), QiblaCalculator::wgs84()] as $calculator) {
            $outcome = $calculator->calculateWithMetadata($coordinates);
            $diagnostics = $outcome->diagnostics;
            self::assertNotNull($diagnostics);

            self::assertSame($expected, $diagnostics->nearAntipodal);
            self::assertSame($diagnostics->toArray(), $outcome->toArray()['diagnostics']);
            self::assertSame(0.0, $diagnostics->convergenceDegrees);
            self::assertSame(1e-9, $diagnostics->bearingPrecisionDegrees);
            self::assertSame('complete', $outcome->metadata->common->status->value);
        }
    }

    public function testDiagnosticsRejectsNonFinitePrecision(): void
    {
        $this->expectException(ValidationException::class);

        new QiblaDiagnostics(NAN, false);
    }

    /**
     * @return iterable<string, array{float, bool, float}>
     */
    public static function invalidDiagnosticsCases(): iterable
    {
        yield 'NaN convergence' => [NAN, false, 1e-9];
        yield 'INF convergence' => [INF, false, 1e-9];
        yield 'negative convergence' => [-1e-9, false, 1e-9];
        yield 'convergence above 360' => [360.0001, false, 1e-9];
        yield 'NaN precision' => [0.0, false, NAN];
        yield 'INF precision' => [0.0, false, INF];
        yield 'negative precision' => [0.0, false, -1e-9];
    }

    #[DataProvider('invalidDiagnosticsCases')]
    public function testDiagnosticsRejectsNonFiniteOrOutOfRangeNumbers(
        float $convergence,
        bool $nearAntipodal,
        float $precision,
    ): void {
        $this->expectException(ValidationException::class);

        new QiblaDiagnostics($convergence, $nearAntipodal, $precision);
    }

    public function testOutcomeConstructorKeepsLegacyFirstTwoParameters(): void
    {
        $parameters = (new \ReflectionMethod(QiblaCalculationOutcome::class, '__construct'))->getParameters();

        self::assertCount(3, $parameters);
        self::assertSame(QiblaResult::class, (string) $parameters[0]->getType());
        self::assertSame(QiblaCalculationMetadata::class, (string) $parameters[1]->getType());
        $diagnosticsType = $parameters[2]->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $diagnosticsType);
        self::assertSame(QiblaDiagnostics::class, $diagnosticsType->getName());
        self::assertTrue($diagnosticsType->allowsNull());
        self::assertTrue($parameters[2]->isOptional());
        self::assertNull($parameters[2]->getDefaultValue());
    }

    public function testLegacyTwoArgumentOutcomeSerializesNullDiagnosticsLast(): void
    {
        $calculator = QiblaCalculator::default();
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $outcome = new QiblaCalculationOutcome(
            $calculator->calculate($coordinates),
            $calculator->calculateWithMetadata($coordinates)->metadata,
        );

        self::assertSame(['result', 'metadata', 'diagnostics'], array_keys($outcome->toArray()));
        self::assertNull($outcome->diagnostics);
        self::assertNull($outcome->toArray()['diagnostics']);
    }

    public function testLegacyCalculateReturnsUnchangedQiblaResult(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);

        foreach ([QiblaCalculator::default(), QiblaCalculator::wgs84()] as $calculator) {
            $result = $calculator->calculate($coordinates);

            self::assertInstanceOf(QiblaResult::class, $result);
            self::assertSame(['direction_degrees', 'distance_km'], array_keys($result->toArray()));
            self::assertSame($result->toArray(), $calculator->calculateWithMetadata($coordinates)->result->toArray());
        }
    }

    public function testDiagnosticsComeFromTheSingleSolveTrace(): void
    {
        $geodesy = new class implements GeodesyCalculator {
            public int $calls = 0;

            public function inverse(Coordinates $from): array
            {
                ++$this->calls;

                return ['direction' => 45.0, 'distanceKm' => 19980.0];
            }
        };
        $outcome = (new QiblaCalculator($geodesy))->calculateWithMetadata(Coordinates::fromDegrees(0.0, 0.0));

        self::assertSame(1, $geodesy->calls);
        self::assertSame(45.0, $outcome->result->direction);
        self::assertSame(19980.0, $outcome->result->distanceKm);
        self::assertSame([
            'convergence_degrees' => 0.0,
            'near_antipodal' => true,
            'bearing_precision_degrees' => 1e-9,
        ], $outcome->toArray()['diagnostics']);
    }

    private static function outcome(): QiblaCalculationOutcome
    {
        return QiblaCalculator::default()->calculateWithMetadata(Coordinates::fromDegrees(3.1390, 101.6869));
    }
}
