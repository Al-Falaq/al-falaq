<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\OffsetStore;
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriCalculationOutcome;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\Prayer\Services\NextPrayerResolver;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\Prayer\ValueObjects\NextPrayer;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationOutcome;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\Moon\ValueObjects\CrescentGeometryOutcome;
use AlFalaq\AlFalaq\Moon\ValueObjects\CrescentEvaluationOutcome;

/**
 * Thin composition facade over the shipped services (P1.5).
 *
 * It holds no state beyond its injected services, reads no clock, infers no
 * zone, profile or authority, and never imports Astro. Advanced operations stay
 * on the underlying services.
 */
final class AlFalaq
{
    /**
     * Bind the delegates used by every operation.
     *
     * A null single-day calculator means "derive it from each call's parameters"
     * via PrayerTimesCalculator::defaultFor(); with() can inject an explicit one.
     */
    private function __construct(
        private readonly ?PrayerTimesCalculator $prayerCalculator,
        private readonly TimetableService $timetable,
        private readonly NextPrayerResolver $nextPrayerResolver,
        private readonly QiblaCalculator $qiblaCalculator,
        private readonly CrescentCalculator $crescentCalculator,
        private readonly GregorianToHijriConverter $hijriConverter,
        private readonly CalendarRegistry $calendars,
        private readonly ProfileRegistry $profiles,
    ) {}

    /**
     * Build the facade with the shipped default services.
     *
     * @return self Facade wired with the shipped default delegates.
     */
    public static function default(): self
    {
        return new self(
            null,
            TimetableService::default(),
            NextPrayerResolver::default(),
            QiblaCalculator::default(),
            CrescentCalculator::default(),
            GregorianToHijriConverter::default(),
            CalendarRegistry::default(),
            ProfileRegistry::default(),
        );
    }

    /**
     * Return a copy with selected delegates replaced (explicit wiring only).
     *
     * The injected single-day PrayerTimesCalculator affects only
     * prayerTimes() and prayerTimesWithMetadata(); monthly operations use the
     * separately injectable TimetableService.
     *
     * @param PrayerTimesCalculator|null $prayerCalculator Optional single-day calculator.
     * @param TimetableService|null $timetable Optional monthly timetable service.
     * @param QiblaCalculator|null $qiblaCalculator Optional Qibla calculator.
     * @param CrescentCalculator|null $crescentCalculator Optional crescent calculator.
     * @param GregorianToHijriConverter|null $hijriConverter Optional Hijri converter.
     * @param CalendarRegistry|null $calendars Optional calendar registry.
     * @param ProfileRegistry|null $profiles Optional profile registry.
     * @return self Copy with the supplied delegates replaced.
     */
    public function with(
        ?PrayerTimesCalculator $prayerCalculator = null,
        ?TimetableService $timetable = null,
        ?QiblaCalculator $qiblaCalculator = null,
        ?CrescentCalculator $crescentCalculator = null,
        ?GregorianToHijriConverter $hijriConverter = null,
        ?CalendarRegistry $calendars = null,
        ?ProfileRegistry $profiles = null,
    ): self {
        return new self(
            $prayerCalculator ?? $this->prayerCalculator,
            $timetable ?? $this->timetable,
            $this->nextPrayerResolver,
            $qiblaCalculator ?? $this->qiblaCalculator,
            $crescentCalculator ?? $this->crescentCalculator,
            $hijriConverter ?? $this->hijriConverter,
            $calendars ?? $this->calendars,
            $profiles ?? $this->profiles,
        );
    }

    /**
     * One single-day prayer schedule.
     *
     * @param Coordinates $coordinates Observer location.
     * @param CivilDate $date Civil date to compute.
     * @param CalculationParameters|CalculationProfile $parameters Method rules or a named profile.
     * @param LocalDateContext|null $context Optional display-only civil context.
     * @return PrayerSchedule All instants in UTC.
     */
    public function prayerTimes(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): PrayerSchedule {
        $this->assertDisplayOnly($context);
        $resolved = self::params($parameters);

        return $this->prayerCalculator($resolved)->calculate($coordinates, $date, $resolved);
    }

    /**
     * One schedule per day of a month, in order.
     *
     * @param Coordinates $coordinates Observer location.
     * @param int $year Gregorian year.
     * @param int $month Gregorian month 1–12.
     * @param CalculationParameters|CalculationProfile $parameters Method rules or a named profile.
     * @param LocalDateContext|null $context Optional display-only civil context.
     * @return list<PrayerSchedule> One schedule per day, in order.
     */
    public function monthlyPrayerTimes(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): array {
        $this->assertDisplayOnly($context);

        return $this->timetable->monthly($coordinates, $year, $month, self::params($parameters));
    }

