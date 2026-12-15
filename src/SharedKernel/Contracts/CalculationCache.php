<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;

/**
 * Caller-owned cache port; the core ships no implementation and no global state.
 */
interface CalculationCache
{
    /**
     * Return a cached value or null for a miss.
     *
     * @param CacheKey $key Deterministic key.
     * @return mixed Cached value, or null on a miss.
     */
    public function get(CacheKey $key): mixed;

    /**
     * Store a value under a deterministic key.
     *
     * @param CacheKey $key Deterministic key.
     * @param mixed $value Value to store.
     * @return void
     */
    public function put(CacheKey $key, mixed $value): void;
}
