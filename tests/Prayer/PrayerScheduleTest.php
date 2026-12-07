<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Astro\Contracts\SolarDayEngine;
use AlFalaq\AlFalaq\Astro\Services\MeanSolarCalculator;
use AlFalaq\AlFalaq\Astro\ValueObjects\SolarTime;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\ValueObjects\DisplaySchedule;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\Prayer\Strategies\MiddleOfNightCorrection;
use AlFalaq\AlFalaq\Prayer\Strategies\NearestLatitudeHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\SeasonAdjustedTwilight;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\TestCase;

/**
 * UTC schedule value object plus its display-zone view.
 */
final class PrayerScheduleTest extends TestCase
{
    /**
     * One real KL/MWL schedule (UTC).
     *
     * @return PrayerSchedule Schedule for 2025-01-15.
     */
    private static function klSchedule(): PrayerSchedule
    {
        return PrayerTimesCalculator::default()->calculate(
            Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2025, 1, 15),
            CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters(),
        );
    }

    public function testNonUtcInputIsRejected(): void
    {
        $utc = self::klSchedule();
        $ny = new \DateTimeZone('America/New_York');
        $shifted = $utc->fajr->setTimezone($ny);

        $this->expectException(ValidationException::class);

        new PrayerSchedule(
            $utc->imsak,
            $shifted,
            $utc->sunrise,
            $utc->syuruk,
            $utc->ishraq,
            $utc->dhuha,
            $utc->dhuhr,
            $utc->asr,
            $utc->maghrib,
            $utc->isha,
        );
    }

    public function testNonUtcImsakIsRejected(): void
    {
        // Every slot is zone-checked, including the first (mutation gate).
        $utc = self::klSchedule();
        $ny = new \DateTimeZone('America/New_York');
        $shifted = $utc->imsak->setTimezone($ny);

        $this->expectException(ValidationException::class);

        new PrayerSchedule(
            $shifted,
            $utc->fajr,
            $utc->sunrise,
            $utc->syuruk,
            $utc->ishraq,
            $utc->dhuha,
            $utc->dhuhr,
            $utc->asr,
            $utc->maghrib,
            $utc->isha,
        );
    }

    public function testZeroOffsetInputIsAccepted(): void
    {
        $utc = self::klSchedule();
        $plusZero = new \DateTimeZone('+00:00');

        $schedule = new PrayerSchedule(
            $utc->imsak->setTimezone($plusZero),
            $utc->fajr->setTimezone($plusZero),
            $utc->sunrise->setTimezone($plusZero),
            $utc->syuruk->setTimezone($plusZero),
            $utc->ishraq->setTimezone($plusZero),
            $utc->dhuha->setTimezone($plusZero),
            $utc->dhuhr->setTimezone($plusZero),
            $utc->asr->setTimezone($plusZero),
            $utc->maghrib->setTimezone($plusZero),
            $utc->isha->setTimezone($plusZero),
        );

        foreach ($schedule->all() as $key => $instant) {
            self::assertSame(0, $instant->getOffset(), $key);
        }
    }

    public function testToArrayReturnsIsoStringsInScheduleOrder(): void
    {
        $row = self::klSchedule()->toArray();

        self::assertSame(
            ['imsak', 'fajr', 'sunrise', 'syuruk', 'ishraq', 'dhuha', 'dhuhr', 'asr', 'maghrib', 'isha'],
            array_keys($row),
        );
        self::assertSame('2025-01-14T22:10:00+00:00', $row['fajr']);
        self::assertSame('2025-01-15T11:21:00+00:00', $row['maghrib']);
    }

    public function testForZoneReturnsDisplayView(): void
    {
        $view = self::klSchedule()->forZone(new \DateTimeZone('Asia/Kuala_Lumpur'));

        self::assertInstanceOf(DisplaySchedule::class, $view);
        self::assertSame('Asia/Kuala_Lumpur', $view->zone->getName());
    }

    public function testForZoneDoesNotRecomputeAstronomy(): void
    {
        $engine = new class (new MeanSolarCalculator()) implements SolarDayEngine {
            public int $calls = 0;

            public function __construct(private readonly SolarDayEngine $inner) {}

            public function solarTime(Coordinates $coordinates, CivilDate $date, mixed $elevationM): SolarTime
            {
                ++$this->calls;

                return $this->inner->solarTime($coordinates, $date, $elevationM);
            }

            public function hourAngleFloat(
                Coordinates $coordinates,
                CivilDate $date,
                mixed $elevationM,
                float $angleDeg,
                bool $afterTransit,
            ): ?float {
                ++$this->calls;

                return $this->inner->hourAngleFloat($coordinates, $date, $elevationM, $angleDeg, $afterTransit);
            }

            public function hourAngle(
                Coordinates $coordinates,
                CivilDate $date,
                mixed $elevationM,
                float $angleDeg,
                bool $afterTransit,
            ): ?\DateTimeImmutable {
                ++$this->calls;

                return $this->inner->hourAngle($coordinates, $date, $elevationM, $angleDeg, $afterTransit);
            }

            public function afternoon(
                Coordinates $coordinates,
                CivilDate $date,
                mixed $elevationM,
                mixed $shadowLength,
            ): ?\DateTimeImmutable {
                ++$this->calls;

                return $this->inner->afternoon($coordinates, $date, $elevationM, $shadowLength);
            }

            public function isSolarDefined(Coordinates $coordinates, CivilDate $date, mixed $elevationM): bool
            {
                ++$this->calls;

                return $this->inner->isSolarDefined($coordinates, $date, $elevationM);
            }
        };

        $calculator = new PrayerTimesCalculator(
            $engine,
            new MiddleOfNightCorrection(),
            new NearestLatitudeHandler(),
            new SeasonAdjustedTwilight(),
        );
        $schedule = $calculator->calculate(
            Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2025, 1, 15),
            CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters(),
        );
        $callsBeforeDisplay = $engine->calls;

        $view = $schedule->forZone(new \DateTimeZone('Asia/Kuala_Lumpur'));

        self::assertGreaterThan(
            0,
            $callsBeforeDisplay,
            'calculate() must exercise the engine; otherwise the guard is vacuous.',
        );
        self::assertSame($callsBeforeDisplay, $engine->calls);
        self::assertSame(
            $schedule->timeFor(Prayer::MAGHRIB)->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'))->format('c'),
            $view->timeFor(Prayer::MAGHRIB)->format('c'),
        );
    }

    public function testDisplayTimeForConvertsOneInstant(): void
    {
        $schedule = self::klSchedule();
        $view = $schedule->forZone(new \DateTimeZone('Asia/Kuala_Lumpur'));

        $expected = $schedule->timeFor(Prayer::DHUHR)->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'));

        self::assertSame(
            $expected->format('Y-m-d\TH:i:sP'),
            $view->timeFor(Prayer::DHUHR)->format('Y-m-d\TH:i:sP'),
        );
        self::assertSame('2025-01-15T13:24:00+08:00', $view->timeFor(Prayer::DHUHR)->format('Y-m-d\TH:i:sP'));
    }

    public function testDisplayAllConvertsEveryInstant(): void
    {
        $schedule = self::klSchedule();
        $all = $schedule->forZone(new \DateTimeZone('Asia/Kuala_Lumpur'))->all();

        self::assertCount(10, $all);

        foreach ($schedule->all() as $key => $instant) {
            self::assertSame(
                $instant->setTimezone(new \DateTimeZone('Asia/Kuala_Lumpur'))->getTimestamp(),
                $all[$key]->getTimestamp(),
                $key,
            );
            self::assertSame('Asia/Kuala_Lumpur', $all[$key]->getTimezone()->getName(), $key);
        }
    }

    public function testDisplayToArrayFormatsInZone(): void
    {
        $row = self::klSchedule()->forZone(new \DateTimeZone('Asia/Kuala_Lumpur'))->toArray();

        self::assertSame(
            ['imsak', 'fajr', 'sunrise', 'syuruk', 'ishraq', 'dhuha', 'dhuhr', 'asr', 'maghrib', 'isha'],
            array_keys($row),
        );
        self::assertSame('2025-01-15T06:10:00+08:00', $row['fajr']);
    }

    public function testNightLengthReturnsMaghribToIshaInterval(): void
    {
        $schedule = self::klSchedule();
        $interval = $schedule->nightLength();

        self::assertInstanceOf(\DateInterval::class, $interval);
        self::assertSame(0, $interval->invert); // maghrib before isha -> positive

        // Interval must equal maghrib->isha span.
        $expectedSeconds = $schedule->timeFor(Prayer::ISHA)->getTimestamp()
            - $schedule->timeFor(Prayer::MAGHRIB)->getTimestamp();
        self::assertSame($expectedSeconds, $interval->h * 3600 + $interval->i * 60 + $interval->s);
    }
}
