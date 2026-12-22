<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Contracts;

use AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue;

/**
 * Driven port supplying ΔT (TT − UT1) for a decimal year.
 *
 * Callers own the revision identity and calibrated range of the value they
 * return; the crescent calculator uses the seconds and reports the identity,
 * range and applicability through provenance. Implement this port to supply a
 * different dataset without modifying the lunar orchestrator.
 */
interface DeltaTProvider
{
    /**
     * Resolve ΔT for one decimal year.
     *
     * @param float $decimalYear Fractional calendar year (e.g. 2026.5).
     * @return DeltaTValue Validated ΔT seconds plus revision identity and applicability.
     */
    public function forDecimalYear(float $decimalYear): DeltaTValue;
}
