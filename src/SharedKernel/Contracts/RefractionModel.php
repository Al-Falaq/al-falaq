<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Driven port for atmospheric refraction of solar rise/set geometry.
 *
 * A model turns a true (unrefracted) solar altitude plus the caller's
 * observation conditions into a correction in degrees. The shipped standard
 * conditions must reproduce the library's frozen default exactly, so opting
 * in with them never changes numeric output.
 */
interface RefractionModel
{
    /**
     * Refraction correction in degrees for one true solar altitude.
     *
     * @param float $trueAltitudeDeg True solar altitude in degrees.
     * @param ObservationConditions $conditions Validated observer conditions.
     * @return float Correction in degrees to apply to the true altitude.
     */
    public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float;
}
