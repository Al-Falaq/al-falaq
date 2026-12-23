<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\Tests\ArchSupport;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Magnetic declination payload and its external-provider driven port (P2.3 PR 4).
 */
final class MagneticDeclinationTest extends ArchSupport
{
    public function testEastPositiveValueWithAllProvenanceFields(): void
    {
        $declination = new MagneticDeclination(10.5, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25);

        self::assertSame(10.5, $declination->degreesEast);
        self::assertSame('custom.authoritative.v1', $declination->modelId);
        self::assertSame(2026.5, $declination->epoch);
        self::assertSame(2020.0, $declination->validFrom);
        self::assertSame(2030.0, $declination->validTo);
        self::assertSame(0.25, $declination->uncertaintyDegrees);
        self::assertSame([
            'degrees_east' => 10.5,
            'model_id' => 'custom.authoritative.v1',
            'epoch' => 2026.5,
            'valid_from' => 2020.0,
            'valid_to' => 2030.0,
            'uncertainty_degrees' => 0.25,
        ], $declination->toArray());
    }

    /**
     * @return iterable<string, array{float, float, float, float, float}>
     */
    public static function validBoundaryCases(): iterable
    {
        yield 'negative extreme with zero uncertainty at validFrom' => [-180.0, 2020.0, 2020.0, 2030.0, 0.0];
        yield 'positive extreme at validTo' => [180.0, 2030.0, 2020.0, 2030.0, 0.0];
        yield 'west declination in inclusive range' => [-12.75, 2026.5, 2020.0, 2030.0, 1.5];
        yield 'degenerate single-year range' => [0.0, 2026.0, 2026.0, 2026.0, 0.0];
    }

    #[DataProvider('validBoundaryCases')]
    public function testDeclinationAcceptsDocumentedBoundaries(
        float $degreesEast,
        float $epoch,
        float $validFrom,
        float $validTo,
        float $uncertaintyDegrees,
    ): void {
        $declination = new MagneticDeclination(
            $degreesEast,
            'custom.authoritative.v1',
            $epoch,
            $validFrom,
            $validTo,
            $uncertaintyDegrees,
        );

        self::assertSame($degreesEast, $declination->degreesEast);
        self::assertSame($epoch, $declination->epoch);
        self::assertSame($validFrom, $declination->validFrom);
        self::assertSame($validTo, $declination->validTo);
        self::assertSame($uncertaintyDegrees, $declination->uncertaintyDegrees);
    }

    /**
     * @return iterable<string, array{float, string, float, float, float, float, string}>
     */
    public static function invalidCases(): iterable
    {
        $model = 'custom.authoritative.v1';
        yield 'NaN degreesEast' => [NAN, $model, 2026.5, 2020.0, 2030.0, 0.25, 'degreesEast'];
        yield 'INF degreesEast' => [INF, $model, 2026.5, 2020.0, 2030.0, 0.25, 'degreesEast'];
        yield '-INF degreesEast' => [-INF, $model, 2026.5, 2020.0, 2030.0, 0.25, 'degreesEast'];
        yield 'degreesEast below -180' => [-180.0001, $model, 2026.5, 2020.0, 2030.0, 0.25, 'degreesEast'];
        yield 'degreesEast above 180' => [180.0001, $model, 2026.5, 2020.0, 2030.0, 0.25, 'degreesEast'];
        yield 'empty modelId' => [10.5, '', 2026.5, 2020.0, 2030.0, 0.25, 'modelId'];
        yield 'whitespace modelId' => [10.5, " \t\n ", 2026.5, 2020.0, 2030.0, 0.25, 'modelId'];
        yield 'form-feed modelId' => [10.5, "\f", 2026.5, 2020.0, 2030.0, 0.25, 'modelId'];
        yield 'unicode-whitespace modelId' => [10.5, "\u{00A0}\u{2003}", 2026.5, 2020.0, 2030.0, 0.25, 'modelId'];
        yield 'invalid UTF-8 modelId' => [10.5, "model.\xFF", 2026.5, 2020.0, 2030.0, 0.25, 'modelId'];
        yield 'NaN epoch' => [10.5, $model, NAN, 2020.0, 2030.0, 0.25, 'epoch'];
        yield 'INF epoch' => [10.5, $model, INF, 2020.0, 2030.0, 0.25, 'epoch'];
        yield 'NaN validFrom' => [10.5, $model, 2026.5, NAN, 2030.0, 0.25, 'validFrom'];
        yield '-INF validFrom' => [10.5, $model, 2026.5, -INF, 2030.0, 0.25, 'validFrom'];
        yield 'NaN validTo' => [10.5, $model, 2026.5, 2020.0, NAN, 0.25, 'validTo'];
        yield 'INF validTo' => [10.5, $model, 2026.5, 2020.0, INF, 0.25, 'validTo'];
        yield 'reversed range' => [10.5, $model, 2026.5, 2030.0, 2020.0, 0.25, 'validFrom'];
        yield 'epoch before validFrom' => [10.5, $model, 2019.0, 2020.0, 2030.0, 0.25, 'epoch'];
        yield 'epoch after validTo' => [10.5, $model, 2031.0, 2020.0, 2030.0, 0.25, 'epoch'];
        yield 'negative uncertainty' => [10.5, $model, 2026.5, 2020.0, 2030.0, -0.01, 'uncertaintyDegrees'];
        yield 'NaN uncertainty' => [10.5, $model, 2026.5, 2020.0, 2030.0, NAN, 'uncertaintyDegrees'];
        yield 'INF uncertainty' => [10.5, $model, 2026.5, 2020.0, 2030.0, INF, 'uncertaintyDegrees'];
    }

