<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Inert month-start table for one shipped MABIMS member-state generated data.
 *
 * The calendar key stays generic `mabims`; the member state is the manifest
 * authority and the dataset-id segment (lowercased ISO code).
 *
 * @internal
 */
final class MabimsMonthStartTable implements MonthStartTable
{
    /** Generator and commit pin that produced the shipped month-start tables. */
    private const DATA_SOURCE = 'tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7';

    /** Redistribution status of the generated tables. */
    private const DATA_LICENSE = 'MIT';

    /**
     * Bind one member state's generated table.
     *
     * @param MabimsCountry $country Supported member state.
     */
    public function __construct(private readonly MabimsCountry $country) {}

    /**
     * Stable calendar key.
     *
     * @return string Always 'mabims'; the member state is the manifest authority.
     */
    public function key(): string
    {
        return 'mabims';
    }

    /**
     * Manifest for this member state's generated dataset.
     *
     * @return CalendarManifest Dataset identity, authority, digest and pin.
     */
    public function manifest(): CalendarManifest
    {
        return new CalendarManifest(
            sprintf('hijri.dataset.mabims.%s.v1', strtolower($this->country->value)),
            new CalendarProvenance(
                $this->key(),
                CalendarFamily::MABIMS,
                CalendarCoverage::GENERATED_TABLE,
                authority: $this->country->value,
                range: sprintf(
                    '%d-%02d..%d-%02d AH',
                    MabimsMonthStarts::FIRST_YEAR,
                    MabimsMonthStarts::FIRST_MONTH,
                    MabimsMonthStarts::LAST_YEAR,
                    MabimsMonthStarts::LAST_MONTH,
                ),
                digest: MabimsMonthStarts::digestFor($this->country),
                source: self::DATA_SOURCE,
                license: self::DATA_LICENSE,
            ),
        );
    }

    /**
     * First supported Hijri month of the table.
     *
     * @return HijriDate First year, Muharram, day 1.
     */
    public function hijriStart(): HijriDate
    {
        return new HijriDate(
            MabimsMonthStarts::FIRST_YEAR,
            MabimsMonthStarts::FIRST_MONTH,
            1,
        );
    }

    /**
     * Generated month starts plus the sentinel, as civil dates.
     *
     * @return non-empty-list<CivilDate> Starts in stored order, sentinel last.
     */
    public function starts(): array
    {
        return MonthStartData::civilDates(MabimsMonthStarts::forCountry($this->country));
    }
}
