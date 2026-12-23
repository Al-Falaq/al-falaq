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
 * One apparent geocentric elongation/illumination sample at a UTC instant.
 *
 * Elongation and illuminated fraction are geometric facts of the ephemeris,
 * never a visibility verdict; atmosphere assumptions are declared explicitly.
 */
final readonly class IlluminationSample implements SerializesToSchema
{
    use ValidatesFinite;
    use ValidatesMoonPayloads;

    private const SCHEMA_ID = 'alfalaq.moon.series';
    private const REFERENCE_FRAME = 'apparent_geocentric';
    private const TIME_SCALE = 'utc';
    private const DEFAULT_HORIZON_ASSUMPTION = 'none_geocentric';

    /**
     * Bind one validated illumination sample.
     *
     * @param \DateTimeImmutable $instantUtc Zero-offset UTC sampling instant.
     * @param float $elongationDeg Sun–moon elongation in degrees (finite).
     * @param float $illuminatedFraction Illuminated fraction in [0, 1].
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @param string $horizonAssumption Non-blank description of the horizon/frame assumption.
     */
    public function __construct(
        public \DateTimeImmutable $instantUtc,
        public float $elongationDeg,
        public float $illuminatedFraction,
        public ObservationConditions $conditions,
        public string $horizonAssumption = self::DEFAULT_HORIZON_ASSUMPTION,
    ) {
        self::assertUtc($instantUtc, 'instantUtc');
        self::assertFinite($elongationDeg, 'elongationDeg');
        self::assertFinite($illuminatedFraction, 'illuminatedFraction');

        if ($illuminatedFraction < 0.0 || $illuminatedFraction > 1.0) {
            throw new ValidationException('Invalid illuminatedFraction: expected a finite fraction in [0, 1].');
        }

        self::assertText($horizonAssumption, 'horizonAssumption');
    }

    /**
     * Deterministic fixture payload for tests and schema examples.
     *
     * @return self Sample illumination point at standard conditions.
     */
    public static function sample(): self
    {
        return new self(
            instantUtc: new \DateTimeImmutable('2025-03-01T12:00:00+00:00'),
            elongationDeg: 18.75,
            illuminatedFraction: 0.048,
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
     * Canonical JSON-safe illumination sample payload.
     *
     * @return array<string, mixed> Payload with explicit fingerprint keys.
     */
    public function toArray(): array
    {
        return [
            'instant_utc' => $this->instantUtc->format('Y-m-d\TH:i:sP'),
            'elongation_deg' => $this->elongationDeg,
            'illuminated_fraction' => $this->illuminatedFraction,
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
