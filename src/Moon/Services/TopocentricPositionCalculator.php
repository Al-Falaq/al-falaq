<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Services;

use AlFalaq\AlFalaq\Astro\Services\CrescentEphemeris;
use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Traits\ResolvesUtcJulianDay;
use AlFalaq\AlFalaq\Moon\ValueObjects\SkyPosition;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Topocentric apparent lunar position at one explicit UTC instant (P2 §5).
 *
 * Ephemeris time is derived from the injected ΔT provider; no clock or I/O is
 * read. Caller instants must be zero-offset UTC, matching the payload contract.
 * The default wiring uses `EspenakDeltaTProvider::default()`, so its effective
 * default-wired envelope is 2005-01-01..2050-01-01 CE; callers needing later
 * instants inject a `DeltaTProvider`. `ObservationConditions` are carried
 * verbatim as caller assumption metadata in the payload fingerprint: geometric
 * outputs remain unrefracted and no new refraction model is wired here. These
 * pure geometry payloads emit no metadata, warning or status block, so a
 * `DeltaTValue::applicability` state is not surfaced on them.
 */
final class TopocentricPositionCalculator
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
     * Compute the topocentric lunar altitude and azimuth for one UTC instant.
     *
     * @param Coordinates $coordinates Observer coordinates in degrees.
     * @param \DateTimeImmutable $instant Zero-offset UTC instant; other offsets throw ValidationException.
     * @return SkyPosition Topocentric payload carrying the applied ΔT and conditions.
     */
    public function at(Coordinates $coordinates, \DateTimeImmutable $instant): SkyPosition
    {
        self::assertUtcInstant($instant, 'instant');

        $jdUt = self::julianDayUtc($instant);
        $deltaT = $this->deltaTProvider->forDecimalYear(self::decimalYearFromInstant($instant))->seconds;
        $jdTt = $jdUt + $deltaT / 86400.0;
        $lst = $this->ephemeris->siderealTime($jdUt, $coordinates->longitude);
        $moon = $this->ephemeris->lunarGeocentric($jdTt);
        $topo = $this->ephemeris->topocentric(
            $moon['ra'],
            $moon['dec'],
            $moon['distanceKm'],
            $coordinates,
            $lst,
        );

        return new SkyPosition(
            $instant,
            $coordinates,
            $topo['altitudeDeg'],
            $topo['azimuthDeg'],
            $deltaT,
            $this->conditions,
        );
    }
}
