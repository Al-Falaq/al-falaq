<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Exceptions;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\AlFalaqException;

/**
 * Hijri month-start table data is malformed (for example a normalized
 * impossible day such as `2023-02-30`, non-ascending starts, a month that is
 * not 29/30 days, a digest mismatch or a non-day-1 anchor).
 *
 * Both the shipped generated tables and caller-supplied `MonthStartTable`
 * packages are validated by `MonthStartTableCalendar` at construction. A
 * shipped-data defect is fixed by regenerating with `tools/gen_hijri.py`; a
 * custom package must be corrected by its author. It extends
 * `AlFalaqException`, not `ValidationException`, because the rejected value is
 * data, not a caller argument: for shipped data the remedy is regeneration.
 */
final class HijriDataException extends AlFalaqException
{
    /**
     * Build a malformed month-start error.
     *
     * @param string $iso Rejected stored day.
     * @return self Ready to throw.
     */
    public static function forMonthStart(string $iso): self
    {
        return new self(sprintf(
            'Malformed generated month start %s: expected a real YYYY-MM-DD day.',
            $iso,
        ));
    }

    /**
     * A table must carry at least one month plus a sentinel.
     *
     * @param string $calendar Calendar key.
     * @return self Ready to throw.
     */
    public static function forEmptyTable(string $calendar): self
    {
        return new self(sprintf(
            'Calendar %s must provide at least one month plus a sentinel start.',
            $calendar,
        ));
    }

    /**
     * Starts must strictly ascend; duplicates are rejected.
     *
     * @param string $calendar Calendar key.
     * @param string $previous Earlier stored day.
     * @param string $next Day that did not advance.
     * @return self Ready to throw.
     */
    public static function forNonAscendingStarts(string $calendar, string $previous, string $next): self
    {
        return new self(sprintf(
            'Calendar %s month starts must strictly ascend without duplicates: %s then %s.',
            $calendar,
            $previous,
            $next,
        ));
    }

    /**
     * One table month is not 29 or 30 days.
     *
     * @param string $calendar Calendar key.
     * @param int $days Observed month length.
     * @return self Ready to throw.
     */
    public static function forInvalidMonthLength(string $calendar, int $days): self
    {
        return new self(sprintf(
            'Calendar %s has a month of %d days; table months must be 29 or 30 days.',
            $calendar,
            $days,
        ));
    }

    /**
     * The canonical table digest disagrees with the manifest.
     *
     * @param string $calendar Calendar key.
     * @param string $expected Manifest digest.
     * @param string $actual Digest of the supplied starts.
     * @return self Ready to throw.
     */
    public static function forDigestMismatch(string $calendar, string $expected, string $actual): self
    {
        return new self(sprintf(
            'Calendar %s table digest %s does not match the manifest digest %s.',
            $calendar,
            $actual,
            $expected,
        ));
    }

    /**
     * The Hijri anchor is not the first day of a month.
     *
     * @param string $calendar Calendar key.
     * @param string $iso Rejected anchor date.
     * @return self Ready to throw.
     */
    public static function forInvalidHijriStart(string $calendar, string $iso): self
    {
        return new self(sprintf(
            'Calendar %s Hijri anchor %s must be the first day of a month.',
            $calendar,
            $iso,
        ));
    }

    /**
     * A table must be anchored at month 1, not part-way through a Hijri year.
     *
     * @param string $calendar Calendar key.
     * @param string $iso Rejected anchor date.
     * @return self Ready to throw.
     */
    public static function forInvalidHijriStartMonth(string $calendar, string $iso): self
    {
        return new self(sprintf(
            'Calendar %s Hijri anchor %s must start at month 1.',
            $calendar,
            $iso,
        ));
    }

    /**
     * A table must cover whole Hijri years plus one sentinel.
     *
     * @param string $calendar Calendar key.
     * @param int $months Number of covered months (without the sentinel).
     * @return self Ready to throw.
     */
    public static function forPartialHijriYear(string $calendar, int $months): self
    {
        return new self(sprintf(
            'Calendar %s must cover whole Hijri years: got %d months.',
            $calendar,
            $months,
        ));
    }
}
