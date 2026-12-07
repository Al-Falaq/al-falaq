<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\OffsetStore;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Converter behavior is identical for the shipped calendars and their adapters.
 */
final class CalendarManifestConverterTest extends TestCase
{
    /**
     * Sunset frame, offset precedence and metadata match the shipped calendar.
     *
     * @return void
     */
    public function testConverterMetadataMatchesForLegacyAndAdapterCalendars(): void
    {
        $instant = new DateTimeImmutable('2025-03-01 15:00:00', new DateTimeZone('UTC'));
        $coordinates = Coordinates::fromDegrees(21.4225, 39.8262);
        $parameters = CalculationMethod::UMM_AL_QURA->defaultParameters();
        $converter = GregorianToHijriConverter::default();
        $offsets = new class implements OffsetStore {
            public function offsetDaysFor(HijriDate $date, HijriCalendar $calendar): int
            {
                return 1;
            }
        };

        $pairs = [[new UmmAlQuraCalendar(), new MonthStartTableCalendar(new UmmAlQuraMonthStartTable())]];

        foreach (MabimsCountry::cases() as $country) {
            $pairs[] = [new MabimsCalendar($country), new MonthStartTableCalendar(new MabimsMonthStartTable($country))];
        }

        foreach ($pairs as [$legacy, $adapter]) {
            foreach ([false, true] as $changeAtSunset) {
                $expected = $converter->convertWithMetadata(
                    $instant,
                    $legacy,
                    $coordinates,
                    $parameters,
                    $changeAtSunset,
                    $offsets,
                )->toArray();
                $actual = $converter->convertWithMetadata(
                    $instant,
                    $adapter,
                    $coordinates,
                    $parameters,
                    $changeAtSunset,
                    $offsets,
                )->toArray();

                self::assertSame($expected, $actual);
            }
        }
    }

    /**
     * A caller offset applies after conversion, not before.
     *
     * @return void
     */
    public function testCallerOffsetAppliesAfterTheAdapterConversion(): void
    {
        $converter = GregorianToHijriConverter::default();
        $calendar = new MonthStartTableCalendar(new UmmAlQuraMonthStartTable());
        $instant = new DateTimeImmutable('2024-06-07 12:00:00', new DateTimeZone('UTC'));
        $offset = new class implements OffsetStore {
            public function offsetDaysFor(HijriDate $date, HijriCalendar $calendar): int
            {
                return 1;
            }
        };

        self::assertSame('1445-12-01', $converter->convert($instant, $calendar)->isoformat());
        self::assertSame('1445-12-02', $converter->convert($instant, $calendar, offsets: $offset)->isoformat());
    }

    /**
     * Rule-generated UQ and arithmetic tabular disagree by one day on a pinned
     * date. That is a documented policy fact about two different rules, not a
     * tolerance failure.
     *
     * @return void
     */
    public function testUmmAlQuraAndTabularDisagreeByOneDayAsADocumentedPolicyFact(): void
    {
        $date = CivilDate::fromYmd(2024, 6, 7);

        self::assertSame('1445-11-30', (new TabularCalendar())->fromGregorian($date)->isoformat());
        self::assertSame('1445-12-01', (new UmmAlQuraCalendar())->fromGregorian($date)->isoformat());
    }
}
