<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Magnetic compass heading derived from the immutable true-north Qibla bearing.
 *
 * This is a caller-supplied-declination compass heading, never "the Qibla
 * bearing": `QiblaResult::direction` stays the true-north geodetic answer and
 * no rounding is applied to that bearing or to its magnetic sibling. The
 * payload records the caller's declination model identity, epoch, validity
 * range and uncertainty verbatim and carries no `status` or `unavailable`
 * outcome state.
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
     * Bind one validated magnetic heading to its caller-supplied declination.
     *
     * @param float $headingDegrees Magnetic compass heading in [0, 360), no rounding applied.
     * @param MagneticDeclination $declination Caller-supplied east-positive declination with provenance.
     */
    public function __construct(
        public float $headingDegrees,
        public MagneticDeclination $declination,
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
        return new SchemaId(self::SCHEMA_ID, '1.0');
    }

    /**
     * Canonical JSON-safe magnetic heading payload with explicit reference labels.
     *
     * @return array{
     *     heading_degrees: float,
     *     heading_reference: 'magnetic',
     *     derived_from: 'qibla_true_north',
     *     model_id: string,
     *     epoch: float,
     *     valid_range: array{from: float, to: float},
     *     uncertainty_degrees: float,
     * } Payload with magnetic reference labels and caller model facts, no status key.
     */
    public function toArray(): array
    {
        return [
            'heading_degrees' => $this->headingDegrees,
            'heading_reference' => self::HEADING_REFERENCE,
            'derived_from' => self::DERIVED_FROM,
            'model_id' => $this->declination->modelId,
            'epoch' => $this->declination->epoch,
            'valid_range' => [
                'from' => $this->declination->validFrom,
                'to' => $this->declination->validTo,
            ],
            'uncertainty_degrees' => $this->declination->uncertaintyDegrees,
        ];
    }
}
