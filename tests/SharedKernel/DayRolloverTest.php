<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use PHPUnit\Framework\TestCase;

final class DayRolloverTest extends TestCase
{
    public function testValuesAreFrozen(): void
    {
        $values = array_map(static fn(DayRollover $case): string => $case->value, DayRollover::cases());

        self::assertSame(['midnight', 'sunset', 'fajr'], $values);
        self::assertSame(DayRollover::MIDNIGHT, DayRollover::from('midnight'));
        self::assertSame(DayRollover::SUNSET, DayRollover::from('sunset'));
        self::assertSame(DayRollover::FAJR, DayRollover::from('fajr'));
        self::assertNull(DayRollover::tryFrom('maghrib'));
    }
}
