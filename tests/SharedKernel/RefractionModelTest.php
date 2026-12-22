<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\Astro\Contracts\SolarDayEngine;
use AlFalaq\AlFalaq\Astro\Services\MeanSolarCalculator;
use AlFalaq\AlFalaq\Astro\Strategies\StandardRefraction;
use AlFalaq\AlFalaq\Astro\ValueObjects\SolarTime;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Strategies\MiddleOfNightCorrection;
use AlFalaq\AlFalaq\Prayer\Strategies\NearestLatitudeHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\SeasonAdjustedTwilight;
use AlFalaq\AlFalaq\SharedKernel\Contracts\RefractionModel;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AlFalaqException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ConfigurationException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RefractionModelTest extends TestCase
{
    public function testCorrectionIsDegreesAndReceivesTheConditions(): void
    {
        $seen = null;
        $model = new class implements RefractionModel {
            public ?ObservationConditions $seen = null;

            public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float
            {
                $this->seen = $conditions;

                return 0.5;
            }
        };

        self::assertSame(0.5, $model->correctionDegrees(10.0, ObservationConditions::standard()));
        self::assertSame('solar.refraction.standard', $model->seen?->refractionModelId);
    }

    public function testStandardConditionsProduceByteIdenticalPrayerOutput(): void
    {
        $c = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869);
        $d = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate::fromYmd(2026, 12, 14);
        $p = \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters();

        $default = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->calculate($c, $d, $p)->toArray();
        $optIn = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->withObservationConditions(ObservationConditions::standard())
            ->calculate($c, $d, $p)->toArray();

        self::assertSame($default, $optIn);
    }

    public function testNonStandardConditionsAreAnOptInDifference(): void
    {
        $c = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869);
        $d = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate::fromYmd(2026, 12, 14);
        $p = \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters();

        $base = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->calculate($c, $d, $p)->toArray();
        $changed = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->withObservationConditions(ObservationConditions::standard()->withPressureHpa(980.0))
            ->calculate($c, $d, $p)->toArray();

        self::assertNotSame($base, $changed);
    }

    public function testOptInApplicabilityReportsStoredConditions(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);
        $p = CalculationMethod::JAKIM->defaultParameters();

        $default = PrayerTimesCalculator::default()
            ->calculateWithMetadata($c, $d, $p)
            ->metadata->common->toArray()['applicability'];
        $optIn = PrayerTimesCalculator::default()
            ->withObservationConditions(ObservationConditions::standard()->withPressureHpa(980.0))
            ->calculateWithMetadata($c, $d, $p)
            ->metadata->common->toArray()['applicability'];

        $defaultAssumptions = $default !== null ? $default['assumptions'] : [];
        $optInAssumptions = $optIn !== null ? $optIn['assumptions'] : [];

        self::assertSame(1010, $defaultAssumptions['pressure_hpa']);
        self::assertSame(10, $defaultAssumptions['temperature_c']);
        self::assertSame('standard', $defaultAssumptions['refraction_model']);
        self::assertSame(980.0, $optInAssumptions['pressure_hpa']);
        self::assertSame(10.0, $optInAssumptions['temperature_c']);
        self::assertSame('standard', $optInAssumptions['refraction_model']);
        self::assertSame(array_keys($defaultAssumptions), array_keys($optInAssumptions));
    }

    public function testConditionedEnginePassesConditionsToSpyAndShiftsSunrise(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);
        $conditions = ObservationConditions::standard()->withTemperatureC(20.0);
        $spy = new class implements RefractionModel {
            public ?ObservationConditions $seen = null;

            public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float
            {
                $this->seen = $conditions;

                return -2.0;
            }
        };

        $engine = MeanSolarCalculator::withObservationConditions($conditions, $spy);
        self::assertSame($conditions, $spy->seen);

        $defaultSunrise = (new MeanSolarCalculator())->solarTime($c, $d, 0.0)->sunrise;
        $conditionedSunrise = $engine->solarTime($c, $d, 0.0)->sunrise;

        self::assertNotSame($defaultSunrise->getTimestamp(), $conditionedSunrise->getTimestamp());
    }

    public function testUnsupportedRefractionModelIdThrowsConfigurationException(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('solar.refraction.bennett');

        PrayerTimesCalculator::default()
            ->withObservationConditions(
                ObservationConditions::standard()->withRefractionModelId('solar.refraction.bennett'),
            );
    }

    public function testCustomEngineRejectsObservationConditions(): void
    {
        $inner = new MeanSolarCalculator();
        $custom = new class ($inner) implements SolarDayEngine {
            public function __construct(private readonly SolarDayEngine $inner) {}

            public function solarTime(Coordinates $coordinates, CivilDate $date, mixed $elevationM): SolarTime
            {
                return $this->inner->solarTime($coordinates, $date, $elevationM);
            }

            public function hourAngleFloat(
                Coordinates $coordinates,
                CivilDate $date,
                mixed $elevationM,
                float $angleDeg,
                bool $afterTransit,
            ): ?float {
                return $this->inner->hourAngleFloat($coordinates, $date, $elevationM, $angleDeg, $afterTransit);
            }

            public function hourAngle(
                Coordinates $coordinates,
                CivilDate $date,
                mixed $elevationM,
                float $angleDeg,
                bool $afterTransit,
            ): ?\DateTimeImmutable {
                return $this->inner->hourAngle($coordinates, $date, $elevationM, $angleDeg, $afterTransit);
            }

            public function afternoon(
                Coordinates $coordinates,
                CivilDate $date,
                mixed $elevationM,
                mixed $shadowLength,
            ): ?\DateTimeImmutable {
                return $this->inner->afternoon($coordinates, $date, $elevationM, $shadowLength);
            }

            public function isSolarDefined(Coordinates $coordinates, CivilDate $date, mixed $elevationM): bool
            {
                return $this->inner->isSolarDefined($coordinates, $date, $elevationM);
            }
        };

        $calculator = new PrayerTimesCalculator(
            $custom,
            new MiddleOfNightCorrection(),
            new NearestLatitudeHandler(),
            new SeasonAdjustedTwilight(),
        );

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('MeanSolarCalculator');

        $calculator->withObservationConditions(ObservationConditions::standard());
    }

    /**
     * @param float $correction Candidate correction returned by a spy model.
     * @param string $expectedMessage Expected exception message substring.
     */
    #[DataProvider('invalidRefractionCorrectionProvider')]
    public function testNonFiniteAndOutOfRangeCorrectionsAreRejected(float $correction, string $expectedMessage): void
    {
        $spy = new class ($correction) implements RefractionModel {
            public function __construct(private readonly float $correction) {}

            public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float
            {
                return $this->correction;
            }
        };

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedMessage);

        MeanSolarCalculator::withObservationConditions(ObservationConditions::standard(), $spy);
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function invalidRefractionCorrectionProvider(): iterable
    {
        yield 'nan' => [NAN, 'Invalid refractionCorrectionDeg: non-finite value rejected.'];
        yield 'positive infinity' => [INF, 'Invalid refractionCorrectionDeg: non-finite value rejected.'];
        yield 'negative infinity' => [-INF, 'Invalid refractionCorrectionDeg: non-finite value rejected.'];
        yield 'below lower bound' => [-5.1, 'Invalid refractionCorrectionDeg -5.10: expected finite degrees in [-5.0, 5.0].'];
        yield 'above upper bound' => [5.1, 'Invalid refractionCorrectionDeg 5.10: expected finite degrees in [-5.0, 5.0].'];
    }

    public function testRefractionCorrectionBoundsAreAccepted(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);

        $lower = (new MeanSolarCalculator(-5.0))->solarTime($c, $d, 0.0);
        $upper = (new MeanSolarCalculator(5.0))->solarTime($c, $d, 0.0);

        self::assertSame('2026-12-13 22:51:14', $lower->sunrise->format('Y-m-d H:i:s'));
        self::assertSame('2026-12-13 23:34:51', $upper->sunrise->format('Y-m-d H:i:s'));
        self::assertLessThan($upper->sunrise->getTimestamp(), $lower->sunrise->getTimestamp());
    }

    public function testStandardRefractionFormula(): void
    {
        $model = new StandardRefraction();
        $standard = ObservationConditions::standard();

        self::assertSame(1.0, 283.15 / (273.15 + $standard->temperatureC));
        self::assertSame(-50.0 / 60.0, $model->correctionDegrees(0.0, $standard));

        $warmer = $standard->withTemperatureC(20.0);
        self::assertSame(
            (-50.0 / 60.0) * (283.15 / 293.15),
            $model->correctionDegrees(0.0, $warmer),
        );
        self::assertNotSame(
            $model->correctionDegrees(0.0, $standard),
            $model->correctionDegrees(0.0, $warmer),
        );
    }

    /**
     * @param float $temperatureC Accepted temperature near absolute zero.
     */
    #[DataProvider('nearAbsoluteZeroTemperatureProvider')]
    public function testNearAbsoluteZeroTemperatureThrowsValidationException(float $temperatureC): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);
        $p = CalculationMethod::JAKIM->defaultParameters();
        $conditions = ObservationConditions::standard()->withTemperatureC($temperatureC);

        try {
            PrayerTimesCalculator::default()
                ->withObservationConditions($conditions)
                ->calculate($c, $d, $p);
            self::fail('Expected a ValidationException, not a PHP DivisionByZeroError.');
        } catch (ValidationException $e) {
            self::assertInstanceOf(AlFalaqException::class, $e);
            self::assertStringContainsString('refractionCorrectionDeg', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{float}>
     */
    public static function nearAbsoluteZeroTemperatureProvider(): iterable
    {
        yield 'minus 273 celsius' => [-273.0];
        yield 'lower accepted bound' => [-273.14];
        yield 'extreme refraction correction' => [-270.0];
    }

    /**
     * @param float $temperatureC Non-positive or non-finite absolute temperature.
     */
    #[DataProvider('invalidKelvinDenominatorProvider')]
    public function testStandardRefractionGuardsInvalidKelvinDenominator(float $temperatureC): void
    {
        $ref = new \ReflectionClass(ObservationConditions::class);
        $conditions = $ref->newInstanceWithoutConstructor();
        (new \ReflectionProperty($conditions, 'temperatureC'))->setValue($conditions, $temperatureC);

        try {
            (new StandardRefraction())->correctionDegrees(0.0, $conditions);
            self::fail('Expected a ValidationException for a non-positive Kelvin denominator.');
        } catch (ValidationException $e) {
            self::assertInstanceOf(AlFalaqException::class, $e);
            self::assertStringContainsString('absolute temperature must be finite and positive', $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{float}>
     */
    public static function invalidKelvinDenominatorProvider(): iterable
    {
        yield 'absolute zero' => [-273.15];
        yield 'below absolute zero' => [-300.0];
        yield 'nan' => [NAN];
        yield 'infinity' => [INF];
    }
}
