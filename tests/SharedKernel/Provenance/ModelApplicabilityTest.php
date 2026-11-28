<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel\Provenance;

use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ModelApplicability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One model's documented validity: stable id, state, range and optional probe.
 */
final class ModelApplicabilityTest extends TestCase
{
    public function testToArrayHasTheFixedSixKeyOrderWithNulls(): void
    {
        $model = new ModelApplicability('solar.mean-meeus', ApplicabilityState::SUPPORTED, '1900-01-01..2100-12-31 CE');

        self::assertSame([
            'id' => 'solar.mean-meeus',
            'state' => 'supported',
            'range' => '1900-01-01..2100-12-31 CE',
            'checked_value' => null,
            'unit' => null,
            'detail' => null,
        ], $model->toArray());
        self::assertSame([$model->id, $model->state, $model->range], [
            'solar.mean-meeus',
            ApplicabilityState::SUPPORTED,
            '1900-01-01..2100-12-31 CE',
        ]);
    }

    public function testCheckedValueUnitAndDetailRoundTrip(): void
    {
        $model = new ModelApplicability(
            'moon.delta-t.espenak-2005-2050',
            ApplicabilityState::EXTRAPOLATED,
            '2005..2050',
            2050.9,
            'decimal_year',
            'Espenak calibrated delta-T interval',
        );

        self::assertSame([
            'id' => 'moon.delta-t.espenak-2005-2050',
            'state' => 'extrapolated',
            'range' => '2005..2050',
            'checked_value' => 2050.9,
            'unit' => 'decimal_year',
            'detail' => 'Espenak calibrated delta-T interval',
        ], $model->toArray());
        self::assertIsString(json_encode($model->toArray(), JSON_THROW_ON_ERROR));
    }

    /** @param string $id Rejected identifier. */
    #[DataProvider('invalidIdProvider')]
    public function testRejectsInvalidIds(string $id): void
    {
        $this->expectException(ValidationException::class);

        new ModelApplicability($id, ApplicabilityState::SUPPORTED, 'global');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidIdProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'uppercase' => ['Solar.Meeus'];
        yield 'leading dot' => ['.solar'];
        yield 'trailing space' => ['solar '];
        yield 'space inside' => ['solar mean'];
        yield 'slash' => ['solar/meeus'];
        yield 'php class name' => ['AlFalaq\\AlFalaq\\Moon\\MoonService'];
        yield 'tab' => ["solar\tmeeus"];
    }

    public function testAcceptsDotsUnderscoresAndHyphensInIds(): void
    {
        $model = new ModelApplicability('caller.delta-t_v2-probe', ApplicabilityState::SUPPORTED, 'global');

        self::assertSame('caller.delta-t_v2-probe', $model->toArray()['id']);
    }

    /** @param string $range Rejected range. */
    #[DataProvider('blankProvider')]
    public function testRejectsBlankRange(string $range): void
    {
        $this->expectException(ValidationException::class);

        new ModelApplicability('solar.mean-meeus', ApplicabilityState::SUPPORTED, $range);
    }

    /** @param string $detail Rejected detail. */
    #[DataProvider('blankProvider')]
    public function testRejectsBlankDetail(string $detail): void
    {
        $this->expectException(ValidationException::class);

        new ModelApplicability('solar.mean-meeus', ApplicabilityState::SUPPORTED, 'global', null, null, $detail);
    }

    /** @return iterable<string, array{string}> */
    public static function blankProvider(): iterable
    {
        yield 'empty' => [''];
        yield 'spaces' => ['   '];
        yield 'whitespace' => ["\t\n"];
    }

    public function testAcceptsEveryDocumentedUnit(): void
    {
        foreach (['decimal_year', 'degree', 'date'] as $unit) {
            $model = new ModelApplicability('qibla.wgs84-karney', ApplicabilityState::SUPPORTED, 'global', 21.4, $unit);

            self::assertSame($unit, $model->toArray()['unit']);
        }
    }

    /** @param string $unit Rejected unit. */
    #[DataProvider('invalidUnitProvider')]
    public function testRejectsUndocumentedUnits(string $unit): void
    {
        $this->expectException(ValidationException::class);

        new ModelApplicability('qibla.wgs84-karney', ApplicabilityState::SUPPORTED, 'global', 21.4, $unit);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidUnitProvider(): iterable
    {
        yield 'plural' => ['years'];
        yield 'uppercase' => ['DEGREE'];
        yield 'undocumented' => ['milliseconds'];
    }

    public function testRejectsNonFiniteCheckedValue(): void
    {
        $rejected = 0;

        foreach ([NAN, INF, -INF] as $value) {
            try {
                new ModelApplicability('moon.delta-t.espenak-2005-2050', ApplicabilityState::SUPPORTED, '2005..2050', $value);
                self::fail('Expected a non-finite checked value to be rejected.');
            } catch (ValidationException) {
                ++$rejected;
            }
        }

        self::assertSame(3, $rejected);
    }
}
