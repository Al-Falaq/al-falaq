<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use PHPUnit\Framework\TestCase;

final class LocaleIdTest extends TestCase
{
    public function testParsesAndNormalisesSupportedSubsets(): void
    {
        foreach ([
            'ar' => 'ar',
            'ar-EG' => 'ar-EG',
            'ar-Arab-EG' => 'ar-Arab-EG',
            'EN-latn-us' => 'en-Latn-US',
            'en-LATN-us' => 'en-Latn-US',
            'ms-419' => 'ms-419',
            'fil-PH' => 'fil-PH',
        ] as $input => $expected) {
            self::assertSame($expected, (string) LocaleId::fromString($input));
        }
    }

    public function testExposesNormalisedSubtags(): void
    {
        $id = LocaleId::fromString('FA-IR');

        self::assertSame('fa', $id->language());
        self::assertNull($id->script());
        self::assertSame('IR', $id->region());
    }

    public function testParentUsesStrictBcp47Truncation(): void
    {
        self::assertNull(LocaleId::fromString('en')->parent());
        self::assertSame('ar', LocaleId::fromString('ar-EG')->parent()?->__toString());
        self::assertSame('ar-Latn', LocaleId::fromString('ar-Latn-EG')->parent()?->__toString());
        self::assertSame('ar', LocaleId::fromString('ar-Latn')->parent()?->__toString());
    }

    public function testRejectsTagsOutsideTheSupportedSubset(): void
    {
        foreach ([
            '',
            'e',
            'engl',
            '123',
            'en-Latnx',
            'en-U',
            'en-1',
            'en-ABC',
            'en--US',
            'en-US-',
            'en-US-u-ca-islamic',
            'en-US-x-private',
            'en-US-POSIX',
            'en-US-Latn',
            'en-Latn-US-EG',
        ] as $tag) {
            try {
                LocaleId::fromString($tag);
                self::fail(sprintf('Expected locale tag "%s" to be rejected.', $tag));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('Invalid locale tag', $exception->getMessage());
            }
        }
    }

    public function testRejectedTagCannotForgeLogLines(): void
    {
        try {
            LocaleId::fromString("en-US\nINJECT=1\r\nX\x00Y\x7F");
            self::fail('Expected the tag to be rejected.');
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();
            self::assertStringNotContainsString("\n", $message);
            self::assertStringNotContainsString("\r", $message);
            self::assertStringContainsString('en-US?INJECT=1??X?Y?', $message);
        }
    }

    public function testRejectedTagIsBoundedInTheMessage(): void
    {
        try {
            LocaleId::fromString(str_repeat('A', 200));
            self::fail('Expected the tag to be rejected.');
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();
            self::assertStringContainsString(str_repeat('A', 64), $message);
            self::assertStringNotContainsString(str_repeat('A', 65), $message);
        }
    }

    public function testRejectedMultibyteTagStaysValidUtf8InTheMessage(): void
    {
        $tag = str_repeat('a', 56) . "\u{00E9}" . str_repeat('b', 20);

        try {
            LocaleId::fromString($tag);
            self::fail('Expected the tag to be rejected.');
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();
            self::assertSame(1, preg_match('//u', $message));
            self::assertStringNotContainsString("\u{00E9}", $message);
            self::assertStringContainsString(str_repeat('a', 56) . '\\xC3\\xA9', $message);
        }
    }

    public function testPublicSurfaceIsFrozen(): void
    {
        $methods = array_map(
            static fn(\ReflectionMethod $method): string => $method->getName(),
            (new \ReflectionClass(LocaleId::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
        );
        sort($methods);

        self::assertSame(['__toString', 'fromString', 'language', 'parent', 'region', 'script'], $methods);
        self::assertTrue((new \ReflectionMethod(LocaleId::class, 'fromString'))->isStatic());
    }
}
