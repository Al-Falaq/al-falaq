<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\ValueObjects;

use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Magnetic compass heading derived from the immutable true-north Qibla bearing.
 *
 * This is a magnetic-reference heading, never "the Qibla bearing"; the full
 * geomagnetic evaluation evidence is nested verbatim, including model/data
 * identity and optional assessments. No rounding or status key is emitted.
 */
final readonly class MagneticHeading implements SerializesToSchema
{
    use ValidatesFinite;

    /** Canonical payload schema id. */
    private const SCHEMA_ID = 'alfalaq.magnetic_heading';

    /** Explicit reference-frame label: never the true-north Qibla bearing. */
    private const HEADING_REFERENCE = 'magnetic';

    /** Explicit derivation label pointing at the unchanged true-north bearing. */
    private const DERIVED_FROM = 'qibla_true_north';

    /**
     * Bind one validated magnetic heading to its supporting evaluation.
     *
     * @param float $headingDegrees Magnetic compass heading in [0, 360), no rounding applied.
     * @param GeomagneticEvaluation $evaluation Complete NED field and provenance evidence.
     */
    public function __construct(
        public float $headingDegrees,
        public GeomagneticEvaluation $evaluation,
    ) {
        self::assertFinite($headingDegrees, 'headingDegrees');

        if ($headingDegrees < 0.0 || $headingDegrees >= 360.0) {
            throw new ValidationException('Invalid headingDegrees: expected a finite value in [0, 360).');
        }
    }

    /**
     * Versioned identity of this payload's schema.
     *
     * @return SchemaId Stable id and payload version.
     */
    public function schemaId(): SchemaId
    {
        return new SchemaId(self::SCHEMA_ID, '2.0');
    }

    /**
     * Canonical JSON-safe `alfalaq.magnetic_heading` 2.0 payload.
     *
     * @return array{
     *     heading_degrees: float,
     *     heading_reference: 'magnetic',
     *     derived_from: 'qibla_true_north',
     *     evaluation: array<string, mixed>,
     * } Payload with magnetic reference labels and the verbatim evaluation evidence.
     */
    public function toArray(): array
    {
        return [
            'heading_degrees' => $this->headingDegrees,
            'heading_reference' => self::HEADING_REFERENCE,
            'derived_from' => self::DERIVED_FROM,
            'evaluation' => $this->evaluation->toArray(),
        ];
    }
}
