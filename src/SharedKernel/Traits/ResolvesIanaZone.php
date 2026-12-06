<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Traits;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Stateless IANA zone resolution shared by the civil-time value objects.
 *
 * PHP also accepts abbreviations and raw offsets, which carry no tzdb
 * transition rules; those are not IANA identifiers and would silently misplace
 * a wall time. Only registered identifiers (including historical ones) pass.
 */
trait ResolvesIanaZone
{
    /**
     * Resolve an IANA name or an already-resolved zone at the edge.
     *
     * @param \DateTimeZone|string $zone IANA name or zone instance.
     * @return \DateTimeZone Resolved zone with its full transition rules.
     */
    private static function ianaZone(\DateTimeZone|string $zone): \DateTimeZone
    {
        if ($zone instanceof \DateTimeZone) {
            return $zone;
        }

        if (! in_array($zone, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) {
            throw new ValidationException(sprintf(
                'Invalid IANA time zone "%s"; pass a valid identifier, see docs/user/timezone.md.',
                $zone,
            ));
        }

        try {
            return new \DateTimeZone($zone);
        } catch (\Exception $previous) {
            throw new ValidationException(sprintf(
                'Invalid IANA time zone "%s"; pass a valid identifier, see docs/user/timezone.md.',
                $zone,
            ), 0, $previous);
        }
    }
}
