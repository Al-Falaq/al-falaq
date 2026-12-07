<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;

/**
 * The five shipped generated-table identities mirror the generated constants.
 */
final class GeneratedMonthStartTablesTest extends TestCase
{
    /**
     * Umm al-Qura identity, anchor and starts.
     *
     * @return void
     */
    public function testUmmAlQuraTableMirrorsTheGeneratedConstants(): void
    {
        $table = new UmmAlQuraMonthStartTable();
        $manifest = $table->manifest();
        $starts = $table->starts();

        self::assertSame('uqu', $table->key());
        self::assertSame('hijri.dataset.umm_al_qura.none.v1', $manifest->datasetId);
        self::assertSame(1, $manifest->revision);
        self::assertSame(CalendarFamily::UMM_AL_QURA, $manifest->provenance->family);
        self::assertSame(CalendarCoverage::GENERATED_TABLE, $manifest->provenance->coverage);
        self::assertNull($manifest->provenance->authority);
        self::assertSame(UmmAlQuraMonthStarts::SHA256, $manifest->provenance->digest);
        self::assertNull($manifest->effectiveDate);
        self::assertSame(
            sprintf('%04d-%02d-01', UmmAlQuraMonthStarts::FIRST_YEAR, UmmAlQuraMonthStarts::FIRST_MONTH),
            $table->hijriStart()->isoformat(),
        );
        self::assertCount(count(UmmAlQuraMonthStarts::STARTS), $starts);
        self::assertSame(UmmAlQuraMonthStarts::STARTS[0], $starts[0]->isoformat());
        self::assertSame(
            UmmAlQuraMonthStarts::STARTS[count(UmmAlQuraMonthStarts::STARTS) - 1],
            $starts[count($starts) - 1]->isoformat(),
        );
        self::assertSame(
            hash('sha256', implode("\n", array_map(
                static fn(CivilDate $date): string => $date->isoformat(),
                $starts,
            ))),
            $manifest->provenance->digest,
        );
    }

    /**
     * Every MABIMS country has its own identity, digest and table.
     *
     * @return void
     */
    public function testMabimsTablesMirrorTheGeneratedConstants(): void
    {
        foreach (MabimsCountry::cases() as $country) {
            $table = new MabimsMonthStartTable($country);
            $manifest = $table->manifest();
            $starts = $table->starts();
            $expected = MabimsMonthStarts::forCountry($country);

            self::assertSame('mabims', $table->key());
            self::assertSame(
                sprintf('hijri.dataset.mabims.%s.v1', strtolower($country->value)),
                $manifest->datasetId,
            );
            self::assertSame(1, $manifest->revision);
            self::assertSame(CalendarFamily::MABIMS, $manifest->provenance->family);
            self::assertSame(CalendarCoverage::GENERATED_TABLE, $manifest->provenance->coverage);
            self::assertSame($country->value, $manifest->provenance->authority);
            self::assertSame(MabimsMonthStarts::digestFor($country), $manifest->provenance->digest);
            self::assertNull($manifest->effectiveDate);
            self::assertSame(
                sprintf('%04d-%02d-01', MabimsMonthStarts::FIRST_YEAR, MabimsMonthStarts::FIRST_MONTH),
                $table->hijriStart()->isoformat(),
            );
            self::assertCount(count($expected), $starts);
            self::assertSame($expected[0], $starts[0]->isoformat());
            self::assertSame($expected[count($expected) - 1], $starts[count($starts) - 1]->isoformat());
        }
    }
}
