<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Strategies;

use AlFalaq\AlFalaq\Hijri\Contracts\DescribesCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\MonthStartData;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use AlFalaq\AlFalaq\Hijri\Traits\ShiftsHijriDays;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Generic Hijri calendar backed by one inert month-start table.
 *
 * The constructor validates the whole table once: whole Hijri years plus a
 * sentinel, strictly ascending starts, 29/30-day months, a digest matching the
 * manifest, and a month-1 day-1 Hijri anchor. Conversion then performs no I/O
 * and reuses only the validated list.
 */
final class MonthStartTableCalendar implements HijriCalendar, DescribesCalendar
{
    use ShiftsHijriDays;

    /** @var non-empty-list<CivilDate> Validated starts including the sentinel. */
    private readonly array $starts;

    /** @var CalendarManifest Immutable dataset identity this adapter carries. */
    private readonly CalendarManifest $manifest;

    /** @var CalendarProvenance Described identity from the manifest. */
    private readonly CalendarProvenance $provenance;

    /** @var HijriDate Hijri year/month of the first start (day 1). */
    private readonly HijriDate $hijriStart;

    /**
     * Validate and bind one month-start table.
     *
     * @param MonthStartTable $table Inert data with manifest, anchor and starts.
     */
    public function __construct(MonthStartTable $table)
    {
        $manifest = $table->manifest();
        $provenance = $manifest->provenance;
        $starts = $table->starts();
        $key = $table->key();

        if (count($starts) < 2) {
            throw HijriDataException::forEmptyTable($key);
        }

        if (count($starts) % 12 !== 1) {
            throw HijriDataException::forPartialHijriYear($key, count($starts) - 1);
        }

        $previous = $starts[0];

        foreach (array_slice($starts, 1) as $start) {
            if ($start->compareTo($previous) <= 0) {
                throw HijriDataException::forNonAscendingStarts(
                    $key,
                    $previous->isoformat(),
                    $start->isoformat(),
                );
            }

            $days = (int) $previous->toUtcMidnight()->diff($start->toUtcMidnight())->days;

            if ($days < 29 || $days > 30) {
                throw HijriDataException::forInvalidMonthLength($key, $days);
            }

            $previous = $start;
        }

        $digest = hash('sha256', implode("\n", array_map(
            static fn(CivilDate $start): string => $start->isoformat(),
            $starts,
        )));

        if ($provenance->digest !== $digest) {
            throw HijriDataException::forDigestMismatch(
                $key,
                (string) $provenance->digest,
                $digest,
            );
        }

        $hijriStart = $table->hijriStart();

        if ($hijriStart->day !== 1) {
            throw HijriDataException::forInvalidHijriStart($key, $hijriStart->isoformat());
        }

        if ($hijriStart->month !== 1) {
            throw HijriDataException::forInvalidHijriStartMonth($key, $hijriStart->isoformat());
        }

        $this->starts = $starts;
        $this->manifest = $manifest;
        $this->provenance = $provenance;
        $this->hijriStart = $hijriStart;
    }

    /**
     * Stable calendar key.
     *
     * @return string Manifest provenance key.
     */
    public function name(): string
    {
        return $this->provenance->key;
    }

    /**
     * Describe this dataset-backed calendar.
     *
     * @return CalendarProvenance Manifest provenance verbatim.
     */
    public function calendarProvenance(): CalendarProvenance
    {
        return $this->provenance;
    }

    /**
     * Dataset identity of the wrapped table.
     *
     * @return CalendarManifest Immutable id, revision and effective date.
     */
    public function manifest(): CalendarManifest
    {
        return $this->manifest;
    }

    /**
     * Member-state or publishing authority of the wrapped dataset.
     *
     * @return string|null Provenance authority, or null when the dataset has none.
     */
    public function authority(): ?string
    {
        return $this->provenance->authority;
    }

    /**
     * Convert a Gregorian day to its Hijri date by table lookup.
     *
     * @param CivilDate $date Gregorian day.
     * @return HijriDate Matching Hijri date.
     */
    public function fromGregorian(CivilDate $date): HijriDate
    {
        $count = count($this->starts);

        if ($date->compareTo($this->starts[0]) < 0 || $date->compareTo($this->starts[$count - 1]) >= 0) {
            throw HijriOutOfRangeException::forDate(
                $this->manifest->datasetId,
                $date->isoformat(),
                (string) $this->provenance->range,
            );
        }

        $low = 0;
        $high = $count - 2;

        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);

            if ($date->compareTo($this->starts[$middle]) >= 0) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        $offset = $this->hijriStart->month - 1 + $low;
        $days = (int) $this->starts[$low]->toUtcMidnight()->diff($date->toUtcMidnight())->days;

        return new HijriDate(
            $this->hijriStart->year + intdiv($offset, 12),
            $offset % 12 + 1,
            $days + 1,
        );
    }

    /**
     * Convert a Hijri date to the Gregorian day it starts on.
     *
     * @param HijriDate $date Hijri date; its month length is enforced here.
     * @return CivilDate Matching Gregorian day.
     */
    public function toGregorian(HijriDate $date): CivilDate
    {
        $index = $this->tableIndex($date->year, $date->month);
        $length = $this->monthLength($date->year, $date->month);

        if ($date->day > $length) {
            throw new ValidationException(sprintf(
                'Invalid Hijri day %d for %s %s: month has %d days.',
                $date->day,
                $this->manifest->datasetId,
                $date->isoformat(),
                $length,
            ));
        }

        return $this->starts[$index]->plusDays($date->day - 1);
    }

    /**
     * Number of days in one supported Hijri month.
     *
     * @param int $year Hijri year.
     * @param int $month Hijri month 1-12.
     * @return int 29 or 30.
     */
    public function monthLength(int $year, int $month): int
    {
        if ($month < 1 || $month > 12) {
            throw new ValidationException(sprintf(
                '%s month must be within [1, 12], got %d.',
                $this->manifest->datasetId,
                $month,
            ));
        }

        $index = $this->tableIndex($year, $month);

        return (int) $this->starts[$index]->toUtcMidnight()
            ->diff($this->starts[$index + 1]->toUtcMidnight())->days;
    }

    /**
     * Flat table index for one Hijri year-month, range-checked.
     *
     * @param int $year Hijri year.
     * @param int $month Hijri month 1-12.
     * @return int Zero-based index into the month starts.
     */
    private function tableIndex(int $year, int $month): int
    {
        return MonthStartData::indexFor(
            $this->hijriStart->year,
            $this->hijriStart->month,
            count($this->starts) - 1,
            $year,
            $month,
            $this->manifest->datasetId,
            (string) $this->provenance->range,
        );
    }
}
