<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Inert month-start table for the shipped Umm al-Qura generated data.
 *
 * The key stays `uqu` and the coverage stays `generated_table`; this class
 * gives the data its manifest identity, not official status.
 *
 * @internal
 */
final class UmmAlQuraMonthStartTable implements MonthStartTable
{
    /** Generator and commit pin that produced the shipped month-start table. */
    private const DATA_SOURCE = 'tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7';

    /** Redistribution status of the generated table. */
    private const DATA_LICENSE = 'MIT';

    /**
     * Stable calendar key.
     *
     * @return string Always 'uqu'.
     */
    public function key(): string
    {
        return 'uqu';
    }

    /**
     * Manifest for the shipped Umm al-Qura generated dataset.
     *
     * @return CalendarManifest Dataset identity, range, digest and pin.
     */
    public function manifest(): CalendarManifest
    {
        return new CalendarManifest(
            'hijri.dataset.umm_al_qura.none.v1',
            new CalendarProvenance(
                $this->key(),
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::GENERATED_TABLE,
                range: sprintf(
                    '%d-%02d..%d-%02d AH',
                    UmmAlQuraMonthStarts::FIRST_YEAR,
                    UmmAlQuraMonthStarts::FIRST_MONTH,
                    UmmAlQuraMonthStarts::LAST_YEAR,
                    UmmAlQuraMonthStarts::LAST_MONTH,
                ),
                digest: UmmAlQuraMonthStarts::SHA256,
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
            UmmAlQuraMonthStarts::FIRST_YEAR,
            UmmAlQuraMonthStarts::FIRST_MONTH,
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
        return MonthStartData::civilDates(UmmAlQuraMonthStarts::STARTS);
    }
}
