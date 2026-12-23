<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * Caller-supplied magnetic declination with its model identity and validity facts.
 *
 * East-positive degrees in [-180, 180]; the model id is the source/model
 * identity carried verbatim by the caller, not a `CalculationSource` id and
 * not a core claim of model authority. This value object is not an independent
 * schema id; `toArray()` is a JSON-safe helper for callers and tests.
 */
final readonly class MagneticDeclination
{
    use ValidatesFinite;

    /**
     * Validated east-positive declination and declared model provenance.
     *
     * @param float $degreesEast East-positive declination in [-180.0, 180.0].
     * @param string $modelId Non-blank, valid UTF-8 source/model identity for this declination.
     * @param float $epoch Decimal year at which the declination applies.
     * @param float $validFrom Inclusive lower decimal-year bound of the model range.
     * @param float $validTo Inclusive upper decimal-year bound of the model range.
     * @param float $uncertaintyDegrees Declared non-negative uncertainty in degrees.
     */
    public function __construct(
        public float $degreesEast,
        public string $modelId,
        public float $epoch,
        public float $validFrom,
        public float $validTo,
        public float $uncertaintyDegrees,
    ) {
        self::assertFinite($degreesEast, 'degreesEast');

        if ($degreesEast < -180.0 || $degreesEast > 180.0) {
            throw new ValidationException('Invalid degreesEast: expected a finite value in [-180, 180].');
        }

        if (preg_match('//u', $modelId) !== 1) {
            throw new ValidationException('Invalid modelId: must be valid UTF-8.');
        }

        if (preg_match('/\S/u', $modelId) !== 1) {
            throw new ValidationException('Invalid modelId: must not be blank.');
        }

        self::assertFinite($epoch, 'epoch');
        self::assertFinite($validFrom, 'validFrom');
        self::assertFinite($validTo, 'validTo');

        if ($validFrom > $validTo) {
            throw new ValidationException('Invalid validFrom: must be <= validTo.');
        }

        if ($epoch < $validFrom || $epoch > $validTo) {
            throw new ValidationException('Invalid epoch: must lie within [validFrom, validTo].');
        }

        self::assertFinite($uncertaintyDegrees, 'uncertaintyDegrees');

        if ($uncertaintyDegrees < 0.0) {
            throw new ValidationException('Invalid uncertaintyDegrees: must be finite and >= 0.');
        }
    }

    /**
     * JSON-safe helper shape for callers and tests; not an independent schema id.
     *
     * @return array{degrees_east: float, model_id: string, epoch: float, valid_from: float, valid_to: float, uncertainty_degrees: float}
     */
    public function toArray(): array
    {
        return [
            'degrees_east' => $this->degreesEast,
            'model_id' => $this->modelId,
            'epoch' => $this->epoch,
            'valid_from' => $this->validFrom,
            'valid_to' => $this->validTo,
            'uncertainty_degrees' => $this->uncertaintyDegrees,
        ];
    }
}
