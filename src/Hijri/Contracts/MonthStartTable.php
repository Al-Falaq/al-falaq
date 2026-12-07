<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Contracts;

use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Inert month-start data for one Hijri dataset revision.
 *
 * Implementations return plain readonly data only: no I/O, no network, no
 * autoload side effects and no executable code from the data author. `starts()`
 * follows the shipped table convention: one Gregorian day per supported Hijri
 * month plus a final sentinel one month past the last supported month.
 */
interface MonthStartTable
{
    /**
     * Calendar key shared by every dataset revision of this tradition.
     *
     * @return string Stable non-blank key, for example 'uqu' or 'mabims'.
     */
    public function key(): string;

    /**
     * Dataset descriptor for this table.
     *
     * @return CalendarManifest Manifest whose digest covers `starts()`.
     */
    public function manifest(): CalendarManifest;

    /**
     * First Hijri month represented by `starts()[0]`.
     *
     * The adapter needs this anchor to validate contiguous Hijri months and
     * 29/30-day lengths without parsing a human-readable range label.
     *
     * @return HijriDate Hijri year, month 1-12 and day 1.
     */
    public function hijriStart(): HijriDate;

    /**
     * Month starts plus one sentinel, ascending.
     *
     * @return non-empty-list<CivilDate> At least two entries (one month plus sentinel).
     */
    public function starts(): array;
}
