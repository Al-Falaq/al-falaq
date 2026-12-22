<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Services;

use AlFalaq\AlFalaq\Astro\Services\DeltaTProvider as EspenakDeltaT;
use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * Public ΔT provider wrapping the internal Espenak 2005–2050 polynomial.
 *
 * Lives in Moon\Services because the internal Astro engine cannot reference
 * Moon contracts and Moon strategies stay engine-free. The computational range
 * rejects years outside 2005..2050 with a typed exception; extrapolation of
 * the polynomial remains available through the legacy path.
 */
final class EspenakDeltaTProvider implements DeltaTProvider
{
    use ValidatesFinite;

    /** Frozen revision id for the shipped Espenak polynomial. */
    private const SOURCE_ID = 'moon.delta-t.espenak-2005-2050.v1';

    /** First inclusive calibrated year. */
    private const VALID_FROM_YEAR = 2005;

    /** Last inclusive calibrated year. */
    private const VALID_TO_YEAR = 2050;

    /**
     * Recommended wiring for the shipped Espenak ΔT polynomial.
     *
     * @return self Provider over the frozen calibrated range.
     */
    public static function default(): self
    {
        return new self();
    }

    /**
     * Resolve ΔT in seconds for one decimal year inside 2005..2050.
     *
     * @param float $decimalYear Fractional calendar year (e.g. 2026.5).
     * @return DeltaTValue Supported ΔT value with the Espenak revision identity.
     */
    public function forDecimalYear(float $decimalYear): DeltaTValue
    {
        $year = self::assertFinite($decimalYear, 'decimalYear');

        if ($year < self::VALID_FROM_YEAR || $year > self::VALID_TO_YEAR) {
            throw new AstronomicalException(sprintf(
                'ΔT provider has no defined computational value for year %s; calibrated range %d..%d.',
                $year,
                self::VALID_FROM_YEAR,
                self::VALID_TO_YEAR,
            ));
        }

        return DeltaTValue::exact(
            EspenakDeltaT::forYear($year),
            self::SOURCE_ID,
            self::VALID_FROM_YEAR,
            self::VALID_TO_YEAR,
        );
    }
}
