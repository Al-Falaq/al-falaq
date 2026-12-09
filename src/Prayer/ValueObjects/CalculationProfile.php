<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\ValueObjects;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;

/**
 * Immutable named identity over one validated `CalculationParameters` set.
 *
 * A profile holds identity and metadata only; every policy value lives in
 * `parameters`, which continues to own validation. Versioned ids are
 * `prayer.profile.<namespace>.<name>.v<int>` (the `legacy` namespace is
 * reserved); the trailing revision is derived from the id and has no
 * independent input. Legacy aliases exist only through `legacyAlias()` and
 * wrap the enum defaults byte-for-byte with no invented authority facts.
 * The profile never feeds astronomy directly: callers pass
 * `$profile->parameters` to the existing services.
 */
final readonly class CalculationProfile
{
    /** Revision derived from a versioned id's trailing `.v<int>`; null for legacy aliases. */
    public ?int $revision;

    /**
     * Bind one profile identity. Construction goes through the factories.
     *
     * @param string $id Immutable profile id.
     * @param CalculationParameters $parameters Policy values this profile names.
     * @param string|null $authority Publishing authority; null only on legacy aliases.
     * @param string|null $country ISO 3166-1 alpha-2 code, or null.
     * @param LocaleId|null $language Preferred presentation locale, or null.
     * @param string|null $source Source identity; null only on legacy aliases.
     * @param string|null $version Profile version label; null only on legacy aliases.
     * @param CivilDate|null $effectiveDate Date this revision takes effect, or null.
     * @param int|null $revision Derived revision, or null for legacy aliases.
     */
    private function __construct(
        public string $id,
        public CalculationParameters $parameters,
        public ?string $authority,
        public ?string $country,
        public ?LocaleId $language,
        public ?string $source,
        public ?string $version,
        public ?CivilDate $effectiveDate,
        ?int $revision,
    ) {
        $this->revision = $revision;
    }

    /**
     * Build a caller-defined versioned profile.
     *
     * @param string $id `prayer.profile.<namespace>.<name>.v<int>`; namespace `legacy` is reserved.
     * @param CalculationParameters $parameters Policy values this profile names.
     * @param string $authority Publishing authority; must be non-blank.
     * @param string $source Source identity; must be non-blank.
     * @param string $version Profile version label; must be non-blank.
     * @param string|null $country ISO 3166-1 alpha-2 code, or null.
     * @param LocaleId|null $language Preferred presentation locale, or null.
     * @param CivilDate|null $effectiveDate Date this revision takes effect, or null.
     * @return self Validated profile.
     */
    public static function create(
        string $id,
        CalculationParameters $parameters,
        string $authority,
        string $source,
        string $version,
        ?string $country = null,
        ?LocaleId $language = null,
        ?CivilDate $effectiveDate = null,
    ): self {
        $pattern = '/\Aprayer\.profile\.([a-z0-9][a-z0-9_-]*)\.([a-z0-9][a-z0-9_-]*(?:\.[a-z0-9][a-z0-9_-]*)*)\.v([1-9][0-9]*)\z/';

        if (preg_match($pattern, $id, $matches) !== 1 || $matches[1] === 'legacy') {
            throw new ValidationException(sprintf(
                "Profile id '%s' must match prayer.profile.<namespace>.<name>.v<int> with a namespace other than 'legacy'.",
                $id,
            ));
        }

        $revision = $matches[3];
        $maximum = (string) PHP_INT_MAX;

        if (strlen($revision) > strlen($maximum)
            || (strlen($revision) === strlen($maximum) && strcmp($revision, $maximum) > 0)) {
            throw new ValidationException(sprintf(
                "Profile id '%s' revision exceeds PHP_INT_MAX.",
                $id,
            ));
        }

        if ($country !== null && preg_match('/\A[A-Z]{2}\z/', $country) !== 1) {
            throw new ValidationException(sprintf(
                "Profile '%s' country '%s' must be a two-letter uppercase ISO code.",
                $id,
                $country,
            ));
        }

        return new self(
            $id,
            $parameters,
            self::requireNonBlank($id, 'authority', $authority),
            $country,
            $language,
            self::requireNonBlank($id, 'source', $source),
            self::requireNonBlank($id, 'version', $version),
            $effectiveDate,
            (int) $revision,
        );
    }

    /**
     * Build the frozen legacy alias for one method preset.
     *
     * The alias wraps `CalculationMethod::defaultParameters()` verbatim, so
     * its parameters are byte-for-byte the enum defaults. `NONE` has no
     * defaults and therefore no alias: its `ConfigurationException`
     * propagates unchanged.
     *
     * @param CalculationMethod $method Preset with shipped defaults.
     * @return self Alias profile named `prayer.profile.legacy.<enum value>`.
     */
    public static function legacyAlias(CalculationMethod $method): self
    {
        return new self(
            'prayer.profile.legacy.' . $method->value,
            $method->defaultParameters(),
            null,
            null,
            null,
            'prayer.method.' . $method->value,
            CalculationMethod::SOURCE_VERSION,
            null,
            null,
        );
    }

    /**
     * Reject a blank metadata field, naming the profile and the field.
     *
     * @param string $id Profile id being built.
     * @param string $field Metadata field name.
     * @param string $value Candidate value.
     * @return string The value, unchanged.
     */
    private static function requireNonBlank(string $id, string $field, string $value): string
    {
        if (trim($value) === '') {
            throw new ValidationException(sprintf(
                "Profile '%s' requires a non-blank %s.",
                $id,
                $field,
            ));
        }

        return $value;
    }
}
