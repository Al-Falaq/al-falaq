<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Caller-supplied civil-time context: a zone, a local date and a rollover policy.
 *
 * This is a presentation/civil fact, not an astronomy input. It deliberately
 * carries no coordinates and no CalculationParameters, never infers a zone from
 * either, and never reads the clock. SUNSET/FAJR callers supply the astronomy
 * inputs explicitly to the orchestration entry point instead.
 */
final readonly class LocalDateContext
{
    /**
     * @param \DateTimeZone $zone Caller's IANA zone.
     * @param CivilDate $localDate Civil date in that zone.
     * @param DayRollover $rollover Caller's day-boundary policy.
     */
    private function __construct(
        public \DateTimeZone $zone,
        public CivilDate $localDate,
        public DayRollover $rollover,
    ) {}

    /**
     * Build from an IANA name or an already-resolved zone.
     *
     * @param \DateTimeZone|string $zone IANA name or zone instance.
     * @param CivilDate $localDate Civil date in that zone.
     * @param DayRollover $rollover Day-boundary policy; MIDNIGHT preserves current behavior.
     * @return self Validated context.
     */
    public static function fromZone(
        \DateTimeZone|string $zone,
        CivilDate $localDate,
        DayRollover $rollover = DayRollover::MIDNIGHT,
    ): self {
        return new self(self::resolveZone($zone), $localDate, $rollover);
    }

    /**
     * Resolve a zone at the edge without consulting coordinates or the clock.
     *
     * @param \DateTimeZone|string $zone IANA name or zone instance.
     * @return \DateTimeZone Resolved zone.
     */
    private static function resolveZone(\DateTimeZone|string $zone): \DateTimeZone
    {
        if ($zone instanceof \DateTimeZone) {
            return $zone;
        }

        try {
            return new \DateTimeZone($zone);
        } catch (\Exception) {
            throw new ValidationException(sprintf(
                'Invalid IANA time zone "%s"; pass a valid identifier, see docs/user/timezone.md.',
                $zone,
            ));
        }
    }
}
