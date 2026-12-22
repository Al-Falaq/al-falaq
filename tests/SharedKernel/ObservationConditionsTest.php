<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ObservationConditionsTest extends TestCase
{
    public function testStandardReproducesTheDocumentedDefaults(): void
    {
        $c = ObservationConditions::standard();

        self::assertSame(1010.0, $c->pressureHpa);
        self::assertSame(10.0, $c->temperatureC);
        self::assertSame(0.0, $c->horizonDipDeg);
        self::assertSame('solar.refraction.standard', $c->refractionModelId);
        self::assertSame(16.0, $c->solarRadiusArcmin);
    }

    public function testRejectsNonFinitePressure(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);
        $this->expectExceptionMessageMatches('/finite/');

        ObservationConditions::standard()->withPressureHpa(NAN);
    }

    public function testRejectsOutOfRangeTemperature(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);

        ObservationConditions::standard()->withTemperatureC(-273.15);
    }

    public function testCopyMethodLeavesOriginalUnchanged(): void
    {
        $base = ObservationConditions::standard();
        $changed = $base->withRefractionModelId('solar.refraction.bennett');

        self::assertSame('solar.refraction.standard', $base->refractionModelId);
        self::assertSame('solar.refraction.bennett', $changed->refractionModelId);
    }

    /**
     * Inclusive edges (and the first value inside an exclusive edge) must bind.
     *
     * @param callable(ObservationConditions): ObservationConditions $apply Wither under test.
     * @param string $field Property the wither is expected to set.
     * @param mixed $expected Expected value on the returned object.
     * @return void
     */
    #[DataProvider('inclusiveBoundaryProvider')]
    public function testWithersAcceptInclusiveBoundaries(callable $apply, string $field, mixed $expected): void
    {
        $base = ObservationConditions::standard();
        $before = self::fields($base);

        $changed = $apply($base);

        $expectedFields = $before;
        $expectedFields[$field] = $expected;

        self::assertNotSame($base, $changed);
        self::assertSame($expectedFields, self::fields($changed));
        self::assertUnchanged($base, $before);
    }

    /**
     * @return iterable<string, array{callable(ObservationConditions): ObservationConditions, string, mixed}>
     */
    public static function inclusiveBoundaryProvider(): iterable
    {
        yield 'withPressureHpa lower inclusive 300' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(300.0),
            'pressureHpa',
            300.0,
        ];
        yield 'withPressureHpa upper inclusive 1100' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(1100.0),
            'pressureHpa',
            1100.0,
        ];
        yield 'withTemperatureC first above absolute zero' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(-273.14),
            'temperatureC',
            -273.14,
        ];
        yield 'withTemperatureC upper inclusive 60' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(60.0),
            'temperatureC',
            60.0,
        ];
        yield 'withHorizonDipDeg lower inclusive -1' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(-1.0),
            'horizonDipDeg',
            -1.0,
        ];
        yield 'withHorizonDipDeg upper inclusive 1' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(1.0),
            'horizonDipDeg',
            1.0,
        ];
        yield 'withSolarRadiusArcmin first above zero' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(0.01),
            'solarRadiusArcmin',
            0.01,
        ];
        yield 'withSolarRadiusArcmin upper inclusive 60' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(60.0),
            'solarRadiusArcmin',
            60.0,
        ];
        yield 'withRefractionModelId standard' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('solar.refraction.standard'),
            'refractionModelId',
            'solar.refraction.standard',
        ];
        yield 'withRefractionModelId bennett' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('solar.refraction.bennett'),
            'refractionModelId',
            'solar.refraction.bennett',
        ];
    }

    /**
     * Every rejected input must raise ValidationException and leave every field intact.
     *
     * The numeric withers take `mixed`, so NAN/INF/bool/string/null are all
     * routed through the validator. `withRefractionModelId()` is typed `string`
     * by the public contract, so non-string inputs there are rejected by PHP's
     * type system before validation; its rejection cases are malformed ids.
     *
     * @param callable(ObservationConditions): ObservationConditions $apply Wither under test.
     * @return void
     */
    #[DataProvider('rejectedValueProvider')]
    public function testWithersRejectInvalidValuesWithoutMutation(callable $apply): void
    {
        $base = ObservationConditions::standard();
        $before = self::fields($base);

        try {
            $apply($base);
            self::fail('Expected the wither to reject this input with a ValidationException.');
        } catch (ValidationException) {
            self::assertUnchanged($base, $before);
        }
    }

    /**
     * @return iterable<string, array{callable(ObservationConditions): ObservationConditions}>
     */
    public static function rejectedValueProvider(): iterable
    {
        yield 'withPressureHpa just below 300' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(299.99),
        ];
        yield 'withPressureHpa just above 1100' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(1100.01),
        ];
        yield 'withPressureHpa NAN' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(NAN),
        ];
        yield 'withPressureHpa INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(INF),
        ];
        yield 'withPressureHpa -INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(-INF),
        ];
        yield 'withPressureHpa bool' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(true),
        ];
        yield 'withPressureHpa string' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa('1010'),
        ];
        yield 'withPressureHpa null' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withPressureHpa(null),
        ];

        yield 'withTemperatureC absolute zero' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(-273.15),
        ];
        yield 'withTemperatureC just above 60' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(60.01),
        ];
        yield 'withTemperatureC NAN' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(NAN),
        ];
        yield 'withTemperatureC INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(INF),
        ];
        yield 'withTemperatureC -INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(-INF),
        ];
        yield 'withTemperatureC bool' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(false),
        ];
        yield 'withTemperatureC string' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC('10'),
        ];
        yield 'withTemperatureC null' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withTemperatureC(null),
        ];

        yield 'withHorizonDipDeg just below -1' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(-1.01),
        ];
        yield 'withHorizonDipDeg just above 1' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(1.01),
        ];
        yield 'withHorizonDipDeg NAN' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(NAN),
        ];
        yield 'withHorizonDipDeg INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(INF),
        ];
        yield 'withHorizonDipDeg -INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(-INF),
        ];
        yield 'withHorizonDipDeg bool' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(true),
        ];
        yield 'withHorizonDipDeg string' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg('0'),
        ];
        yield 'withHorizonDipDeg null' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withHorizonDipDeg(null),
        ];

        yield 'withSolarRadiusArcmin zero' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(0.0),
        ];
        yield 'withSolarRadiusArcmin negative' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(-0.01),
        ];
        yield 'withSolarRadiusArcmin just above 60' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(60.01),
        ];
        yield 'withSolarRadiusArcmin NAN' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(NAN),
        ];
        yield 'withSolarRadiusArcmin INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(INF),
        ];
        yield 'withSolarRadiusArcmin -INF' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(-INF),
        ];
        yield 'withSolarRadiusArcmin bool' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(true),
        ];
        yield 'withSolarRadiusArcmin string' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin('16'),
        ];
        yield 'withSolarRadiusArcmin null' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withSolarRadiusArcmin(null),
        ];

        yield 'withRefractionModelId empty' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId(''),
        ];
        yield 'withRefractionModelId uppercase prefix' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('SOLAR.refraction.standard'),
        ];
        yield 'withRefractionModelId wrong domain' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('moon.refraction.standard'),
        ];
        yield 'withRefractionModelId bare prefix' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('solar.refraction.'),
        ];
        yield 'withRefractionModelId trailing newline' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId("solar.refraction.standard\n"),
        ];
        yield 'withRefractionModelId dotted empty model' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('solar.refraction..'),
        ];
        yield 'withRefractionModelId dashed empty model' => [
            static fn(ObservationConditions $c): ObservationConditions => $c->withRefractionModelId('solar.refraction.-'),
        ];
    }

    /**
     * A rejected id must be bounded and escaped before it reaches the message.
     *
     * @return void
     */
    public function testRejectedIdIsSanitisedInTheExceptionMessage(): void
    {
        $rejected = "solar.refraction.standard\n\x80" . str_repeat('x', 100);

        try {
            ObservationConditions::standard()->withRefractionModelId($rejected);
            self::fail('Expected the wither to reject this malformed id.');
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();
            self::assertStringContainsString('refractionModelId', $message);
            self::assertStringNotContainsString("\n", $message);
            self::assertStringNotContainsString("\x80", $message);
            self::assertStringContainsString('\\x80', $message);
            self::assertStringNotContainsString(str_repeat('x', 100), $message);
        }
    }

    /**
     * @param ObservationConditions $conditions Conditions to snapshot.
     * @return array{pressureHpa: float, temperatureC: float, horizonDipDeg: float, refractionModelId: string, solarRadiusArcmin: float}
     */
    private static function fields(ObservationConditions $conditions): array
    {
        return [
            'pressureHpa' => $conditions->pressureHpa,
            'temperatureC' => $conditions->temperatureC,
            'horizonDipDeg' => $conditions->horizonDipDeg,
            'refractionModelId' => $conditions->refractionModelId,
            'solarRadiusArcmin' => $conditions->solarRadiusArcmin,
        ];
    }

    /**
     * @param ObservationConditions $original Instance that must still carry its original fields.
     * @param array{pressureHpa: float, temperatureC: float, horizonDipDeg: float, refractionModelId: string, solarRadiusArcmin: float} $before Snapshot taken before the call.
     * @return void
     */
    private static function assertUnchanged(ObservationConditions $original, array $before): void
    {
        self::assertSame($before['pressureHpa'], $original->pressureHpa);
        self::assertSame($before['temperatureC'], $original->temperatureC);
        self::assertSame($before['horizonDipDeg'], $original->horizonDipDeg);
        self::assertSame($before['refractionModelId'], $original->refractionModelId);
        self::assertSame($before['solarRadiusArcmin'], $original->solarRadiusArcmin);
    }
}
