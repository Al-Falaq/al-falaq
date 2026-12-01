<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * C1 validation vocabulary: enum values, validated source/tolerance/vector facts.
 */
final class VocabularyTest extends TestCase
{
    /**
     * The frozen wire values of the reference-category enum.
     */
    public function testReferenceCategoryValues(): void
    {
        self::assertSame([
            'pin_parity',
            'reference_implementation',
            'published_timetable',
            'observation_report',
            'authority_announcement',
        ], array_map(static fn(ReferenceCategory $c): string => $c->value, ReferenceCategory::cases()));
    }

    /**
     * A reviewed source is accepted with its identity intact.
     */
    public function testSourceIdentityAcceptsAReviewedSource(): void
    {
        $source = self::source();
        self::assertSame('example-timetable-2025', $source->id);
        self::assertTrue($source->independentOfPin);
    }

    /**
     * Source ids outside the stable grammar are rejected.
     *
     * @param string $id Rejected source id.
     */
    #[DataProvider('invalidIdProvider')]
    public function testSourceIdentityRejectsInvalidIds(string $id): void
    {
        $this->expectException(ValidationException::class);
        self::source($id);
    }

    /**
     * Invalid source ids: empty, uppercase, leading dot, space and newline.
     *
     * @return iterable<string, array{string}>
     */
    public static function invalidIdProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'uppercase' => ['Example'];
        yield 'leading dot' => ['.example'];
        yield 'space' => ['example source'];
        yield 'newline' => ["example\n"];
    }

    /**
     * A syntactically shaped but impossible calendar date is rejected.
     */
    public function testSourceIdentityRejectsInvalidCalendarDate(): void
    {
        $this->expectException(ValidationException::class);

        new SourceIdentity(
            'example-timetable-2025',
            'Example published timetable',
            'https://example.invalid/timetable',
            '2025-edition',
            '2025-02-30',
            'CC-BY-4.0',
            true,
        );
    }

    /**
     * Every tolerance rule decides containment in both directions.
     *
     * @param string $rule Comparison rule under test.
     * @param float $absoluteError Absolute error to compare.
     * @param float $relativeError Relative error to compare.
     * @param bool $expected Expected containment decision.
     */
    #[DataProvider('toleranceRuleProvider')]
    public function testToleranceContainsHonoursRule(string $rule, float $absoluteError, float $relativeError, bool $expected): void
    {
        $tolerance = match ($rule) {
            'abs_le' => new Tolerance('minute', 1.0, 0.01, 'abs_le'),
            'rel_le' => new Tolerance('minute', 1.0, 0.01, 'rel_le'),
            default => new Tolerance('minute', 1.0, 0.01, 'abs_or_rel'),
        };

        self::assertSame($expected, $tolerance->contains($absoluteError, $relativeError));
    }

    /**
     * Containment decisions for each rule at and beyond its bound.
     *
     * @return iterable<string, array{string, float, float, bool}>
     */
    public static function toleranceRuleProvider(): iterable
    {
        yield 'abs_le within absolute bound' => ['abs_le', 0.5, 0.9, true];
        yield 'abs_le beyond absolute bound' => ['abs_le', 2.0, 0.0, false];
        yield 'abs_le ignores a passing relative bound' => ['abs_le', 2.0, 0.005, false];
        yield 'rel_le within relative bound' => ['rel_le', 0.0, 0.005, true];
        yield 'rel_le beyond relative bound' => ['rel_le', 0.0, 0.05, false];
        yield 'abs_or_rel via relative bound' => ['abs_or_rel', 2.0, 0.005, true];
        yield 'abs_or_rel beyond both bounds' => ['abs_or_rel', 2.0, 0.05, false];
    }

    /**
     * A tolerance needs at least one finite bound.
     */
    public function testToleranceRejectsMissingOrNonFiniteBounds(): void
    {
        $rejected = 0;

        foreach ([
            ['minute', null, null, 'abs_le'],
            ['minute', NAN, null, 'abs_le'],
            ['minute', INF, null, 'rel_le'],
        ] as $args) {
            try {
                new Tolerance($args[0], $args[1], $args[2], $args[3]);
                self::fail('Expected an invalid tolerance to be rejected.');
            } catch (ValidationException) {
                ++$rejected;
            }
        }

        self::assertSame(3, $rejected);
    }

    /**
     * A rule-bound mismatch cannot silently compare nothing.
     */
    public function testToleranceRequiresTheBoundSelectedByRule(): void
    {
        $rejected = 0;

        foreach ([
            ['minute', null, 0.01, 'abs_le'],
            ['minute', 1.0, null, 'rel_le'],
        ] as $args) {
            try {
                new Tolerance($args[0], $args[1], $args[2], $args[3]);
                self::fail('Expected a rule/bound mismatch to be rejected.');
            } catch (ValidationException) {
                ++$rejected;
            }
        }

        self::assertSame(2, $rejected);
    }

    /**
     * Unknown units and comparison rules are rejected.
     */
    public function testToleranceRejectsUnknownUnitAndRule(): void
    {
        $rejected = 0;

        foreach ([['fortnight', 1.0, null, 'abs_le'], ['minute', 1.0, null, 'between']] as $args) {
            try {
                new Tolerance($args[0], $args[1], $args[2], $args[3]);
                self::fail('Expected an invalid tolerance to be rejected.');
            } catch (ValidationException) {
                ++$rejected;
            }
        }

        self::assertSame(2, $rejected);
    }

    /**
     * Pin parity is regression protection, never independent evidence.
     */
    public function testValidationVectorRejectsPinParityAsIndependentEvidence(): void
    {
        $vector = new ValidationVector(
            'prayer.pin.fajr',
            'prayer',
            'fajr',
            ReferenceCategory::PIN_PARITY,
            self::source(),
            '3.1390,101.6869',
            '2025-03-01',
            'civil',
            'minute',
            new Tolerance('minute', 1.0),
            'Parity against the pinned port only.',
            'tests/Goldens/prayer_singapore.csv',
        );

        self::assertFalse($vector->isIndependentEvidence());
    }

    /**
     * A non-PIN vector counts only when its source is independent of the pin.
     *
     * @param bool $independentOfPin Whether the source is independent of the pin.
     * @param bool $expected Expected independent-evidence decision.
     */
    #[DataProvider('independentEvidenceProvider')]
    public function testNonPinCategoryNeedsAnIndependentSource(bool $independentOfPin, bool $expected): void
    {
        $vector = new ValidationVector(
            'prayer.example.fajr',
            'prayer',
            'fajr',
            ReferenceCategory::PUBLISHED_TIMETABLE,
            self::source(independentOfPin: $independentOfPin),
            '3.1390,101.6869',
            '2025-03-01',
            'civil',
            'minute',
            new Tolerance('minute', 1.0),
            'Published timetable for the named place and date.',
            'tests/Goldens/validation/prayer_example.csv',
        );

        self::assertSame($expected, $vector->isIndependentEvidence());
    }

    /**
     * Independence decisions for a published-timetable vector.
     *
     * @return iterable<string, array{bool, bool}>
     */
    public static function independentEvidenceProvider(): iterable
    {
        yield 'source derived from pin' => [false, false];
        yield 'source independent of pin' => [true, true];
    }

    /**
     * Build a reviewed source fixture with an overridable id and pin independence.
     *
     * @param string $id Source id.
     * @param bool $independentOfPin Whether the source is independent of the pin.
     */
    private static function source(string $id = 'example-timetable-2025', bool $independentOfPin = true): SourceIdentity
    {
        return new SourceIdentity(
            $id,
            'Example published timetable',
            'https://example.invalid/timetable',
            '2025-edition',
            '2026-12-01',
            'CC-BY-4.0',
            $independentOfPin,
        );
    }
}
