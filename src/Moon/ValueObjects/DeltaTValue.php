<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * Validated ΔT (TT − UT1) value with its revision identity and validity range.
 *
 * Carries the seconds to add to UT1 together with the immutable source id,
 * calibrated year range and applicability state; it never reads the clock or
 * touches I/O.
 */
final readonly class DeltaTValue
{
    use ValidatesFinite;

    /** Frozen lowercase dotted identity grammar for ΔT revisions. */
    private const SOURCE_ID_PATTERN = '/\A[a-z0-9][a-z0-9._-]*\z/';

    /** Maximum bytes of a rejected id echoed in an error message. */
    private const MESSAGE_ID_LIMIT = 64;

    /**
     * Bind one validated ΔT value through the named factories.
     *
     * @param float $seconds Finite ΔT in seconds.
     * @param string $sourceId Lowercase dotted revision identity.
     * @param int $validFrom First inclusive calibrated year.
     * @param int $validThrough Last inclusive calibrated year.
     * @param ApplicabilityState $applicability Whether the value is supported or extrapolated.
     */
    private function __construct(
        public float $seconds,
        public string $sourceId,
        public int $validFrom,
        public int $validThrough,
        public ApplicabilityState $applicability,
    ) {
        self::assertFinite($seconds, 'seconds');

        if ($validFrom >= $validThrough) {
            throw new ValidationException(sprintf(
                'Invalid ΔT validity range %d..%d: validFrom must be less than validThrough.',
                $validFrom,
                $validThrough,
            ));
        }
    }

    /**
     * A ΔT value inside its provider's calibrated range.
     *
     * @param float $seconds Finite ΔT in seconds.
     * @param string $sourceId Lowercase dotted revision identity.
     * @param int $validFrom First inclusive calibrated year.
     * @param int $validThrough Last inclusive calibrated year.
     * @return self Supported ΔT value.
     */
    public static function exact(float $seconds, string $sourceId, int $validFrom, int $validThrough): self
    {
        return new self($seconds, self::assertSourceId($sourceId), $validFrom, $validThrough, ApplicabilityState::SUPPORTED);
    }

    /**
     * A ΔT value extrapolated beyond its provider's calibrated range.
     *
     * @param float $seconds Finite ΔT in seconds.
     * @param string $sourceId Lowercase dotted revision identity.
     * @param int $validFrom First inclusive calibrated year.
     * @param int $validThrough Last inclusive calibrated year.
     * @return self Extrapolated ΔT value.
     */
    public static function extrapolated(float $seconds, string $sourceId, int $validFrom, int $validThrough): self
    {
        return new self($seconds, self::assertSourceId($sourceId), $validFrom, $validThrough, ApplicabilityState::EXTRAPOLATED);
    }

    /**
     * Require the frozen lowercase dotted source-id grammar.
     *
     * @param string $value Candidate revision identity.
     * @return string Validated revision identity.
     */
    private static function assertSourceId(string $value): string
    {
        if (preg_match(self::SOURCE_ID_PATTERN, $value) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid ΔT sourceId "%s": expected a lowercase dotted revision id.',
                self::printableId($value),
            ));
        }

        return $value;
    }

    /**
     * Bound, escape and cap a rejected id before echoing it in an error.
     *
     * @param string $value Rejected caller input.
     * @return string Safe, bounded, ASCII-only representation of the id.
     */
    private static function printableId(string $value): string
    {
        $bounded = substr($value, 0, self::MESSAGE_ID_LIMIT);
        $escaped = (string) preg_replace('/[\x00-\x1F\x7F]/', '?', $bounded);
        $ascii = (string) preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn(array $matches): string => sprintf('\\x%02X', ord($matches[0])),
            $escaped,
        );

        return substr($ascii, 0, self::MESSAGE_ID_LIMIT);
    }
}
