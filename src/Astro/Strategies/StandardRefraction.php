<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Astro\Strategies;

use AlFalaq\AlFalaq\SharedKernel\Contracts\RefractionModel;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Pinned standard horizon refraction model (-50/60 degrees).
 *
 * The literal below is the pinned value of SharesSolarTheory::SUNSET_DEPRESSION_DEG;
 * the trait is not imported here so this strategy carries no unrelated helpers.
 * The pressure/temperature multiplier is a first-order air-density scaling of
 * that pinned horizon depression around the documented 1010 hPa / 10 °C
 * baseline (283 K), not an independent refraction publication or a new
 * `solar.refraction.<model>` revision; its numeric authority remains an open
 * no-source finding for PR 8's validation ledger (PR 1 ADR).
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
     * so the correction is exactly -50/60 — the frozen shipped default. The
     * factor `(P/1010) * (283/(273+T))` is only a first-order air-density
     * scaling of the pinned -50/60 around the 1010 hPa / 10 °C (283 K)
     * baseline: it is NOT an independent refraction publication and does not
     * introduce a `solar.refraction.<model>` revision. Its numeric authority
     * remains an open no-source finding in the PR 1 ADR, carried into PR 8's
     * validation ledger.
     *
     * @param float $trueAltitudeDeg True solar altitude in degrees (unused by this horizon-anchored model).
     * @param ObservationConditions $conditions Validated observer conditions.
     * @return float Refraction correction in degrees.
     */
    public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float
    {
        return (-50.0 / 60.0)
            * ($conditions->pressureHpa / 1010.0)
            * (283.0 / (273.0 + $conditions->temperatureC));
    }
}
