<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use JsonException;

/**
 * Deterministic SHA-256 identity of one calculation input record.
 *
 * `fromRecord()` recursively sorts associative keys, then hashes canonical
 * JSON; list order stays significant. Floats are encoded from their exact
 * IEEE-754 bit pattern, so PHP's `serialize_precision` and locale settings
 * cannot collapse distinct values. The hash is 64 lowercase hex
 * characters. Key *inputs* are public vocabulary: callers include coordinates,
 * elevation, date, library version, model/engine id, ΔT inputs,
 * calendar/profile/dataset ids, a full canonical snapshot of every
 * result-affecting calculation parameter (a profile id never replaces it), any
 * result-affecting locale or display policy and schema ids; an instant-dependent
 * Moon record also includes the full UTC sampling instant and sampling
 * interval. The hash format itself is internal.
 */
final readonly class CacheKey
{
    /**
     * Bind one already-computed hash; use fromRecord() to derive one.
     *
     * @param string $hash Lower-case SHA-256 hash of the canonical record.
     */
    private function __construct(public string $hash) {}

    /**
     * Derive a key from a canonicalisable input record.
     *
     * @param array<array-key, mixed> $record Canonicalisable input record.
     * @return self Deterministic key.
     * @throws JsonException When the record is not JSON-safe or has non-finite floats.
     */
    public static function fromRecord(array $record): self
    {
        return new self(hash('sha256', self::encode($record)));
    }

    /**
     * Encode a JSON-safe record canonically: associative keys sorted, lists ordered.
     *
     * @param mixed $value Value to encode.
     * @return string Canonical JSON text.
     * @throws JsonException When a value is not JSON-safe or a float is not finite.
     */
    private static function encode(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return self::encodeFloat($value);
        }

        if (is_string($value)) {
            return json_encode($value, JSON_THROW_ON_ERROR);
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                $items = [];

                foreach ($value as $item) {
                    $items[] = self::encode($item);
                }

                return '[' . implode(',', $items) . ']';
            }

            ksort($value, SORT_STRING);
            $members = [];

            foreach ($value as $key => $item) {
                $members[] = json_encode((string) $key, JSON_THROW_ON_ERROR) . ':' . self::encode($item);
            }

            return '{' . implode(',', $members) . '}';
        }

        throw new JsonException(sprintf(
            'Cache key records must contain only JSON-safe arrays and scalars, got %s.',
            get_debug_type($value),
        ));
    }

    /**
     * Encode a finite float from its IEEE-754 bits, independent of PHP and locale settings.
     *
     * @param float $value Finite or non-finite float.
     * @return string JSON number token uniquely identifying the float.
     * @throws JsonException When the float is NaN or infinite.
     */
    private static function encodeFloat(float $value): string
    {
        if (! is_finite($value)) {
            throw new JsonException('Cache key records must not contain NaN or infinite floats.');
        }

        $bytes = pack('E', $value);
        $digits = '';

        for ($index = 0; $index < 8; ++$index) {
            $digits .= str_pad((string) ord($bytes[$index]), 3, '0', STR_PAD_LEFT);
        }

        return $digits . '.0';
    }
}
