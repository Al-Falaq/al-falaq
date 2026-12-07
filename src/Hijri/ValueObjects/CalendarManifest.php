<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\ValueObjects;

use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Immutable descriptor of one Hijri calendar dataset revision.
 *
 * The dataset id is the identity: `hijri.dataset.<family>.<authority-or-none>.v<int>`.
 * Its trailing revision is the single revision fact; there is no independent
 * revision input to drift. This is a data-package descriptor, not a replacement
 * for the per-result `CalendarProvenance`.
 */
final readonly class CalendarManifest
{
    /** Dataset id: lowercase family and authority segments plus a positive revision. */
    private const DATASET_ID_PATTERN = '/\Ahijri\.dataset\.([a-z0-9][a-z0-9._-]*)\.([a-z0-9][a-z0-9._-]*)\.v([1-9][0-9]*)\z/';

    /** Revision derived from the dataset id's trailing `.v<int>`. */
    public int $revision;

    /**
     * Bind one dataset descriptor.
     *
     * @param string $datasetId Immutable identity `hijri.dataset.<family>.<authority-or-none>.v<int>`.
     * @param CalendarProvenance $provenance Per-result identity this dataset describes.
     * @param CivilDate|null $effectiveDate Date the revision takes effect; required for official tables.
     */
    public function __construct(
        public string $datasetId,
        public CalendarProvenance $provenance,
        public ?CivilDate $effectiveDate = null,
    ) {
        if (preg_match(self::DATASET_ID_PATTERN, $datasetId, $matches) !== 1) {
            throw new ValidationException(sprintf(
                "Calendar manifest dataset id '%s' must match hijri.dataset.<family>.<authority-or-none>.v<int>.",
                $datasetId,
            ));
        }

        $family = $provenance->family;
        $coverage = $provenance->coverage;

        if ($family === null || $coverage === null) {
            throw new ValidationException('Calendar manifest requires a provenance with family and coverage.');
        }

        if ($family === CalendarFamily::TABULAR
            || ($coverage !== CalendarCoverage::GENERATED_TABLE && $coverage !== CalendarCoverage::OFFICIAL_TABLE)) {
            throw new ValidationException('Calendar manifest requires table-backed coverage.');
        }

        $authority = $provenance->authority === null ? 'none' : strtolower($provenance->authority);

        if ($matches[1] !== $family->value || $matches[2] !== $authority) {
            throw new ValidationException(sprintf(
                "Calendar manifest dataset id '%s' must carry family '%s' and authority segment '%s'.",
                $datasetId,
                $family->value,
                $authority,
            ));
        }

        if ($coverage === CalendarCoverage::OFFICIAL_TABLE && $effectiveDate === null) {
            throw new ValidationException('Official table manifests require an effective date.');
        }

        $this->revision = (int) $matches[3];
    }
}
