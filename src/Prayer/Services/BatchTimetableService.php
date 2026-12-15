<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\Services;

use AlFalaq\AlFalaq\Prayer\Contracts\PrayerMetadataCalculatorInterface;
use AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException;
use AlFalaq\AlFalaq\Prayer\ValueObjects\BatchRow;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Monthly batch over the single-day source of truth (P2.5).
 *
 * Global validation happens before the loop. Each day calls the metadata
 * single-day path directly so one failure neither loses earlier rows nor
 * blocks later days. The shipped monthly service is unchanged.
 */
final class BatchTimetableService
{
    /**
     * Bind an optional single-day delegate.
     *
     * A null delegate means "derive it from each call's parameters" via
     * PrayerTimesCalculator::defaultFor(), matching TimetableService.
     *
     * @param PrayerMetadataCalculatorInterface|null $calculator Explicit delegate, or null to derive per call.
     */
    private function __construct(private readonly ?PrayerMetadataCalculatorInterface $calculator) {}

    /**
     * Build the service; the delegate is derived from parameters per call.
     *
     * @return self Ready to build monthly batches.
     */
    public static function default(): self
    {
        return new self(null);
    }

    /**
     * Return a copy with an explicit metadata-capable calculator.
     *
     * @param PrayerMetadataCalculatorInterface $calculator Explicit single-day delegate.
     * @return self New service; this instance is unchanged.
     */
    public function with(PrayerMetadataCalculatorInterface $calculator): self
    {
        return new self($calculator);
    }

    /**
     * Derive the method-aware single-day pipeline when nothing was injected.
     *
     * @param CalculationParameters $parameters Parameters selecting the pipeline strategies.
     * @return PrayerMetadataCalculatorInterface Metadata-capable single-day delegate.
     */
    private static function derive(CalculationParameters $parameters): PrayerMetadataCalculatorInterface
    {
        return PrayerTimesCalculator::defaultFor($parameters);
    }

    /**
     * Compute one batch row per day of the month, in calendar order.
     *
     * Global month/year validation happens before the loop and throws as
     * TimetableService does. Per-day UndefinedScheduleException and
     * AstronomicalException become failure rows instead of aborting the month.
     *
     * @param Coordinates $coordinates Observer location.
     * @param int $year Gregorian year (1900–2100).
     * @param int $month 1–12.
     * @param CalculationParameters $parameters Method defaults + overrides.
     * @return list<BatchRow> One row per calendar day, in order.
     */
    public function monthly(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters $parameters,
    ): array {
        if ($month < 1 || $month > 12) {
            throw new ValidationException(sprintf('Invalid month %d: expected 1–12.', $month));
        }

        // TimetableService::daysInMonth() is private; derive the day count from
        // the same UTC civil-date primitive instead of widening its API.
        $days = (int) CivilDate::fromYmd($year, $month, 1)->toUtcMidnight()->format('t');
        $rule = $parameters->polarCircleRule->value;
        $calculator = $this->calculator ?? self::derive($parameters);
        $rows = [];

        for ($day = 1; $day <= $days; ++$day) {
            $date = CivilDate::fromYmd($year, $month, $day);

            try {
                $rows[] = BatchRow::success(
                    $date,
                    $coordinates,
                    $calculator->calculateWithMetadata($coordinates, $date, $parameters),
                );
            } catch (UndefinedScheduleException $e) {
                $rows[] = BatchRow::failure($date, $coordinates, $e::class, $rule);
            } catch (AstronomicalException $e) {
                $rows[] = BatchRow::failure($date, $coordinates, $e::class, $rule);
            }
        }

        return $rows;
    }
}
