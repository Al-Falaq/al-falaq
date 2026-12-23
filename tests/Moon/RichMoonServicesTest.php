<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Moon;

use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Services\ConjunctionCalculator;
use AlFalaq\AlFalaq\Moon\Services\MoonsetDiagnosticsCalculator;
use AlFalaq\AlFalaq\Moon\Services\SeriesCalculator;
use AlFalaq\AlFalaq\Moon\Services\TopocentricPositionCalculator;
use AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue;
use AlFalaq\AlFalaq\SharedKernel\Enums\CalculationStatus;
use AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RichMoonServicesTest extends TestCase
{
    /** @return array<string, array{0: string}> */
    public static function deltaTBoundaryInstantProvider(): array
    {
        return [
            'lower' => ['2005-01-01T00:00:00+00:00'],
            'mid' => ['2026-12-14T12:00:00+00:00'],
            'upper' => ['2050-12-31T23:00:00+00:00'],
        ];
    }

    #[DataProvider('deltaTBoundaryInstantProvider')]
    public function testInjectedProviderIsUsedAtDeltaTBoundaries(string $instant): void
    {
        $provider = new class implements DeltaTProvider {
            public ?float $lastYear = null;

            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                $this->lastYear = $decimalYear;

                return DeltaTValue::exact(69.0, 'moon.delta-t.espenak-2005-2050.v1', 2005, 2050);
            }
        };

        $position = TopocentricPositionCalculator::default()
            ->withDeltaTProvider($provider)
            ->at(Coordinates::fromDegrees(3.1390, 101.6869), new \DateTimeImmutable($instant));

        self::assertNotNull($provider->lastYear);
        self::assertTrue(is_finite($provider->lastYear));
        self::assertGreaterThanOrEqual(2005.0, $provider->lastYear);
        self::assertLessThanOrEqual(2051.0, $provider->lastYear);
        self::assertSame(69.0, $position->toArray()['delta_t_seconds']);
    }

    public function testDegeneratePolarMoonsetReturnsDocumentedNullsWithoutNewStatus(): void
    {
        $diagnostics = MoonsetDiagnosticsCalculator::default()->at(
            Coordinates::fromDegrees(78.0, 15.0),
            CivilDate::fromYmd(2026, 12, 21),
        );
        $row = $diagnostics->toArray();

        self::assertNull($row['moonset_utc']);
        self::assertSame('undefined_no_moonset', $row['null_behavior']);
        self::assertArrayNotHasKey('status', $row);
        self::assertCount(8, WarningCode::cases());
    }

    public function testSeriesUsesTheSuppliedSamplingInterval(): void
    {
        $series = SeriesCalculator::default()->between(
            new \DateTimeImmutable('2026-12-14T00:00:00+00:00'),
            new \DateTimeImmutable('2026-12-15T00:00:00+00:00'),
            60,
        );

        self::assertSame(60, $series->toArray()['sampling_interval_minutes']);
        self::assertCount(25, $series->samples());
    }

    public function testConjunctionSearchConsumesObservationConditions(): void
    {
        $conditions = ObservationConditions::standard()->withRefractionModelId('solar.refraction.bennett');
        $event = ConjunctionCalculator::default()
            ->withObservationConditions($conditions)
            ->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 31));

        self::assertSame('solar.refraction.bennett', $event->toArray()['refraction_model']);
    }

    public function testDefaultServiceOutputIsCharacterizationStable(): void
    {
        $position = TopocentricPositionCalculator::default()->at(
            Coordinates::fromDegrees(3.1390, 101.6869),
            new \DateTimeImmutable('2026-12-14T12:00:00+00:00'),
        );

        self::assertSame('topocentric', $position->toArray()['reference_frame']);
        self::assertSame('utc', $position->toArray()['time_scale']);
        self::assertEqualsWithDelta(45.34206875344109, $position->toArray()['altitude_deg'], 1e-9);
    }

    public function testTopocentricPositionCharacterizationPins(): void
    {
        $row = TopocentricPositionCalculator::default()->at(
            Coordinates::fromDegrees(3.1390, 101.6869),
            new \DateTimeImmutable('2026-12-14T12:00:00+00:00'),
        )->toArray();

        self::assertSame('2026-12-14T12:00:00+00:00', $row['instant_utc']);
        self::assertEqualsWithDelta(45.34206875344109, $row['altitude_deg'], 1e-9);
        self::assertEqualsWithDelta(245.5989182595883, $row['azimuth_deg'], 1e-9);
        self::assertEqualsWithDelta(75.66180750779408, $row['delta_t_seconds'], 1e-9);
    }

    public function testNonPolarMoonsetCharacterizationPin(): void
    {
        $row = MoonsetDiagnosticsCalculator::default()->at(
            Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2026, 12, 14),
        )->toArray();

        self::assertSame('2026-12-14T15:22:28+00:00', $row['moonset_utc']);
        self::assertSame('none', $row['null_behavior']);
        self::assertArrayNotHasKey('status', $row);
        self::assertEqualsWithDelta(75.66180750779408, $row['delta_t_seconds'], 1e-9);
    }

    public function testSeriesCharacterizationPins(): void
    {
        $samples = SeriesCalculator::default()->between(
            new \DateTimeImmutable('2026-12-14T00:00:00+00:00'),
            new \DateTimeImmutable('2026-12-15T00:00:00+00:00'),
            60,
        )->samples();
        $first = $samples[0]->toArray();
        $last = $samples[24]->toArray();

        self::assertSame('2026-12-14T00:00:00+00:00', $first['instant_utc']);
        self::assertEqualsWithDelta(53.73836758923927, $first['elongation_deg'], 1e-9);
        self::assertEqualsWithDelta(0.20426331816069376, $first['illuminated_fraction'], 1e-9);
        self::assertSame('2026-12-15T00:00:00+00:00', $last['instant_utc']);
        self::assertEqualsWithDelta(64.67991739020283, $last['elongation_deg'], 1e-9);
        self::assertEqualsWithDelta(0.28616263750449666, $last['illuminated_fraction'], 1e-9);
    }

    public function testConjunctionCharacterizationPins(): void
    {
        $row = ConjunctionCalculator::default()
            ->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 31))
            ->toArray();

        self::assertSame('2027-01-07T20:56:28+00:00', $row['conjunction_utc']);
        self::assertEqualsWithDelta(2.8610604617886004, $row['minimum_separation_deg'], 1e-9);
        self::assertSame('none', $row['null_behavior']);
    }

    /** @return array<string, array{0: string, 1: callable(): mixed}> */
    public static function invalidInputProvider(): array
    {
        $start = new \DateTimeImmutable('2026-12-14T00:00:00+00:00');
        $end = new \DateTimeImmutable('2026-12-15T00:00:00+00:00');
        $coords = Coordinates::fromDegrees(3.1390, 101.6869);

        return [
            'non-zero-offset instant' => [
                'expected zero-offset UTC instant',
                static fn(): mixed => TopocentricPositionCalculator::default()->at(
                    $coords,
                    new \DateTimeImmutable('2026-12-14T08:00:00+08:00'),
                ),
            ],
            'non-zero-offset series start' => [
                'expected zero-offset UTC instant',
                static fn(): mixed => SeriesCalculator::default()->between(
                    new \DateTimeImmutable('2026-12-14T08:00:00+08:00'),
                    $end,
                ),
            ],
            'non-zero-offset series end' => [
                'expected zero-offset UTC instant',
                static fn(): mixed => SeriesCalculator::default()->between(
                    $start,
                    new \DateTimeImmutable('2026-12-15T08:00:00+08:00'),
                ),
            ],
            'reversed series span' => [
                'startUtc must not exceed endUtc',
                static fn(): mixed => SeriesCalculator::default()->between($end, $start),
            ],
            'fractional series start' => [
                'startUtc and endUtc must be whole-second UTC instants',
                static fn(): mixed => SeriesCalculator::default()->between(
                    new \DateTimeImmutable('2026-12-14T00:00:00.500000+00:00'),
                    $end,
                ),
            ],
            'fractional series end' => [
                'startUtc and endUtc must be whole-second UTC instants',
                static fn(): mixed => SeriesCalculator::default()->between(
                    $start,
                    new \DateTimeImmutable('2026-12-15T00:00:00.000001+00:00'),
                ),
            ],
            'zero stepMinutes' => [
                'Invalid stepMinutes',
                static fn(): mixed => SeriesCalculator::default()->between($start, $end, 0),
            ],
            'stepMinutes over 1440' => [
                'Invalid stepMinutes',
                static fn(): mixed => SeriesCalculator::default()->between($start, $end, 1441),
            ],
            'sample count over 1000' => [
                'exceed the cap of 1000',
                static fn(): mixed => SeriesCalculator::default()->between(
                    $start,
                    new \DateTimeImmutable('2026-12-15T09:20:00+00:00'),
                    1,
                ),
            ],
            'reversed conjunction window' => [
                'start must not exceed end',
                static fn(): mixed => ConjunctionCalculator::default()->search(
                    CivilDate::fromYmd(2027, 1, 1),
                    CivilDate::fromYmd(2026, 1, 1),
                ),
            ],
            'conjunction window over 366 days' => [
                'capped span of 366 days',
                static fn(): mixed => ConjunctionCalculator::default()->search(
                    CivilDate::fromYmd(1900, 1, 1),
                    CivilDate::fromYmd(2100, 12, 31),
                ),
            ],
        ];
    }

    #[DataProvider('invalidInputProvider')]
    public function testInvalidInputsThrowValidationException(string $expectedMessage, callable $action): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedMessage);
        $action();
    }

    public function testNoConjunctionInShortWindow(): void
    {
        $row = ConjunctionCalculator::default()
            ->search(CivilDate::fromYmd(2026, 12, 14), CivilDate::fromYmd(2026, 12, 15))
            ->toArray();

        self::assertNull($row['conjunction_utc']);
        self::assertNull($row['minimum_separation_deg']);
        self::assertSame('no_conjunction_in_window', $row['null_behavior']);
        self::assertArrayNotHasKey('status', $row);
    }

    public function testBoundaryAndGlobalMinimumFallbackBranches(): void
    {
        // Boundary forward-slope guard with a small separation after the 2027-01-07 conjunction.
        $boundary = ConjunctionCalculator::default()
            ->search(CivilDate::fromYmd(2027, 1, 8), CivilDate::fromYmd(2027, 1, 8))
            ->toArray();
        self::assertSame('2027-01-08T00:00:00+00:00', $boundary['conjunction_utc']);
        self::assertEqualsWithDelta(3.1757453100542747, $boundary['minimum_separation_deg'], 1e-9);

        // Boundary forward-slope guard rejects a short window far from new moon.
        $rejectedBoundary = ConjunctionCalculator::default()
            ->search(CivilDate::fromYmd(2026, 12, 10), CivilDate::fromYmd(2026, 12, 10))
            ->toArray();
        self::assertNull($rejectedBoundary['conjunction_utc']);
        self::assertNull($rejectedBoundary['minimum_separation_deg']);
        self::assertSame('no_conjunction_in_window', $rejectedBoundary['null_behavior']);

        // Global-minimum fallback accepts a monotonic ARCL edge ending near conjunction.
        $shifted = ConjunctionCalculator::default()
            ->withDeltaTProvider(self::fixedProvider(-43124.0))
            ->search(CivilDate::fromYmd(2027, 1, 7), CivilDate::fromYmd(2027, 1, 7))
            ->toArray();
        self::assertSame('2027-01-07T23:59:59+00:00', $shifted['conjunction_utc']);
        self::assertEqualsWithDelta(4.940006240069648, $shifted['minimum_separation_deg'], 1e-9);

        // Global-minimum fallback rejects a monotonic ARCL edge that never nears conjunction.
        $rejectedGlobal = ConjunctionCalculator::default()
            ->withDeltaTProvider(self::fixedProvider(-86324.0))
            ->search(CivilDate::fromYmd(2027, 1, 7), CivilDate::fromYmd(2027, 1, 7))
            ->toArray();
        self::assertNull($rejectedGlobal['conjunction_utc']);
        self::assertNull($rejectedGlobal['minimum_separation_deg']);
        self::assertSame('no_conjunction_in_window', $rejectedGlobal['null_behavior']);
    }

    public function testYoungestConjunctionInFinalSampledHourWinsOverEarlierInteriorMinimum(): void
    {
        // The 2026-12-01..2027-01-07 window spans the 2026-12-09 conjunction
        // and a second conjunction refined from the final sampled hour.
        $row = ConjunctionCalculator::default()
            ->withDeltaTProvider(self::fixedProvider(-9000.0))
            ->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 7))
            ->toArray();

        self::assertSame('2027-01-07T23:27:44+00:00', $row['conjunction_utc']);
        self::assertEqualsWithDelta(2.8610604620734317, $row['minimum_separation_deg'], 1e-9);
        self::assertSame('none', $row['null_behavior']);
    }

    public function testExtrapolatedDeltaTValueIsAppliedWithoutNewMetadata(): void
    {
        $provider = self::fixedProvider(42.0);
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $instant = new \DateTimeImmutable('2026-12-14T12:00:00+00:00');

        $position = TopocentricPositionCalculator::default()
            ->withDeltaTProvider($provider)
            ->at($coordinates, $instant)
            ->toArray();
        $moonset = MoonsetDiagnosticsCalculator::default()
            ->withDeltaTProvider($provider)
            ->at($coordinates, CivilDate::fromYmd(2026, 12, 14))
            ->toArray();

        self::assertSame(42.0, $position['delta_t_seconds']);
        self::assertSame(42.0, $moonset['delta_t_seconds']);

        foreach ([$position, $moonset] as $row) {
            self::assertArrayNotHasKey('status', $row);
            self::assertArrayNotHasKey('warnings', $row);
            self::assertArrayNotHasKey('applicability', $row);
            self::assertArrayNotHasKey('metadata', $row);
        }

        self::assertCount(8, WarningCode::cases());
        self::assertCount(5, CalculationStatus::cases());
    }

    public function testWithSeamsReachAllFourServices(): void
    {
        $provider = self::fixedProvider(42.0);
        $conditions = self::bennettConditions();
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $instant = new \DateTimeImmutable('2026-12-14T12:00:00+00:00');

        $position = TopocentricPositionCalculator::default()
            ->withDeltaTProvider($provider)
            ->withObservationConditions($conditions)
            ->at($coordinates, $instant)
            ->toArray();
        $moonset = MoonsetDiagnosticsCalculator::default()
            ->withDeltaTProvider($provider)
            ->withObservationConditions($conditions)
            ->at($coordinates, CivilDate::fromYmd(2026, 12, 14))
            ->toArray();
        $series = SeriesCalculator::default()
            ->withDeltaTProvider($provider)
            ->withObservationConditions($conditions)
            ->between($instant, new \DateTimeImmutable('2026-12-14T13:00:00+00:00'), 60);
        $conjunction = ConjunctionCalculator::default()
            ->withDeltaTProvider($provider)
            ->withObservationConditions($conditions)
            ->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 31))
            ->toArray();

        foreach ([$position, $moonset, $series->toArray(), $conjunction] as $row) {
            self::assertSame('solar.refraction.bennett', $row['refraction_model']);
        }

        self::assertSame(42.0, $position['delta_t_seconds']);
        self::assertSame(42.0, $moonset['delta_t_seconds']);
        self::assertSame('2027-01-07T20:57:02+00:00', $conjunction['conjunction_utc']);
        self::assertCount(2, $series->samples());
    }

    public function testObservationConditionsChangeOnlyTheRefractionModelFingerprint(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $instant = new \DateTimeImmutable('2026-12-14T12:00:00+00:00');
        $standard = ObservationConditions::standard();
        $bennett = self::bennettConditions();

        $pairs = [
            [
                TopocentricPositionCalculator::default()->at($coordinates, $instant)->toArray(),
                TopocentricPositionCalculator::default()->withObservationConditions($bennett)->at($coordinates, $instant)->toArray(),
            ],
            [
                MoonsetDiagnosticsCalculator::default()->at($coordinates, CivilDate::fromYmd(2026, 12, 14))->toArray(),
                MoonsetDiagnosticsCalculator::default()->withObservationConditions($bennett)->at($coordinates, CivilDate::fromYmd(2026, 12, 14))->toArray(),
            ],
            [
                SeriesCalculator::default()->between($instant, new \DateTimeImmutable('2026-12-14T13:00:00+00:00'), 60)->toArray(),
                SeriesCalculator::default()->withObservationConditions($bennett)->between($instant, new \DateTimeImmutable('2026-12-14T13:00:00+00:00'), 60)->toArray(),
            ],
            [
                ConjunctionCalculator::default()->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 31))->toArray(),
                ConjunctionCalculator::default()->withObservationConditions($bennett)->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 31))->toArray(),
            ],
        ];

        foreach ($pairs as [$baseline, $optedIn]) {
            $standardModels = self::refractionModels($baseline);
            $bennettModels = self::refractionModels($optedIn);
            self::assertNotSame([], $standardModels);
            self::assertCount(count($standardModels), $bennettModels);

            foreach ($standardModels as $value) {
                self::assertSame('solar.refraction.standard', $value);
            }

            foreach ($bennettModels as $value) {
                self::assertSame('solar.refraction.bennett', $value);
            }

            self::assertSame(self::withoutRefractionModel($baseline), self::withoutRefractionModel($optedIn));
        }
    }

    public function testDefaultWiredEnvelopeEndsAt20500101AndInjectedProviderExtendsIt(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $dayBefore = CivilDate::fromYmd(2050, 1, 1);
        $beyond = CivilDate::fromYmd(2050, 1, 2);
        $beyondInstant = new \DateTimeImmutable('2050-01-02T00:00:00+00:00');
        $provider = self::fixedProvider(42.0);

        // The calibrated endpoint itself remains usable with default wiring.
        self::assertArrayHasKey(
            'altitude_deg',
            TopocentricPositionCalculator::default()->at($coordinates, $dayBefore->toUtcMidnight())->toArray(),
        );

        $defaultActions = [
            static fn(): mixed => TopocentricPositionCalculator::default()->at($coordinates, $beyondInstant),
            static fn(): mixed => MoonsetDiagnosticsCalculator::default()->at($coordinates, $beyond),
            static fn(): mixed => SeriesCalculator::default()->between($beyondInstant, $beyondInstant, 60),
            static fn(): mixed => ConjunctionCalculator::default()->search($beyond, $beyond),
        ];

        foreach ($defaultActions as $action) {
            try {
                $action();
                self::fail('Expected AstronomicalException beyond the default-wired ΔT envelope.');
            } catch (AstronomicalException $exception) {
                self::assertStringContainsString('ΔT provider has no defined computational value', $exception->getMessage());
            }
        }

        self::assertSame(
            42.0,
            TopocentricPositionCalculator::default()
                ->withDeltaTProvider($provider)
                ->at($coordinates, $beyondInstant)
                ->toArray()['delta_t_seconds'],
        );
        self::assertSame(
            42.0,
            MoonsetDiagnosticsCalculator::default()
                ->withDeltaTProvider($provider)
                ->at($coordinates, $beyond)
                ->toArray()['delta_t_seconds'],
        );
        self::assertCount(
            1,
            SeriesCalculator::default()
                ->withDeltaTProvider($provider)
                ->between($beyondInstant, $beyondInstant, 60)
                ->samples(),
        );
        self::assertArrayHasKey(
            'null_behavior',
            ConjunctionCalculator::default()
                ->withDeltaTProvider($provider)
                ->search($beyond, $beyond)
                ->toArray(),
        );
    }

    /**
     * Standard conditions with an alternative refraction model id (metadata only).
     *
     * @return ObservationConditions Caller assumption conditions.
     */
    private static function bennettConditions(): ObservationConditions
    {
        return ObservationConditions::standard()->withRefractionModelId('solar.refraction.bennett');
    }

    /**
     * Injected ΔT provider returning one extrapolated value for any decimal year.
     *
     * @param float $seconds ΔT seconds to return.
     * @return DeltaTProvider Deterministic provider double.
     */
    private static function fixedProvider(float $seconds): DeltaTProvider
    {
        return new class ($seconds) implements DeltaTProvider {
            public function __construct(private readonly float $seconds) {}

            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                return DeltaTValue::extrapolated($this->seconds, 'moon.delta-t.custom.v1', 2005, 2050);
            }
        };
    }

    /**
     * Collect every `refraction_model` fingerprint value in a payload tree.
     *
     * @param array<mixed> $payload Payload or nested sample list.
     * @return list<string> All refraction model ids found.
     */
    private static function refractionModels(array $payload): array
    {
        $values = [];

        foreach ($payload as $key => $value) {
            if ($key === 'refraction_model' && is_string($value)) {
                $values[] = $value;
            } elseif (is_array($value)) {
                array_push($values, ...self::refractionModels($value));
            }
        }

        return $values;
    }

    /**
     * Strip refraction-model fingerprints from a payload tree for geometry comparison.
     *
     * @param array<mixed> $payload Payload or nested sample list.
     * @return array<mixed> Payload with every `refraction_model` key removed.
     */
    private static function withoutRefractionModel(array $payload): array
    {
        unset($payload['refraction_model']);

        if (isset($payload['samples']) && is_array($payload['samples'])) {
            $payload['samples'] = array_map(
                static fn(mixed $sample): mixed => is_array($sample) ? self::withoutRefractionModel($sample) : $sample,
                $payload['samples'],
            );
        }

        return $payload;
    }
}
