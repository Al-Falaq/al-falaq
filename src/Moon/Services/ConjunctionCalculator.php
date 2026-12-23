<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Services;

use AlFalaq\AlFalaq\Astro\Services\CrescentEphemeris;
use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Traits\ResolvesUtcJulianDay;
use AlFalaq\AlFalaq\Moon\ValueObjects\ConjunctionEvent;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Apparent geocentric sun–moon conjunction search over an explicit UTC window (P2 §5).
 *
 * Scans hourly for the youngest local minimum of geocentric ARCL with the
 * frozen pin's forward-slope guard, then refines the minimum to whole seconds.
 * A window with no conjunction emits both-null and `no_conjunction_in_window`,
 * never a new status. No clock or I/O is read. The default wiring uses
 * `EspenakDeltaTProvider::default()`, so its effective default-wired envelope
 * is 2005-01-01..2050-01-01 CE; callers needing later dates inject a
 * `DeltaTProvider`. `ObservationConditions` are carried verbatim as caller
 * assumption metadata in the payload fingerprint: geometric outputs remain
 * unrefracted and no new refraction model is wired here. These pure geometry
 * payloads emit no metadata, warning or status block, so a
 * `DeltaTValue::applicability` state is not surfaced on them.
 *
 * `FALLBACK_MAX_SEPARATION_DEG = 5.0` is a bounded-work heuristic applied only
 * to the boundary forward-slope, final-hour slope and global-minimum fallback
 * branches: it keeps a window far from new moon from promoting a monotonic ARCL
 * edge into a spurious conjunction. Interior hourly local minima are not gated
 * by it.
 */
final class ConjunctionCalculator
{
    use ResolvesUtcJulianDay;

    /** Maximum inclusive span of a search window in civil days. */
    private const MAX_WINDOW_DAYS = 366;

    /** Hourly coarse scan step in seconds (pin-verbatim cadence). */
    private const STEP_SECONDS = 3600;

    /** Separation ceiling for accepting a boundary/global-minimum fallback. */
    private const FALLBACK_MAX_SEPARATION_DEG = 5.0;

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
     * Find the youngest apparent geocentric conjunction inside a civil-date window.
     *
     * @param CivilDate $start First inclusive civil date of the window.
     * @param CivilDate $end Last inclusive civil date of the window.
     * @return ConjunctionEvent Refined conjunction instant and separation, or both-null.
     */
    public function search(CivilDate $start, CivilDate $end): ConjunctionEvent
    {
        if ($start->compareTo($end) > 0) {
            throw new ValidationException('Invalid conjunction window: start must not exceed end.');
        }

        $windowStart = $start->toUtcMidnight();
        $windowEnd = $end->toUtcMidnight()->add(new \DateInterval('PT23H59M59S'));
        $spanDays = intdiv($end->toUtcMidnight()->getTimestamp() - $windowStart->getTimestamp(), 86400) + 1;

        if ($spanDays > self::MAX_WINDOW_DAYS) {
            throw new ValidationException(sprintf(
                'Invalid conjunction window: %d days exceed the capped span of %d days.',
                $spanDays,
                self::MAX_WINDOW_DAYS,
            ));
        }

        $startTs = $windowStart->getTimestamp();
        $endTs = $windowEnd->getTimestamp();
        $timestamps = [];
        $arcls = [];

        for ($ts = $startTs; $ts <= $endTs; $ts += self::STEP_SECONDS) {
            $timestamps[] = $ts;
            $arcls[] = $this->separationAtTimestamp($ts);
        }

        $count = count($arcls);
        $youngestIndex = null;

        for ($i = 1; $i < $count - 1; $i++) {
            if ($arcls[$i] <= $arcls[$i - 1] && $arcls[$i] <= $arcls[$i + 1]) {
                $youngestIndex = $i;
            }
        }

        // The last sample has no right neighbour, so a conjunction still
        // shrinking at the window end can only be detected by its slope;
        // the separation ceiling keeps a distant downward ARCL edge from
        // overriding an interior conjunction.
        if (
            $count >= 2
            && $arcls[$count - 1] < $arcls[$count - 2]
            && $arcls[$count - 1] <= self::FALLBACK_MAX_SEPARATION_DEG
            && ($youngestIndex === null || $count - 1 > $youngestIndex)
        ) {
            $youngestIndex = $count - 1;
        }

        if ($youngestIndex !== null) {
            $candidate = $this->refine(
                $timestamps[$youngestIndex] - self::STEP_SECONDS,
                $timestamps[$youngestIndex] + self::STEP_SECONDS,
                $startTs,
                $endTs,
            );
        } elseif ($count >= 2 && $arcls[0] <= $arcls[1]) {
            // Pin's forward-slope guard at the window start: a non-shrinking
            // forward sample means the floor lies at or before the first sample.
            $candidate = $this->refine($startTs, $startTs + self::STEP_SECONDS, $startTs, $endTs);

            if ($candidate['separationDeg'] > self::FALLBACK_MAX_SEPARATION_DEG) {
                return new ConjunctionEvent($windowStart, $windowEnd, null, null, $this->conditions);
            }
        } else {
            $globalIndex = 0;

            for ($i = 1; $i < $count; $i++) {
                if ($arcls[$i] < $arcls[$globalIndex]) {
                    $globalIndex = $i;
                }
            }

            $candidate = $this->refine(
                $timestamps[$globalIndex] - self::STEP_SECONDS,
                $timestamps[$globalIndex] + self::STEP_SECONDS,
                $startTs,
                $endTs,
            );

            if ($candidate['separationDeg'] > self::FALLBACK_MAX_SEPARATION_DEG) {
                return new ConjunctionEvent($windowStart, $windowEnd, null, null, $this->conditions);
            }
        }

        return new ConjunctionEvent(
            $windowStart,
            $windowEnd,
            $candidate['instantUtc'],
            $candidate['separationDeg'],
            $this->conditions,
        );
    }

