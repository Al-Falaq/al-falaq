<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Geomagnetism;

use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * GeomagneticEvaluation derivation, identity and JSON-safety contract (PR 2 Task 2).
 */
final class GeomagneticEvaluationTest extends TestCase
{
    public function testDerivedQuantitiesUseAtan2AndHypotFromNed(): void
    {
        $evaluation = EvaluationFixture::evaluation();

        self::assertSame(5.710593137499642, $evaluation->declinationDegreesEast());
        self::assertSame(-44.85747259731694, $evaluation->inclinationDegrees());
        self::assertSame(100.4987562112089, $evaluation->horizontalIntensityNt());
        self::assertSame(141.77446878757826, $evaluation->totalIntensityNt());
    }

    public function testPureEastFieldYieldsEastPositiveNinetyDegrees(): void
    {
        $evaluation = EvaluationFixture::evaluation(0.0, 10.0, 0.0);

        self::assertSame(90.0, $evaluation->declinationDegreesEast());
        self::assertSame(0.0, $evaluation->inclinationDegrees());
        self::assertSame(10.0, $evaluation->horizontalIntensityNt());
        self::assertSame(10.0, $evaluation->totalIntensityNt());
    }

    public function testDownwardFieldYieldsDeclinationZeroAndNegativeInclination(): void
    {
        $evaluation = EvaluationFixture::evaluation(10.0, 0.0, -10.0);

        self::assertSame(0.0, $evaluation->declinationDegreesEast());
        self::assertSame(-45.0, $evaluation->inclinationDegrees());
    }

