<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\Services;

use AlFalaq\AlFalaq\Astro\Contracts\SolarDayEngine;
use AlFalaq\AlFalaq\Astro\Services\MeanSolarCalculator;
use AlFalaq\AlFalaq\Astro\Strategies\StandardRefraction;
use AlFalaq\AlFalaq\Prayer\Contracts\HighLatitudeCorrection;
use AlFalaq\AlFalaq\Prayer\Contracts\MaghribRule;
use AlFalaq\AlFalaq\Prayer\Contracts\PolarCircleHandler;
use AlFalaq\AlFalaq\Prayer\Contracts\PrayerMetadataCalculatorInterface;
use AlFalaq\AlFalaq\Prayer\Contracts\TwilightModel;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\HighLatitudeRule;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException;
use AlFalaq\AlFalaq\Prayer\Strategies\MakkahHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\MiddleOfNightCorrection;
use AlFalaq\AlFalaq\Prayer\Strategies\NearestDayHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\NearestLatitudeHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\SeasonAdjustedTwilight;
use AlFalaq\AlFalaq\Prayer\Strategies\SeventhOfNightCorrection;
use AlFalaq\AlFalaq\Prayer\Strategies\ThrowHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\TwilightAngleCorrection;
use AlFalaq\AlFalaq\Prayer\Traits\NormalizesCoordinatesInput;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerAdjustments;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationMetadata;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\SharedKernel\Contracts\RefractionModel;
use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Enums\CalculationContext;
use AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind;
use AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ConfigurationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Applicability;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationMetadata;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationWarning;
use AlFalaq\AlFalaq\SharedKernel\Traits\ResolvesCalculationSources;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Minutes;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ModelApplicability;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;

/**
 * Single-day prayer-time pipeline; strategies injected, no computation in ctor.
 *
 * Normal path plus the MSC seasonal branches (pin PrayerTimes._set_fajr /
 * _set_isha verbatim): seasonal safe caps on every MSC row, seventh-of-night
 * temps at high latitude.
 */
final class PrayerTimesCalculator implements PrayerMetadataCalculatorInterface
{
    use NormalizesCoordinatesInput;
    use ResolvesCalculationSources;

    /**
     * Night-temp resolution, composed from the injected strategies (no policy of its own).
     */
    private readonly NightResolver $night;

    /**
     * Wire the day engine plus the three behavioral strategies explicitly (no container).
     *
     * @param SolarDayEngine $solar Day-level solar geometry (real engine or test double).
     * @param HighLatitudeCorrection $highLatitudeCorrection Night splitting above ~48° latitude.
     * @param PolarCircleHandler $polarCircleHandler Polar day/night fallback.
     * @param TwilightModel $twilightModel Seasonal angles for MSC method.
     * @param ObservationConditions|null $observationConditions Caller atmosphere/horizon inputs, or null for shipped defaults.
     */
    public function __construct(
        private readonly SolarDayEngine $solar,
        private readonly HighLatitudeCorrection $highLatitudeCorrection,
        private readonly PolarCircleHandler $polarCircleHandler,
        private readonly TwilightModel $twilightModel,
        private readonly ?ObservationConditions $observationConditions = null,
    ) {
        $this->night = new NightResolver($solar, $highLatitudeCorrection, $twilightModel);
    }

    /**
     * Expose the injected day engine (introspection/testing).
     *
     * @return SolarDayEngine The wired solar geometry.
     */
    public function solar(): SolarDayEngine
    {
        return $this->solar;
    }

    /**
     * Expose the night-temp resolver (introspection/testing).
     *
     * @return NightResolver The wired fajr/isha resolution step.
     */
    public function night(): NightResolver
    {
        return $this->night;
    }

    /**
     * Expose the injected high-latitude strategy (introspection/testing).
     *
     * @return HighLatitudeCorrection The wired correction.
     */
    public function highLatitudeCorrection(): HighLatitudeCorrection
    {
        return $this->highLatitudeCorrection;
    }