    /**
     * Geocentric ARCL separation in degrees at one whole UTC second.
     *
     * @param int $timestamp Unix timestamp (UTC).
     * @return float Sun–moon separation in degrees.
     */
    private function separationAtTimestamp(int $timestamp): float
    {
        $instant = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone('UTC'));
        $jdUt = self::julianDayUtc($instant);
        $deltaT = $this->deltaTProvider->forDecimalYear(self::decimalYearFromInstant($instant))->seconds;
        $jdTt = $jdUt + $deltaT / 86400.0;
        $sun = $this->ephemeris->solarGeocentric($jdTt);
        $moon = $this->ephemeris->lunarGeocentric($jdTt);

        return $this->conjunctionSearch->separation($sun['ra'], $sun['dec'], $moon['ra'], $moon['dec']);
    }

    /**
     * Refine one unimodal minimum to whole seconds inside the window.
     *
     * @param int $leftTs Preferred search lower bound (Unix seconds).
     * @param int $rightTs Preferred search upper bound (Unix seconds).
     * @param int $minTs Hard window lower bound (Unix seconds).
     * @param int $maxTs Hard window upper bound (Unix seconds).
     * @return array{instantUtc: \DateTimeImmutable, separationDeg: float} Best instant and its separation.
     */
    private function refine(int $leftTs, int $rightTs, int $minTs, int $maxTs): array
    {
        $left = max($minTs, $leftTs);
        $right = min($maxTs, $rightTs);

        while ($right - $left > 3) {
            $third = intdiv($right - $left, 3);
            $m1 = $left + $third;
            $m2 = $right - $third;

            if ($this->separationAtTimestamp($m1) < $this->separationAtTimestamp($m2)) {
                $right = $m2 - 1;
            } else {
                $left = $m1 + 1;
            }
        }

        $bestTs = $left;
        $bestSeparation = $this->separationAtTimestamp($bestTs);

        for ($ts = $left + 1; $ts <= $right; $ts++) {
            $separation = $this->separationAtTimestamp($ts);

            if ($separation < $bestSeparation) {
                $bestSeparation = $separation;
                $bestTs = $ts;
            }
        }

        return [
            'instantUtc' => (new \DateTimeImmutable('@' . $bestTs))->setTimezone(new \DateTimeZone('UTC')),
            'separationDeg' => $bestSeparation,
        ];
    }
}
