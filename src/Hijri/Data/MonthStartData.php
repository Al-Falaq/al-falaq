<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Shared parsing and range-checked indexing for month-start tables.
 *
 * @internal
 */
final class MonthStartData
{
    /**
     * Parse generated ISO month starts into validated civil dates.
     *
     * @param non-empty-list<string> $starts Stored YYYY-MM-DD days.
     * @return non-empty-list<CivilDate> Parsed days in input order.
     */
    public static function civilDates(array $starts): array
    {
        return array_map(static fn(string $iso): CivilDate => self::parseIso($iso), $starts);
    }

    /**
     * Parse one stored table day, rejecting dates PHP would normalize.
     *
     * @param string $iso Stored day, YYYY-MM-DD.
     * @return CivilDate Parsed Gregorian day.
     */
    public static function parseIso(string $iso): CivilDate
    {
        $dateTime = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new \DateTimeZone('UTC'));

        if ($dateTime === false || $dateTime->format('Y-m-d') !== $iso) {
            throw HijriDataException::forMonthStart($iso);
        }

        return CivilDate::fromDateTime($dateTime);
    }

    /**
     * Flat month index for one Hijri year-month, range-checked.
     *
     * @param int $firstYear Hijri year of the first month start.
     * @param int $firstMonth Hijri month of the first month start.
     * @param int $monthCount Number of covered months, excluding the sentinel.
     * @param int $year Requested Hijri year.
     * @param int $month Requested Hijri month 1-12.
     * @param string $name Calendar label for the error message.
     * @param string $range Covered span for the error message.
     * @return int Zero-based index into the month starts.
     */
    public static function indexFor(
        int $firstYear,
        int $firstMonth,
        int $monthCount,
        int $year,
        int $month,
        string $name,
        string $range,
    ): int {
        $index = ($year - $firstYear) * 12 + ($month - $firstMonth);

        if ($index < 0 || $index >= $monthCount) {
            throw HijriOutOfRangeException::forDate(
                $name,
                sprintf('%04d-%02d', $year, $month),
                $range,
            );
        }

        return $index;
    }
}