    /**
     * Maghrib instant without the full schedule (strict-config fallback).
     *
     * Runs the pipeline's own solar/maghrib computation and returns before
     * the Fajr/Isha correction phases, so strict high-latitude configs with
     * an undefined full schedule can still resolve maghrib when its own rule
     * is defined. Throws UndefinedScheduleException when the solar day is
     * undefined (sunrise, transit, or sunset missing), or AstronomicalException
     * when an angle-based rule never reaches its angle. Class-only capability
     * (like highLatitudeCorrection()); the
     * interface keeps the single calculate() command.
     *
     * The tomorrow-rise probe and the polar resolve are skipped by design,
     * not by omission: they gate the full schedule's night length (Fajr/Isha
     * portions), which maghrib never consumes. Maghrib needs only today's
     * solar day (sunset for interval rules, a reachable angle otherwise), so
     * a polar-transition day (sun sets today, no sunrise tomorrow) resolves
     * here while calculate() still throws. Every call below is the same
     * private solar/maghrib call calculate() performs, in the same order — no
     * astronomy is reimplemented.
     *
     * @param Coordinates|array{0: mixed, 1: mixed} $coordinates VO or [lat, lon] pair.
     * @param CivilDate $date Civil date to compute.
     * @param CalculationParameters $parameters Method defaults + overrides.
     * @return \DateTimeImmutable Maghrib instant (UTC).
     */
    public function maghribAt(
        Coordinates|array $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): \DateTimeImmutable {
        $coords = self::normalizeCoordinates($coordinates);

        try {
            $day = $this->solar->solarTime($coords, $date, $parameters->elevationM);
        } catch (AstronomicalException) {
            throw UndefinedScheduleException::polar($coords, $date, $parameters->polarCircleRule->value);
        }

        $eff = $parameters->methodAdjustments->combinedWith($parameters->adjustments);
        $maghribBase = $this->maghribBase($coords, $date, $parameters->elevationM, $parameters->maghribRule, $day->sunset);

        return $this->adjusted($maghribBase, $eff, Prayer::MAGHRIB);
    }

    /**
     * Expose the injected polar-circle strategy (introspection/testing).
     *
     * @return PolarCircleHandler The wired handler.
     */
    public function polarCircleHandler(): PolarCircleHandler
    {
        return $this->polarCircleHandler;
    }

    /**
     * Expose the injected twilight strategy (introspection/testing).
     *
     * @return TwilightModel The wired model.
     */
    public function twilightModel(): TwilightModel
    {
        return $this->twilightModel;
    }

    /**
     * Expose the opt-in observation conditions (introspection/testing).
     *
     * @return ObservationConditions|null Caller conditions, or null for shipped defaults.
     */
    public function observationConditions(): ?ObservationConditions
    {
        return $this->observationConditions;
    }

    /**
     * Recommended wiring: middle-of-night + nearest-latitude + seasonal twilight.
     *
     * @return self Ready calculator covering 95% of use cases.
     */
    public static function default(): self
    {
        return new self(
            new MeanSolarCalculator(),
            new MiddleOfNightCorrection(),
            new NearestLatitudeHandler(),
            new SeasonAdjustedTwilight(),
        );
    }

    /**
     * Method-aware wiring: select strategies from the parameter rules.
     *
     * @param CalculationParameters $parameters Resolved method parameters selecting the strategies.
     * @return self Calculator wired for the given rules.
     */
    public static function defaultFor(CalculationParameters $parameters): self
    {
        $hl = match ($parameters->highLatitudeRule) {
            HighLatitudeRule::MIDDLE_OF_NIGHT => new MiddleOfNightCorrection(),
            HighLatitudeRule::SEVENTH_OF_NIGHT => new SeventhOfNightCorrection(),
            HighLatitudeRule::TWILIGHT_ANGLE => new TwilightAngleCorrection(),
            HighLatitudeRule::SEASONAL_TWILIGHT,
            HighLatitudeRule::NONE => new MiddleOfNightCorrection(),
        };

        $polar = match ($parameters->polarCircleRule) {
            PolarCircleRule::NEAREST_LATITUDE => new NearestLatitudeHandler(),
            PolarCircleRule::NEAREST_DAY => new NearestDayHandler(),
            PolarCircleRule::MAKKAH => new MakkahHandler(),
            PolarCircleRule::NONE => new ThrowHandler(),
        };

        // Consulted on the MSC seasonal branches in calculate().
        $twilight = new SeasonAdjustedTwilight();

        return new self(
            new MeanSolarCalculator(),
            $hl,
            $polar,
            $twilight,
        );
    }

