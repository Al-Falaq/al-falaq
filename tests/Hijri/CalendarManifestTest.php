<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;

/**
 * Calendar manifest: dataset identity grammar, derived revision, coverage rules.
 */
final class CalendarManifestTest extends TestCase
{
    /**
     * The trailing dataset-id revision is the only revision fact.
     *
     * @return void
     */
    public function testRevisionIsDerivedFromTheDatasetId(): void
    {
        $manifest = self::manifest('hijri.dataset.umm_al_qura.none.v3');

        self::assertSame(3, $manifest->revision);
        self::assertSame('uqu', $manifest->provenance->key);
    }

    /**
     * A dataset id without a revision is rejected.
     *
     * @return void
     */
    public function testMalformedDatasetIdIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.umm_al_qura.none');
    }

    /**
     * The authority segment is the lowercased provenance authority.
     *
     * @return void
     */
    public function testAuthoritySegmentMustMatchProvenance(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.mabims.id.v1', CalendarFamily::MABIMS, 'MY');
    }

    /**
     * The family segment is the provenance family value.
     *
     * @return void
     */
    public function testFamilySegmentMustMatchProvenance(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.mabims.my.v1', CalendarFamily::UMM_AL_QURA, 'my');
    }

    /**
     * A manifest describes table data, never an arithmetic rule.
     *
     * @return void
     */
    public function testArithmeticCoverageIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        new CalendarManifest(
            'hijri.dataset.umm_al_qura.none.v1',
            new CalendarProvenance(
                'uqu',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::ARITHMETIC_RULE,
                range: '1900-01-01..2100-12-31 CE',
            ),
        );
    }

    /**
     * A dotted authority is parsed after the provenance family prefix.
     *
     * @return void
     */
    public function testDottedAuthorityIsAccepted(): void
    {
        $manifest = new CalendarManifest(
            'hijri.dataset.umm_al_qura.saudi.east.v2',
            new CalendarProvenance(
                'uqu',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::OFFICIAL_TABLE,
                authority: 'Saudi.East',
                range: '1445-01..1446-12 AH',
                digest: str_repeat('a', 64),
                source: 'Saudi authority dataset',
                license: 'Restricted',
            ),
            CivilDate::fromYmd(2025, 6, 26),
        );

        self::assertSame(2, $manifest->revision);
    }

    /**
     * A revision beyond PHP_INT_MAX is rejected, not truncated by the cast.
     *
     * @return void
     */
    public function testRevisionBeyondPhpIntMaxIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.umm_al_qura.none.v9223372036854775808');
    }

    /**
     * A tabular family cannot describe a table-backed dataset.
     *
     * @return void
     */
    public function testTabularFamilyIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        new CalendarManifest(
            'hijri.dataset.tabular.none.v1',
            new CalendarProvenance(
                'tabular',
                CalendarFamily::TABULAR,
                CalendarCoverage::GENERATED_TABLE,
                range: '1900-01-01..2100-12-31 CE',
                digest: str_repeat('a', 64),
            ),
        );
    }

    /**
     * Provenance without family and coverage cannot describe a dataset.
     *
     * @return void
     */
    public function testUndescribedProvenanceIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        new CalendarManifest(
            'hijri.dataset.umm_al_qura.none.v1',
            new CalendarProvenance('uqu', null, null),
        );
    }

    /**
     * An official table must state when its revision takes effect.
     *
     * @return void
     */
    public function testOfficialTableRequiresAnEffectiveDate(): void
    {
        $this->expectException(ValidationException::class);
        new CalendarManifest('hijri.dataset.umm_al_qura.saudi.v1', self::officialProvenance());
    }

    /**
     * An official table accepts an effective date.
     *
     * @return void
     */
    public function testOfficialTableAcceptsAnEffectiveDate(): void
    {
        $manifest = new CalendarManifest(
            'hijri.dataset.umm_al_qura.saudi.v1',
            self::officialProvenance(),
            CivilDate::fromYmd(2025, 6, 26),
        );

        self::assertSame('2025-06-26', $manifest->effectiveDate?->isoformat());
        self::assertSame(1, $manifest->revision);
    }

    /**
     * Build a generated-table manifest for one dataset id.
     *
     * @param string $datasetId Dataset identity under test.
     * @param CalendarFamily $family Provenance family.
     * @param string $authority Authority code or 'none'.
     * @return CalendarManifest Valid manifest.
     */
    private static function manifest(
        string $datasetId,
        CalendarFamily $family = CalendarFamily::UMM_AL_QURA,
        string $authority = 'none',
    ): CalendarManifest {
        return new CalendarManifest(
            $datasetId,
            new CalendarProvenance(
                'uqu',
                $family,
                CalendarCoverage::GENERATED_TABLE,
                authority: $authority === 'none' ? null : $authority,
                range: '1445-01..1446-12 AH',
                digest: str_repeat('a', 64),
                source: 'test',
                license: 'MIT',
            ),
        );
    }

    /**
     * Official-table provenance with every required field.
     *
     * @return CalendarProvenance Valid official identity.
     */
    private static function officialProvenance(): CalendarProvenance
    {
        return new CalendarProvenance(
            'uqu',
            CalendarFamily::UMM_AL_QURA,
            CalendarCoverage::OFFICIAL_TABLE,
            authority: 'Saudi',
            range: '1445-01..1446-12 AH',
            digest: str_repeat('a', 64),
            source: 'Saudi authority dataset',
            license: 'Restricted',
        );
    }
}
