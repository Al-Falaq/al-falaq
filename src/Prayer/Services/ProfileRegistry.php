<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\Services;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Strategies\MinutesAfterSunsetMaghrib;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Keyed lookup of calculation profiles by immutable profile id.
 *
 * The default registry registers the 18 legacy aliases in enum declaration
 * order — one per `CalculationMethod` preset with shipped defaults — followed
 * by the authority revisions admitted under the profile governance gate. `NONE` has no
 * defaults and therefore no alias; it stays an explicit
 * `CalculationParameters::create()` recipe. A profile id is an immutable
 * identity: `with()` rejects a duplicate instead of replacing, because a
 * changed rule must be registered under a new revision id.
 */
final class ProfileRegistry
{
    /**
     * @param array<string, CalculationProfile> $profiles Profiles keyed by id, in registration order.
     */
    private function __construct(
        private readonly array $profiles,
    ) {}

    /**
     * Built-in registry: the 18 legacy aliases, then the authority revisions.
     *
     * @return self Default registry.
     */
    public static function default(): self
    {
        $profiles = [];

        foreach (CalculationMethod::cases() as $method) {
            if ($method === CalculationMethod::NONE) {
                continue;
            }

            $profile = CalculationProfile::legacyAlias($method);
            $profiles[$profile->id] = $profile;
        }

        $revision = self::craagAlgiersRevision();
        $profiles[$revision->id] = $revision;

        return new self($profiles);
    }

    /**
     * CRAAG / Algerian Ministry authority revision, admitted under the profile governance gate.
     *
     * Uses the Muslim World League 18°/17° baseline with a 3-minute Maghrib
     * safety margin fitted to CRAAG's published 2024 Algiers monthly tables.
     *
     * @return CalculationProfile Immutable authority revision.
     */
    private static function craagAlgiersRevision(): CalculationProfile
    {
        return CalculationProfile::create(
            id: 'prayer.profile.authority.craag_algiers.v1',
            parameters: CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters()
                ->withMaghribRule(new MinutesAfterSunsetMaghrib(3)),
            authority: 'CRAAG / Ministère des Affaires Religieuses et des Wakfs',
            source: 'craag.ephemerides.2024-algiers.v1',
            version: '2024-algiers-tables.v1',
            country: 'DZ',
            effectiveDate: CivilDate::fromYmd(2024, 1, 1),
        );
    }

    /**
     * Copy with one profile registered.
     *
     * @param CalculationProfile $profile Profile to register, keyed by its own id.
     * @return self New registry; this instance is unchanged.
     */
    public function with(CalculationProfile $profile): self
    {
        if (isset($this->profiles[$profile->id])) {
            throw new ValidationException(sprintf(
                "Profile id '%s' is already registered; a changed rule needs a new revision id.",
                $profile->id,
            ));
        }

        $profiles = $this->profiles;
        $profiles[$profile->id] = $profile;

        return new self($profiles);
    }

    /**
     * Resolve a profile by id.
     *
     * @param string $id Immutable profile id.
     * @return CalculationProfile Registered profile.
     */
    public function get(string $id): CalculationProfile
    {
        if (! isset($this->profiles[$id])) {
            throw new ValidationException(sprintf(
                "Unknown profile id '%s'; known profile ids: %s.",
                $id,
                implode(', ', $this->keys()),
            ));
        }

        return $this->profiles[$id];
    }

    /**
     * Registered profile ids in registration order.
     *
     * @return list<string> Profile ids.
     */
    public function keys(): array
    {
        return array_keys($this->profiles);
    }
}
