<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticHeading;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\Tests\Geomagnetism\EvaluationFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * MagneticHeading 2.0 payload and QiblaResult::magneticHeadingFrom() (PR 2 Task 3).
 */
final class MagneticHeadingTest extends TestCase
{
    public function testEastDeclinationIsSubtractedAndEvaluationIsNestedVerbatim(): void
    {
        $evaluation = EvaluationFixture::evaluationWithDeclination(10.0);
        $heading = (new QiblaResult(55.825083, 10943.598))->magneticHeadingFrom($evaluation);
        $payload = $heading->toArray();

        self::assertInstanceOf(MagneticHeading::class, $heading);
        self::assertSame($evaluation, $heading->evaluation);
        self::assertTrue(abs($heading->headingDegrees - 45.825083) <= 1e-9);
        self::assertSame('magnetic', $payload['heading_reference']);
        self::assertSame('qibla_true_north', $payload['derived_from']);
        self::assertSame($evaluation->toArray(), $payload['evaluation']);
        self::assertSame(10.0, $payload['evaluation']['declination_degrees_east']);
        self::assertArrayNotHasKey('status', $payload);
        self::assertArrayNotHasKey('model_id', $payload);
    }

    public function testNestedUtf8EvidenceSurvivesHeadingSerializationAsValidJson(): void
    {
        $version = "rév.مكة-1";
        $evaluation = EvaluationFixture::evaluation(
            modelRevision: $version,
            evaluatorSource: EvaluationFixture::evaluatorSource($version),
        );
        $payload = (new QiblaResult(55.825083, 10943.598))->magneticHeadingFrom($evaluation)->toArray();

        self::assertSame($version, $evaluation->toArray()['model_revision']);
        self::assertSame($version, $evaluation->toArray()['evaluator_source']['version']);
        self::assertEquals(
            $payload,
            json_decode((string) json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testMakkahSelfProducesAHeadingNotAnUnavailableOutcome(): void
    {
        $heading = (new QiblaResult(0.0, 0.0))->magneticHeadingFrom(EvaluationFixture::evaluationWithDeclination(10.0));

        self::assertSame(350.0, $heading->headingDegrees);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }

    #[DataProvider('headingArithmeticCases')]
    public function testEastPositiveSubtractionAndUnwind(float $direction, float $declinationEast, float $expected): void
    {
        $result = new QiblaResult($direction, 10943.598);
        $evaluation = EvaluationFixture::evaluationWithDeclination($declinationEast);
        $heading = $result->magneticHeadingFrom($evaluation);

        self::assertTrue(abs($heading->headingDegrees - $expected) <= 1e-9);
        self::assertSame($result->magneticHeading($declinationEast), $heading->headingDegrees);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }

    /** @return array<string, array{0: float, 1: float, 2: float}> */
    public static function headingArithmeticCases(): array
    {
        return [
            'east declination subtracts' => [55.825083, 10.0, 45.825083],
            'west declination adds' => [55.825083, -10.0, 65.825083],
            'zero declination keeps true-north bearing' => [292.4, 0.0, 292.4],
            'wrap below zero with east declination' => [5.0, 10.0, 355.0],
            'wrap above zero with west declination' => [355.0, -10.0, 5.0],
            'exact zero heading' => [10.0, 10.0, 0.0],
            'makkah self with east declination' => [0.0, 10.0, 350.0],
            'half turn east declination' => [180.0, 180.0, 0.0],
            'half turn west declination' => [180.0, -180.0, 0.0],
        ];
    }

    public function testPrecisionIsDocumentedWithoutRoundingTheTrueNorthBearing(): void
    {
        $result = new QiblaResult(55.825083123456, 10943.598);
        $heading = $result->magneticHeadingFrom(EvaluationFixture::evaluationWithDeclination(10.0));

        self::assertTrue(abs($heading->headingDegrees - 45.825083123456) <= 1e-9);
        self::assertSame(55.825083123456, $result->direction);
        self::assertSame(55.825083123456, $result->toArray()['direction_degrees']);
    }

    #[DataProvider('invalidHeadingDegrees')]
    public function testConstructorRejectsNonFiniteOrOutOfRangeHeading(float $invalid): void
    {
        $this->expectException(ValidationException::class);

        new MagneticHeading($invalid, EvaluationFixture::evaluation());
    }

    /** @return array<string, array{0: float}> */
    public static function invalidHeadingDegrees(): array
    {
        return [
            'negative' => [-0.0001],
            '360 is excluded' => [360.0],
            'above 360' => [361.0],
            'NAN' => [NAN],
            'INF' => [INF],
            '-INF' => [-INF],
        ];
    }

    #[DataProvider('calculatorCases')]
    public function testDegenerateLocationsProduceHeadingsWithoutStatus(string $name, QiblaCalculator $calculator): void
    {
        $places = [
            'pole' => Coordinates::fromDegrees(90.0, 0.0),
            'near-antipodal' => Coordinates::fromDegrees(-21.4225241, -140.1738182),
            'makkah-self' => Coordinates::fromDegrees(21.4225241, 39.8261818),
        ];
        $evaluation = EvaluationFixture::evaluationWithDeclination(10.0);

        foreach ($places as $place => $coordinates) {
            $result = $calculator->calculate($coordinates);
            $heading = $result->magneticHeadingFrom($evaluation);
            $payload = $heading->toArray();

            self::assertSame(
                $result->magneticHeading(10.0),
                $heading->headingDegrees,
                sprintf('%s on %s must agree with magneticHeading().', $name, $place),
            );
            self::assertSame('magnetic', $payload['heading_reference']);
            self::assertSame('qibla_true_north', $payload['derived_from']);
            self::assertArrayNotHasKey('status', $payload);
            self::assertArrayNotHasKey('unavailable', $payload);
        }
    }

    /** @return array<string, array{0: string, 1: QiblaCalculator}> */
    public static function calculatorCases(): array
    {
        return [
            'spherical' => ['spherical', QiblaCalculator::default()],
            'wgs84' => ['wgs84', QiblaCalculator::wgs84()],
        ];
    }

    public function testPayloadSchemaIdentityAndExactKeyOrder(): void
    {
        $evaluation = EvaluationFixture::evaluation(
            declinationAccuracy: EvaluationFixture::accuracy(),
            compassZoneAssessment: EvaluationFixture::zone(),
        );
        $heading = (new QiblaResult(55.825083, 10943.598))->magneticHeadingFrom($evaluation);
        $payload = $heading->toArray();

        self::assertInstanceOf(SerializesToSchema::class, $heading);
        self::assertSame('alfalaq.magnetic_heading', $heading->schemaId()->id);
        self::assertSame('2.0', $heading->schemaId()->version);
        self::assertSame([
            'heading_degrees',
            'heading_reference',
            'derived_from',
            'evaluation',
        ], array_keys($payload));
        self::assertSame('magnetic', $payload['heading_reference']);
        self::assertSame('qibla_true_north', $payload['derived_from']);
        self::assertSame($evaluation->toArray(), $payload['evaluation']);
        self::assertArrayNotHasKey('status', $payload);
        self::assertArrayNotHasKey('model_id', $payload);
        self::assertArrayNotHasKey('epoch', $payload);
        self::assertArrayNotHasKey('valid_range', $payload);
        self::assertArrayNotHasKey('uncertainty_degrees', $payload);
        self::assertInstanceOf(GeomagneticEvaluation::class, $heading->evaluation);
    }

    public function testScalarPathAndRemovedV1SymbolsAreEnforced(): void
    {
        $method = new \ReflectionMethod(QiblaResult::class, 'magneticHeading');
        self::assertSame('magneticHeading', $method->getName());
        self::assertSame(1, $method->getNumberOfParameters());
        self::assertSame('declinationEast', $method->getParameters()[0]->getName());
        self::assertSame('mixed', (string) $method->getParameters()[0]->getType());
        $returnType = $method->getReturnType();
        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame('float', $returnType->getName());
        self::assertFalse($method->isStatic());

        $fromMethod = new \ReflectionMethod(QiblaResult::class, 'magneticHeadingFrom');
        self::assertSame('evaluation', $fromMethod->getParameters()[0]->getName());
        $fromParamType = $fromMethod->getParameters()[0]->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $fromParamType);
        self::assertSame(GeomagneticEvaluation::class, $fromParamType->getName());
        $fromReturnType = $fromMethod->getReturnType();
        self::assertInstanceOf(\ReflectionNamedType::class, $fromReturnType);
        self::assertSame(MagneticHeading::class, $fromReturnType->getName());

        $methodNames = array_map(
            static fn(\ReflectionMethod $reflectionMethod): string => $reflectionMethod->getName(),
            (new \ReflectionClass(QiblaResult::class))->getMethods(),
        );
        self::assertNotContains('magneticHeadingWith', $methodNames);
        self::assertFalse(interface_exists('AlFalaq\\AlFalaq\\Qibla\\Contracts\\ProvidesMagneticDeclination'));
        self::assertFalse(class_exists('AlFalaq\\AlFalaq\\Qibla\\ValueObjects\\MagneticDeclination'));
    }
}
