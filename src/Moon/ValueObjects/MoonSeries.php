<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\ValueObjects;

use AlFalaq\AlFalaq\Moon\Traits\ValidatesMoonPayloads;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Regular apparent geocentric illumination series over an explicit UTC span.
 *
 * The sampling interval is published in both a stable string label and an
 * integer minute count; sample payloads are emitted verbatim with their own
 * fingerprints so a series never hides its sampling policy.
 */
final readonly class MoonSeries implements SerializesToSchema
{
    use ValidatesMoonPayloads;

    private const SCHEMA_ID = 'alfalaq.moon.series';
    private const REFERENCE_FRAME = 'apparent_geocentric';
    private const TIME_SCALE = 'utc';
    private const DEFAULT_HORIZON_ASSUMPTION = 'none_geocentric';

    /**
     * Bind one validated illumination series.
     *
     * @param \DateTimeImmutable $startUtc Zero-offset UTC series start.
     * @param \DateTimeImmutable $endUtc Zero-offset UTC series end.
     * @param int $samplingIntervalMinutes Positive whole-minute sampling interval.
     * @param non-empty-list<IlluminationSample> $samples Ordered illumination samples at exact interval.
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @param string $horizonAssumption Non-blank description of the horizon/frame assumption.
     */
    public function __construct(
        public \DateTimeImmutable $startUtc,
        public \DateTimeImmutable $endUtc,
        public int $samplingIntervalMinutes,
        public array $samples,
        public ObservationConditions $conditions,
        public string $horizonAssumption = self::DEFAULT_HORIZON_ASSUMPTION,
    ) {
        self::assertUtc($startUtc, 'startUtc');
        self::assertUtc($endUtc, 'endUtc');
        if ($startUtc > $endUtc) {
            throw new ValidationException('Invalid moon series: startUtc must not exceed endUtc.');
        }

        if ($samplingIntervalMinutes <= 0) {
            throw new ValidationException('Invalid samplingIntervalMinutes: expected a positive integer.');
        }

        if ($samples === [] || ! array_is_list($samples)) {
            throw new ValidationException('Invalid samples: expected a non-empty list of IlluminationSample.');
        }

        $previousInstant = null;

        foreach ($samples as $index => $sample) {
            if (! $sample instanceof IlluminationSample) {
                throw new ValidationException(sprintf('Invalid samples[%d]: expected IlluminationSample.', $index));
            }

            if ($sample->instantUtc < $startUtc || $sample->instantUtc > $endUtc) {
                throw new ValidationException(sprintf('Invalid samples[%d]: instantUtc must lie within the series span.', $index));
            }

            if ($previousInstant !== null) {
                $expected = $previousInstant->add(new \DateInterval('PT' . $samplingIntervalMinutes . 'M'));

                if ($sample->instantUtc->format('U.u') !== $expected->format('U.u')) {
                    throw new ValidationException(sprintf('Invalid samples[%d]: consecutive samples must advance by exactly %d minutes.', $index, $samplingIntervalMinutes));
                }
            }

            $previousInstant = $sample->instantUtc;
        }

        self::assertText($horizonAssumption, 'horizonAssumption');
    }

    /**
     * Ordered illumination samples of this series.
     *
     * @return non-empty-list<IlluminationSample> Samples at the declared cadence.
     */
    public function samples(): array
    {
        return $this->samples;
    }

    /**
     * Deterministic fixture payload for tests and schema examples.
     *
     * @return self Sample series with two hourly illumination points.
     */
    public static function sample(): self
    {
        return new self(
            startUtc: new \DateTimeImmutable('2025-03-01T12:00:00+00:00'),
            endUtc: new \DateTimeImmutable('2025-03-01T13:00:00+00:00'),
            samplingIntervalMinutes: 60,
            samples: [
                new IlluminationSample(
                    instantUtc: new \DateTimeImmutable('2025-03-01T12:00:00+00:00'),
                    elongationDeg: 18.75,
                    illuminatedFraction: 0.048,
                    conditions: ObservationConditions::standard(),
                ),
                new IlluminationSample(
                    instantUtc: new \DateTimeImmutable('2025-03-01T13:00:00+00:00'),
                    elongationDeg: 19.12,
                    illuminatedFraction: 0.051,
                    conditions: ObservationConditions::standard(),
                ),
            ],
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
     * Canonical JSON-safe illumination series payload.
     *
     * @return array<string, mixed> Payload with explicit fingerprint keys.
     */
    public function toArray(): array
    {
        $rows = [];

        foreach ($this->samples as $sample) {
            $rows[] = $sample->toArray();
        }

        return [
            'start_utc' => $this->startUtc->format('Y-m-d\TH:i:sP'),
            'end_utc' => $this->endUtc->format('Y-m-d\TH:i:sP'),
            'sampling_interval' => $this->samplingIntervalMinutes . '_minutes',
            'sampling_interval_minutes' => $this->samplingIntervalMinutes,
            'samples' => $rows,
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
