<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\HighLatitudeRule;
use AlFalaq\AlFalaq\Prayer\Enums\Madhab;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Strategies\AngleIsha;
use AlFalaq\AlFalaq\Prayer\Strategies\MinutesAfterSunsetMaghrib;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerAdjustments;
use AlFalaq\AlFalaq\SharedKernel\Contracts\CalculationCache;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;
use JsonException;
use PHPUnit\Framework\TestCase;

final class CacheKeyTest extends TestCase
{
    public function testIdenticalRecordsProduceTheSameKey(): void
    {
        $record = [
            'coordinates' => [3.1390, 101.6869],
            'date' => '2026-12-14',
            'method' => 'jakim',
        ];

        self::assertSame(
            CacheKey::fromRecord($record)->hash,
            CacheKey::fromRecord(array_reverse($record))->hash,
        );
    }

    public function testNestedAssociativeKeyOrderDoesNotChangeTheKey(): void
    {
        $left = [
            'schema' => 'alfalaq.prayer.outcome',
            'parameters' => [
                'method' => 'jakim',
                'fajr_angle_degrees' => 18.0,
                'isha_rule' => ['type' => 'angle', 'angle_degrees' => 18.0, 'minutes' => null],
            ],
        ];
        $right = [
            'parameters' => [
                'isha_rule' => ['minutes' => null, 'angle_degrees' => 18.0, 'type' => 'angle'],
                'fajr_angle_degrees' => 18.0,
                'method' => 'jakim',
            ],
            'schema' => 'alfalaq.prayer.outcome',
        ];

        self::assertSame(CacheKey::fromRecord($left)->hash, CacheKey::fromRecord($right)->hash);
    }

    public function testListOrderRemainsSignificant(): void
    {
        self::assertNotSame(
            CacheKey::fromRecord(['coordinates' => [3.1390, 101.6869]])->hash,
            CacheKey::fromRecord(['coordinates' => [101.6869, 3.1390]])->hash,
        );
    }

    public function testDifferentCustomFajrAngleChangesTheKey(): void
    {
        $base = CalculationMethod::JAKIM->defaultParameters();
        $custom = $base->withFajrAngle(19.0);
        $record = self::prayerRecord($base);

        self::assertNotSame(
            CacheKey::fromRecord($record)->hash,
            CacheKey::fromRecord(array_replace($record, ['parameters' => $custom->toArray()]))->hash,
        );
    }

    public function testFullCalculationParametersSnapshotChangesTheKey(): void
    {
        $base = CalculationMethod::JAKIM->defaultParameters();
        $variants = [
            'madhab' => $base->withMadhab(Madhab::HANAFI),
            'high_latitude_rule' => $base->withHighLatitudeRule(HighLatitudeRule::SEVENTH_OF_NIGHT),
            'polar_circle_rule' => $base->withPolarCircleRule(PolarCircleRule::MAKKAH),
            'fajr_angle' => $base->withFajrAngle(19.0),
            'isha_rule' => $base->withIshaRule(new AngleIsha(17.0)),
            'maghrib_rule' => $base->withMaghribRule(new MinutesAfterSunsetMaghrib(3)),
            'dhuhr_offset' => $base->withDhuhrOffset(2),
            'imsak_offset' => $base->withImsakOffset(12),
            'ishraq_offset' => $base->withIshraqOffset(20),
            'dhuha_offset' => $base->withDhuhaOffset(35),
            'elevation' => $base->withElevationM(120.5),
            'method_adjustments' => $base->withMethodAdjustments(PrayerAdjustments::empty()),
            'adjustments' => $base->withAdjustments(PrayerAdjustments::empty()->with(Prayer::FAJR, -2)),
        ];

        $baseRecord = self::prayerRecord($base);
        $baseHash = CacheKey::fromRecord($baseRecord)->hash;

        foreach ($variants as $field => $variant) {
            self::assertNotSame(
                $baseHash,
                CacheKey::fromRecord(array_replace($baseRecord, ['parameters' => $variant->toArray()]))->hash,
                sprintf('Changing %s must change the cache key.', $field),
            );
        }

        $uqu = CalculationMethod::UMM_AL_QURA->defaultParameters();
        self::assertNotSame(
            CacheKey::fromRecord(self::prayerRecord($uqu))->hash,
            CacheKey::fromRecord(self::prayerRecord($uqu->withRamadan(true)))->hash,
            'Changing the Ramadan flag must change the cache key.',
        );
    }

    public function testProfileIdNeverReplacesTheParameterSnapshot(): void
    {
        $base = CalculationMethod::JAKIM->defaultParameters();
        $record = self::prayerRecord($base) + ['profile_id' => 'prayer.profile.legacy.jakim'];
        $adjusted = $base->withFajrAngle(19.0);

        self::assertNotSame(
            CacheKey::fromRecord($record)->hash,
            CacheKey::fromRecord(array_replace($record, ['parameters' => $adjusted->toArray()]))->hash,
        );
    }

