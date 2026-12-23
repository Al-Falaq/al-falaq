<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticHeading;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * QiblaResult validation + magnetic heading (§5.3 contract).
 */
final class QiblaResultTest extends TestCase
{
    public function testOutOfRangeDirectionIsRejected(): void
    {
        $this->expectException(ValidationException::class);

        new QiblaResult(360.0, 100.0);
    }

    public function testMakkahSelfPairIsAccepted(): void
    {
        $result = new QiblaResult(0.0, 0.0);

        self::assertSame(0.0, $result->direction);
        self::assertSame(0.0, $result->distanceKm);
    }

    public function testMagneticHeadingSubtractsEastDeclination(): void
    {
        $result = new QiblaResult(55.825083, 10943.598);

        self::assertTrue(abs($result->magneticHeading(10.0) - 45.825083) <= 1e-9);
        self::assertSame($result->direction, $result->magneticHeading(0.0));
    }

    public function testMagneticHeadingRejectsBoolDeclination(): void
    {
        $this->expectException(ValidationException::class);

        (new QiblaResult(55.0, 100.0))->magneticHeading(true);
    }

    public function testMagneticHeadingRejectsNonFiniteDeclination(): void
    {
        $this->expectException(ValidationException::class);

        (new QiblaResult(55.0, 100.0))->magneticHeading(INF);
    }

    public function testNegativeDistanceIsRejected(): void
    {
        $this->expectException(ValidationException::class);

        new QiblaResult(45.0, -1.0);
    }

    public function testNegativeDirectionIsRejected(): void
    {
        // The || guard rejects any negative bearing (mutation gate).
        $this->expectException(ValidationException::class);

        new QiblaResult(-1.0, 100.0);
    }

    public function testOutOfRangeDirectionWithZeroDistanceIsRejected(): void
    {
        // A zero distance does not excuse an out-of-range bearing.
        $this->expectException(ValidationException::class);

        new QiblaResult(360.0, 0.0);
    }

    public function testNonFiniteDirectionWithZeroDistanceIsRejected(): void
    {
        // A zero distance does not excuse a non-finite bearing.
        $this->expectException(ValidationException::class);

        new QiblaResult(NAN, 0.0);
    }

    public function testMagneticHeadingRejectsStringDeclination(): void
    {
        // Strings are neither int nor float (mutation gate).
        $this->expectException(ValidationException::class);

        (new QiblaResult(55.0, 100.0))->magneticHeading('5');
    }

    public function testMagneticHeadingZeroStaysZero(): void
    {
        // An exact-zero heading is in range and must not wind to 360.
        $result = new QiblaResult(10.0, 100.0);

        self::assertSame(0.0, $result->magneticHeading(10.0));
    }

    #[DataProvider('magneticHeadingAgreementCases')]
    public function testMagneticHeadingWithAgreesWithTheFrozenNumericPath(
        float $direction,
        float $distanceKm,
        float $declinationEast,
    ): void {
        $result = new QiblaResult($direction, $distanceKm);
        $declination = new MagneticDeclination(
            $declinationEast,
            'custom.authoritative.v1',
            2026.5,
            2020.0,
            2030.0,
            0.25,
        );
        $heading = $result->magneticHeadingWith($declination);

        self::assertInstanceOf(MagneticHeading::class, $heading);
        self::assertSame($result->magneticHeading($declinationEast), $heading->headingDegrees);
    }

    /**
     * @return array<string, array{0: float, 1: float, 2: float}>
     */
    public static function magneticHeadingAgreementCases(): array
    {
        return [
            'east subtracts' => [55.825083, 10943.598, 10.0],
            'west adds' => [55.825083, 10943.598, -10.0],
            'zero declination' => [292.4, 7070.0, 0.0],
            'wrap below zero' => [5.0, 1000.0, 10.0],
            'wrap above zero' => [355.0, 1000.0, -10.0],
            'makkah self' => [0.0, 0.0, 10.0],
        ];
    }

    public function testToArrayHasTheWireShape(): void
    {
        self::assertSame(
            ['direction_degrees' => 292.4, 'distance_km' => 7070.0],
            (new QiblaResult(292.4, 7070.0))->toArray(),
        );
    }
}
