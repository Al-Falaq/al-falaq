<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Astro\Strategies;

use AlFalaq\AlFalaq\SharedKernel\Contracts\RefractionModel;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Pinned standard horizon refraction model (-50/60 degrees).
 *
 * The literal below is the pinned value of SharesSolarTheory::SUNSET_DEPRESSION_DEG;
 * the trait is not imported here so this strategy carries no unrelated helpers.
 * Pressure/temperature scaling and its no-source qualification are documented
 * once in `docs/user/api-reference.md` under `SharedKernel\Contracts\RefractionModel`.
 *
 * @internal Owned by the internal solar engine; userland goes through Prayer.
 */
final class StandardRefraction implements RefractionModel
{
    /**
     * Refraction at the horizon, scaled by station pressure and temperature.
     *
     * The true-altitude argument is intentionally unused: this pinned model is
     * anchored at the horizon. A future source-backed model may use altitude.
     * At ObservationConditions::standard() both scale factors are exactly 1.0,
     * so the correction is exactly -50/60 — the frozen shipped default. See
     * `docs/user/api-reference.md` for the canonical scaling statement and its
     * no-source qualification.
     *
     * @param float $trueAltitudeDeg True solar altitude in degrees (unused by this horizon-anchored model).
     * @param ObservationConditions $conditions Validated observer conditions.
     * @return float Refraction correction in degrees.
     */
    public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float
    {
        $kelvin = 273.15 + $conditions->temperatureC;

        if (! is_finite($kelvin) || $kelvin <= 0.0) {
            throw new ValidationException(sprintf(
                'Invalid temperatureC %.4f: absolute temperature must be finite and positive.',
                $conditions->temperatureC,
            ));
        }

        return (-50.0 / 60.0)
            * ($conditions->pressureHpa / 1010.0)
            * (283.15 / $kelvin);
    }
}
