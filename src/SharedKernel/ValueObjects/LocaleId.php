<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Restricted BCP 47 locale identity for presentation-only formatting.
 *
 * The supported subset is a language of two or three ASCII letters, an
 * optional four-letter script and an optional region of two letters or three
 * digits. Variants, extensions, private-use subtags and grandfathered tags are
 * rejected. Subtags are normalised to BCP 47 casing: language lowercase,
 * script title case, region uppercase. This object never consults CLDR or ICU,
 * never reads the clock and never infers a locale from coordinates; fallback
 * order is a formatter policy documented in the published Localization guide.
 */
final readonly class LocaleId
{
    /** Supported grammar: language, optional script, optional region. */
    private const TAG_PATTERN = '/\A([A-Za-z]{2,3})(?:-([A-Za-z]{4}))?(?:-([A-Za-z]{2}|[0-9]{3}))?\z/';

    /** Maximum bytes of a rejected tag echoed in an error message. */
    private const MESSAGE_TAG_LIMIT = 64;

    /**
     * Hold the normalised subtags.
     *
     * @param string $language Lowercase two- or three-letter language.
     * @param string|null $script Title-case four-letter script, or null.
     * @param string|null $region Uppercase two-letter or three-digit region, or null.
     */
    private function __construct(
        private string $language,
        private ?string $script,
        private ?string $region,
    ) {}

    /**
     * Bound the raw tag, escape control characters and non-ASCII bytes, then cap the result.
     *
     * Bounding the input first avoids escaping an arbitrarily large rejected
     * value. Escaping high bytes makes the result ASCII-only, so the final
     * byte-wise truncation cannot leave a half-written UTF-8 character.
     *
     * @param string $tag Rejected caller input.
     * @return string Safe, bounded, valid UTF-8 representation of the tag.
     */
    private static function printableTag(string $tag): string
    {
        $bounded = substr($tag, 0, self::MESSAGE_TAG_LIMIT);
        $escaped = (string) preg_replace('/[\x00-\x1F\x7F]/', '?', $bounded);
        $ascii = (string) preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn(array $matches): string => sprintf('\\x%02X', ord($matches[0])),
            $escaped,
        );

        return substr($ascii, 0, self::MESSAGE_TAG_LIMIT);
    }

    /**
     * Parse a supported BCP 47 tag into a validated locale identity.
     *
     * @param string $tag A language tag in the supported subset.
     * @return self Normalised locale identity.
     */
    public static function fromString(string $tag): self
    {
        if (preg_match(self::TAG_PATTERN, $tag, $matches, PREG_UNMATCHED_AS_NULL) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid locale tag "%s": expected 2-3 letter language, optional 4-letter script, optional 2-letter or 3-digit region. See the Localization guide.',
                self::printableTag($tag),
            ));
        }

        $language = strtolower($matches[1]);
        $script = $matches[2] !== null ? ucfirst(strtolower($matches[2])) : null;
        $region = $matches[3] !== null ? strtoupper($matches[3]) : null;

        return new self($language, $script, $region);
    }

    /**
     * The lowercase language subtag.
     *
     * @return string Two- or three-letter language.
     */
    public function language(): string
    {
        return $this->language;
    }

    /**
     * The title-case script subtag, if supplied.
     *
     * @return string|null Four-letter script or null.
     */
    public function script(): ?string
    {
        return $this->script;
    }

    /**
     * The uppercase region subtag, if supplied.
     *
     * @return string|null Two-letter or three-digit region, or null.
     */
    public function region(): ?string
    {
        return $this->region;
    }

    /**
     * Strict BCP 47 parent: drop the most specific subtag, one step at a time.
     *
     * @return self|null Parent identity, or null for a bare language.
     */
    public function parent(): ?self
    {
        if ($this->region !== null) {
            return new self($this->language, $this->script, null);
        }

        if ($this->script !== null) {
            return new self($this->language, null, null);
        }

        return null;
    }

    /**
     * Canonical BCP 47 tag string.
     *
     * @return string Normalised language[-script][-region] tag.
     */
    public function __toString(): string
    {
        $parts = [$this->language];

        if ($this->script !== null) {
            $parts[] = $this->script;
        }

        if ($this->region !== null) {
            $parts[] = $this->region;
        }

        return implode('-', $parts);
    }
}
