<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Shared parsing for the generated month-start constants.
 *
 * @internal
 */
final class MonthStartData
{
    /**
     * Parse generated ISO month starts into validated civil dates.
     *
     * @param non-empty-list<string> $starts Stored YYYY-MM-DD days.
     * @return non-empty-list<CivilDate> Parsed days in input order.
     */
    public static function civilDates(array $starts): array
    {
        return array_map(static function (string $iso): CivilDate {
            $dateTime = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new \DateTimeZone('UTC'));

            if ($dateTime === false || $dateTime->format('Y-m-d') !== $iso) {
                throw HijriDataException::forMonthStart($iso);
            }

            return CivilDate::fromDateTime($dateTime);
        }, $starts);
    }
}
