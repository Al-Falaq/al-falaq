<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Geomagnetism;

use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\CompassZoneAssessment;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\DeclinationAccuracy;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Optional typed assessment value objects and their nested-source guards (PR 2 Task 2).
 */
final class AssessmentTest extends TestCase
{
    public function testDeclinationAccuracyAcceptsZeroAsAnOrdinaryNumericValue(): void
    {
        $accuracy = new DeclinationAccuracy(
            'declination',
            'degrees',
            'example.metric',
            0.0,
            EvaluationFixture::rawSource(null, EvaluationFixture::DIGEST, '2025.0..2030.0'),
        );

        self::assertSame('declination', $accuracy->quantity);
        self::assertSame('degrees', $accuracy->unit);
        self::assertSame('example.metric', $accuracy->metricId);
        self::assertSame(0.0, $accuracy->value);
        self::assertSame([
            'quantity' => 'declination',
            'unit' => 'degrees',
            'metric_id' => 'example.metric',
            'value' => 0.0,
            'source' => [
                'id' => 'geomagnetic.coefficients.example',
                'kind' => 'official_data',
                'version' => null,
                'digest' => EvaluationFixture::DIGEST,
                'range' => '2025.0..2030.0',
            ],
        ], $accuracy->toArray());
    }

    public function testCompassZoneAssessmentAcceptsArbitrarySchemeAndZoneIds(): void
    {
        $scheme = "schème.محلي.v1";
        $zone = "منطقة-أ";
        $assessment = new CompassZoneAssessment($scheme, $zone, EvaluationFixture::coefficientSource());

        self::assertSame($scheme, $assessment->schemeId);
        self::assertSame($zone, $assessment->zoneId);
        self::assertSame([
            'scheme_id' => $scheme,
            'zone_id' => $zone,
            'source' => EvaluationFixture::coefficientSource()->toArray(),
        ], $assessment->toArray());
        self::assertEquals(
            $assessment->toArray(),
            json_decode((string) json_encode($assessment->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => [" \t\n "];
        yield 'form feed' => ["\f"];
        yield 'non-breaking space' => ["\u{00A0}"];
        yield 'malformed UTF-8' => ["text.\xFF"];
    }

    #[DataProvider('invalidTexts')]
    public function testDeclinationAccuracyRejectsInvalidQuantity(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        new DeclinationAccuracy($invalid, 'degrees', 'example.metric', 0.0, EvaluationFixture::coefficientSource());
    }

    #[DataProvider('invalidTexts')]
    public function testDeclinationAccuracyRejectsInvalidUnit(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        new DeclinationAccuracy('declination', $invalid, 'example.metric', 0.0, EvaluationFixture::coefficientSource());
    }

    #[DataProvider('invalidTexts')]
    public function testDeclinationAccuracyRejectsInvalidMetricId(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        new DeclinationAccuracy('declination', 'degrees', $invalid, 0.0, EvaluationFixture::coefficientSource());
    }

    #[DataProvider('invalidTexts')]
    public function testCompassZoneAssessmentRejectsInvalidSchemeId(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        new CompassZoneAssessment($invalid, 'example-zone', EvaluationFixture::coefficientSource());
    }

    #[DataProvider('invalidTexts')]
    public function testCompassZoneAssessmentRejectsInvalidZoneId(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        new CompassZoneAssessment('example.scheme', $invalid, EvaluationFixture::coefficientSource());
    }

    #[DataProvider('nonFiniteValues')]
    public function testDeclinationAccuracyRejectsNonFiniteValue(float $invalid): void
    {
        $this->expectException(ValidationException::class);

        new DeclinationAccuracy('declination', 'degrees', 'example.metric', $invalid, EvaluationFixture::coefficientSource());
    }

    /** @return array<string, array{0: float}> */
    public static function nonFiniteValues(): array
    {
        return ['NAN' => [NAN], 'INF' => [INF], '-INF' => [-INF]];
    }

    #[DataProvider('unsafeNestedSourceFields')]
    public function testDeclinationAccuracySourceObeysTheNestedUtf8Guard(?string $version, ?string $range): void
    {
        $this->expectException(ValidationException::class);

        new DeclinationAccuracy(
            'declination',
            'degrees',
            'example.metric',
            0.0,
            EvaluationFixture::rawSource($version, EvaluationFixture::DIGEST, $range),
        );
    }

    #[DataProvider('unsafeNestedSourceFields')]
    public function testCompassZoneAssessmentSourceObeysTheNestedUtf8Guard(?string $version, ?string $range): void
    {
        $this->expectException(ValidationException::class);

        new CompassZoneAssessment(
            'example.scheme',
            'example-zone',
            EvaluationFixture::rawSource($version, EvaluationFixture::DIGEST, $range),
        );
    }

    /** @return array<string, array{0: ?string, 1: ?string}> */
    public static function unsafeNestedSourceFields(): array
    {
        return [
            'blank version' => [' ', '2025.0..2030.0'],
            'malformed UTF-8 version' => ["v\xFF", '2025.0..2030.0'],
            'blank range' => [null, ' '],
            'malformed UTF-8 range' => [null, "2025.0..\xFF"],
        ];
    }

    public function testAssessmentTextFollowsEcmascriptWhitespaceSemantics(): void
    {
        $nel = "\u{0085}";
        $accuracy = new DeclinationAccuracy($nel, 'degrees', 'example.metric', 0.0, EvaluationFixture::coefficientSource());
        $zone = new CompassZoneAssessment($nel, 'example-zone', EvaluationFixture::coefficientSource());

        self::assertSame($nel, $accuracy->quantity);
        self::assertSame($nel, $zone->schemeId);

        foreach ([
            static fn(): DeclinationAccuracy => new DeclinationAccuracy(
                "\u{FEFF}",
                'degrees',
                'example.metric',
                0.0,
                EvaluationFixture::coefficientSource(),
            ),
            static fn(): CompassZoneAssessment => new CompassZoneAssessment(
                'example.scheme',
                "\u{FEFF}",
                EvaluationFixture::coefficientSource(),
            ),
        ] as $build) {
            try {
                $build();
                self::fail('Expected ValidationException for an ECMAScript BOM-only text.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testSharedCalculationSourceFactoriesRemainUnchanged(): void
    {
        self::assertSame([
            'id' => 'geomagnetic.evaluator.example',
            'kind' => 'algorithm',
            'version' => null,
            'digest' => null,
            'range' => null,
        ], CalculationSource::algorithm('geomagnetic.evaluator.example')->toArray());
    }
}
