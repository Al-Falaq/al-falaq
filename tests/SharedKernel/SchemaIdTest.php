<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;
use PHPUnit\Framework\TestCase;

/**
 * Versioned schema identities: one or two lowercase segments under alfalaq.
 */
final class SchemaIdTest extends TestCase
{
    /**
     * One- and two-segment ids carry their version unchanged.
     *
     * @return void
     */
    public function testOneAndTwoSegmentIdsAreAcceptedWithVersion(): void
    {
        $one = new SchemaId('alfalaq.metadata', '1.1');
        $two = new SchemaId('alfalaq.prayer.outcome', '1.0');

        self::assertSame('alfalaq.metadata', $one->id);
        self::assertSame('1.1', $one->version);
        self::assertSame('alfalaq.prayer.outcome', (string) $two);
    }

    /**
     * Hyphenated and underscored segments are both valid lowercase segments.
     *
     * @return void
     */
    public function testHyphenatedAndUnderscoredSegmentsAreAccepted(): void
    {
        self::assertSame('alfalaq.schema-envelope', (string) new SchemaId('alfalaq.schema-envelope', '1.0'));
        self::assertSame(
            'alfalaq.hijri.calendar_manifest',
            (string) new SchemaId('alfalaq.hijri.calendar_manifest', '1.0'),
        );
    }

    /**
     * Malformed ids are rejected and the bad id is named in the error.
     *
     * @return void
     */
    public function testMalformedIdsAreRejectedByName(): void
    {
        $ids = [
            'alfalaq',
            'alfalaq.',
            'alfalaq.metadata.extra.too',
            'Alfalaq.metadata',
            'alfalaq.Metadata',
            'alfalaq.meta data',
            'other.metadata',
            '',
        ];

        foreach ($ids as $id) {
            try {
                new SchemaId($id, '1.0');
                self::fail(sprintf('expected ValidationException for id %s', $id));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('schema id', $exception->getMessage());
            }
        }
    }

    /**
     * Versions are two-part dotted numeric strings only.
     *
     * @return void
     */
    public function testMalformedVersionsAreRejected(): void
    {
        foreach (['', '1', 'v1.0', '1.0.0', '1.a', ' 1.0'] as $version) {
            try {
                new SchemaId('alfalaq.prayer.outcome', $version);
                self::fail(sprintf('expected ValidationException for version %s', $version));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('schema version', $exception->getMessage());
            }
        }
    }

    /**
     * Rejected values are escaped and bounded so error messages stay safe.
     *
     * @return void
     */
    public function testRejectedValuesAreEscapedAndBoundedInMessages(): void
    {
        try {
            new SchemaId("alfalaq.\x00" . str_repeat('x', 200), '1.0');
            self::fail('expected ValidationException');
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();
            self::assertStringNotContainsString("\x00", $message);
            self::assertLessThan(220, strlen($message));
            self::assertSame(1, preg_match('//u', $message), 'error message must be valid UTF-8');
        }
    }
}
