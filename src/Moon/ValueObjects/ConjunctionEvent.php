<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\ValueObjects;

use AlFalaq\AlFalaq\Moon\Traits\ValidatesMoonPayloads;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Apparent geocentric sun–moon conjunction within an explicit UTC window.
 *
 * A missing conjunction carries `null_behavior = no_conjunction_in_window`
 * instead of a fabricated instant. `time_scale: utc` describes the emitted UTC
 * instants; this payload carries no ΔT field or TT ephemeris assumption.
 */
final readonly class ConjunctionEvent implements SerializesToSchema
{
    use ValidatesFinite;
    use ValidatesMoonPayloads;

    private const SCHEMA_ID = 'alfalaq.moon.conjunction';
    private const REFERENCE_FRAME = 'apparent_geocentric';
    private const TIME_SCALE = 'utc';
    private const DEFAULT_HORIZON_ASSUMPTION = 'none_geocentric';

    /**
     * Bind one validated conjunction search result.
     *
     * @param \DateTimeImmutable $windowStartUtc Zero-offset UTC window start.
     * @param \DateTimeImmutable $windowEndUtc Zero-offset UTC window end.
     * @param \DateTimeImmutable|null $conjunctionUtc Zero-offset UTC conjunction instant, or null.
     * @param float|null $minimumSeparationDeg Minimum sun–moon separation in degrees, or null.
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @param string $horizonAssumption Non-blank description of the horizon/frame assumption.
     */
    public function __construct(
        public \DateTimeImmutable $windowStartUtc,
        public \DateTimeImmutable $windowEndUtc,
        public ?\DateTimeImmutable $conjunctionUtc,
        public ?float $minimumSeparationDeg,
        public ObservationConditions $conditions,
        public string $horizonAssumption = self::DEFAULT_HORIZON_ASSUMPTION,
    ) {
        self::assertUtc($windowStartUtc, 'windowStartUtc');
        self::assertUtc($windowEndUtc, 'windowEndUtc');
        if ($windowStartUtc > $windowEndUtc) {
            throw new ValidationException('Invalid conjunction window: windowStartUtc must not exceed windowEndUtc.');
        }

        if ($conjunctionUtc !== null) {
            self::assertUtc($conjunctionUtc, 'conjunctionUtc');

            if ($conjunctionUtc < $windowStartUtc || $conjunctionUtc > $windowEndUtc) {
                throw new ValidationException('Invalid conjunctionUtc: must lie within the conjunction window.');
            }
        }

        if ($minimumSeparationDeg !== null) {
            self::assertFinite($minimumSeparationDeg, 'minimumSeparationDeg');

            if ($minimumSeparationDeg < 0.0 || $minimumSeparationDeg > 180.0) {
                throw new ValidationException('Invalid minimumSeparationDeg: expected finite degrees in [0, 180].');
            }
        }

        if (($conjunctionUtc === null) !== ($minimumSeparationDeg === null)) {
            throw new ValidationException('Invalid conjunction: conjunctionUtc and minimumSeparationDeg must be both null or both populated.');
        }

        self::assertText($horizonAssumption, 'horizonAssumption');
    }

    /**
     * Deterministic fixture payload for tests and schema examples.
     *
     * @return self Sample conjunction event at standard conditions.
     */
    public static function sample(): self
    {
        return new self(
            windowStartUtc: new \DateTimeImmutable('2025-03-01T00:00:00+00:00'),
            windowEndUtc: new \DateTimeImmutable('2025-03-31T00:00:00+00:00'),
            conjunctionUtc: new \DateTimeImmutable('2025-03-29T10:47:00+00:00'),
            minimumSeparationDeg: 0.21,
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
     * Canonical JSON-safe conjunction payload.
     *
     * @return array<string, mixed> Payload with explicit fingerprint keys.
     */
    public function toArray(): array
    {
        return [
            'window_start_utc' => $this->windowStartUtc->format('Y-m-d\TH:i:sP'),
            'window_end_utc' => $this->windowEndUtc->format('Y-m-d\TH:i:sP'),
            'conjunction_utc' => $this->conjunctionUtc?->format('Y-m-d\TH:i:sP'),
            'minimum_separation_deg' => $this->minimumSeparationDeg,
            'reference_frame' => self::REFERENCE_FRAME,
            'time_scale' => self::TIME_SCALE,
            'horizon_assumption' => $this->horizonAssumption,
            'null_behavior' => $this->conjunctionUtc === null ? 'no_conjunction_in_window' : 'none',
            'refraction_model' => $this->conditions->refractionModelId,
            'pressure_hpa' => $this->conditions->pressureHpa,
            'temperature_c' => $this->conditions->temperatureC,
        ];
    }
}