    /**
     * Calculator using caller-supplied observation conditions for rise/set.
     *
     * Standard conditions reproduce the shipped numeric output byte for byte;
     * non-standard conditions are an explicit opt-in. Only the shipped engine
     * owns the refraction seam, so a custom engine must wire its own.
     *
     * @param ObservationConditions $conditions Validated atmosphere/horizon and model inputs.
     * @return self New calculator wired against the conditioned engine.
     */
    public function withObservationConditions(ObservationConditions $conditions): self
    {
        if (! $this->solar instanceof MeanSolarCalculator) {
            throw new ConfigurationException(
                'Observation conditions require the shipped MeanSolarCalculator; custom engines own their refraction seam.',
            );
        }

        $solar = MeanSolarCalculator::withObservationConditions(
            $conditions,
            self::refractionModelFor($conditions),
        );

        return new self($solar, $this->highLatitudeCorrection, $this->polarCircleHandler, $this->twilightModel, $conditions);
    }

    /**
     * Resolve the built-in refraction model for a validated model id.
     *
     * @param ObservationConditions $conditions Conditions carrying an already grammar-validated model id.
     * @return RefractionModel The shipped model for that id.
     */
    private static function refractionModelFor(ObservationConditions $conditions): RefractionModel
    {
        return match ($conditions->refractionModelId) {
            'solar.refraction.standard' => new StandardRefraction(),
            default => throw new ConfigurationException(sprintf(
                'Unsupported refraction model id "%s": this engine ships only solar.refraction.standard.',
                $conditions->refractionModelId,
            )),
        };
    }

    /**
     * Compute all ten prayer instants for one date and place (UTC).
     *
     * Mirrors pin PrayerTimes.__init__ + _set_* UTC pipeline; round = Minutes::roundedHalfUp
     * AFTER adding effective offsets. Syuruk is a sunrise alias and never reads
     * Prayer::SYURUK adjustments (mirrors pin PrayerAdjustments having no syuruk slot).
     *
     * @param Coordinates|array{0: mixed, 1: mixed} $coordinates VO or [lat, lon] pair.
     * @param CivilDate $date Civil date to compute.
     * @param CalculationParameters $parameters Method defaults + overrides.
     * @return PrayerSchedule All instants in UTC; display via forZone().
     */
    public function calculate(Coordinates|array $coordinates, CivilDate $date, CalculationParameters $parameters): PrayerSchedule
    {
        return $this->run(self::normalizeCoordinates($coordinates), $date, $parameters)['schedule'];
    }

