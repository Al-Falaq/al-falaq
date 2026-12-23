<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\Services;

use AlFalaq\AlFalaq\Qibla\Contracts\GeodesyCalculator;
use AlFalaq\AlFalaq\Qibla\Strategies\SphericalCalculator;
use AlFalaq\AlFalaq\Qibla\Strategies\Wgs84KarneyCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationMetadata;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationOutcome;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaDiagnostics;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Enums\CalculationContext;
use AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind;
use AlFalaq\AlFalaq\SharedKernel\Traits\ResolvesCalculationSources;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Applicability;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationMetadata;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ModelApplicability;

/**
 * Qibla entry point; geodesy injected, default = spherical (M2).
 */
final class QiblaCalculator
{
    use ResolvesCalculationSources;

    /**
     * Distance threshold in km for the documented near-antipodal band (~0.7° from Makkah's antipode).
     *
     * Derived from the spherical model: π · 6371.0088 km ≈ 20015.114 km at the
     * antipode, minus 0.7° · π/180 · 6371.0088 km ≈ 77.84 km, giving ≈ 19937.27 km
     * (rounded to 19937.3 km). On WGS84/Karney the antipodal distance is
     * ≈ 20003.93 km, so the same threshold corresponds to ≈ 0.6° — within the
     * same documented "~0.7°" band on both geodesies.
     */
    private const NEAR_ANTIPODAL_DISTANCE_KM = 19937.3;

    /** Documented bearing precision in degrees (no rounding is applied). */
    private const BEARING_PRECISION_DEGREES = 1e-9;

    /** Documented solver convergence residual in degrees: inverse() returns a finite bearing/distance or throws, with no iterative residual. */
    private const CONVERGENCE_DEGREES = 0.0;

    /**
     * Inject the geodesic algorithm (factories are the easy path).
     *
     * @param GeodesyCalculator $geodesy Algorithm; see default()/wgs84().
     */
    public function __construct(private readonly GeodesyCalculator $geodesy) {}

    /**
     * Spherical-earth calculator (fast default, Todhunter/haversine).
     *
     * @return self Wired with SphericalCalculator.
     */
    public static function default(): self
    {
        return new self(new SphericalCalculator());
    }

    /**
     * WGS84/Karney calculator (precise opt-in, M2 spike).
     *
     * @return self Wired with Wgs84KarneyCalculator.
     */
    public static function wgs84(): self
    {
        return new self(new Wgs84KarneyCalculator());
    }

    /**
     * Expose the injected geodesy (introspection/testing).
     *
     * @return GeodesyCalculator The wired algorithm.
     */
    public function geodesy(): GeodesyCalculator
    {
        return $this->geodesy;
    }

    /**
     * Compute Qibla direction + distance for one location (M2).
     *
     * @param Coordinates|array{0: mixed, 1: mixed} $coordinates VO or [lat, lon] pair.
     * @return QiblaResult Bearing [0,360) and distance in km.
     */
    public function calculate(Coordinates|array $coordinates): QiblaResult
    {
        return $this->solve(self::normalize($coordinates))[0];
    }

    /**
     * Compute the result plus the provenance that explains which geodesy ran.
     *
     * Shares solve() with calculate(); the numeric path cannot drift.
     *
     * @param Coordinates|array{0: mixed, 1: mixed} $coordinates VO or [lat, lon] pair.
     * @return QiblaCalculationOutcome Result plus provenance.
     */
    public function calculateWithMetadata(Coordinates|array $coordinates): QiblaCalculationOutcome
    {
        $observer = self::normalize($coordinates);
        $warnings = [];
        $geodesySource = self::componentSource($this->geodesy, 'geodesy', $warnings);
        $sources = [$geodesySource];

        $applicability = new Applicability(
            ApplicabilityState::SUPPORTED,
            [new ModelApplicability(
                $geodesySource->id,
                ApplicabilityState::SUPPORTED,
                'global',
                null,
                null,
                'Near-antipodal diagnostics are reported in the additive diagnostics key.',
            )],
            [
                'heading_reference' => 'true_north',
                'magnetic_declination_degrees' => null,
            ],
            DecisionKind::NONE,
        );

        [$result, $diagnostics] = $this->solve($observer);

        return new QiblaCalculationOutcome(
            $result,
            new QiblaCalculationMetadata(
                CalculationMetadata::create(CalculationContext::QIBLA, $warnings, $sources, null, $applicability),
                $observer,
            ),
            $diagnostics,
        );
    }

    /**
     * One numeric solve, shared by calculate() and calculateWithMetadata().
     *
     * Diagnostics come from the same inverse trace as the result; no second
     * solve and no clock read.
     *
     * @param Coordinates $observer Normalized observer location.
     * @return array{QiblaResult, QiblaDiagnostics} Result and solver diagnostics.
     */
    private function solve(Coordinates $observer): array
    {
        $solved = $this->geodesy->inverse($observer);
        $result = new QiblaResult($solved['direction'], $solved['distanceKm']);
        $diagnostics = new QiblaDiagnostics(
            self::CONVERGENCE_DEGREES,
            $result->distanceKm >= self::NEAR_ANTIPODAL_DISTANCE_KM,
            self::BEARING_PRECISION_DEGREES,
        );

        return [$result, $diagnostics];
    }

    /**
     * Normalize the two accepted input forms.
     *
     * @param Coordinates|array{0: mixed, 1: mixed} $coordinates VO or [lat, lon] pair.
     * @return Coordinates Validated observer location.
     */
    private static function normalize(Coordinates|array $coordinates): Coordinates
    {
        return $coordinates instanceof Coordinates ? $coordinates : Coordinates::fromArray($coordinates);
    }
}
