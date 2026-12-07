<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Enums\LocalTimeDisambiguation;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalWallTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocalWallTimeTest extends TestCase
{
    public function testRejectsInvalidHour(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid wall hour 24');

        LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), 24, 0, 'UTC');
    }

    public function testRejectsInvalidMinute(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid wall minute 60');

        LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), 12, 60, 'UTC');
    }

    public function testRejectsNegativeHour(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid wall hour -1');

        LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), -1, 0, 'UTC');
    }

    public function testRejectsNegativeMinute(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid wall minute -1');

        LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), 12, -1, 'UTC');
    }

    /**
     * @return list<array{string}>
     */
    public static function nonIanaZoneProvider(): array
    {
        return [['Not/A_Zone'], ['EST'], ['CET'], ['+05:00'], ['localtime'], ['posixrules']];
    }

    #[DataProvider('nonIanaZoneProvider')]
    public function testRejectsNonIanaZone(string $zone): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid IANA time zone');

        LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), 12, 0, $zone);
    }

    public function testAcceptsResolvedZone(): void
    {
        $zone = new \DateTimeZone('UTC');
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), 12, 0, $zone);

        self::assertSame($zone, $wall->zone);
        self::assertSame('2026-06-01T12:00:00+00:00', $wall->resolveUtc()->format('c'));
    }

    /**
     * @return list<array{string}>
     */
    public static function nonIanaZoneInstanceProvider(): array
    {
        return [['EST'], ['+05:00'], ['localtime'], ['posixrules']];
    }

    #[DataProvider('nonIanaZoneInstanceProvider')]
    public function testRejectsNonIanaZoneInstance(string $zone): void
    {
        // PHP 8.2 throws \Exception here; 8.3+ throws the narrower
        // DateInvalidTimeZoneException, which extends \Exception.
        try {
            $resolved = new \DateTimeZone($zone);
        } catch (\Exception) {
            self::markTestSkipped(sprintf('DateTimeZone "%s" is not constructible on this PHP build.', $zone));
        }

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid IANA time zone');

        LocalWallTime::fromTime(CivilDate::fromYmd(2026, 6, 1), 12, 0, $resolved);
    }

    /**
     * @return array<string, array{string, int, int, int, int, int, string}>
     */
    public static function ordinaryTimeProvider(): array
    {
        return [
            'new york summer' => ['America/New_York', 2026, 7, 1, 12, 0, '2026-07-01T16:00:00+00:00'],
            'kathmandu quarter hour' => ['Asia/Kathmandu', 2026, 6, 1, 10, 0, '2026-06-01T04:15:00+00:00'],
            'utc plus fourteen crosses date line' => ['Pacific/Kiritimati', 2026, 6, 1, 10, 0, '2026-05-31T20:00:00+00:00'],
            'utc minus twelve' => ['Etc/GMT+12', 2026, 6, 1, 10, 0, '2026-06-01T22:00:00+00:00'],
            'gmt iana link' => ['GMT', 2026, 6, 1, 10, 0, '2026-06-01T10:00:00+00:00'],
            'historical quarter-hour change' => ['Asia/Kathmandu', 1986, 1, 1, 10, 0, '1986-01-01T04:15:00+00:00'],
            'first representable year' => ['UTC', 1900, 1, 1, 0, 0, '1900-01-01T00:00:00+00:00'],
            'last representable year' => ['UTC', 2100, 12, 31, 23, 59, '2100-12-31T23:59:00+00:00'],
        ];
    }

    #[DataProvider('ordinaryTimeProvider')]
    public function testOrdinaryTimesResolveWithoutDisambiguation(
        string $zone,
        int $year,
        int $month,
        int $day,
        int $hour,
        int $minute,
        string $expected,
    ): void {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd($year, $month, $day), $hour, $minute, $zone);

        self::assertSame($expected, $wall->resolveUtc()->format('c'));
        self::assertSame($expected, $wall->resolveUtc(LocalTimeDisambiguation::EARLIER)->format('c'));
        self::assertSame($expected, $wall->resolveUtc(LocalTimeDisambiguation::LATER)->format('c'));
        self::assertSame(
            sprintf('%04d-%02d-%02d %02d:%02d', $year, $month, $day, $hour, $minute),
            $wall->resolveUtc()->setTimezone(new \DateTimeZone($zone))->format('Y-m-d H:i'),
        );
    }

    /**
     * A sub-minute offset change must not be mistaken for a fold.
     *
     * The absolute historical offset depends on the host tzdb's optional
     * pre-1970 (packrat) data, so assert the property — exactly one resolution
     * under every policy — and the round trip, not a release-specific instant.
     */
    public function testSubMinuteOffsetChangeIsNotAFold(): void
    {
        foreach ([
            ['Africa/Blantyre', 1914, 6, 29, 0, 0],
            ['Africa/Kigali', 1935, 5, 31, 0, 0],
            ['Africa/Ndjamena', 1911, 12, 31, 12, 0],
        ] as [$zone, $year, $month, $day, $hour, $minute]) {
            $wall = LocalWallTime::fromTime(CivilDate::fromYmd($year, $month, $day), $hour, $minute, $zone);
            $resolved = $wall->resolveUtc();

            self::assertSame($resolved->getTimestamp(), $wall->resolveUtc(LocalTimeDisambiguation::EARLIER)->getTimestamp());
            self::assertSame($resolved->getTimestamp(), $wall->resolveUtc(LocalTimeDisambiguation::LATER)->getTimestamp());
            self::assertSame(
                sprintf('%04d-%02d-%02d %02d:%02d', $year, $month, $day, $hour, $minute),
                $resolved->setTimezone(new \DateTimeZone($zone))->format('Y-m-d H:i'),
            );
        }
    }

    public function testSpringGapIsRejectedByDefault(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 3, 8), 2, 30, 'America/New_York');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("gap in the zone's offset");

        $wall->resolveUtc();
    }

    public function testSpringGapEarlierUsesPostTransitionOffset(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 3, 8), 2, 30, 'America/New_York');

        self::assertSame('2026-03-08T06:30:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::EARLIER)->format('c'));
    }

    public function testSpringGapLaterUsesPreTransitionOffset(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 3, 8), 2, 30, 'America/New_York');

        self::assertSame('2026-03-08T07:30:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::LATER)->format('c'));
    }

    public function testFallFoldIsRejectedByDefault(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 11, 1), 1, 30, 'America/New_York');

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('fall-back fold');

        $wall->resolveUtc();
    }

    public function testFallFoldEarlierIsFirstOccurrence(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 11, 1), 1, 30, 'America/New_York');
        $instant = $wall->resolveUtc(LocalTimeDisambiguation::EARLIER);

        self::assertSame('2026-11-01T05:30:00+00:00', $instant->format('c'));
        self::assertSame(-14400, $instant->setTimezone(new \DateTimeZone('America/New_York'))->getOffset());
        self::assertSame('2026-11-01 01:30', $instant->setTimezone(new \DateTimeZone('America/New_York'))->format('Y-m-d H:i'));
    }

    public function testFallFoldLaterIsSecondOccurrence(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 11, 1), 1, 30, 'America/New_York');
        $instant = $wall->resolveUtc(LocalTimeDisambiguation::LATER);

        self::assertSame('2026-11-01T06:30:00+00:00', $instant->format('c'));
        self::assertSame(-18000, $instant->setTimezone(new \DateTimeZone('America/New_York'))->getOffset());
    }

    public function testLordHoweHalfHourGap(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2026, 10, 4), 2, 15, 'Australia/Lord_Howe');

        self::assertSame('2026-10-03T15:15:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::EARLIER)->format('c'));
        self::assertSame('2026-10-03T15:45:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::LATER)->format('c'));
    }

    public function testHistoricalOffsetChangeGap(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(1942, 2, 9), 2, 30, 'America/New_York');

        self::assertSame('1942-02-09T06:30:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::EARLIER)->format('c'));
        self::assertSame('1942-02-09T07:30:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::LATER)->format('c'));
    }

    public function testSkippedDatelineDayIsAGap(): void
    {
        $wall = LocalWallTime::fromTime(CivilDate::fromYmd(2011, 12, 30), 12, 0, 'Pacific/Apia');

        self::assertSame('2011-12-29T22:00:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::EARLIER)->format('c'));
        self::assertSame('2011-12-30T22:00:00+00:00', $wall->resolveUtc(LocalTimeDisambiguation::LATER)->format('c'));
    }
}
