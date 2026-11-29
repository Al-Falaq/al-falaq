<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel\Provenance;

use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Applicability;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ModelApplicability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The shared applicability block: ranked state, model facts, assumptions,
 * decision kind, and its deterministic wire shape.
 */
final class ApplicabilityTest extends TestCase
{
    public function testToArrayHasTheFixedFourKeyOrder(): void
    {
        $block = new Applicability(
            ApplicabilityState::SUPPORTED,
            [new ModelApplicability('solar.mean-meeus', ApplicabilityState::SUPPORTED, '1900-01-01..2100-12-31 CE')],
            ['refraction_model' => 'standard', 'pressure_hpa' => 1010, 'elevation_m' => 0.0, 'caller' => null, 'auto' => true],
            DecisionKind::NONE,
        );

        self::assertSame([
            'state' => 'supported',
            'models' => [[
                'id' => 'solar.mean-meeus',
                'state' => 'supported',
                'range' => '1900-01-01..2100-12-31 CE',
                'checked_value' => null,
                'unit' => null,
                'detail' => null,
            ]],
            'assumptions' => [
                'refraction_model' => 'standard',
                'pressure_hpa' => 1010,
                'elevation_m' => 0.0,
                'caller' => null,
                'auto' => true,
            ],
            'decision' => 'none',
        ], $block->toArray());
        self::assertIsString(json_encode($block->toArray(), JSON_THROW_ON_ERROR));
    }

    public function testEmptyModelsAndAssumptionsStayPresentAsEmptyLists(): void
    {
        $block = new Applicability(ApplicabilityState::SUPPORTED, [], [], DecisionKind::NONE);

        self::assertSame([
            'state' => 'supported',
            'models' => [],
            'assumptions' => [],
            'decision' => 'none',
        ], $block->toArray());
    }

    /**
     * @param ApplicabilityState $state State that needs a model to justify it.
     */
    #[DataProvider('nonSupportedStateWithoutModelsProvider')]
    public function testRejectsNonSupportedStateWithNoModels(ApplicabilityState $state): void
    {
        $this->expectException(ValidationException::class);

        new Applicability($state, [], [], DecisionKind::NONE);
    }

    /**
     * @return iterable<string, array{ApplicabilityState}>
     */
    public static function nonSupportedStateWithoutModelsProvider(): iterable
    {
        yield 'extrapolated' => [ApplicabilityState::EXTRAPOLATED];
        yield 'unavailable' => [ApplicabilityState::UNAVAILABLE];
    }

    public function testDuplicateModelsCollapseInInsertionOrder(): void
    {
        $first = new ModelApplicability('qibla.spherical', ApplicabilityState::SUPPORTED, 'global', 21.4, 'degree', 'first');
        $duplicate = new ModelApplicability('qibla.spherical', ApplicabilityState::SUPPORTED, 'global', 45.0, 'degree', 'second');
        $other = new ModelApplicability('qibla.wgs84-karney', ApplicabilityState::SUPPORTED, 'global');

        $block = new Applicability(
            ApplicabilityState::SUPPORTED,
            [$first, $duplicate, $other],
            [],
            DecisionKind::NONE,
        );

        self::assertSame([$first, $other], $block->models);
        self::assertSame('first', $block->toArray()['models'][0]['detail']);
    }

    public function testStateMustMatchTheHighestRankedModelState(): void
    {
        $models = [
            new ModelApplicability('moon.ephemeris.meeus-2ed', ApplicabilityState::SUPPORTED, '1900-01-01..2100-12-31 CE'),
            new ModelApplicability('moon.delta-t.espenak-2005-2050', ApplicabilityState::EXTRAPOLATED, '2005..2050', 2050.9, 'decimal_year'),
        ];

        $block = new Applicability(ApplicabilityState::EXTRAPOLATED, $models, [], DecisionKind::OBSERVATION);

        self::assertSame('extrapolated', $block->toArray()['state']);
        self::assertSame('observation', $block->toArray()['decision']);
    }

    public function testRejectsAStateLowerThanTheHighestModelState(): void
    {
        $this->expectException(ValidationException::class);

        new Applicability(
            ApplicabilityState::SUPPORTED,
            [new ModelApplicability('moon.delta-t.espenak-2005-2050', ApplicabilityState::EXTRAPOLATED, '2005..2050')],
            [],
            DecisionKind::NONE,
        );
    }

    public function testRejectsAStateHigherThanEveryModelState(): void
    {
        $this->expectException(ValidationException::class);

        new Applicability(
            ApplicabilityState::EXTRAPOLATED,
            [new ModelApplicability('solar.mean-meeus', ApplicabilityState::SUPPORTED, '1900-01-01..2100-12-31 CE')],
            [],
            DecisionKind::NONE,
        );
    }

    public function testAcceptsUnavailableAsADocumentedState(): void
    {
        $block = new Applicability(
            ApplicabilityState::UNAVAILABLE,
            [new ModelApplicability('custom.undefined-model', ApplicabilityState::UNAVAILABLE, 'none')],
            [],
            DecisionKind::NONE,
        );

        self::assertSame('unavailable', $block->toArray()['state']);
    }

    public function testRejectsNonListModels(): void
    {
        $this->expectException(ValidationException::class);

        /** @phpstan-ignore-next-line deliberate contract violation */
        new Applicability(ApplicabilityState::SUPPORTED, ['key' => new ModelApplicability('x', ApplicabilityState::SUPPORTED, 'global')], [], DecisionKind::NONE);
    }

    public function testRejectsNonModelElements(): void
    {
        $this->expectException(ValidationException::class);

        /** @phpstan-ignore-next-line deliberate contract violation */
        new Applicability(ApplicabilityState::SUPPORTED, ['not a model'], [], DecisionKind::NONE);
    }

    public function testRejectsEmptyAssumptionKeys(): void
    {
        $this->expectException(ValidationException::class);

        new Applicability(ApplicabilityState::SUPPORTED, [], ['' => 'standard'], DecisionKind::NONE);
    }

    public function testRejectsNonStringAssumptionKeys(): void
    {
        $this->expectException(ValidationException::class);

        /** @phpstan-ignore-next-line deliberate contract violation */
        new Applicability(ApplicabilityState::SUPPORTED, [], [0 => 'standard'], DecisionKind::NONE);
    }

    public function testRejectsNestedAssumptionValues(): void
    {
        $this->expectException(ValidationException::class);

        /** @phpstan-ignore-next-line deliberate contract violation */
        new Applicability(ApplicabilityState::SUPPORTED, [], ['nested' => ['x' => 1]], DecisionKind::NONE);
    }

    public function testRejectsNonFiniteAssumptionValues(): void
    {
        $this->expectException(ValidationException::class);

        new Applicability(ApplicabilityState::SUPPORTED, [], ['pressure_hpa' => INF], DecisionKind::NONE);
    }

    public function testAssumptionsDetachFromCallerOwnedReferences(): void
    {
        $pressure = 1010;
        $assumptions = ['pressure_hpa' => &$pressure];

        $block = new Applicability(ApplicabilityState::SUPPORTED, [], $assumptions, DecisionKind::NONE);
        $pressure = INF;

        self::assertSame(1010, $block->toArray()['assumptions']['pressure_hpa']);
        self::assertSame(
            '{"state":"supported","models":[],"assumptions":{"pressure_hpa":1010},"decision":"none"}',
            json_encode($block->toArray(), JSON_THROW_ON_ERROR),
        );
    }
}
