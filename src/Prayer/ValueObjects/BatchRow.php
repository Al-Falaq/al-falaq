<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\ValueObjects;

use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * One batch row: either an outcome or a documented per-day failure.
 *
 * A failure row intentionally carries no CalculationStatus and no
 * applicability block; `unavailable` remains a documentation state.
 */
final readonly class BatchRow implements SerializesToSchema
{
    /**
     * Bind one row; use the named factories.
     *
     * @param CivilDate $date Requested civil date.
     * @param Coordinates $coordinates Requested observer location.
     * @param PrayerCalculationOutcome|null $outcome Successful outcome, or null on failure.
     * @param string|null $failureException Failure exception class name, or null on success.
     * @param string|null $polarRule Active polar rule value, or null on success.
     */
    private function __construct(
        public CivilDate $date,
        public Coordinates $coordinates,
        public ?PrayerCalculationOutcome $outcome,
        public ?string $failureException,
        public ?string $polarRule,
    ) {
        if ($failureException !== null && trim($failureException) === '') {
            throw new ValidationException('Batch failure exception identity must not be blank.');
        }

        if ($polarRule !== null && PolarCircleRule::tryFrom($polarRule) === null) {
            throw new ValidationException('Invalid batch failure polar rule: expected none, nearest_latitude, nearest_day or makkah.');
        }
    }

    /**
     * Build a successful day row.
     *
     * @param CivilDate $date Requested civil date.
     * @param Coordinates $coordinates Requested observer location.
     * @param PrayerCalculationOutcome $outcome Computed outcome with metadata.
     * @return self Success row.
     */
    public static function success(CivilDate $date, Coordinates $coordinates, PrayerCalculationOutcome $outcome): self
    {
        return new self($date, $coordinates, $outcome, null, null);
    }

    /**
     * Build a failed day row with the batch's exception identity and active polar rule.
     *
     * Rejects a blank exception identity and an unknown polar rule with
     * ValidationException.
     *
     * @param CivilDate $date Requested civil date.
     * @param Coordinates $coordinates Requested observer location.
     * @param string $exception Exception class name.
     * @param string|null $polarRule Active polar rule value, or null when none applied.
     * @return self Failure row.
     */
    public static function failure(
        CivilDate $date,
        Coordinates $coordinates,
        string $exception,
        ?string $polarRule,
    ): self {
        return new self($date, $coordinates, null, $exception, $polarRule);
    }

    /**
     * Frozen batch-row schema identity.
     *
     * @return SchemaId `alfalaq.batch.row` at `1.0`.
     */
    public function schemaId(): SchemaId
    {
        return new SchemaId('alfalaq.batch.row', '1.0');
    }

    /**
     * Wire shape: success rows wrap the outcome; failure rows carry only the failure fact.
     *
     * @return array{
     *     date: string,
     *     coordinates: array{latitude: float, longitude: float},
     *     outcome: array{result: array<string, string>, metadata: array<string, mixed>}|null,
     *     failure: array{exception: string|null, polar_rule: string|null}|null,
     * } JSON-safe batch row.
     */
    public function toArray(): array
    {
        if ($this->outcome !== null) {
            return [
                'date' => $this->date->isoformat(),
                'coordinates' => [
                    'latitude' => $this->coordinates->latitude,
                    'longitude' => $this->coordinates->longitude,
                ],
                'outcome' => $this->outcome->toArray(),
                'failure' => null,
            ];
        }

        return [
            'date' => $this->date->isoformat(),
            'coordinates' => [
                'latitude' => $this->coordinates->latitude,
                'longitude' => $this->coordinates->longitude,
            ],
            'outcome' => null,
            'failure' => [
                'exception' => $this->failureException,
                'polar_rule' => $this->polarRule,
            ],
        ];
    }
}
