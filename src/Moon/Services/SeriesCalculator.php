<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Services;

use AlFalaq\AlFalaq\Astro\Services\CrescentEphemeris;
use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Traits\ResolvesUtcJulianDay;
use AlFalaq\AlFalaq\Moon\ValueObjects\IlluminationSample;
use AlFalaq\AlFalaq\Moon\ValueObjects\MoonSeries;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Regular apparent geocentric elongation/illumination series over a UTC span (P2 §5).
 *
 * Samples advance by the caller's whole-minute interval; ΔT comes from the
 * injected provider for every sampling instant. Both span bounds must be
 * whole-second zero-offset UTC instants so generated samples never precede
 * `startUtc` through fractional-second truncation. No clock or I/O is read. The
 * default wiring uses `EspenakDeltaTProvider::default()`, so its effective
 * default-wired envelope is 2005-01-01..2050-01-01 CE; callers needing later
 * instants inject a `DeltaTProvider`. `ObservationConditions` are carried
 * verbatim as caller assumption metadata in the payload fingerprint: geometric
 * outputs remain unrefracted and no new refraction model is wired here. These
 * pure geometry payloads emit no metadata, warning or status block, so a
 * `DeltaTValue::applicability` state is not surfaced on them.
 */
final class SeriesCalculator
{
    use ResolvesUtcJulianDay;

    /** Largest whole-minute sampling step accepted by the bounded generator. */
    private const MAX_STEP_MINUTES = 1440;

    /** Upper bound on generated samples, preventing unbounded work. */
    private const MAX_SAMPLES = 1000;

    /**
     * Wire the ephemeris, separation search, ΔT provider and conditions explicitly.
     *
     * @param CrescentEphemeris $ephemeris Internal sun/moon ephemeris.
     * @param EphemerisConjunctionSearch $conjunctionSearch Geocentric separation owner.
     * @param DeltaTProvider $deltaTProvider Driven port resolving ΔT seconds.
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     */
    private function __construct(
        private readonly CrescentEphemeris $ephemeris,
        private readonly EphemerisConjunctionSearch $conjunctionSearch,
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
        $ephemeris = new CrescentEphemeris();

        return new self(
            $ephemeris,
            new EphemerisConjunctionSearch($ephemeris),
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
        return new self($this->ephemeris, $this->conjunctionSearch, $provider, $this->conditions);
    }

    /**
     * Opt into caller atmosphere/refraction conditions, keeping the other wiring.
     *
     * @param ObservationConditions $conditions Atmosphere and refraction conditions.
     * @return self New calculator carrying the conditions verbatim.
     */
    public function withObservationConditions(ObservationConditions $conditions): self
    {
        return new self($this->ephemeris, $this->conjunctionSearch, $this->deltaTProvider, $conditions);
    }

    /**
     * Sample geocentric elongation and illuminated fraction at a fixed cadence.
     *
     * @param \DateTimeImmutable $startUtc Whole-second zero-offset UTC series start.
     * @param \DateTimeImmutable $endUtc Whole-second zero-offset UTC series end.
     * @param int $stepMinutes Whole-minute sampling interval in [1, 1440].
     * @return MoonSeries Series of illumination samples inside the span.
     */
    public function between(
        \DateTimeImmutable $startUtc,
        \DateTimeImmutable $endUtc,
        int $stepMinutes = 60,
    ): MoonSeries {
        self::assertUtcInstant($startUtc, 'startUtc');
        self::assertUtcInstant($endUtc, 'endUtc');

        if ($startUtc > $endUtc) {
            throw new ValidationException('Invalid moon series: startUtc must not exceed endUtc.');
        }

        if ($startUtc->format('u') !== '000000' || $endUtc->format('u') !== '000000') {
            throw new ValidationException('Invalid moon series: startUtc and endUtc must be whole-second UTC instants.');
        }

        if ($stepMinutes < 1 || $stepMinutes > self::MAX_STEP_MINUTES) {
            throw new ValidationException(sprintf(
                'Invalid stepMinutes: expected an integer in [1, %d].',
                self::MAX_STEP_MINUTES,
            ));
        }

        $stepSeconds = $stepMinutes * 60;
        $startTimestamp = $startUtc->getTimestamp();
        $endTimestamp = $endUtc->getTimestamp();
        $sampleCount = intdiv($endTimestamp - $startTimestamp, $stepSeconds) + 1;

        if ($sampleCount > self::MAX_SAMPLES) {
            throw new ValidationException(sprintf(
                'Invalid moon series: %d samples exceed the cap of %d; widen stepMinutes or shorten the span.',
                $sampleCount,
                self::MAX_SAMPLES,
            ));
        }

        $samples = [$this->sampleAtTimestamp($startTimestamp)];

        for ($i = 1; $i < $sampleCount; $i++) {
            $samples[] = $this->sampleAtTimestamp($startTimestamp + ($i * $stepSeconds));
        }

        return new MoonSeries(
            $startUtc,
            $endUtc,
            $stepMinutes,
            $samples,
            $this->conditions,
        );
    }

    /**
     * Compute one geocentric illumination sample at a whole UTC second.
     *
     * @param int $timestamp Unix timestamp (UTC).
     * @return IlluminationSample Elongation and illuminated fraction at that instant.
     */
    private function sampleAtTimestamp(int $timestamp): IlluminationSample
    {
        $instant = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone('UTC'));
        $jdUt = self::julianDayUtc($instant);
        $deltaT = $this->deltaTProvider->forDecimalYear(self::decimalYearFromInstant($instant))->seconds;
        $jdTt = $jdUt + $deltaT / 86400.0;
        $sun = $this->ephemeris->solarGeocentric($jdTt);
        $moon = $this->ephemeris->lunarGeocentric($jdTt);
        $elongationDeg = $this->conjunctionSearch->separation(
            $sun['ra'],
            $sun['dec'],
            $moon['ra'],
            $moon['dec'],
        );

        return new IlluminationSample(
            $instant,
            $elongationDeg,
            CrescentEphemeris::illuminatedFraction($elongationDeg),
            $this->conditions,
        );
    }
}