    /**
     * Resolve the upcoming prayer from two explicit schedules.
     *
     * @param PrayerSchedule $today Today's schedule (UTC).
     * @param PrayerSchedule $tomorrow Tomorrow's schedule (UTC).
     * @param \DateTimeImmutable $nowUtc Explicit now in UTC.
     * @return NextPrayer Prayer, instant, and seconds until it.
     */
    public function nextPrayer(
        PrayerSchedule $today,
        PrayerSchedule $tomorrow,
        \DateTimeImmutable $nowUtc,
    ): NextPrayer {
        return $this->nextPrayerResolver->resolve($today, $tomorrow, $nowUtc);
    }

    /**
     * True-north Qibla result.
     *
     * @param Coordinates $coordinates Observer location.
     * @return QiblaResult Bearing and distance.
     */
    public function qibla(Coordinates $coordinates): QiblaResult
    {
        return $this->qiblaCalculator->calculate($coordinates);
    }

    /**
     * Verdicts for all four crescent criteria at sunset.
     *
     * @param Coordinates $coordinates Observer location.
     * @param CivilDate $date Civil date to evaluate.
     * @param float|null $deltaTOverride Seconds override for TT−UT1; null uses the provider.
     * @return array{yallop: mixed, odeh: mixed, mabims1992: mixed, neomabims2021: mixed} Verdicts keyed by criterion.
     */
    public function crescentVisibility(
        Coordinates $coordinates,
        CivilDate $date,
        ?float $deltaTOverride = null,
    ): array {
        return $this->crescentCalculator->evaluate($coordinates, $date, $deltaTOverride);
    }

    /**
     * Convert one instant to a Hijri date under an explicitly named calendar.
     *
     * @param \DateTimeImmutable $instant Instant to convert.
     * @param string|HijriCalendar $calendar Registered key or calendar instance.
     * @param Coordinates|null $coordinates Explicit coordinates required for SUNSET rollover.
     * @param CalculationParameters|null $parameters Explicit parameters required for SUNSET rollover.
     * @param LocalDateContext|null $context Optional civil context; only SUNSET is accepted.
     * @param OffsetStore|null $offsets Official day corrections, if any.
     * @return HijriDate Converted Hijri date.
     */
    public function hijriDate(
        \DateTimeImmutable $instant,
        string|HijriCalendar $calendar,
        ?Coordinates $coordinates = null,
        ?CalculationParameters $parameters = null,
        ?LocalDateContext $context = null,
        ?OffsetStore $offsets = null,
    ): HijriDate {
        $this->assertDisplayOnly($context);

        return $this->hijriConverter->convert(
            $instant,
            $this->calendar($calendar),
            self::sunsetCoordinates($context, $coordinates),
            self::sunsetParameters($context, $parameters),
            self::sunsetRequested($context),
            $offsets,
        );
    }

    /**
     * Reverse conversion through the explicitly named calendar.
     *
     * @param HijriDate $date Hijri date to convert.
     * @param string|HijriCalendar $calendar Registered key or calendar instance.
     * @return CivilDate Matching Gregorian day.
     */
    public function convertHijri(HijriDate $date, string|HijriCalendar $calendar): CivilDate
    {
        return $this->calendar($calendar)->toGregorian($date);
    }

