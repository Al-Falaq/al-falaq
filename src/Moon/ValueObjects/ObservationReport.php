<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\ValueObjects;

use AlFalaq\AlFalaq\Moon\Traits\ValidatesMoonPayloads;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Caller-supplied crescent observation evidence, never an authority verdict.
 *
 * A report records who observed, when, where and under which criterion id.
 * It carries no visibility flag, decision, status or authority announcement:
 * an observation is evidence, not a claim of religious authority.
 */
final readonly class ObservationReport implements SerializesToSchema
{
    use ValidatesMoonPayloads;

    private const SCHEMA_ID = 'alfalaq.observation_report';
    private const REFERENCE_FRAME = 'caller_supplied';
    private const TIME_SCALE = 'utc';

    /**
     * Bind one validated caller observation report.
     *
     * @param string $source Non-blank caller source identity.
     * @param \DateTimeImmutable $observedAtUtc Zero-offset UTC observation instant.
     * @param string $location Non-blank caller location label.
     * @param string $criterionId Non-blank criterion identity under which the report was interpreted.
     * @param string $note Optional caller note; may be empty.
     */
    public function __construct(
        public string $source,
        public \DateTimeImmutable $observedAtUtc,
        public string $location,
        public string $criterionId,
        public string $note = '',
    ) {
        self::assertText($source, 'source');
        self::assertText($location, 'location');
        self::assertText($criterionId, 'criterionId');

        self::assertUtc($observedAtUtc, 'observedAtUtc');
    }

    /**
     * Deterministic fixture payload for tests and schema examples.
     *
     * @return self Sample caller observation report.
     */
    public static function sample(): self
    {
        return new self(
            source: 'caller.observation.local',
            observedAtUtc: new \DateTimeImmutable('2025-03-01T18:10:00+00:00'),
            location: 'Kuala Lumpur',
            criterionId: 'moon.criterion.odeh',
            note: 'Caller-supplied sighting evidence; no authority claim.',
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
     * Canonical JSON-safe caller evidence payload.
     *
     * @return array<string, mixed> Payload with explicit fingerprint keys and no verdict keys.
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'observed_at_utc' => $this->observedAtUtc->format('Y-m-d\TH:i:sP'),
            'location' => $this->location,
            'criterion_id' => $this->criterionId,
            'note' => $this->note,
            'reference_frame' => self::REFERENCE_FRAME,
            'time_scale' => self::TIME_SCALE,
            'horizon_assumption' => 'caller_supplied',
            'null_behavior' => 'none',
        ];
    }
}
