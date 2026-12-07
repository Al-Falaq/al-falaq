<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Enums\LocalTimeDisambiguation;
use PHPUnit\Framework\TestCase;

final class LocalTimeDisambiguationTest extends TestCase
{
    public function testValuesAreFrozen(): void
    {
        $values = array_map(
            static fn(LocalTimeDisambiguation $case): string => $case->value,
            LocalTimeDisambiguation::cases(),
        );

        self::assertSame(['reject', 'earlier', 'later'], $values);
        self::assertSame(LocalTimeDisambiguation::REJECT, LocalTimeDisambiguation::from('reject'));
        self::assertSame(LocalTimeDisambiguation::EARLIER, LocalTimeDisambiguation::from('earlier'));
        self::assertSame(LocalTimeDisambiguation::LATER, LocalTimeDisambiguation::from('later'));
        self::assertNull(LocalTimeDisambiguation::tryFrom('fold'));
    }
}
