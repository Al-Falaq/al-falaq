<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Geomagnetism;

use AlFalaq\AlFalaq\Geomagnetism\Contracts\GeomagneticModel;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEpoch;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticHeight;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticRequest;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\InvalidCoordinatesException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Request value objects and the one-method model port (PR 2 Task 1).
 */
final class GeomagneticRequestTest extends TestCase
{
    public function testEpochFromCivilDateUsesYearPlusDayOfYearOver365Point25(): void
    {
        self::assertSame(2025.0, GeomagneticEpoch::fromCivilDate(CivilDate::fromYmd(2025, 1, 1))->decimalYear());
        self::assertSame(2025.0 + 1 / 365.25, GeomagneticEpoch::fromCivilDate(CivilDate::fromYmd(2025, 1, 2))->decimalYear());
        self::assertSame(2024.0 + 365 / 365.25, GeomagneticEpoch::fromCivilDate(CivilDate::fromYmd(2024, 12, 31))->decimalYear());
    }

    public function testEpochFromDecimalYearAcceptsIntAndFloat(): void
    {
        self::assertSame(2025.5, GeomagneticEpoch::fromDecimalYear(2025.5)->decimalYear());
        self::assertSame(2025.0, GeomagneticEpoch::fromDecimalYear(2025)->decimalYear());
    }

    #[DataProvider('nonFiniteValues')]
    public function testFromDecimalYearRejectsNonFiniteOrNonNumeric(mixed $invalid): void
    {
        $this->expectException(ValidationException::class);

        GeomagneticEpoch::fromDecimalYear($invalid);
    }

    public function testSurfaceHeightIsZeroKilometresHaE(): void
    {
        self::assertSame(0.0, GeomagneticHeight::surface()->kilometres());
        self::assertSame(12.5, GeomagneticHeight::fromKilometres(12.5)->kilometres());
    }

    public function testCoreAcceptsFiniteNegativeHaEAndLeavesIntervalToModels(): void
    {
        self::assertSame(-1.25, GeomagneticHeight::fromKilometres(-1.25)->kilometres());
    }

    #[DataProvider('nonFiniteValues')]
    public function testFromKilometresRejectsNonFiniteOrNonNumeric(mixed $invalid): void
    {
        $this->expectException(ValidationException::class);

        GeomagneticHeight::fromKilometres($invalid);
    }

    /** @return array<string, array{0: mixed}> */
    public static function nonFiniteValues(): array
    {
        return [
            'NAN' => [NAN],
            'INF' => [INF],
            '-INF' => [-INF],
            'bool' => [true],
            'string' => ['2025.0'],
            'null' => [null],
        ];
    }

    public function testRequestRequiresAllThreeArgumentsAndSerializesNamedShape(): void
    {
        $coordinates = Coordinates::fromDegrees(3.139, 101.6869);
        $epoch = GeomagneticEpoch::fromDecimalYear(2025.5);
        $height = GeomagneticHeight::surface();
        $request = new GeomagneticRequest($coordinates, $epoch, $height);

        self::assertSame($coordinates, $request->coordinates);
        self::assertSame($epoch, $request->epoch);
        self::assertSame($height, $request->height);
        self::assertSame([
            'coordinates' => ['latitude' => 3.139, 'longitude' => 101.6869],
            'epoch_decimal_year' => 2025.5,
            'height_km' => 0.0,
        ], $request->toArray());

        $reflection = new \ReflectionMethod(GeomagneticRequest::class, '__construct');
        self::assertSame(3, $reflection->getNumberOfParameters());
        self::assertSame(3, $reflection->getNumberOfRequiredParameters());
    }

    public function testRequestRejectsOutOfBoundsCoordinates(): void
    {
        $this->expectException(InvalidCoordinatesException::class);

        $make = static fn(): GeomagneticRequest => new GeomagneticRequest(
            Coordinates::fromDegrees(91.0, 0.0),
            GeomagneticEpoch::fromDecimalYear(2025.0),
            GeomagneticHeight::surface(),
        );
        $make();
    }

    public function testModelPortHasExactlyOneEvaluateMethod(): void
    {
        $reflection = new \ReflectionClass(GeomagneticModel::class);
        $methods = $reflection->getMethods();

        self::assertCount(1, $methods);
        self::assertSame('evaluate', $methods[0]->getName());

        $parameters = $methods[0]->getParameters();
        self::assertCount(1, $parameters);
        self::assertSame('request', $parameters[0]->getName());
        $requestType = $parameters[0]->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $requestType);
        self::assertSame(GeomagneticRequest::class, $requestType->getName());

        $returnType = $methods[0]->getReturnType();
        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame(GeomagneticEvaluation::class, $returnType->getName());
    }
}
