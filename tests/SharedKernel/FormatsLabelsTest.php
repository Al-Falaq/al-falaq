<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use PHPUnit\Framework\TestCase;

final class FormatsLabelsTest extends TestCase
{
    public function testPortDeclaresTheFourFrozenOperations(): void
    {
        $reflection = new \ReflectionClass(FormatsLabels::class);
        self::assertTrue($reflection->isInterface());

        $names = array_map(
            static fn(\ReflectionMethod $method): string => $method->getName(),
            $reflection->getMethods(),
        );
        sort($names);
        self::assertSame(['direction', 'label', 'locale', 'number'], $names);

        foreach (['locale' => LocaleId::class, 'direction' => 'string', 'label' => 'string', 'number' => 'string'] as $method => $expected) {
            $returnType = $reflection->getMethod($method)->getReturnType();
            self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
            self::assertSame($expected, $returnType->getName());
            self::assertFalse($returnType->allowsNull());
        }
    }

    public function testNumberAcceptsIntOrFloatAndLabelUsesTwoStringKeys(): void
    {
        $reflection = new \ReflectionClass(FormatsLabels::class);

        $numberParameters = $reflection->getMethod('number')->getParameters();
        self::assertCount(1, $numberParameters);
        $numberParameter = $numberParameters[0] ?? null;
        self::assertInstanceOf(\ReflectionParameter::class, $numberParameter);
        self::assertSame('value', $numberParameter->getName());

        $numberType = $numberParameter->getType();
        self::assertInstanceOf(\ReflectionUnionType::class, $numberType);
        $parts = [];
        foreach ($numberType->getTypes() as $type) {
            self::assertInstanceOf(\ReflectionNamedType::class, $type);
            $parts[] = $type->getName();
        }
        sort($parts);
        self::assertSame(['float', 'int'], $parts);

        self::assertSame(
            ['domain', 'key'],
            array_map(
                static fn(\ReflectionParameter $parameter): string => $parameter->getName(),
                $reflection->getMethod('label')->getParameters(),
            ),
        );

        $labelTypes = [];
        foreach ($reflection->getMethod('label')->getParameters() as $parameter) {
            $type = $parameter->getType();
            self::assertInstanceOf(\ReflectionNamedType::class, $type);
            $labelTypes[] = $type->getName();
        }
        self::assertSame(['string', 'string'], $labelTypes);
    }
}
