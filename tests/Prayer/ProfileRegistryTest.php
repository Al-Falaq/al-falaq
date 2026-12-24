<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerAdjustments;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\TestCase;

/**
 * Keyed profile lookup: exactly 18 legacy aliases, no silent authority choice.
 */
final class ProfileRegistryTest extends TestCase
{
    /**
     * The literal alias ids in enum declaration order (independent oracle).
     *
     * @return array<string, CalculationMethod> Alias id → preset.
     */
    private static function aliases(): array
    {
        return [
            'prayer.profile.legacy.muslim_world_league' => CalculationMethod::MUSLIM_WORLD_LEAGUE,
            'prayer.profile.legacy.egyptian' => CalculationMethod::EGYPTIAN,
            'prayer.profile.legacy.karachi' => CalculationMethod::KARACHI,
            'prayer.profile.legacy.umm_al_qura' => CalculationMethod::UMM_AL_QURA,
            'prayer.profile.legacy.dubai' => CalculationMethod::DUBAI,
            'prayer.profile.legacy.moon_sighting_committee' => CalculationMethod::MOON_SIGHTING_COMMITTEE,
            'prayer.profile.legacy.north_america' => CalculationMethod::NORTH_AMERICA,
            'prayer.profile.legacy.kuwait' => CalculationMethod::KUWAIT,
            'prayer.profile.legacy.qatar' => CalculationMethod::QATAR,
            'prayer.profile.legacy.singapore' => CalculationMethod::SINGAPORE,
            'prayer.profile.legacy.turkey' => CalculationMethod::TURKEY,
            'prayer.profile.legacy.tehran' => CalculationMethod::TEHRAN,
            'prayer.profile.legacy.morocco' => CalculationMethod::MOROCCO,
            'prayer.profile.legacy.jakim' => CalculationMethod::JAKIM,
            'prayer.profile.legacy.kemenag' => CalculationMethod::KEMENAG,
            'prayer.profile.legacy.muis' => CalculationMethod::MUIS,
            'prayer.profile.legacy.brunei' => CalculationMethod::BRUNEI,
            'prayer.profile.legacy.uoif' => CalculationMethod::UOIF,
        ];
    }

    /**
     * Default registers the 18 aliases first in enum order, then the PR 6 revisions.
     *
     * @return void
     */
    public function testDefaultRegistersThe18LegacyAliasesFirstThenAdrRevisions(): void
    {
        $keys = ProfileRegistry::default()->keys();

        self::assertSame(
            array_merge(array_keys(self::aliases()), ['prayer.profile.authority.craag_algiers.v1']),
            $keys,
        );

        $profile = ProfileRegistry::default()->get('prayer.profile.authority.craag_algiers.v1');
        self::assertSame('prayer.profile.authority.craag_algiers.v1', $profile->id);
    }

    /**
     * Re-registering an accepted revision id is rejected, not replaced.
     *
     * @return void
     */
    public function testWithRejectsAnAcceptedRevisionId(): void
    {
        $this->expectException(ValidationException::class);

        ProfileRegistry::default()->with(
            CalculationProfile::create(
                id: 'prayer.profile.authority.craag_algiers.v1',
                parameters: CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters(),
                authority: 'Replacement Authority',
                source: 'Replacement source',
                version: '2.0',
            ),
        );
    }

    /**
     * Every alias resolves to parameters byte-for-byte equal to the enum defaults.
     *
     * @return void
     */
    public function testEveryAliasMatchesEnumDefaultsByteForByte(): void
    {
        $registry = ProfileRegistry::default();

        foreach (self::aliases() as $id => $method) {
            self::assertSame(
                $method->defaultParameters()->toArray(),
                $registry->get($id)->parameters->toArray(),
                sprintf('alias %s must equal %s defaults', $id, $method->value),
            );
        }
    }

    /**
     * NONE never had defaults, so it has no alias and cannot resolve.
     *
     * @return void
     */
    public function testNoneHasNoAlias(): void
    {
        self::assertNotContains('prayer.profile.legacy.none', ProfileRegistry::default()->keys());

        $this->expectException(ValidationException::class);

        ProfileRegistry::default()->get('prayer.profile.legacy.none');
    }

    /**
     * Unknown ids throw, naming the id and the known aliases.
     *
     * @return void
     */
    public function testUnknownIdThrowsWithKnownIds(): void
    {
        try {
            ProfileRegistry::default()->get('prayer.profile.community.nope.v1');
            self::fail('expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertStringContainsString('prayer.profile.community.nope.v1', $exception->getMessage());
            self::assertStringContainsString('prayer.profile.legacy.jakim', $exception->getMessage());
        }
    }

    /**
     * `with()` registers a caller profile on the copy only.
     *
     * @return void
     */
    public function testWithAddsProfileAndLeavesOriginalUnchanged(): void
    {
        $registry = ProfileRegistry::default();
        $profile = self::communityProfile();
        $copy = $registry->with($profile);

        self::assertSame($profile, $copy->get('prayer.profile.community.example.v1'));
        self::assertNotContains('prayer.profile.community.example.v1', $registry->keys());
        self::assertSame('prayer.profile.community.example.v1', $copy->keys()[count($copy->keys()) - 1]);
    }

    /**
     * A profile id is immutable identity: rebinding it is rejected, not replaced.
     *
     * @return void
     */
    public function testWithRejectsADuplicateId(): void
    {
        $this->expectException(ValidationException::class);

        ProfileRegistry::default()->with(CalculationProfile::legacyAlias(CalculationMethod::JAKIM));
    }

    /**
     * A legacy profile's parameters calculate identically to the enum defaults.
     *
     * @return void
     */
    public function testLegacyProfileCalculatesIdenticallyToEnumDefaults(): void
    {
        $profile = ProfileRegistry::default()->get('prayer.profile.legacy.jakim');
        $defaults = CalculationMethod::JAKIM->defaultParameters();
        $coords = Coordinates::fromDegrees(3.139, 101.687);
        $date = CivilDate::fromYmd(2026, 3, 18);

        self::assertSame(
            PrayerTimesCalculator::defaultFor($defaults)->calculate($coords, $date, $defaults)->toArray(),
            PrayerTimesCalculator::defaultFor($profile->parameters)->calculate($coords, $date, $profile->parameters)->toArray(),
        );
    }

    /**
     * The profile supplies the method layer only: caller adjustments add, never overridden.
     *
     * @return void
     */
    public function testMethodAdjustmentsSumWithCallerAdjustmentsThroughAProfile(): void
    {
        $parameters = CalculationMethod::QATAR->defaultParameters()
            ->withMethodAdjustments(PrayerAdjustments::empty()->with(Prayer::FAJR, 5));
        $profile = CalculationProfile::create(
            id: 'prayer.profile.community.adjustments.v1',
            parameters: $parameters,
            authority: 'Example Authority',
            source: 'Example guidance 2026',
            version: '1.0',
        );

        $effective = $profile->parameters->methodAdjustments
            ->combinedWith(PrayerAdjustments::empty()->with(Prayer::FAJR, 3));

        self::assertSame(8, $effective->for(Prayer::FAJR));
    }

    /**
     * One caller-defined profile used across registry tests.
     *
     * @return CalculationProfile Example community profile.
     */
    private static function communityProfile(): CalculationProfile
    {
        return CalculationProfile::create(
            id: 'prayer.profile.community.example.v1',
            parameters: CalculationMethod::QATAR->defaultParameters(),
            authority: 'Example Authority',
            source: 'Example guidance 2026',
            version: '1.0',
        );
    }
}
