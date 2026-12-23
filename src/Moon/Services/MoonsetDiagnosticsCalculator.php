<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Services;

use AlFalaq\AlFalaq\Astro\Services\CrescentEphemeris;
use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Traits\ResolvesUtcJulianDay;
use AlFalaq\AlFalaq\Moon\ValueObjects\MoonsetDiagnostics;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\JulianDay;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Apparent geocentric moonset diagnostics for one civil date and observer (P2 §5).
 *
 * A day without a moonset crossing emits a documented null instant and
 * `undefined_no_moonset` null behavior, never a fabricated instant or a new
 * status. No clock or I/O is read. The default wiring uses
 * `EspenakDeltaTProvider::default()`, so its effective default-wired envelope
 * is 2005-01-01..2050-01-01 CE; callers needing later dates inject a
 * `DeltaTProvider`. The moonset search uses the fixed `-50/60°` depression
 * (`solar.horizon-dip` pin), so no refraction model is wired here.
 * `ObservationConditions` are carried verbatim as caller assumption metadata
 * in the payload fingerprint; caller pressure, temperature and refraction
 * model do not numerically alter moonset. These pure geometry payloads emit no
 * metadata, warning or status block, so a `DeltaTValue::applicability` state is
 * not surfaced on them.
 */
final class MoonsetDiagnosticsCalculator
{
    use ResolvesUtcJulianDay;

    /**
     * Wire the ephemeris, ΔT provider and atmosphere conditions explicitly.
     *
     * @param CrescentEphemeris $ephemeris Internal sun/moon ephemeris.
     * @param DeltaTProvider $deltaTProvider Driven port resolving ΔT seconds.
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     */
    private function __construct(
        private readonly CrescentEphemeris $ephemeris,
        private readonly DeltaTProvider $deltaTProvider,
        private readonly ObservationConditions $conditions,
    ) {}

    /**
     * Recommended wiring: Meeus ephemeris, shipped Espenak ΔT and standard conditions.
     *
     * @return self Ready calculator.
     */
    public static function default(): self
    {
        return new self(
            new CrescentEphemeris(),
            EspenakDeltaTProvider::default(),
            ObservationConditions::standard(),
        );
    }

    /**
     * Opt into a caller-supplied ΔT provider, keeping the other wiring.
     *
     * @param DeltaTProvider $provider Provider resolving ΔT for a decimal year.
     * @return self New calculator using the provider.
     */
    public function withDeltaTProvider(DeltaTProvider $provider): self
    {
        return new self($this->ephemeris, $provider, $this->conditions);
    }

    /**
     * Opt into caller atmosphere/refraction conditions, keeping the other wiring.
     *
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @return self New calculator carrying the conditions verbatim.
     */
    public function withObservationConditions(ObservationConditions $conditions): self
    {
        return new self($this->ephemeris, $this->deltaTProvider, $conditions);
    }

    /**
     * Resolve the UT moonset instant for one observer and civil date.
     *
     * @param Coordinates $coordinates Observer coordinates in degrees.
     * @param CivilDate $date Caller's civil date for the moonset search.
     * @return MoonsetDiagnostics Diagnostics payload with a null instant when no moonset occurs.
     */
    public function at(Coordinates $coordinates, CivilDate $date): MoonsetDiagnostics
    {
        $deltaT = $this->deltaTProvider->forDecimalYear(self::decimalYearFromCivilDate($date))->seconds;
        $jdMidnightUt = JulianDay::fromCivilDate($date)->toFloat();
        $moonsetJd = $this->ephemeris->moonsetJulianDay($jdMidnightUt, $deltaT, $coordinates);
        $moonsetUtc = is_finite($moonsetJd) ? self::instantFromJulianDay($moonsetJd) : null;

        return new MoonsetDiagnostics(
            $date,
            $coordinates,
            $moonsetUtc,
            $deltaT,
            $this->conditions,
        );
    }
}