    #[DataProvider('nonFiniteNed')]
    public function testConstructorRejectsNonFiniteNedComponents(float $north, float $east, float $down): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation($north, $east, $down);
    }

    /** @return array<string, array{0: float, 1: float, 2: float}> */
    public static function nonFiniteNed(): array
    {
        return [
            'NaN north' => [NAN, 10.0, 0.0],
            'INF east' => [0.0, INF, 0.0],
            '-INF down' => [0.0, 10.0, -INF],
        ];
    }

    #[DataProvider('degenerateOrOverflowingNed')]
    public function testConstructorRejectsDegenerateHorizontalIntensityAndOverflow(float $north, float $east, float $down): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation($north, $east, $down);
    }

    /** @return array<string, array{0: float, 1: float, 2: float}> */
    public static function degenerateOrOverflowingNed(): array
    {
        return [
            'zero horizontal field' => [0.0, 0.0, -100.0],
            'negative zero horizontal field' => [-0.0, 0.0, 0.0],
            'H overflows' => [1.7e308, 1.7e308, 0.0],
            'F overflows' => [1.0e308, 0.0, 1.7e308],
        ];
    }

    public function testSchemaIdentityAndExactKeyOrder(): void
    {
        $evaluation = EvaluationFixture::evaluation(
            declinationAccuracy: EvaluationFixture::accuracy(),
            compassZoneAssessment: EvaluationFixture::zone(),
        );
        $payload = $evaluation->toArray();

        self::assertSame('alfalaq.geomagnetic_evaluation', $evaluation->schemaId()->id);
        self::assertSame('1.0', $evaluation->schemaId()->version);
        self::assertSame([
            'request',
            'model_family',
            'model_revision',
            'evaluator_source',
            'coefficient_source',
            'north_nt',
            'east_nt',
            'down_nt',
            'declination_degrees_east',
            'inclination_degrees',
            'horizontal_intensity_nt',
            'total_intensity_nt',
            'declination_accuracy',
            'compass_zone_assessment',
        ], array_keys($payload));
        self::assertSame(EvaluationFixture::request()->toArray(), $payload['request']);
        self::assertSame('geomagnetic.model.example', $payload['model_family']);
        self::assertSame('example-revision', $payload['model_revision']);
        self::assertSame(EvaluationFixture::evaluatorSource()->toArray(), $payload['evaluator_source']);
        self::assertNull($payload['evaluator_source']['version']);
        self::assertSame(EvaluationFixture::coefficientSource()->toArray(), $payload['coefficient_source']);
        self::assertSame(EvaluationFixture::DIGEST, $payload['coefficient_source']['digest']);
        self::assertSame('2025.0..2030.0', $payload['coefficient_source']['range']);
        self::assertSame(100.0, $payload['north_nt']);
        self::assertSame(10.0, $payload['east_nt']);
        self::assertSame(-100.0, $payload['down_nt']);
        self::assertSame(5.710593137499642, $payload['declination_degrees_east']);
        self::assertSame(-44.85747259731694, $payload['inclination_degrees']);
        self::assertSame(100.4987562112089, $payload['horizontal_intensity_nt']);
        self::assertSame(141.77446878757826, $payload['total_intensity_nt']);
        self::assertSame(EvaluationFixture::accuracy()->toArray(), $payload['declination_accuracy']);
        self::assertSame(EvaluationFixture::zone()->toArray(), $payload['compass_zone_assessment']);
        self::assertArrayNotHasKey('status', $payload);
        self::assertArrayNotHasKey('applicability_status', $payload);
        self::assertArrayNotHasKey('unavailable', $payload);
        self::assertArrayNotHasKey('model_id', $payload);
        self::assertArrayNotHasKey('uncertainty_degrees', $payload);
    }

    public function testOptionalAssessmentsDefaultToExplicitNull(): void
    {
        $payload = EvaluationFixture::evaluation()->toArray();

        self::assertArrayHasKey('declination_accuracy', $payload);
        self::assertNull($payload['declination_accuracy']);
        self::assertArrayHasKey('compass_zone_assessment', $payload);
        self::assertNull($payload['compass_zone_assessment']);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function invalidTexts(): iterable
    {
        yield 'blank' => [' '];
        yield 'empty' => [''];
        yield 'tab' => ["\t"];
        yield 'malformed UTF-8' => ["version.\xFF"];
    }

    #[DataProvider('invalidTexts')]
    public function testModelFamilyRejectsBlankMalformedOrNonLowercaseIds(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(modelFamily: $invalid);
    }

    #[DataProvider('invalidTexts')]
    public function testModelRevisionRejectsBlankOrMalformedUtf8(string $invalid): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(modelRevision: $invalid);
    }

    public function testModelFamilyRejectsUppercaseAndIllegalPunctuation(): void
    {
        foreach (['Upper', 'model family', 'model/family', '-leading'] as $invalid) {
            try {
                EvaluationFixture::evaluation(modelFamily: $invalid);
                self::fail(sprintf('Expected ValidationException for modelFamily "%s".', $invalid));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testNonAsciiUtf8RevisionAndSourceTextSerializeVerbatim(): void
    {
        $version = "rév.مكة-1";
        $range = "2025.0..2030.0 — جاري";
        $evaluation = EvaluationFixture::evaluation(
            modelRevision: $version,
            evaluatorSource: EvaluationFixture::evaluatorSource($version),
            coefficientSource: EvaluationFixture::rawSource($version, EvaluationFixture::DIGEST, $range),
        );
        $payload = $evaluation->toArray();

        self::assertSame($version, $payload['model_revision']);
        self::assertSame($version, $payload['evaluator_source']['version']);
        self::assertSame($version, $payload['coefficient_source']['version']);
        self::assertSame($range, $payload['coefficient_source']['range']);
        self::assertEquals(
            $payload,
            json_decode((string) json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    #[DataProvider('asciiTrimSurvivingTexts')]
    public function testNestedSourceVersionAndRangeFollowAsciiTrimSemantics(string $text): void
    {
        $evaluation = EvaluationFixture::evaluation(
            evaluatorSource: EvaluationFixture::rawSource($text, null, $text),
        );
        $payload = $evaluation->toArray();

        self::assertSame($text, $payload['evaluator_source']['version']);
        self::assertSame($text, $payload['evaluator_source']['range']);
        self::assertEquals(
            $payload,
            json_decode((string) json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    /** @return array<string, array{0: string}> */
    public static function asciiTrimSurvivingTexts(): array
    {
        return [
            'non-breaking space' => ["\u{00A0}"],
            'form feed' => ["\f"],
            'ordinary text' => ['v1.0'],
        ];
    }

    #[DataProvider('asciiTrimBlankTexts')]
    public function testNestedSourceRejectsExactlyTheSixAsciiTrimCharacters(string $blank): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(
            evaluatorSource: EvaluationFixture::rawSource($blank, null, '2025.0..2030.0'),
        );
    }

    /** @return array<string, array{0: string}> */
    public static function asciiTrimBlankTexts(): array
    {
        return [
            'space' => [' '],
            'tab' => ["\t"],
            'newline' => ["\n"],
            'carriage return' => ["\r"],
            'vertical tab' => ["\v"],
            'NUL' => ["\0"],
        ];
    }

    #[DataProvider('ecmascriptWhitespaceRevisions')]
    public function testModelRevisionFollowsEcmascriptWhitespaceSemantics(string $revision, bool $valid): void
    {
        if (! $valid) {
            $this->expectException(ValidationException::class);
        }

        $evaluation = EvaluationFixture::evaluation(modelRevision: $revision);

        self::assertSame($revision, $evaluation->toArray()['model_revision']);
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function ecmascriptWhitespaceRevisions(): array
    {
        return [
            'NBSP is whitespace' => ["\u{00A0}", false],
            'BOM is ECMAScript whitespace' => ["\u{FEFF}", false],
            'line separator is ECMAScript whitespace' => ["\u{2028}", false],
            'NEL is not ECMAScript whitespace' => ["\u{0085}", true],
            'ordinary revision' => ['example-revision', true],
        ];
    }

    #[DataProvider('unsafeNestedSourceFields')]
    public function testEvaluatorSourceRejectsBlankOrMalformedUtf8VersionAndRange(?string $version, ?string $range): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(
            evaluatorSource: EvaluationFixture::rawSource($version, null, $range),
        );
    }

    #[DataProvider('unsafeNestedSourceFields')]
    public function testCoefficientSourceRejectsBlankOrMalformedUtf8VersionAndRange(?string $version, ?string $range): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(
            coefficientSource: EvaluationFixture::rawSource($version, EvaluationFixture::DIGEST, $range),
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

    public function testCoefficientSourceRejectsMissingDigest(): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(
            coefficientSource: EvaluationFixture::rawSource(null, null, '2025.0..2030.0'),
        );
    }

    public function testCoefficientSourceRejectsMissingRange(): void
    {
        $this->expectException(ValidationException::class);

        EvaluationFixture::evaluation(
            coefficientSource: EvaluationFixture::rawSource(null, EvaluationFixture::DIGEST, null),
        );
    }

    public function testAlgorithmAndCallerInputSourcesCannotStandInForCoefficientSource(): void
    {
        foreach ([
            CalculationSource::algorithm('geomagnetic.coefficients.example'),
            CalculationSource::callerInput('geomagnetic.coefficients.example'),
        ] as $source) {
            try {
                EvaluationFixture::evaluation(coefficientSource: $source);
                self::fail('Expected ValidationException for a coefficient source without digest/range.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testGeomagneticEvaluationIsTheOnlySourceOfDerivedValues(): void
    {
        $reflection = new \ReflectionClass(GeomagneticEvaluation::class);
        $methods = array_map(
            static fn(\ReflectionMethod $method): string => $method->getName(),
            $reflection->getMethods(\ReflectionMethod::IS_PUBLIC),
        );

        self::assertNotContains('declinationDegrees', $methods);
        self::assertContains('declinationDegreesEast', $methods);
        self::assertContains('inclinationDegrees', $methods);
        self::assertContains('horizontalIntensityNt', $methods);
        self::assertContains('totalIntensityNt', $methods);
    }
}
