<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Generic table adapter: validation at construction, then pure conversion.
 */
final class MonthStartTableCalendarTest extends TestCase
{
    /** @var non-empty-list<string> Twelve whole Hijri months plus a sentinel. */
    private const STARTS = [
        '2023-07-19', '2023-08-18', '2023-09-16', '2023-10-16', '2023-11-14', '2023-12-14',
        '2024-01-12', '2024-02-11', '2024-03-11', '2024-04-10', '2024-05-09', '2024-06-08',
        '2024-07-07',
    ];

    /**
     * Every supported month converts both ways.
     *
     * @return void
     */
    public function testConvertsBothWaysWithinTheSpan(): void
    {
        $calendar = self::calendar();

        self::assertSame('1445-01-01', $calendar->fromGregorian(CivilDate::fromYmd(2023, 7, 19))->isoformat());
        self::assertSame('1445-02-01', $calendar->fromGregorian(CivilDate::fromYmd(2023, 8, 18))->isoformat());
        self::assertSame('1445-03-01', $calendar->fromGregorian(CivilDate::fromYmd(2023, 9, 16))->isoformat());
        self::assertSame('2023-09-30', $calendar->toGregorian(new HijriDate(1445, 3, 15))->isoformat());
    }

    /**
     * Month lengths come from the validated starts.
     *
     * @return void
     */
    public function testMonthLengths(): void
    {
        $calendar = self::calendar();

        self::assertSame(30, $calendar->monthLength(1445, 1));
        self::assertSame(29, $calendar->monthLength(1445, 2));
        self::assertSame(30, $calendar->monthLength(1445, 3));
    }

    /**
     * The floor and the sentinel are out of range.
     *
     * @return void
     */
    public function testOutOfRangeDatesRaise(): void
    {
        $calendar = self::calendar();

        foreach ([CivilDate::fromYmd(2023, 7, 18), CivilDate::fromYmd(2024, 7, 7)] as $date) {
            try {
                $calendar->fromGregorian($date);
                self::fail('expected HijriOutOfRangeException');
            } catch (HijriOutOfRangeException $exception) {
                self::assertStringContainsString('hijri.dataset.umm_al_qura.none.v1', $exception->getMessage());
            }
        }
    }

    /**
     * The reverse direction enforces both the span and the month length.
     *
     * @return void
     */
    public function testReverseDirectionEnforcesSpanAndMonthLength(): void
    {
        $calendar = self::calendar();

        foreach ([new HijriDate(1444, 12, 1), new HijriDate(1446, 1, 1)] as $date) {
            try {
                $calendar->toGregorian($date);
                self::fail('expected HijriOutOfRangeException');
            } catch (HijriOutOfRangeException $exception) {
                self::assertStringContainsString('hijri.dataset.umm_al_qura.none.v1', $exception->getMessage());
            }
        }

        $this->expectException(ValidationException::class);
        $calendar->toGregorian(new HijriDate(1445, 2, 30));
    }

    /**
     * The manifest identity and authority survive the adapter boundary.
     *
     * @return void
     */
    public function testManifestAndAuthorityAreReachable(): void
    {
        $calendar = self::calendar();

        self::assertSame('hijri.dataset.umm_al_qura.none.v1', $calendar->manifest()->datasetId);
        self::assertSame(1, $calendar->manifest()->revision);
        self::assertNull($calendar->authority());

        $bn = CalendarRegistry::default()->get('hijri.dataset.mabims.bn.v1');

        self::assertInstanceOf(MonthStartTableCalendar::class, $bn);
        self::assertSame('BN', $bn->authority());
    }

    /**
     * Out-of-range errors name the dataset, not the generic family key.
     *
     * @return void
     */
    public function testRangeErrorNamesTheDataset(): void
    {
        $calendar = CalendarRegistry::default()->get('hijri.dataset.mabims.bn.v1');

        try {
            $calendar->fromGregorian(CivilDate::fromYmd(1970, 1, 1));
            self::fail('expected HijriOutOfRangeException');
        } catch (HijriOutOfRangeException $exception) {
            self::assertStringContainsString('hijri.dataset.mabims.bn.v1', $exception->getMessage());
        }
    }

    /**
     * An invalid month index is caller input, not malformed data.
     *
     * @return void
     */
    public function testMonthIndexIsValidated(): void
    {
        $this->expectException(ValidationException::class);
        self::calendar()->monthLength(1445, 13);
    }

