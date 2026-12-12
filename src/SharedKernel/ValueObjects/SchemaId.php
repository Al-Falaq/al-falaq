<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Versioned identity of one canonical wire schema.
 *
 * The id is `alfalaq.<domain>(.<payload>)?` with one or two lowercase
 * segments (a hyphen or underscore may appear inside a segment), and the
 * version is a two-part dotted numeric string. The version is deliberately a
 * separate fact: schema versions are independent of the Composer version and
 * of the nested calculation-metadata version. This value object never reads
 * the clock, touches I/O or serializes anything.
 */
final readonly class SchemaId
{
    /** Supported id grammar: fixed prefix plus one or two lower-case segments. */
    private const ID_PATTERN = '/\Aalfalaq\.([a-z][a-z0-9_-]*)(?:\.([a-z][a-z0-9_-]*))?\z/';

    /** Schema versions are two-part dotted numeric strings (1.0, 1.1, ...). */
    private const VERSION_PATTERN = '/\A[0-9]+\.[0-9]+\z/';

    /** Maximum bytes of a rejected value echoed in an error message. */
    private const MESSAGE_VALUE_LIMIT = 64;

    /**
     * Bind one validated schema identity.
     *
     * @param string $id Stable `alfalaq.<domain>(.<payload>)?` identifier.
     * @param string $version Two-part schema version for this id.
     */
    public function __construct(
        public string $id,
        public string $version,
    ) {
        if (preg_match(self::ID_PATTERN, $this->id) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid schema id "%s": expected alfalaq.<domain>(.<payload>)? with lowercase segments.',
                self::printable($this->id),
            ));
        }

        if (preg_match(self::VERSION_PATTERN, $this->version) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid schema version "%s" for %s: expected <major>.<minor>.',
                self::printable($this->version),
                $this->id,
            ));
        }
    }

    /**
     * Stable schema identifier (without the version).
     *
     * @return string Validated schema id.
     */
    public function __toString(): string
    {
        return $this->id;
    }

    /**
     * Bound, escape and cap a rejected value before echoing it in an error.
     *
     * @param string $value Rejected caller input.
     * @return string Safe, bounded, valid UTF-8 representation.
     */
    private static function printable(string $value): string
    {
        $bounded = substr($value, 0, self::MESSAGE_VALUE_LIMIT);
        $escaped = (string) preg_replace('/[\x00-\x1F\x7F]/', '?', $bounded);
        $ascii = (string) preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn(array $matches): string => sprintf('\\x%02X', ord($matches[0])),
            $escaped,
        );

        return substr($ascii, 0, self::MESSAGE_VALUE_LIMIT);
    }
}
