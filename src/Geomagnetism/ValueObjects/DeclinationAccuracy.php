<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;

/**
 * Optional model-declared declination accuracy with its supporting source.
 *
 * `0.0` is an ordinary numeric value and `null` on the evaluation means the
 * model declares no citable estimate; neither is a status or warning. The
 * metric and unit identities are carried by caller/model-defined strings, not
 * by a closed core enum.
 */
final readonly class DeclinationAccuracy
{
    use ValidatesFinite;

    /**
     * Bind one validated accuracy statement.
     *
     * @param string $quantity Measured quantity name (non-blank valid UTF-8).
     * @param string $unit Measurement unit (non-blank valid UTF-8).
     * @param string $metricId Metric or basis id owned by the model (non-blank valid UTF-8).
     * @param float $value Finite numeric value; 0.0 is an ordinary value.
     * @param CalculationSource $source Supporting source with JSON-safe version and range.
     */
    public function __construct(
        public string $quantity,
        public string $unit,
        public string $metricId,
        public float $value,
        public CalculationSource $source,
    ) {
        self::assertNonBlankUtf8($quantity, 'quantity');
        self::assertNonBlankUtf8($unit, 'unit');
        self::assertNonBlankUtf8($metricId, 'metricId');
        self::assertFinite($value, 'value');
        self::assertNestedSource($source);
    }

    /**
     * Nested assessment payload; the supporting source is exported verbatim.
     *
     * @return array{quantity: string, unit: string, metric_id: string, value: float, source: array{id: string, kind: string, version: string|null, digest: string|null, range: string|null}}
     */
    public function toArray(): array
    {
        return [
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'metric_id' => $this->metricId,
            'value' => $this->value,
            'source' => $this->source->toArray(),
        ];
    }

    /**
     * Reject blank or malformed UTF-8 text, including Unicode whitespace.
     *
     * @param string $value Candidate text.
     * @param string $name Field name for the error message.
     * @return void
     */
    private static function assertNonBlankUtf8(string $value, string $name): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must be valid UTF-8.', $name));
        }

        if (preg_match('/\S/u', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must not be blank.', $name));
        }
    }

    /**
     * Guard the supporting source's optional version and range strings.
     *
     * @param CalculationSource $source Source carried by this assessment.
     * @return void
     */
    private static function assertNestedSource(CalculationSource $source): void
    {
        foreach (['version' => $source->version, 'range' => $source->range] as $name => $value) {
            if ($value !== null && (trim($value) === '' || preg_match('//u', $value) !== 1)) {
                throw new ValidationException(sprintf('Invalid source %s: expected non-blank valid UTF-8.', $name));
            }
        }
    }
}
