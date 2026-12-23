<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Traits;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\JulianDay;

/**
 * Stateless UTC/Julian-day and decimal-year conversions for rich Moon services.
 *
 * @internal
 */
trait ResolvesUtcJulianDay
{
    use ValidatesMoonPayloads;

    /**
     * Reject caller instants that are not zero-offset UTC.
     *
     * @param \DateTimeImmutable $instant Candidate instant.
     * @param string $name Field name for error messages.
     * @return void
     */
    private static function assertUtcInstant(\DateTimeImmutable $instant, string $name): void
    {
        self::assertUtc($instant, $name);
    }

    /**
     * Julian day at UT for one zero-offset UTC instant.
     *
     * @param \DateTimeImmutable $instantUtc Zero-offset UTC instant.
     * @return float Julian day at UT.
     */
    private static function julianDayUtc(\DateTimeImmutable $instantUtc): float
    {
        $seconds = ((int) $instantUtc->format('H') * 3600)
            + ((int) $instantUtc->format('i') * 60)
            + (int) $instantUtc->format('s');

        return JulianDay::fromCivilDate(CivilDate::fromDateTime($instantUtc))->toFloat() + $seconds / 86400.0;
    }

    /**
     * Convert a UT Julian day into a zero-offset UTC instant.
     *
     * @param float $jdUtc UT Julian day.
     * @return \DateTimeImmutable Zero-offset UTC instant rounded to whole seconds.
     */
    private static function instantFromJulianDay(float $jdUtc): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . (int) round(($jdUtc - 2440587.5) * 86400.0)))
            ->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * Decimal calendar year for ΔT provider lookup from a UTC instant.
     *
     * @param \DateTimeImmutable $instantUtc Zero-offset UTC instant.
     * @return float Fractional calendar year.
     */
    private static function decimalYearFromInstant(\DateTimeImmutable $instantUtc): float
    {
        return (float) (int) $instantUtc->format('Y') + (int) $instantUtc->format('z') / 365.25;
    }

    /**
     * Decimal calendar year for ΔT provider lookup from a civil date.
     *
     * @param CivilDate $date Civil date.
     * @return float Fractional calendar year.
     */
    private static function decimalYearFromCivilDate(CivilDate $date): float
    {
        return (float) $date->year + ($date->dayOfYear() - 1) / 365.25;
    }
}
