<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticHeading;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * MagneticHeading payload and QiblaResult::magneticHeadingWith() (P2 §6).
 */
final class MagneticHeadingTest extends TestCase
{
    public function testEastDeclinationIsSubtractedAndProvenanceIsRecorded(): void
    {
        $heading = (new QiblaResult(55.825083, 10943.598))->magneticHeadingWith(
            new MagneticDeclination(10.0, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25),
        );
        self::assertInstanceOf(MagneticHeading::class, $heading);
        self::assertTrue(abs($heading->headingDegrees - 45.825083) <= 1e-9);
        self::assertSame('magnetic', $heading->toArray()['heading_reference']);
        self::assertSame('qibla_true_north', $heading->toArray()['derived_from']);
        self::assertSame('custom.authoritative.v1', $heading->toArray()['model_id']);
        self::assertSame(2026.5, $heading->toArray()['epoch']);
        self::assertSame(0.25, $heading->toArray()['uncertainty_degrees']);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }

    public function testUtf8ModelIdSurvivesHeadingSerializationAsValidJson(): void
    {
        $modelId = 'modèle.مكة.v1';
        $heading = (new QiblaResult(55.825083, 10943.598))->magneticHeadingWith(
            new MagneticDeclination(10.0, $modelId, 2026.5, 2020.0, 2030.0, 0.25),
        );

        self::assertSame($modelId, $heading->toArray()['model_id']);
        self::assertEquals(
            $heading->toArray(),
            json_decode(json_encode($heading->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testMakkahSelfProducesAHeadingNotAnUnavailableOutcome(): void
    {
        $heading = (new QiblaResult(0.0, 0.0))->magneticHeadingWith(
            new MagneticDeclination(10.0, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25),
        );
        self::assertSame(350.0, $heading->headingDegrees);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }

    #[DataProvider('headingArithmeticCases')]
    public function testEastPositiveSubtractionAndUnwind(float $direction, float $declinationEast, float $expected): void
    {
        $result = new QiblaResult($direction, 10943.598);
        $declination = self::declination($declinationEast);
        $heading = $result->magneticHeadingWith($declination);

        self::assertTrue(abs($heading->headingDegrees - $expected) <= 1e-9);
        self::assertTrue(abs($heading->headingDegrees - $result->magneticHeading($declinationEast)) <= 1e-9);
        self::assertSame($declination, $heading->declination);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }

    /**
     * @return array<string, array{0: float, 1: float, 2: float}>
     */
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
        $heading = $result->magneticHeadingWith(self::declination(10.0));

        self::assertTrue(abs($heading->headingDegrees - 45.825083123456) <= 1e-9);
        self::assertSame(55.825083123456, $result->direction);
        self::assertSame(55.825083123456, $result->toArray()['direction_degrees']);
    }

    #[DataProvider('invalidHeadingDegrees')]
    public function testConstructorRejectsNonFiniteOrOutOfRangeHeading(float $invalid): void
    {
        $this->expectException(ValidationException::class);

        new MagneticHeading($invalid, self::declination(10.0));
    }

    /**
     * @return array<string, array{0: float}>
     */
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

        foreach ($places as $place => $coordinates) {
            $result = $calculator->calculate($coordinates);
            $heading = $result->magneticHeadingWith(self::declination(10.0));
            $payload = $heading->toArray();

            self::assertTrue(
                abs($heading->headingDegrees - $result->magneticHeading(10.0)) <= 1e-9,
                sprintf('%s on %s must agree with magneticHeading().', $name, $place),
            );
            self::assertSame('magnetic', $payload['heading_reference']);
            self::assertSame('qibla_true_north', $payload['derived_from']);
            self::assertArrayNotHasKey('status', $payload);
            self::assertArrayNotHasKey('unavailable', $payload);
        }
    }

    /**
     * @return array<string, array{0: string, 1: QiblaCalculator}>
     */
    public static function calculatorCases(): array
    {
        return [
            'spherical' => ['spherical', QiblaCalculator::default()],
            'wgs84' => ['wgs84', QiblaCalculator::wgs84()],
        ];
    }

    public function testPayloadRecordsModelIdentityEpochRangeAndUncertaintyAndExactKeyOrder(): void
    {
        $declination = new MagneticDeclination(10.0, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25);
        $heading = (new QiblaResult(55.825083, 10943.598))->magneticHeadingWith($declination);
        $payload = $heading->toArray();

        self::assertInstanceOf(SerializesToSchema::class, $heading);
        self::assertSame('alfalaq.magnetic_heading', $heading->schemaId()->id);
        self::assertSame('1.0', $heading->schemaId()->version);
        self::assertSame(
            [
                'heading_degrees',
                'heading_reference',
                'derived_from',
                'model_id',
                'epoch',
                'valid_range',
                'uncertainty_degrees',
            ],
            array_keys($payload),
        );
        self::assertSame('magnetic', $payload['heading_reference']);
        self::assertSame('qibla_true_north', $payload['derived_from']);
        self::assertSame('custom.authoritative.v1', $payload['model_id']);
        self::assertSame(2026.5, $payload['epoch']);
        self::assertSame(['from' => 2020.0, 'to' => 2030.0], $payload['valid_range']);
        self::assertSame(0.25, $payload['uncertainty_degrees']);
        self::assertArrayNotHasKey('status', $payload);
    }

    private static function declination(float $degreesEast): MagneticDeclination
    {
        return new MagneticDeclination($degreesEast, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25);
    }
}
