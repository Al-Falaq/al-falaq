<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Moon;

use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\Moon\Services\EspenakDeltaTProvider;
use AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue;
use AlFalaq\AlFalaq\SharedKernel\Enums\CalculationStatus;
use AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DeltaTProviderTest extends TestCase
{
    public function testEspenakRevisionIdentityAndRange(): void
    {
        $value = CrescentCalculator::default()->deltaTProvider()->forDecimalYear(2026.5);

        self::assertInstanceOf(DeltaTValue::class, $value);
        self::assertSame('moon.delta-t.espenak-2005-2050.v1', $value->sourceId);
        self::assertSame(2005, $value->validFrom);
        self::assertSame(2050, $value->validThrough);
        self::assertTrue(is_finite($value->seconds));
    }

    public function testYearOutsideComputationalRangeThrowsTypedException(): void
    {
        $this->expectException(AstronomicalException::class);
        $this->expectExceptionMessageMatches('/2005.*2050/');

        CrescentCalculator::default()->deltaTProvider()->forDecimalYear(1960.0);
    }

    public function testExtrapolationReusesExistingStateAndAddsNoWarningCode(): void
    {
        $provider = new class implements DeltaTProvider {
            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                return DeltaTValue::extrapolated(69.0, 'moon.delta-t.espenak-2005-2050.v1', 2005, 2050);
            }
        };

        $value = $provider->forDecimalYear(2051.0);

        self::assertSame('extrapolated', $value->applicability->value);
        self::assertCount(8, WarningCode::cases());
        self::assertCount(5, CalculationStatus::cases());
    }

    public function testDirectOverrideStillWinsOverAnInjectedProvider(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);
        $provider = new class implements DeltaTProvider {
            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                return DeltaTValue::exact(0.0, 'moon.delta-t.custom.v1', 2005, 2050);
            }
        };

        $base = CrescentCalculator::default()->atSunset($c, $d, 69.0)->toArray();
        $injected = CrescentCalculator::default()->withDeltaTProvider($provider)->atSunset($c, $d, 69.0)->toArray();

        self::assertSame($base, $injected);
    }

    public function testDefaultMoonOutputIsUnchanged(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);

        self::assertSame(
            CrescentCalculator::default()->atSunset($c, $d)->toArray(),
            CrescentCalculator::default()->withDeltaTProvider(
                CrescentCalculator::default()->deltaTProvider(),
            )->atSunset($c, $d)->toArray(),
        );
    }

    public function testInjectedExtrapolatedProviderDerivesApplicabilityFacts(): void
    {
        $provider = new class implements DeltaTProvider {
            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                return DeltaTValue::extrapolated(69.0, 'moon.delta-t.custom.v1', 2020, 2030);
            }
        };

        $outcome = CrescentCalculator::default()->withDeltaTProvider($provider)->atSunsetWithMetadata(
            Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2026, 12, 14),
        );
        $array = $outcome->metadata->toArray();

        self::assertSame('extrapolated', $array['status']);
        self::assertCount(1, $array['warnings']);
        self::assertSame('delta_t_extrapolated', $array['warnings'][0]['code']);
        self::assertSame(2020, $array['warnings'][0]['details']['calibrated_from_year'] ?? null);
        self::assertSame(2030, $array['warnings'][0]['details']['calibrated_to_year'] ?? null);

        $deltaTSources = array_values(array_filter(
            $array['sources'],
            static fn(array $source): bool => $source['id'] === 'moon.delta-t.custom.v1',
        ));
        self::assertCount(1, $deltaTSources);
        self::assertSame('2020..2030', $deltaTSources[0]['range']);

        $applicability = $array['applicability'];
        self::assertNotNull($applicability);
        self::assertSame('extrapolated', $applicability['state']);
        $models = array_values(array_filter(
            $applicability['models'],
            static fn(array $model): bool => $model['id'] === 'moon.delta-t.custom.v1',
        ));
        self::assertCount(1, $models);
        self::assertSame('2020..2030', $models[0]['range']);
        self::assertSame('extrapolated', $models[0]['state']);
        self::assertCount(8, WarningCode::cases());
        self::assertCount(5, CalculationStatus::cases());
    }

    /**
     * @param float $seconds Candidate ΔT seconds (including NAN and INF).
     * @param string $sourceId Candidate revision identity.
     * @param int $validFrom First calibrated year.
     * @param int $validThrough Last calibrated year.
     * @param string $expectedMessage Expected exception message substring.
     */
    #[DataProvider('invalidDeltaTValueProvider')]
    public function testDeltaTValueRejectsInvalidInputs(
        float $seconds,
        string $sourceId,
        int $validFrom,
        int $validThrough,
        string $expectedMessage,
    ): void {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedMessage);

        DeltaTValue::exact($seconds, $sourceId, $validFrom, $validThrough);
    }

    /**
     * @return iterable<string, array{float, string, int, int, string}>
     */
    public static function invalidDeltaTValueProvider(): iterable
    {
        yield 'nan seconds' => [NAN, 'moon.delta-t.custom.v1', 2005, 2050, 'Invalid seconds: non-finite value rejected.'];
        yield 'inf seconds' => [INF, 'moon.delta-t.custom.v1', 2005, 2050, 'Invalid seconds: non-finite value rejected.'];
        yield 'equal bounds' => [69.0, 'moon.delta-t.custom.v1', 2020, 2020, 'Invalid ΔT validity range 2020..2020: validFrom must be less than validThrough.'];
        yield 'reversed bounds' => [69.0, 'moon.delta-t.custom.v1', 2030, 2020, 'Invalid ΔT validity range 2030..2020: validFrom must be less than validThrough.'];
        yield 'uppercase id' => [69.0, 'Moon.delta-t.custom.v1', 2005, 2050, 'Invalid ΔT sourceId "Moon.delta-t.custom.v1": expected a lowercase dotted revision id.'];
        yield 'leading dot id' => [69.0, '.moon.delta-t.v1', 2005, 2050, 'Invalid ΔT sourceId ".moon.delta-t.v1": expected a lowercase dotted revision id.'];
        yield 'malformed id' => [69.0, 'not a dotted id', 2005, 2050, 'Invalid ΔT sourceId "not a dotted id": expected a lowercase dotted revision id.'];
        yield 'control byte sanitised' => [69.0, "moon.\x07delta-t.v1", 2005, 2050, 'Invalid ΔT sourceId "moon.?delta-t.v1": expected a lowercase dotted revision id.'];
        yield 'high byte sanitised' => [69.0, "moon.\xC3\xA9.v1", 2005, 2050, 'Invalid ΔT sourceId "moon.\\xC3\\xA9.v1": expected a lowercase dotted revision id.'];
        yield 'long id bounded' => [69.0, str_repeat('A', 100), 2005, 2050, sprintf('Invalid ΔT sourceId "%s": expected a lowercase dotted revision id.', str_repeat('A', 64))];
    }

    public function testEspenakProviderRejectsNonFiniteYear(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid decimalYear: non-finite value rejected.');

        EspenakDeltaTProvider::default()->forDecimalYear(NAN);
    }
}
