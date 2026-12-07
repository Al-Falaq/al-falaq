<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Data\MonthStartData;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use PHPUnit\Framework\TestCase;

/**
 * Shared table parsing and range-checked indexing.
 */
final class MonthStartDataTest extends TestCase
{
    /**
     * A stored day PHP would normalize is rejected, not silently shifted.
     *
     * @return void
     */
    public function testMalformedStoredDayIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        MonthStartData::civilDates(['2023-02-30']);
    }

    /**
     * The shared index guard rejects a Hijri month outside the covered span.
     *
     * @return void
     */
    public function testIndexForRejectsAnOutOfSpanMonth(): void
    {
        $this->expectException(HijriOutOfRangeException::class);
        MonthStartData::indexFor(1445, 1, 12, 1446, 1, 'uqu', '1445-01..1445-12 AH');
    }
}
