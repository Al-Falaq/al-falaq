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
 * The family segment must match the provenance family; the authority segment
 * may contain dots. Its trailing revision is the single revision fact, must fit
 * in an int, and has no independent input to drift. This is a data-package
 * descriptor, not a replacement for the per-result `CalendarProvenance`.
 */
final readonly class CalendarManifest
{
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
        $family = $provenance->family;
        $coverage = $provenance->coverage;

        if ($family === null || $coverage === null) {
            throw new ValidationException('Calendar manifest requires a provenance with family and coverage.');
        }

        // Anchor the family segment before parsing the authority: a greedy
        // family capture would consume dotted authorities such as `saudi.east`.
        $pattern = '/\Ahijri\.dataset\.' . preg_quote($family->value, '/')
            . '\.([a-z0-9][a-z0-9._-]*)\.v([1-9][0-9]*)\z/';

        if (preg_match($pattern, $datasetId, $matches) !== 1) {
            throw new ValidationException(sprintf(
                "Calendar manifest dataset id '%s' must match hijri.dataset.%s.<authority-or-none>.v<int>.",
                $datasetId,
                $family->value,
            ));
        }

        if ($family === CalendarFamily::TABULAR
            || ($coverage !== CalendarCoverage::GENERATED_TABLE && $coverage !== CalendarCoverage::OFFICIAL_TABLE)) {
            throw new ValidationException('Calendar manifest requires table-backed coverage.');
        }

        $authority = $provenance->authority === null ? 'none' : strtolower($provenance->authority);

        if ($matches[1] !== $authority) {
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

        $revision = $matches[2];
        $maximum = (string) PHP_INT_MAX;

        if (strlen($revision) > strlen($maximum)
            || (strlen($revision) === strlen($maximum) && strcmp($revision, $maximum) > 0)) {
            throw new ValidationException(sprintf(
                "Calendar manifest revision '%s' exceeds PHP_INT_MAX.",
                $revision,
            ));
        }

        $this->revision = (int) $revision;
    }
}