    /**
     * The described identity is the manifest provenance verbatim.
     *
     * @return void
     */
    public function testProvenanceComesFromTheManifest(): void
    {
        $calendar = self::calendar();

        self::assertSame('uqu', $calendar->name());
        self::assertSame('uqu', $calendar->calendarProvenance()->key);
        self::assertSame('1445-01..1445-03 AH', $calendar->calendarProvenance()->range);
    }

    /**
     * Duplicate starts are rejected.
     *
     * @return void
     */
    public function testNonAscendingStartsAreRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table([
            '2023-07-19', '2023-08-18', '2023-08-18', '2023-10-16', '2023-11-14', '2023-12-14',
            '2024-01-12', '2024-02-11', '2024-03-11', '2024-04-10', '2024-05-09', '2024-06-08',
            '2024-07-07',
        ]));
    }

    /**
     * A 28-day month is rejected.
     *
     * @return void
     */
    public function testInvalidMonthLengthIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table([
            '2023-07-19', '2023-08-18', '2023-09-15', '2023-10-16', '2023-11-14', '2023-12-14',
            '2024-01-12', '2024-02-11', '2024-03-11', '2024-04-10', '2024-05-09', '2024-06-08',
            '2024-07-07',
        ]));
    }

    /**
     * A digest that does not cover the starts is rejected.
     *
     * @return void
     */
    public function testDigestMismatchIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(self::STARTS, digest: str_repeat('b', 64)));
    }

    /**
     * A table without a sentinel is rejected.
     *
     * @return void
     */
    public function testSingleStartIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(['2023-07-19']));
    }

    /**
     * The Hijri anchor must be a month's first day.
     *
     * @return void
     */
    public function testInvalidAnchorIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(self::STARTS, anchor: new HijriDate(1445, 1, 2)));
    }

    /**
     * A table must be anchored at month 1, not part-way through a Hijri year.
     *
     * @return void
     */
    public function testMidYearAnchorIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(self::STARTS, anchor: new HijriDate(1445, 6, 1)));
    }

    /**
     * A table must cover whole Hijri years plus one sentinel.
     *
     * @return void
     */
    public function testPartialYearIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table([
            self::STARTS[0], self::STARTS[1], self::STARTS[2], self::STARTS[3],
        ]));
    }

    /**
     * Build a calendar around the default fixture table.
     *
     * @return MonthStartTableCalendar Valid adapter.
     */
    private static function calendar(): MonthStartTableCalendar
    {
        return new MonthStartTableCalendar(self::table(self::STARTS));
    }

    /**
     * Build one fixture table.
     *
     * @param non-empty-list<string> $starts Stored ISO starts.
     * @param HijriDate|null $anchor Hijri anchor, default 1445-01-01.
     * @param string|null $digest Manifest digest, default the canonical digest.
     * @return MonthStartTable Fixture table.
     */
    private static function table(
        array $starts,
        ?HijriDate $anchor = null,
        ?string $digest = null,
    ): MonthStartTable {
        return new FakeMonthStartTable(
            'uqu',
            new CalendarManifest(
                'hijri.dataset.umm_al_qura.none.v1',
                new CalendarProvenance(
                    'uqu',
                    CalendarFamily::UMM_AL_QURA,
                    CalendarCoverage::GENERATED_TABLE,
                    range: '1445-01..1445-03 AH',
                    digest: $digest ?? hash('sha256', implode("\n", $starts)),
                    source: 'test',
                    license: 'MIT',
                ),
            ),
            $anchor ?? new HijriDate(1445, 1, 1),
            array_map(
                static fn(string $iso): CivilDate => CivilDate::fromDateTime(
                    new DateTimeImmutable($iso, new DateTimeZone('UTC')),
                ),
                $starts,
            ),
        );
    }
}

/**
 * Test-only month-start table.
 */
final class FakeMonthStartTable implements MonthStartTable
{
    /**
     * @param non-empty-list<CivilDate> $starts Month starts plus sentinel.
     */
    public function __construct(
        private readonly string $key,
        private readonly CalendarManifest $manifest,
        private readonly HijriDate $hijriStart,
        private readonly array $starts,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function manifest(): CalendarManifest
    {
        return $this->manifest;
    }

    public function hijriStart(): HijriDate
    {
        return $this->hijriStart;
    }

    public function starts(): array
    {
        return $this->starts;
    }
}
