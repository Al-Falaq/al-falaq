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
        yield '~0.5° from Makkah antipode' => [-20.9225241, -140.1738182, true];
        yield '~1.0° from Makkah antipode' => [-20.4225241, -140.1738182, false];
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
        $this->expectExceptionMessage('bearingPrecisionDegrees');

        new QiblaDiagnostics(0.0, false, NAN);
    }

    /**
     * @return iterable<string, array{float, bool, float, string}>
     */
    public static function invalidDiagnosticsCases(): iterable
    {
        yield 'NaN convergence' => [NAN, false, 1e-9, 'convergenceDegrees'];
        yield 'INF convergence' => [INF, false, 1e-9, 'convergenceDegrees'];
        yield 'negative convergence' => [-1e-9, false, 1e-9, 'convergenceDegrees'];
        yield 'convergence above 360' => [360.0001, false, 1e-9, 'convergenceDegrees'];
        yield 'NaN precision' => [0.0, false, NAN, 'bearingPrecisionDegrees'];
        yield 'INF precision' => [0.0, false, INF, 'bearingPrecisionDegrees'];
        yield 'negative precision' => [0.0, false, -1e-9, 'bearingPrecisionDegrees'];
    }

    #[DataProvider('invalidDiagnosticsCases')]
    public function testDiagnosticsRejectsNonFiniteOrOutOfRangeNumbers(
        float $convergence,
        bool $nearAntipodal,
        float $precision,
        string $expectedMessage,
    ): void {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedMessage);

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
        $geodesy = self::geodesySpy(45.0, 19980.0);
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

    /**
     * @return iterable<string, array{float, bool}>
     */
    public static function nearAntipodalBoundaryCases(): iterable
    {
        yield 'just below 0.7° band' => [19937.29, false];
        yield 'at 0.7° band' => [19937.30, true];
    }

    #[DataProvider('nearAntipodalBoundaryCases')]
    public function testNearAntipodalBoundaryUsesDocumentedThreshold(float $distanceKm, bool $expected): void
    {
        $geodesy = self::geodesySpy(45.0, $distanceKm);
        $outcome = (new QiblaCalculator($geodesy))->calculateWithMetadata(Coordinates::fromDegrees(0.0, 0.0));
        $diagnostics = $outcome->diagnostics;
        self::assertNotNull($diagnostics);

        self::assertSame(1, $geodesy->calls);
        self::assertSame($distanceKm, $outcome->result->distanceKm);
        self::assertSame($expected, $diagnostics->nearAntipodal);
        self::assertSame($expected, $diagnostics->toArray()['near_antipodal']);
    }

    /**
     * @return iterable<string, array{float, float, string}>
     */
    public static function invalidGeodesyCases(): iterable
    {
        yield 'NaN direction' => [NAN, 100.0, 'Qibla direction'];
        yield 'INF direction' => [INF, 100.0, 'Qibla direction'];
        yield 'INF distance' => [45.0, INF, 'Qibla distance'];
        yield 'negative distance' => [45.0, -1.0, 'Qibla distance'];
    }

    #[DataProvider('invalidGeodesyCases')]
    public function testInvalidGeodesyOutputFailsBothPaths(
        float $direction,
        float $distanceKm,
        string $expectedMessage,
    ): void {
        $calculator = new QiblaCalculator(self::geodesySpy($direction, $distanceKm));
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $paths = [
            'calculate' => static fn(): mixed => $calculator->calculate($coordinates),
            'calculateWithMetadata' => static fn(): mixed => $calculator->calculateWithMetadata($coordinates),
        ];

        foreach ($paths as $path => $call) {
            try {
                $call();
                self::fail(sprintf('Expected ValidationException on %s.', $path));
            } catch (ValidationException $exception) {
                self::assertStringContainsString($expectedMessage, $exception->getMessage());
            }
        }
    }

    /**
     * Geodesy double returning a fixed trace and counting inverse calls.
     *
     * @param float $direction Bearing returned by inverse().
     * @param float $distanceKm Distance returned by inverse().
     * @return GeodesyCalculator&object{calls: int} Spy geodesy.
     */
    private static function geodesySpy(float $direction, float $distanceKm): GeodesyCalculator
    {
        return new class ($direction, $distanceKm) implements GeodesyCalculator {
            public int $calls = 0;

            public function __construct(
                private readonly float $direction,
                private readonly float $distanceKm,
            ) {}

            public function inverse(Coordinates $from): array
            {
                ++$this->calls;

                return ['direction' => $this->direction, 'distanceKm' => $this->distanceKm];
            }
        };
    }

    private static function outcome(): QiblaCalculationOutcome
    {
        return QiblaCalculator::default()->calculateWithMetadata(Coordinates::fromDegrees(3.1390, 101.6869));
    }
}
