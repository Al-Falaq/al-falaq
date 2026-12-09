<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\Services;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Keyed lookup of calculation profiles by immutable profile id.
 *
 * The default registry registers exactly the 18 legacy aliases — one per
 * `CalculationMethod` preset with shipped defaults. `NONE` has no defaults
 * and therefore no alias; it stays an explicit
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
     * Built-in registry: the 18 legacy aliases in enum declaration order.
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

        return new self($profiles);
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
