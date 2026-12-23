<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\ValueObjects;

use AlFalaq\AlFalaq\Moon\Traits\ValidatesMoonPayloads;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Topocentric apparent lunar position at one explicit UTC instant.
 *
 * The payload declares its reference frame, time scale, horizon/atmosphere
 * assumptions and null behavior explicitly. `time_scale: utc` describes the
 * emitted instant; the TT/ΔT ephemeris correction is carried by
 * `delta_t_seconds`, never hidden in the horizon assumption string.
 */
final readonly class SkyPosition implements SerializesToSchema
{
    use ValidatesFinite;
    use ValidatesMoonPayloads;

    private const SCHEMA_ID = 'alfalaq.moon.sky_position';
    private const REFERENCE_FRAME = 'topocentric';
    private const TIME_SCALE = 'utc';
    private const DEFAULT_HORIZON_ASSUMPTION = 'refraction_standard_-0.8333_deg';

    /**
     * Bind one validated topocentric lunar position.
     *
     * @param \DateTimeImmutable $instantUtc Zero-offset UTC instant of the position.
     * @param Coordinates $coordinates Observer coordinates in degrees.
     * @param float $altitudeDeg Apparent altitude in degrees (finite).
     * @param float $azimuthDeg Azimuth in degrees from true north (finite).
     * @param float $deltaTSeconds TT−UT1 seconds applied to the ephemeris (finite).
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @param string $horizonAssumption Non-blank description of the horizon/refraction assumption.
     */
    public function __construct(
        public \DateTimeImmutable $instantUtc,
        public Coordinates $coordinates,
        public float $altitudeDeg,
        public float $azimuthDeg,
        public float $deltaTSeconds,
        public ObservationConditions $conditions,
        public string $horizonAssumption = self::DEFAULT_HORIZON_ASSUMPTION,
    ) {
        self::assertUtc($instantUtc, 'instantUtc');
        self::assertFinite($altitudeDeg, 'altitudeDeg');
        self::assertFinite($azimuthDeg, 'azimuthDeg');
        self::assertFinite($deltaTSeconds, 'deltaTSeconds');
        self::assertText($horizonAssumption, 'horizonAssumption');
    }

    /**
     * Deterministic fixture payload for tests and schema examples.
     *
     * @return self Sample topocentric position at standard conditions.
     */
    public static function sample(): self
    {
        return new self(
            instantUtc: new \DateTimeImmutable('2025-03-01T18:00:00+00:00'),
            coordinates: Coordinates::fromDegrees(3.139, 101.6869),
            altitudeDeg: 12.345,
            azimuthDeg: 265.432,
            deltaTSeconds: 69.184,
            conditions: ObservationConditions::standard(),
        );
    }

    /**
     * Versioned identity of this payload's schema.
     *
     * @return SchemaId Stable id and payload version.
     */
    public function schemaId(): SchemaId
    {
        return new SchemaId(self::SCHEMA_ID, '1.0');
    }

    /**
     * Canonical JSON-safe topocentric position payload.
     *
     * @return array{
     *     instant_utc: string,
     *     latitude: float,
     *     longitude: float,
     *     altitude_deg: float,
     *     azimuth_deg: float,
     *     delta_t_seconds: float,
     *     reference_frame: string,
     *     time_scale: string,
     *     horizon_assumption: string,
     *     null_behavior: string,
     *     refraction_model: string,
     *     pressure_hpa: float,
     *     temperature_c: float,
     * } Payload with explicit fingerprint keys.
     */
    public function toArray(): array
    {
        return [
            'instant_utc' => $this->instantUtc->format('Y-m-d\TH:i:sP'),
            'latitude' => $this->coordinates->latitude,
            'longitude' => $this->coordinates->longitude,
            'altitude_deg' => $this->altitudeDeg,
            'azimuth_deg' => $this->azimuthDeg,
            'delta_t_seconds' => $this->deltaTSeconds,
            'reference_frame' => self::REFERENCE_FRAME,
            'time_scale' => self::TIME_SCALE,
            'horizon_assumption' => $this->horizonAssumption,
            'null_behavior' => 'none',
            'refraction_model' => $this->conditions->refractionModelId,
            'pressure_hpa' => $this->conditions->pressureHpa,
            'temperature_c' => $this->conditions->temperatureC,
        ];
    }
}