    /**
     * Single-day schedule plus frozen provenance.
     *
     * @param Coordinates $coordinates Observer location.
     * @param CivilDate $date Civil date to compute.
     * @param CalculationParameters|CalculationProfile $parameters Method rules or a named profile.
     * @param LocalDateContext|null $context Optional display-only civil context.
     * @return PrayerCalculationOutcome Schedule plus provenance.
     */
    public function prayerTimesWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): PrayerCalculationOutcome {
        $this->assertDisplayOnly($context);
        $resolved = self::params($parameters);

        return $this->prayerCalculator($resolved)->calculateWithMetadata($coordinates, $date, $resolved);
    }

    /**
     * One outcome per day of a month, in order, with provenance.
     *
     * @param Coordinates $coordinates Observer location.
     * @param int $year Gregorian year.
     * @param int $month Gregorian month 1–12.
     * @param CalculationParameters|CalculationProfile $parameters Method rules or a named profile.
     * @param LocalDateContext|null $context Optional display-only civil context.
     * @return list<PrayerCalculationOutcome> One outcome per day, in order.
     */
    public function monthlyPrayerTimesWithMetadata(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): array {
        $this->assertDisplayOnly($context);

        return $this->timetable->monthlyWithMetadata($coordinates, $year, $month, self::params($parameters));
    }

    /**
     * Qibla result plus provenance.
     *
     * @param Coordinates $coordinates Observer location.
     * @return QiblaCalculationOutcome Result plus provenance.
     */
    public function qiblaWithMetadata(Coordinates $coordinates): QiblaCalculationOutcome
    {
        return $this->qiblaCalculator->calculateWithMetadata($coordinates);
    }

    /**
     * Sunset geometry plus provenance.
     *
     * @param Coordinates $coordinates Observer location.
     * @param CivilDate $date Civil date to evaluate.
     * @param float|null $deltaTOverride Seconds override for TT−UT1; null uses the provider.
     * @return CrescentGeometryOutcome Geometry plus provenance.
     */
    public function crescentGeometryWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        ?float $deltaTOverride = null,
    ): CrescentGeometryOutcome {
        return $this->crescentCalculator->atSunsetWithMetadata($coordinates, $date, $deltaTOverride);
    }

    /**
     * Criterion verdicts plus provenance.
     *
     * @param Coordinates $coordinates Observer location.
     * @param CivilDate $date Civil date to evaluate.
     * @param float|null $deltaTOverride Seconds override for TT−UT1; null uses the provider.
     * @return CrescentEvaluationOutcome Geometry, verdicts, and provenance.
     */
    public function crescentEvaluationWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        ?float $deltaTOverride = null,
    ): CrescentEvaluationOutcome {
        return $this->crescentCalculator->evaluateWithMetadata($coordinates, $date, $deltaTOverride);
    }

    /**
     * Hijri date plus provenance.
     *
     * @param \DateTimeImmutable $instant Instant to convert.
     * @param string|HijriCalendar $calendar Registered key or calendar instance.
     * @param Coordinates|null $coordinates Explicit coordinates required for SUNSET rollover.
     * @param CalculationParameters|null $parameters Explicit parameters required for SUNSET rollover.
     * @param LocalDateContext|null $context Optional civil context; only SUNSET is accepted.
     * @param OffsetStore|null $offsets Official day corrections, if any.
     * @return HijriCalculationOutcome Converted date plus provenance.
     */
    public function hijriDateWithMetadata(
        \DateTimeImmutable $instant,
        string|HijriCalendar $calendar,
        ?Coordinates $coordinates = null,
        ?CalculationParameters $parameters = null,
        ?LocalDateContext $context = null,
        ?OffsetStore $offsets = null,
    ): HijriCalculationOutcome {
        $this->assertDisplayOnly($context);

        return $this->hijriConverter->convertWithMetadata(
            $instant,
            $this->calendar($calendar),
            self::sunsetCoordinates($context, $coordinates),
            self::sunsetParameters($context, $parameters),
            self::sunsetRequested($context),
            $offsets,
        );
    }

    /** Resolve a string key through the shipped registry; unknown keys throw. */
    private function calendar(string|HijriCalendar $calendar): HijriCalendar
    {
        return is_string($calendar) ? $this->calendars->get($calendar) : $calendar;
    }

    /** Profiles contribute their parameters verbatim. */
    private static function params(CalculationParameters|CalculationProfile $parameters): CalculationParameters
    {
        return $parameters instanceof CalculationProfile ? $parameters->parameters : $parameters;
    }

    /**
     * Select the single-day pipeline from the caller's parameters unless a
     * calculator was injected explicitly. This keeps facade output identical
     * to PrayerTimesCalculator::defaultFor($parameters) for non-default rules.
     */
    private function prayerCalculator(CalculationParameters $parameters): PrayerTimesCalculator
    {
        return $this->prayerCalculator ?? PrayerTimesCalculator::defaultFor($parameters);
    }

    /** FAJR is never a facade rollover. */
    private function assertDisplayOnly(?LocalDateContext $context): void
    {
        if ($context !== null && $context->rollover === DayRollover::FAJR) {
            throw new ValidationException('FAJR rollover is not a facade operation; Fajr rollover is not provided by the 0.7.0 facade.');
        }
    }

    private static function sunsetRequested(?LocalDateContext $context): bool
    {
        return $context !== null && $context->rollover === DayRollover::SUNSET;
    }

    private static function sunsetCoordinates(?LocalDateContext $context, ?Coordinates $coordinates): ?Coordinates
    {
        if (self::sunsetRequested($context) && $coordinates === null) {
            throw new ValidationException('SUNSET rollover requires explicit coordinates.');
        }

        return $coordinates;
    }

    private static function sunsetParameters(?LocalDateContext $context, ?CalculationParameters $parameters): ?CalculationParameters
    {
        if (self::sunsetRequested($context) && $parameters === null) {
            throw new ValidationException('SUNSET rollover requires explicit calculation parameters.');
        }

        return $parameters;
    }
}
