<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Traits;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Stateless IANA zone resolution shared by the civil-time value objects.
 *
 * PHP also accepts abbreviations and raw offsets, which carry no tzdb
 * transition rules; those are not IANA identifiers and would silently misplace
 * a wall time. Resolution therefore constructs the zone and checks for tzdb
 * transition data, rather than trusting the host's listIdentifiers() registry
 * (which also contains file names such as `localtime`). Those file names are
 * rejected in string and instance form because their meaning follows the
 * machine's /etc/localtime or the bundled POSIX rules. `UTC` and `GMT` are
 * zero-offset IANA names; `Etc/GMT±N` are fixed-offset IANA names using the
 * POSIX reversed-sign convention (`Etc/GMT+12` is UTC-12). All pass.
 */
trait ResolvesIanaZone
{
    /**
     * Resolve an IANA name or an already-resolved zone at the edge.
     *
     * @param \DateTimeZone|string $zone IANA name or zone instance.
     * @return \DateTimeZone Validated IANA zone.
     */
    private static function ianaZone(\DateTimeZone|string $zone): \DateTimeZone
    {
        if ($zone instanceof \DateTimeZone) {
            return self::requireIanaZone($zone, $zone->getName());
        }

        try {
            $resolved = new \DateTimeZone($zone);
        } catch (\Exception $previous) {
            throw self::invalidZone($zone, $previous);
        }

        return self::requireIanaZone($resolved, $zone);
    }

    /**
     * Reject host-dependent file names and zones without tzdb transition data.
     *
     * @param \DateTimeZone $zone Resolved zone.
     * @param string $requested Original caller value.
     * @return \DateTimeZone The same zone when it is a valid IANA identifier.
     */
    private static function requireIanaZone(\DateTimeZone $zone, string $requested): \DateTimeZone
    {
        // Check the resolved name too: an already-constructed instance must not
        // bypass the rejection applied to the same value as a string.
        foreach (['localtime', 'posixrules'] as $fileName) {
            if (strtolower($requested) === $fileName || strtolower($zone->getName()) === $fileName) {
                throw self::invalidZone($requested);
            }
        }

        // GMT is an IANA link to Etc/GMT; PHP reports it without transitions,
        // but its zero offset is fixed and host-independent.
        if (strtolower($zone->getName()) === 'gmt') {
            return $zone;
        }

        if ($zone->getTransitions(0, 0) === false) {
            throw self::invalidZone($requested);
        }

        return $zone;
    }

    /**
     * Build the single invalid-zone failure.
     *
     * @param string $zone Caller-supplied value.
     * @param \Exception|null $previous Underlying constructor failure, if any.
     * @return ValidationException Typed failure.
     */
    private static function invalidZone(string $zone, ?\Exception $previous = null): ValidationException
    {
        return new ValidationException(sprintf(
            'Invalid IANA time zone "%s"; pass a valid identifier, see docs/user/timezone.md.',
            $zone,
        ), 0, $previous);
    }
}
