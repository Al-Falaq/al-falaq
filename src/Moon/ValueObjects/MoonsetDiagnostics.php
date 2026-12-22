<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\ValueObjects;

use AlFalaq\AlFalaq\Moon\Traits\ValidatesMoonPayloads;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Apparent geocentric moonset diagnostics for one civil date and observer.
 *
 * A day with no moonset reports `null_behavior = undefined_no_moonset` rather
 * than inventing an instant; atmosphere assumptions are carried verbatim from
 * the PR 2 `ObservationConditions` seam.
 */
final readonly class MoonsetDiagnostics implements SerializesToSchema
{
    use ValidatesFinite;
    use ValidatesMoonPayloads;

    private const SCHEMA_ID = 'alfalaq.moon.moonset_diagnostics';
    private const REFERENCE_FRAME = 'apparent_geocentric';
    private const TIME_SCALE = 'utc';
    private const DEFAULT_HORIZON_ASSUMPTION = 'refraction_standard_-0.8333_deg';

    /**
     * Bind one validated moonset diagnostic.
     *
     * @param CivilDate $date Caller's civil date for the moonset search.
     * @param Coordinates $coordinates Observer coordinates in degrees.
     * @param \DateTimeImmutable|null $moonsetUtc Zero-offset UTC moonset instant, or null.
     * @param float $deltaTSeconds TT−UT1 seconds applied to the ephemeris (finite).
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @param string $horizonAssumption Non-blank description of the horizon/refraction assumption.
     */
    public function __construct(
        public CivilDate $date,
        public Coordinates $coordinates,
        public ?\DateTimeImmutable $moonsetUtc,
        public float $deltaTSeconds,
        public ObservationConditions $conditions,
        public string $horizonAssumption = self::DEFAULT_HORIZON_ASSUMPTION,
    ) {
        if ($moonsetUtc !== null) {
            self::assertUtc($moonsetUtc, 'moonsetUtc');
        }

        self::assertFinite($deltaTSeconds, 'deltaTSeconds');
        self::assertText($horizonAssumption, 'horizonAssumption');
    }

    /**
     * Deterministic fixture payload for tests and schema examples.
     *
     * @return self Sample moonset diagnostics at standard conditions.
     */
    public static function sample(): self
    {
        return new self(
            date: CivilDate::fromYmd(2025, 3, 1),
            coordinates: Coordinates::fromDegrees(3.139, 101.6869),
            moonsetUtc: new \DateTimeImmutable('2025-03-01T20:14:00+00:00'),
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
     * Canonical JSON-safe moonset diagnostics payload.
     *
     * @return array<string, mixed> Payload with explicit fingerprint keys.
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date->isoformat(),
            'latitude' => $this->coordinates->latitude,
            'longitude' => $this->coordinates->longitude,
            'moonset_utc' => $this->moonsetUtc?->format('Y-m-d\TH:i:sP'),
            'delta_t_seconds' => $this->deltaTSeconds,
            'reference_frame' => self::REFERENCE_FRAME,
            'time_scale' => self::TIME_SCALE,
            'horizon_assumption' => $this->horizonAssumption,
            'null_behavior' => $this->moonsetUtc === null ? 'undefined_no_moonset' : 'none',
            'refraction_model' => $this->conditions->refractionModelId,
            'pressure_hpa' => $this->conditions->pressureHpa,
            'temperature_c' => $this->conditions->temperatureC,
        ];
    }
}