    #[DataProvider('invalidCases')]
    public function testInvalidInputIsRejectedWithFieldNamedInMessage(
        float $degreesEast,
        string $modelId,
        float $epoch,
        float $validFrom,
        float $validTo,
        float $uncertaintyDegrees,
        string $expectedField,
    ): void {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedField);

        new MagneticDeclination($degreesEast, $modelId, $epoch, $validFrom, $validTo, $uncertaintyDegrees);
    }

    public function testValidUtf8ModelIdIsPreservedAndJsonSafe(): void
    {
        $modelId = "modèle.مكة.v1";
        $declination = new MagneticDeclination(10.5, $modelId, 2026.5, 2020.0, 2030.0, 0.25);

        self::assertSame($modelId, $declination->modelId);
        self::assertSame($modelId, $declination->toArray()['model_id']);
        self::assertEquals(
            $declination->toArray(),
            json_decode(json_encode($declination->toArray(), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testEpochOutsideDeclaredRangeIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('epoch');

        new MagneticDeclination(10.5, 'custom.authoritative.v1', 2019.0, 2020.0, 2030.0, 0.25);
    }

    public function testPortSignatureIsFrozen(): void
    {
        $method = new \ReflectionMethod(ProvidesMagneticDeclination::class, 'at');

        $returnType = $method->getReturnType();
        self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
        self::assertSame(MagneticDeclination::class, $returnType->getName());
        self::assertFalse($returnType->allowsNull());

        $parameters = $method->getParameters();
        self::assertCount(2, $parameters);

        self::assertSame('coordinates', $parameters[0]->getName());
        $coordinatesType = $parameters[0]->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $coordinatesType);
        self::assertSame(Coordinates::class, $coordinatesType->getName());
        self::assertFalse($coordinatesType->allowsNull());

        self::assertSame('decimalYear', $parameters[1]->getName());
        $decimalYearType = $parameters[1]->getType();
        self::assertInstanceOf(\ReflectionNamedType::class, $decimalYearType);
        self::assertSame('float', $decimalYearType->getName());
        self::assertFalse($decimalYearType->allowsNull());
    }

    public function testCoreProvidesNoImplementationOfThePort(): void
    {
        /** @var list<class-string> $classes */
        $classes = self::srcClasses();
        self::assertGreaterThan(90, count($classes), 'Expected the src/ scan to cover the public surface.');

        $implementers = array_values(array_filter(
            $classes,
            static fn(string $class): bool => is_subclass_of($class, ProvidesMagneticDeclination::class),
        ));

        self::assertSame([], $implementers);
    }
}
