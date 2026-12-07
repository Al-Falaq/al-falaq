<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Keyed calendar lookup: legacy keys, dataset identities, no silent authority.
 */
final class CalendarRegistryTest extends TestCase
{
    /**
     * Default registers the legacy keys and all five dataset identities.
     *
     * @return void
     */
    public function testDefaultRegistersLegacyKeysAndEveryDatasetIdentity(): void
    {
        self::assertSame([
            'tabular',
            'uqu',
            'hijri.dataset.umm_al_qura.none.v1',
            'hijri.dataset.mabims.my.v1',
            'hijri.dataset.mabims.id.v1',
            'hijri.dataset.mabims.sg.v1',
            'hijri.dataset.mabims.bn.v1',
        ], CalendarRegistry::default()->keys());
    }

    /**
     * The generic MABIMS key cannot choose a member state.
     *
     * @return void
     */
    public function testGenericMabimsKeyIsNotRegistered(): void
    {
        $this->expectException(ValidationException::class);
        CalendarRegistry::default()->get('mabims');
    }

    /**
     * Legacy keys keep their shipped implementations.
     *
     * @return void
     */
    public function testLegacyKeysKeepTheirShippedCalendars(): void
    {
        $registry = CalendarRegistry::default();

        self::assertInstanceOf(TabularCalendar::class, $registry->get('tabular'));
        self::assertInstanceOf(UmmAlQuraCalendar::class, $registry->get('uqu'));
    }

    /**
     * A dataset id resolves to the manifest-backed adapter.
     *
     * @return void
     */
    public function testDatasetIdentityResolvesToTheManifestAdapter(): void
    {
        $calendar = CalendarRegistry::default()->get('hijri.dataset.umm_al_qura.none.v1');

        self::assertInstanceOf(MonthStartTableCalendar::class, $calendar);
        self::assertSame('uqu', $calendar->name());
        self::assertSame(
            '1446-09-01',
            $calendar->fromGregorian(CivilDate::fromYmd(2025, 3, 1))->isoformat(),
        );
    }

    /**
     * Resolving one dataset builds only that dataset and memoises it.
     *
     * @return void
     */
    public function testResolvingOneDatasetDoesNotConstructTheOthers(): void
    {
        $registry = CalendarRegistry::default();

        self::assertSame(['tabular', 'uqu'], self::builtKeys($registry));

        $calendar = $registry->get('hijri.dataset.mabims.bn.v1');

        self::assertInstanceOf(MonthStartTableCalendar::class, $calendar);
        self::assertSame(
            ['tabular', 'uqu', 'hijri.dataset.mabims.bn.v1'],
            self::builtKeys($registry),
        );
        self::assertSame($calendar, $registry->get('hijri.dataset.mabims.bn.v1'));
    }

    /**
     * Numeric aliases remain valid but are exported as strings.
     *
     * @return void
     */
    public function testNumericAliasesAreReturnedAsStrings(): void
    {
        $registry = CalendarRegistry::default()->with('2025', new TabularCalendar());
        $keys = $registry->keys();

        self::assertSame('2025', $keys[count($keys) - 1]);
        self::assertInstanceOf(TabularCalendar::class, $registry->get('2025'));
    }

    /**
     * Resolution and later registrations do not reorder registered keys.
     *
     * @return void
     */
    public function testRegistrationOrderIsStableAcrossResolution(): void
    {
        $registry = CalendarRegistry::default();
        $expected = $registry->keys();

        $registry->get('hijri.dataset.mabims.bn.v1');
        $registry->get('hijri.dataset.umm_al_qura.none.v1');
        $copy = $registry->with('custom', new TabularCalendar());

        self::assertSame($expected, $registry->keys());
        self::assertSame([...$expected, 'custom'], $copy->keys());
    }

    /**
     * A blank key cannot become a registry identity.
     *
     * @return void
     */
    public function testWithRejectsABlankKey(): void
    {
        $this->expectException(ValidationException::class);
        CalendarRegistry::default()->with('', new TabularCalendar());
    }

    /**
     * A dataset id cannot be rebound to a calendar with another identity.
     *
     * @return void
     */
    public function testWithRejectsADatasetIdRebind(): void
    {
        $this->expectException(ValidationException::class);
        CalendarRegistry::default()->with('hijri.dataset.umm_al_qura.none.v1', new TabularCalendar());
    }

    /**
     * A matching manifest adapter can be registered under its dataset id.
     *
     * @return void
     */
    public function testWithAcceptsAMatchingManifestAdapter(): void
    {
        $adapter = CalendarRegistry::default()->get('hijri.dataset.mabims.bn.v1');
        $copy = CalendarRegistry::default()->with('hijri.dataset.mabims.bn.v1', $adapter);

        self::assertSame($adapter, $copy->get('hijri.dataset.mabims.bn.v1'));
    }

    /**
     * `with()` copies; the original registry is unchanged.
     *
     * @return void
     */
    public function testWithReturnsANewRegistry(): void
    {
        $registry = CalendarRegistry::default();
        $custom = new MabimsCalendar(MabimsCountry::MY);
        $copy = $registry->with('custom', $custom);

        self::assertSame($custom, $copy->get('custom'));
        self::assertNotContains('custom', $registry->keys());
    }

    /**
     * Unknown keys throw with the known keys in the message.
     *
     * @return void
     */
    public function testUnknownKeyThrows(): void
    {
        try {
            CalendarRegistry::default()->get('nope');
            self::fail('expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertStringContainsString('nope', $exception->getMessage());
            self::assertStringContainsString('tabular', $exception->getMessage());
        }
    }

    /**
     * Keys whose calendars have actually been constructed.
     *
     * @param CalendarRegistry $registry Registry under test.
     * @return list<string> Built calendar keys.
     */
    private static function builtKeys(CalendarRegistry $registry): array
    {
        $property = new ReflectionProperty(CalendarRegistry::class, 'calendars');

        /** @var array<string, mixed> $calendars */
        $calendars = $property->getValue($registry);

        return array_keys($calendars);
    }
}