    /**
     * Compute the schedule plus the metadata that explains how it was produced.
     *
     * Shares the exact numeric pipeline with calculate(): the trace is built
     * once per call and never recomputes astronomy or parses exception
     * strings.
     *
     * @param Coordinates|array{0: mixed, 1: mixed} $coordinates VO or [lat, lon] pair.
     * @param CivilDate $date Civil date to compute.
     * @param CalculationParameters $parameters Method defaults + overrides.
     * @return PrayerCalculationOutcome Schedule plus provenance.
     */
    public function calculateWithMetadata(
        Coordinates|array $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerCalculationOutcome {
        $requested = self::normalizeCoordinates($coordinates);
        $trace = $this->run($requested, $date, $parameters);
        $warnings = [];
        $sources = $this->sourcesFor($parameters, $trace['nightMode'], $trace['polarFallbackRule'], $warnings);

        if ($trace['polarFallbackRule'] !== null) {
            $warnings[] = self::polarWarning(
                $requested,
                $date,
                $trace['effectiveCoordinates'],
                $trace['effectiveDate'],
                $trace['polarFallbackRule'],
            );
        }

        return new PrayerCalculationOutcome(
            $trace['schedule'],
            new PrayerCalculationMetadata(
                CalculationMetadata::create(
                    CalculationContext::PRAYER,
                    $warnings,
                    $sources,
                    null,
                    $this->applicability($parameters, $trace['polarFallbackRule']),
                ),
                $requested,
                $date,
                $trace['effectiveCoordinates'],
                $trace['effectiveDate'],
                $parameters,
                $trace['polarFallbackRule'],
            ),
        );
    }

    /**
     * One numeric run, shared by calculate() and calculateWithMetadata().
     *
     * Mirrors pin PrayerTimes.__init__ + _set_* UTC pipeline; round = Minutes::roundedHalfUp
     * AFTER adding effective offsets. Syuruk is a sunrise alias and never reads
     * Prayer::SYURUK adjustments (mirrors pin PrayerAdjustments having no syuruk slot).
     *
     * @param Coordinates $coords Normalized observer location.
     * @param CivilDate $date Civil date to compute.
     * @param CalculationParameters $parameters Method defaults + overrides.
     * @return array{
     *     schedule: PrayerSchedule,
     *     effectiveCoordinates: Coordinates,
     *     effectiveDate: CivilDate,
     *     polarFallbackRule: ?PolarCircleRule,
     *     nightMode: 'seasonal'|'none'|'portions',
     * } Numeric result plus the trace flags metadata needs.
     */
    private function run(Coordinates $coords, CivilDate $date, CalculationParameters $parameters): array
    {
        $elev = $parameters->elevationM;
        $effDate = $date;
        $effCoords = $coords;
        $polarFallbackRule = null;

        if (! $this->solar->isSolarDefined($effCoords, $effDate, $elev)) {
            // NONE short-circuit duplicates ThrowHandler on purpose: the handler serves
            // explicit-wiring/direct-call users while the calculator fails fast here.
            if ($parameters->polarCircleRule === PolarCircleRule::NONE) {
                throw UndefinedScheduleException::polar($effCoords, $effDate, 'none');
            }

            $probe = fn(Coordinates $c, CivilDate $d): bool => $this->solar->isSolarDefined($c, $d, $elev);
            $resolved = $this->polarCircleHandler->resolve($coords, $date, $probe);
            $effCoords = $resolved['coordinates'];
            $effDate = $resolved['date'];

            if (! $this->solar->isSolarDefined($effCoords, $effDate, $elev)) {
                throw UndefinedScheduleException::polar($effCoords, $effDate, $parameters->polarCircleRule->value);
            }

            // The wired handler is authoritative: default() can be paired with
            // parameters that select a different rule, and custom handlers may
            // implement something else entirely. Only fall back to the policy
            // when a legacy handler does not report the rule it applied.
            $polarFallbackRule = $resolved['rule'] ?? $parameters->polarCircleRule;
        }

        $day = $this->solar->solarTime($effCoords, $effDate, $elev);

        // isSolarDefined() already proves tomorrow's sunrise exists, so the
        // CivilDate edge (2100-12-31) cannot reach this call for a conforming
        // engine; a raw ValidationException here is the truthful error for an
        // engine that violates that contract.
        $tomorrowDate = $effDate->plusDays(1);

        $tomorrowSunrise = $this->solar->solarTime($effCoords, $tomorrowDate, $elev)->sunrise;
        $nightSec = $tomorrowSunrise->getTimestamp() - $day->sunset->getTimestamp();

        $eff = $parameters->methodAdjustments->combinedWith($parameters->adjustments);

        $temps = $this->night->resolve($effCoords, $effDate, $elev, $parameters, $day, $nightSec);

        $fajr = $this->adjusted($temps['fajr'], $eff, Prayer::FAJR);
        $imsak = $this->adjusted(Minutes::add($fajr, -$parameters->imsakOffsetMinutes), $eff, Prayer::IMSAK);

        $sunrise = $this->adjusted($day->sunrise, $eff, Prayer::SUNRISE);
        $syuruk = $sunrise;
        $ishraq = $this->adjusted(Minutes::add($sunrise, $parameters->ishraqOffsetMinutes), $eff, Prayer::ISHRAQ);
        $dhuha = $this->adjusted(Minutes::add($sunrise, $parameters->dhuhaOffsetMinutes), $eff, Prayer::DHUHA);
        $dhuhr = $this->adjusted(Minutes::add($day->transit, $parameters->dhuhrOffsetMinutes), $eff, Prayer::DHUHR);

        $asrTemp = $this->solar->afternoon($effCoords, $effDate, $elev, $parameters->madhab->shadowLength());

        if ($asrTemp === null) {
            throw new AstronomicalException(sprintf(
                'Unable to compute Asr: the afternoon shadow length is undefined for these coordinates and date (coordinates=%s, date=%s).',
                (string) $effCoords,
                $effDate->isoformat(),
            ));
        }

        $asr = $this->adjusted($asrTemp, $eff, Prayer::ASR);

        // Asr ordering: clamp up to Dhuhr first, then down to Maghrib once it
        // exists. The second clamp is the final authority, so the schedule
        // always keeps asr <= maghrib; it preserves dhuhr <= asr whenever
        // dhuhr <= maghrib, which the empty-adjustment ordering sweeps assert
        // for the supported grid. Caller offsets are bounded to ±60 minutes
        // but can still invert the anchors at high latitude, and in that case
        // the Maghrib clamp wins by design.
        if ($asr < $dhuhr) {
            $asr = $dhuhr;
        }

        $maghribBase = $this->maghribBase($effCoords, $effDate, $elev, $parameters->maghribRule, $day->sunset);

        $maghrib = $this->adjusted($maghribBase, $eff, Prayer::MAGHRIB);

        $isha = $this->adjusted($temps['isha'], $eff, Prayer::ISHA);

        if ($asr > $maghrib) {
            $asr = $maghrib;
        }

        return [
            'schedule' => new PrayerSchedule($imsak, $fajr, $sunrise, $syuruk, $ishraq, $dhuha, $dhuhr, $asr, $maghrib, $isha),
            'effectiveCoordinates' => $effCoords,
            'effectiveDate' => $effDate,
            'polarFallbackRule' => $polarFallbackRule,
            'nightMode' => $temps['mode'],
        ];
    }

    /**
     * Collect the sources that actually ran, warning on unidentified components.
     *
     * @param CalculationParameters $parameters Policy used for this calculation.
     * @param string $nightMode Selected night mode ('seasonal'|'none'|'portions').
     * @param PolarCircleRule|null $fallbackRule Applied polar fallback, if any.
     * @param list<CalculationWarning> $warnings Warning sink, appended in place.
     * @return list<CalculationSource> Unsorted sources (the envelope sorts).
     */
    private function sourcesFor(
        CalculationParameters $parameters,
        string $nightMode,
        ?PolarCircleRule $fallbackRule,
        array &$warnings,
    ): array {
        $sources = [
            self::componentSource($this->solar, 'solar', $warnings),
            CalculationSource::algorithm(
                'prayer.method.' . $parameters->method->value,
                CalculationMethod::SOURCE_VERSION,
            ),
            self::componentSource($parameters->ishaRule, 'isha', $warnings),
            self::componentSource($parameters->maghribRule, 'maghrib', $warnings),
        ];

        if ($nightMode === 'portions') {
            $sources[] = self::componentSource($this->highLatitudeCorrection, 'high_latitude', $warnings);
        } elseif ($nightMode === 'seasonal') {
            $sources[] = self::componentSource($this->twilightModel, 'twilight', $warnings);
        }

        if ($fallbackRule !== null) {
            $sources[] = self::componentSource($this->polarCircleHandler, 'polar', $warnings);
        }

        if ($parameters->adjustments->offsets !== []) {
            $sources[] = CalculationSource::callerInput('caller.adjustments');
        }

        return $sources;
    }

    /**
     * Applicability facts for one prayer run.
     *
     * @param CalculationParameters $parameters Policy snapshot used by the run.
     * @param PolarCircleRule|null $fallbackRule Rule that ran, or null when no polar fallback applied.
     * @return Applicability Supported solar model plus the run's assumptions.
     */
    private function applicability(
        CalculationParameters $parameters,
        ?PolarCircleRule $fallbackRule,
    ): Applicability {
        $assumptions = [
            'refraction_model' => 'standard',
            'pressure_hpa' => $this->observationConditions->pressureHpa ?? 1010,
            'temperature_c' => $this->observationConditions->temperatureC ?? 10,
            'elevation_m' => $parameters->elevationM,
            'rounding' => PrayerCalculationMetadata::ROUNDING,
        ];

        if ($fallbackRule !== null) {
            $assumptions['polar_fallback_rule'] = $fallbackRule->value;
        }

        return new Applicability(
            ApplicabilityState::SUPPORTED,
            [new ModelApplicability(
                'solar.mean-meeus',
                ApplicabilityState::SUPPORTED,
                sprintf('%04d-01-01..%04d-12-31 CE', CivilDate::MIN_YEAR, CivilDate::MAX_YEAR),
            )],
            $assumptions,
            DecisionKind::NONE,
        );
    }

    /**
     * Build the polar-fallback warning from the requested/effective pair.
     *
     * @param Coordinates $requested Requested coordinates.
     * @param CivilDate $requestedDate Requested date.
     * @param Coordinates $effective Effective coordinates.
     * @param CivilDate $effectiveDate Effective date.
     * @param PolarCircleRule $rule Applied fallback rule.
     * @return CalculationWarning Machine-readable fallback explanation.
     */
    private static function polarWarning(
        Coordinates $requested,
        CivilDate $requestedDate,
        Coordinates $effective,
        CivilDate $effectiveDate,
        PolarCircleRule $rule,
    ): CalculationWarning {
        return new CalculationWarning(
            WarningCode::POLAR_FALLBACK_APPLIED,
            'Polar fallback replaced the requested inputs because the solar day is undefined.',
            [
                'rule' => $rule->value,
                'requested_latitude' => $requested->latitude,
                'requested_longitude' => $requested->longitude,
                'effective_latitude' => $effective->latitude,
                'effective_longitude' => $effective->longitude,
                'requested_date' => $requestedDate->isoformat(),
                'effective_date' => $effectiveDate->isoformat(),
            ],
        );
    }

    private function adjusted(\DateTimeImmutable $base, PrayerAdjustments $eff, Prayer $prayer): \DateTimeImmutable
    {
        return Minutes::roundedHalfUp(Minutes::add($base, $eff->for($prayer)));
    }

    /**
     * Shared maghrib resolution for calculate() and maghribAt() (single owner).
     *
     * Callers pass their own resolved coordinates, date, and sunset: calculate()
     * passes the polar-resolved pair, maghribAt() the raw pair (it skips the
     * polar resolve by design — maghrib never consumes night length).
     *
     * @param Coordinates $coords Resolved observer location.
     * @param CivilDate $date Resolved civil date.
     * @param mixed $elevationM Observer height in metres.
     * @param MaghribRule $rule Angle or interval rule.
     * @param \DateTimeImmutable $sunset Sunset instant from the day engine.
     * @return \DateTimeImmutable Unadjusted maghrib instant (UTC).
     */
    private function maghribBase(Coordinates $coords, CivilDate $date, mixed $elevationM, MaghribRule $rule, \DateTimeImmutable $sunset): \DateTimeImmutable
    {
        $maghribMinutes = $rule->minutesAfterSunset();

        if ($maghribMinutes !== null) {
            return Minutes::add($sunset, $maghribMinutes);
        }

        $maghribAngle = $rule->angle();

        if ($maghribAngle === null) {
            throw new ConfigurationException('Invalid MaghribRule: no angle or interval defined.');
        }

        $maghribTemp = $this->solar->hourAngle($coords, $date, $elevationM, -$maghribAngle, true);

        if ($maghribTemp === null) {
            throw new AstronomicalException(sprintf(
                'Unable to compute Maghrib: the sun never reaches the angle for these coordinates and date (coordinates=%s, date=%s).',
                (string) $coords,
                $date->isoformat(),
            ));
        }

        return $maghribTemp;
    }
}
