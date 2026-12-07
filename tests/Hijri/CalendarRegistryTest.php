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
        $keys = CalendarRegistry::default()->keys();

        self::assertContains('tabular', $keys);
        self::assertContains('uqu', $keys);
        self::assertContains('hijri.dataset.umm_al_qura.none.v1', $keys);

        foreach (MabimsCountry::cases() as $country) {
            self::assertContains(
                sprintf('hijri.dataset.mabims.%s.v1', strtolower($country->value)),
                $keys,
            );
        }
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
}
