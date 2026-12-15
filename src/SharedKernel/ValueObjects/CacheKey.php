<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

/**
 * Deterministic SHA-256 identity of one calculation input record.
 *
 * `fromRecord()` recursively sorts associative keys, then hashes the
 * canonical JSON; list order stays significant. The hash is 64 lowercase
 * hex characters. Key *inputs* are public vocabulary: callers include
 * coordinates, elevation, date, library version, model/engine id, ΔT inputs,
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
     */
    public static function fromRecord(array $record): self
    {
        $json = json_encode(
            self::canonical($record),
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION,
        );

        return new self(hash('sha256', $json));
    }

    /**
     * Recursively sort associative keys so key order cannot change the hash.
     *
     * Sequential lists keep their order; associative arrays sort by string key.
     *
     * @param mixed $value Value to canonicalise.
     * @return mixed Canonical value.
     */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $out = [];

        foreach ($value as $key => $item) {
            $out[$key] = self::canonical($item);
        }

        if (! array_is_list($out)) {
            ksort($out, SORT_STRING);
        }

        return $out;
    }
}
