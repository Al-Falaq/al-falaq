<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Wiring;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\HighLatitudeRule;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

final class FacadeTest extends TestCase
{
    public function testFacadePrayerTimesEqualsDirectCalculator(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $parameters = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(
            PrayerTimesCalculator::defaultFor($parameters)->calculate($coordinates, $date, $parameters)->toArray(),
            AlFalaq::default()->prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function testFacadeUsesParametersDerivedStrategyForCustomRules(): void
    {
        // default() wiring (MiddleOfNight/NearestLatitude) must not silently
        // replace a caller-selected rule; the facade follows defaultFor().
        $coordinates = Coordinates::fromDegrees(60.0, 10.0);
        $date = CivilDate::fromYmd(2026, 2, 14);
        $parameters = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters()
            ->withHighLatitudeRule(HighLatitudeRule::SEVENTH_OF_NIGHT)
            ->withPolarCircleRule(PolarCircleRule::NEAREST_DAY);

        self::assertSame(
            PrayerTimesCalculator::defaultFor($parameters)->calculate($coordinates, $date, $parameters)->toArray(),
            AlFalaq::default()->prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function testSunsetRolloverWithoutBoundaryInputsThrows(): void
    {
        $context = LocalDateContext::fromZone(
            'Asia/Kuala_Lumpur',
            CivilDate::fromYmd(2026, 12, 14),
            DayRollover::SUNSET,
        );

        $this->expectException(ValidationException::class);
        AlFalaq::default()->hijriDate(
            new \DateTimeImmutable('2026-12-14 12:00:00', new \DateTimeZone('UTC')),
            'tabular',
            null,
            null,
            $context,
        );
    }

    public function testFajrRolloverIsNotAFacadeOperation(): void
    {
        $context = LocalDateContext::fromZone(
            'Asia/Kuala_Lumpur',
            CivilDate::fromYmd(2026, 12, 14),
            DayRollover::FAJR,
        );

        $this->expectException(ValidationException::class);
        AlFalaq::default()->prayerTimes(
            Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2026, 12, 14),
            CalculationMethod::JAKIM->defaultParameters(),
            $context,
        );
    }

    public function testUnknownCalendarKeyThrows(): void
    {
        $this->expectException(ValidationException::class);
        AlFalaq::default()->hijriDate(
            new \DateTimeImmutable('2026-12-14 12:00:00', new \DateTimeZone('UTC')),
            'not-a-calendar',
        );
    }

    public function testConvertHijriUsesCalendarToGregorian(): void
    {
        $date = new \AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate(1448, 1, 1);
        $calendar = \AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry::default()->get('tabular');

        self::assertTrue($date->equals($calendar->fromGregorian(AlFalaq::default()->convertHijri($date, $calendar))));
    }

    public function testConvertWithMetadataReturnsUnchangedEnvelopeShape(): void
    {
        $outcome = AlFalaq::default()->hijriDateWithMetadata(
            new \DateTimeImmutable('2026-12-14 12:00:00', new \DateTimeZone('UTC')),
            'tabular',
        );

        self::assertSame(['result', 'metadata'], array_keys($outcome->toArray()));
        self::assertSame('1.1', $outcome->toArray()['metadata']['schema_version']);
    }
}
