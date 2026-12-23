<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * Additive solver diagnostics for one Qibla calculation (payload 1.1).
 *
 * `convergenceDegrees` is the fixed `0.0` port-level convergence value in
 * degrees, not a measured iterative residual: `GeodesyCalculator::inverse()`
 * exposes a finite solved bearing and distance or throws. `nearAntipodal` reports whether
 * the solved distance falls in the documented near-antipodal band (within
 * ~0.7° of Makkah's antipode, where small position changes can swing the
 * bearing: distance >= 19937.3 km, i.e. π · 6371.0088 − 0.7° · π/180 · 6371.0088
 * ≈ 19937.27 km on the spherical model and ≈ 0.6° on WGS84/Karney).
 * `bearingPrecisionDegrees` is the documented bearing precision (1e-9°);
 * no rounding is applied to `QiblaResult::direction`. Diagnostics add no
 * status or warning code.
 */
final readonly class QiblaDiagnostics
{
    use ValidatesFinite;

    /**
     * Bind validated solver diagnostics.
     *
     * @param float $convergenceDegrees Fixed port-level convergence value in degrees, finite in [0, 360].
     * @param bool $nearAntipodal True when the solved distance is near Makkah's antipode.
     * @param float $bearingPrecisionDegrees Documented bearing precision in degrees, finite >= 0.
     */
    public function __construct(
        public float $convergenceDegrees,
        public bool $nearAntipodal,
        public float $bearingPrecisionDegrees = 1e-9,
    ) {
        $convergence = self::assertFinite($this->convergenceDegrees, 'convergenceDegrees');
        $precision = self::assertFinite($this->bearingPrecisionDegrees, 'bearingPrecisionDegrees');

        if ($convergence < 0.0 || $convergence > 360.0) {
            throw new ValidationException(sprintf(
                'Invalid convergenceDegrees %.6g: expected finite degrees in [0, 360].',
                $convergence,
            ));
        }

        if ($precision < 0.0) {
            throw new ValidationException(sprintf(
                'Invalid bearingPrecisionDegrees %.6g: expected finite degrees >= 0.',
                $precision,
            ));
        }
    }

    /**
     * Wire shape: convergence, near-antipodal flag, bearing precision.
     *
     * @return array{convergence_degrees: float, near_antipodal: bool, bearing_precision_degrees: float}
     */
    public function toArray(): array
    {
        return [
            'convergence_degrees' => $this->convergenceDegrees,
            'near_antipodal' => $this->nearAntipodal,
            'bearing_precision_degrees' => $this->bearingPrecisionDegrees,
        ];
    }
}
