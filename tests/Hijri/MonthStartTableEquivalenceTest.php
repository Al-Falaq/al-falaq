<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The adapters reproduce the shipped calendars' provenance and conversions at
 * every stored month start and mid-month day. Exception labels differ by
 * design: the adapter reports its dataset id and provenance range, while the
 * legacy calendar uses its display label.
 */
final class MonthStartTableEquivalenceTest extends TestCase
{
    /**
     * Umm al-Qura: same provenance, conversions and month lengths at every month start.
     *
     * @return void
     */
    public function testUmmAlQuraAdapterMatchesTheShippedCalendar(): void
    {
        $legacy = new UmmAlQuraCalendar();
        $adapter = new MonthStartTableCalendar(new UmmAlQuraMonthStartTable());

        self::assertSame($legacy->calendarProvenance()->toArray(), $adapter->calendarProvenance()->toArray());

        foreach (array_slice(UmmAlQuraMonthStarts::STARTS, 0, -1) as $iso) {
            self::assertSameDateMatches($legacy, $adapter, $iso);
        }
    }

    /**
     * MABIMS: same provenance, conversions and month lengths for every country.
     *
     * @return void
     */
    public function testMabimsAdapterMatchesTheShippedCalendar(): void
    {
        foreach (MabimsCountry::cases() as $country) {
            $legacy = new MabimsCalendar($country);
            $adapter = new MonthStartTableCalendar(new MabimsMonthStartTable($country));

            self::assertSame($legacy->calendarProvenance()->toArray(), $adapter->calendarProvenance()->toArray());

            foreach (array_slice(MabimsMonthStarts::forCountry($country), 0, -1) as $iso) {
                self::assertSameDateMatches($legacy, $adapter, $iso, $country->value);
            }
        }
    }

    /**
     * Assert both calendars agree at one stored month start.
     *
     * @param \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $legacy Shipped calendar.
     * @param \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $adapter Manifest adapter.
     * @param string $iso Stored Gregorian day.
     * @param string $label Failure label.
     * @return void
     */
    private static function assertSameDateMatches(
        \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $legacy,
        \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $adapter,
        string $iso,
        string $label = 'uqu',
    ): void {
        $date = CivilDate::fromDateTime(new DateTimeImmutable($iso, new DateTimeZone('UTC')));
        $hijri = $legacy->fromGregorian($date);

        self::assertTrue($adapter->fromGregorian($date)->equals($hijri), $label . ' ' . $iso);
        self::assertTrue($adapter->toGregorian($hijri)->equals($date), $label . ' ' . $iso);
        $length = $legacy->monthLength($hijri->year, $hijri->month);

        self::assertSame($length, $adapter->monthLength($hijri->year, $hijri->month), $label . ' ' . $iso);

        foreach ([15, $length] as $day) {
            $midMonth = new HijriDate($hijri->year, $hijri->month, $day);

            self::assertTrue(
                $adapter->toGregorian($midMonth)->equals($legacy->toGregorian($midMonth)),
                $label . ' day ' . $day . ' of ' . $iso,
            );
            self::assertTrue(
                $adapter->shift($midMonth, -1)->equals($legacy->shift($midMonth, -1)),
                $label . ' shift of ' . $iso,
            );
        }
    }
}