    public function testSamplingInstantAndIntervalArePartOfAnInstantDependentKey(): void
    {
        $base = [
            'schema' => 'alfalaq.moon.series',
            'schema_version' => '1.0',
            'interval_minutes' => 60,
            'instant_utc' => '2026-12-14T12:00:00+00:00',
        ];

        $baseHash = CacheKey::fromRecord($base)->hash;

        self::assertNotSame(
            $baseHash,
            CacheKey::fromRecord(array_replace($base, ['instant_utc' => '2026-12-14T13:00:00+00:00']))->hash,
            'A different full UTC sampling instant must change the key.',
        );
        self::assertNotSame(
            $baseHash,
            CacheKey::fromRecord(array_replace($base, ['interval_minutes' => 30]))->hash,
            'A different sampling interval must change the key.',
        );
    }

    public function testKeyIsSixtyFourLowercaseHexCharacters(): void
    {
        self::assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', CacheKey::fromRecord(['a' => 1])->hash);
    }

    public function testCanonicalEncodingIsPinned(): void
    {
        $record = [
            'alpha' => true,
            'beta' => false,
            'count' => 3,
            'whole' => 2.0,
            'ratio' => 1.5,
            'sparse' => [2 => 'x'],
            'nested' => ['b' => 'two', 'a' => [1, 2, 3]],
            'text' => 'salam',
            'nothing' => null,
        ];

        self::assertSame(
            'e69f8a4930c96c0196b73cdb0ae98859cd17214aa01f9aefdaf468ebfc4401d5',
            CacheKey::fromRecord($record)->hash,
        );
    }

    public function testFloatEncodingIsIndependentOfSerializePrecision(): void
    {
        $previous = ini_get('serialize_precision');
        self::assertIsString($previous);
        self::assertNotFalse(ini_set('serialize_precision', '3'));
        $alteredFirst = '';

        try {
            $alteredFirst = CacheKey::fromRecord(['degrees' => 18.01])->hash;
            $alteredSecond = CacheKey::fromRecord(['degrees' => 18.02])->hash;
            $alteredWhole = CacheKey::fromRecord(['degrees' => 18.0])->hash;
            self::assertNotSame($alteredFirst, $alteredSecond);
            self::assertNotSame($alteredSecond, $alteredWhole);
        } finally {
            ini_set('serialize_precision', $previous);
        }

        self::assertSame(CacheKey::fromRecord(['degrees' => 18.01])->hash, $alteredFirst);
    }

    public function testDistinctScalarTypesProduceDistinctKeys(): void
    {
        self::assertNotSame(
            CacheKey::fromRecord(['value' => 1])->hash,
            CacheKey::fromRecord(['value' => 1.0])->hash,
        );
        self::assertNotSame(
            CacheKey::fromRecord(['value' => 1])->hash,
            CacheKey::fromRecord(['value' => '1'])->hash,
        );
    }

    public function testNonFiniteFloatIsRejected(): void
    {
        $this->expectException(JsonException::class);
        $this->expectExceptionMessage('Cache key records must not contain NaN or infinite floats.');

        CacheKey::fromRecord(['degrees' => NAN]);
    }

    public function testNonJsonValueIsRejected(): void
    {
        $this->expectException(JsonException::class);
        $this->expectExceptionMessage('Cache key records must contain only JSON-safe arrays and scalars, got stdClass.');

        CacheKey::fromRecord(['value' => new \stdClass()]);
    }

    public function testKeyIsAnImmutableSnapshotOfTheInputRecord(): void
    {
        $record = ['parameters' => ['fajr_angle_degrees' => 18.0]];
        $key = CacheKey::fromRecord($record);
        $hash = $key->hash;
        $record['parameters']['fajr_angle_degrees'] = 19.0;

        self::assertSame($hash, $key->hash);
        self::assertNotSame($hash, CacheKey::fromRecord($record)->hash);
        self::assertTrue((new \ReflectionProperty(CacheKey::class, 'hash'))->isReadOnly());
    }

    public function testPortRoundTripsValuesThroughCallerOwnedStorage(): void
    {
        $cache = new class implements CalculationCache {
            /** @var array<string, mixed> */
            private array $entries = [];

            public function get(CacheKey $key): mixed
            {
                return $this->entries[$key->hash] ?? null;
            }

            public function put(CacheKey $key, mixed $value): void
            {
                $this->entries[$key->hash] = $value;
            }
        };
        $record = [
            'schema' => 'alfalaq.prayer.outcome',
            'coordinates' => ['latitude' => 3.139, 'longitude' => 101.6869],
            'date' => '2026-12-14',
        ];
        $key = CacheKey::fromRecord($record);

        self::assertNull($cache->get($key));

        $cache->put($key, ['result' => 'cached']);
        $equivalent = CacheKey::fromRecord(array_reverse($record));

        self::assertSame(['result' => 'cached'], $cache->get($equivalent));
        self::assertNull($cache->get(CacheKey::fromRecord(array_replace($record, ['date' => '2026-12-15']))));
    }

    /**
     * @return array<string, mixed>
     */
    private static function prayerRecord(CalculationParameters $parameters): array
    {
        return [
            'schema_id' => 'alfalaq.prayer.outcome',
            'schema_version' => '1.0',
            'library_version' => '0.6.0',
            'coordinates' => ['latitude' => 3.139, 'longitude' => 101.6869],
            'date' => '2026-12-14',
            'model' => 'solar.mean-meeus',
            'delta_t_seconds' => 69.184,
            'parameters' => $parameters->toArray(),
        ];
    }
}
