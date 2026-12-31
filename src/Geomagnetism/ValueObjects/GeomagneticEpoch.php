<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Decimal-year epoch of a geomagnetic field evaluation.
 *
 * Core validates finiteness only; each model enforces its own covered interval.
 */
final readonly class GeomagneticEpoch
{
    use ValidatesFinite;

    private function __construct(private float $decimalYear) {}

    /**
     * Build from a finite decimal year.
     *
     * @param mixed $decimalYear Finite decimal year; bools and non-numeric values reject.
     * @return self Validated epoch.
     */
    public static function fromDecimalYear(mixed $decimalYear): self
    {
        return new self(self::assertFinite($decimalYear, 'decimalYear'));
    }

    /**
     * Build from a civil date via year + (dayOfYear - 1) / 365.25.
     *
     * @param CivilDate $date Gregorian civil date.
     * @return self Decimal-year epoch.
     */
    public static function fromCivilDate(CivilDate $date): self
    {
        return new self($date->year + ($date->dayOfYear() - 1) / 365.25);
    }

    /**
     * Decimal-year value.
     *
     * @return float Validated decimal year.
     */
    public function decimalYear(): float
    {
        return $this->decimalYear;
    }
}
