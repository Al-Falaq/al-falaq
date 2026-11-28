<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * One model's documented validity for a calculation.
 *
 * The id reuses a registered CalculationSource id or a documented calendar
 * key; it is never a PHP class name. Facts are supplied by the service that
 * ran the calculation, never by a second lookup.
 */
final readonly class ModelApplicability
{
    use ValidatesFinite;

    /** @var list<string> Units published for checked values. */
    private const UNITS = ['decimal_year', 'degree', 'date'];

    /**
     * Bind a validated model fact.
     *
     * @param string $id Stable source id or calendar key.
     * @param ApplicabilityState $state Documented validity state.
     * @param string $range Human-readable covered span.
     * @param float|null $checkedValue Value checked against the range, when applicable.
     * @param string|null $unit Unit of the checked value.
     * @param string|null $detail Non-identifier explanation of the fact.
     */
    public function __construct(
        public string $id,
        public ApplicabilityState $state,
        public string $range,
        public ?float $checkedValue = null,
        public ?string $unit = null,
        public ?string $detail = null,
    ) {
        self::assertId($id);
        self::assertNonEmpty($range, 'range');

        if ($checkedValue !== null) {
            self::assertFinite($checkedValue, 'checked_value');
        }

        if ($unit !== null && ! in_array($unit, self::UNITS, true)) {
            throw new ValidationException(sprintf('Invalid applicability unit "%s".', $unit));
        }

        if ($detail !== null) {
            self::assertNonEmpty($detail, 'detail');
        }
    }

    /**
     * Wire shape with the six keys in constructor order.
     *
     * @return array{id: string, state: string, range: string, checked_value: float|null, unit: string|null, detail: string|null} Validated model fact.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'state' => $this->state->value,
            'range' => $this->range,
            'checked_value' => $this->checkedValue,
            'unit' => $this->unit,
            'detail' => $this->detail,
        ];
    }

    /**
     * Validate the stable-id grammar shared with CalculationSource.
     *
     * @param string $id Candidate identifier.
     * @return void Throws when the id is not lowercase or contains forbidden characters.
     */
    private static function assertId(string $id): void
    {
        if (preg_match('/\A[a-z0-9][a-z0-9._-]*\z/', $id) !== 1) {
            throw new ValidationException(sprintf('Invalid applicability model id "%s".', $id));
        }
    }

    /**
     * Require a non-blank string.
     *
     * @param string $value Candidate value.
     * @param string $name Field name for the error message.
     * @return void Throws when the value is blank.
     */
    private static function assertNonEmpty(string $value, string $name): void
    {
        if (trim($value) === '') {
            throw new ValidationException(sprintf('Applicability %s must not be empty.', $name));
        }
    }
}
