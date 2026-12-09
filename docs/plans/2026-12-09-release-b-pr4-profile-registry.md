# Release B PR 4 — Profile Registry and Legacy Aliases Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the core P1.4 profile identity: `CalculationProfile` (immutable named policy identity over `CalculationParameters`) and `ProfileRegistry` (keyed lookup registering exactly the 18 legacy enum aliases byte-for-byte equal to their `CalculationMethod` defaults), with no change to any calculation, envelope, golden row or enum value.

**Architecture:** The profile is identity and metadata only; every policy value stays in `CalculationParameters`, which continues to own validation (`src/Prayer/ValueObjects/CalculationParameters.php`). Legacy aliases are built only by a named factory from `CalculationMethod::defaultParameters()`, so no second copy of preset policy can drift; the `legacy` id namespace is reserved to that factory. The registry is an immutable ordered map like `CalendarRegistry` (`src/Hijri/Services/CalendarRegistry.php`): `default()` registers the aliases, `with()` returns a copy, `get()`/`keys()` are queries. Nothing here feeds astronomy, reads the clock, or enters the frozen metadata schema `1.1` — consumers pass `$profile->parameters` to the existing services exactly as they pass enum defaults today.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer PER, zero new runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-05-release-b-pr-plan.md` (PR 4 row; dependency order `1 → {2, 3, 6} → 4 → 5 → {7, 8} → 9`; PR 4 consumes `LocaleId` from PR 6 for `CalculationProfile::language: ?LocaleId`).
- Readiness brief: `docs/plans/2026-12-05-release-b-profile-registry-readiness.md`.
- Frozen design: `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §7, §11, §13–§14.
- Design-gate ADR: `docs/artifacts/2026-12-05-release-b-design-gate-adr.md` §5.
- Existing seams: `Prayer\Enums\CalculationMethod` (19 cases, `defaultParameters()`, `SOURCE_VERSION = 'method-defaults-v2'`), `Prayer\ValueObjects\CalculationParameters` (`create()`, `toArray()`, `withMethodAdjustments()`, `withFajrAngle()`), `Prayer\ValueObjects\PrayerAdjustments::combinedWith()`, `Prayer\Services\PrayerTimesCalculator::sourcesFor()` (already emits `prayer.method.<value>` at `CalculationMethod::SOURCE_VERSION`), `Hijri\ValueObjects\CalendarManifest` (id grammar + derived-revision pattern), `Hijri\Services\CalendarRegistry` (immutable keyed registry pattern), `SharedKernel\ValueObjects\LocaleId` (shipped by PR 6), `tools/generate_api_inventory.php` (reserved rows already seeded).

**In scope:** two core classes, two unit test files, the inventory flip for the two class rows, API reference, architecture/status sync, published profiles page, provenance subsection, contributor/user docs, migration and errors notes, changelog.

**Out of scope:** the `alfalaq.profile` JSON Schema and serializer (PR 5 — the schema id stays `reserved`), `profile_id.community` / `profile_id.authority` inventory rows (stay `reserved` until a community/authority profile actually ships), any facade method accepting a `CalculationProfile` (Release C, P1.5), any new religious/regional core profile (needs the §2.6 ADR gate: primary source, dated interpretation, scope, dissent, domain review, provenance page, compatibility entry), data-defined or remotely loaded profiles, any change to `CalculationMethod`, `CalculationParameters`, calculator signatures, metadata schema `1.1`, warning codes, golden rows, or runtime dependencies.

**Naming note:** this plan implements **PR 4 (P1.4)**. The branch name `impl/p1-6-formatter-contract` from PR 6 was a historical misnomer (that plan implements PR 6 = P1.1 core); this branch is `impl/p1-4-profile-registry`.

This plan is committed on `impl/p1-4-profile-registry` before implementation; the commit steps below apply during implementation.

## Decisions this plan locks (review before implementation)

1. **`CalculationProfile` is `final readonly` with a private constructor and two factories**, mirroring `CalculationParameters`/`LocaleId`: `create()` for caller-defined versioned profiles and `legacyAlias(CalculationMethod)` for the registry's aliases. There is no public constructor, so the legacy id form can never be hand-built with mismatched parameters.
2. **Field set and types** (design §7 order): `id: string`, `parameters: CalculationParameters`, `authority: ?string`, `country: ?string`, `language: ?LocaleId`, `source: ?string`, `version: ?string`, `effectiveDate: ?CivilDate`, plus derived `revision: ?int`. The nullable metadata fields are null **only** on legacy aliases (decision 4); `create()` requires non-blank `authority`, `source` and `version` values.
3. **Id grammar is exactly two forms.** Versioned: `prayer.profile.<namespace>.<name>.v<int>` where namespace is `[a-z0-9][a-z0-9_-]*`, name is dot-separated `[a-z0-9][a-z0-9_-]*` segments, and the revision is `[1-9][0-9]*` fitting in a PHP `int` (overflow guard copied from `CalendarManifest`). The namespace segment `legacy` is reserved and rejected in versioned ids. Legacy aliases exist only as `prayer.profile.legacy.<enum value>` built by `legacyAlias()`. `revision` is derived from the id's trailing `.v<int>` (null for aliases) — one revision fact, never a second constructor input.
4. **Legacy aliases carry no invented authority facts.** No enum→authority or enum→country mapping exists in the repo, and inventing one (e.g. JAKIM → `MY`) would be a new policy fact requiring the §2.6 ADR gate. Aliases therefore set `authority = null`, `country = null`, `language = null`, `effectiveDate = null` (the spec exempts legacy aliases from the authority requirement), `source = 'prayer.method.' . $method->value` and `version = CalculationMethod::SOURCE_VERSION` — the same identity `PrayerTimesCalculator::sourcesFor()` already emits — and `parameters = $method->defaultParameters()`, so `parameters->toArray()` is byte-for-byte the enum defaults by construction. `legacyAlias(CalculationMethod::NONE)` propagates the `ConfigurationException` from `defaultParameters()`; no alias is invented for `NONE`.
5. **`country` is an ISO 3166-1 alpha-2 code or null**: `/\A[A-Z]{2}\z/`, stored verbatim. Lowercase or 3-letter values are rejected, not normalised — identity fields in this codebase reject rather than silently rewrite (cf. dataset-id authority lowercasing is a *derivation from the enum*, not caller input).
6. **No `toArray()` on `CalculationProfile` in PR 4 and no `IdentifiesCalculationSource`.** The wire shape is owned by the PR 5 `alfalaq.profile` schema; inventing a payload now would create a second serializer to reconcile. The profile is caller-side selection metadata: it does not enter the frozen `CalculationMetadata` schema `1.1`, and `sourcesFor()` keeps emitting `prayer.method.<value>` unchanged. `CalendarManifest` sets the precedent (descriptor without `toArray()`).
7. **`ProfileRegistry` mirrors `CalendarRegistry`, with one deliberate difference.** Same shape: `final`, private constructor over an injected ordered map, `default(): self`, `with()` returning a new registry, `get()` throwing `ValidationException` naming the unknown id and the known ids, `keys(): list<string>` in registration order. The difference: `with(CalculationProfile)` takes the profile's own id and **rejects a duplicate id** instead of replacing. A profile id is an immutable identity — a changed rule gets a new revision id (§7) — so silent rebinding would fork an identity; key replacement in `CalendarRegistry` is legitimate because the key is an external alias, the calendar is the identity. `ProfileRegistry` therefore joins `CalendarRegistry` as a documented service-shape exception in `AGENTS.md`/`ARCHITECTURE.md` (query registry over an injected map, not a single command); `ArchShapeTest` needs no change (it requires only `final` + usable `default()`).
8. **Inventory flip is two class rows only.** `CalculationProfile` and `ProfileRegistry` flip `reserved → shipped` at `v0.6.0` in the same commit as the classes (the arch gate requires discovered = shipped = documented before any commit lands). The 18 `prayer.profile.legacy.*` rows are already `shipped` (shipped-equivalent, first version `method-defaults-v2`) and stay untouched; `profile_id.community`, `profile_id.authority` and `alfalaq.profile` stay `reserved`.
9. **First version pin for the flipped class rows is `v0.6.0`**, matching the shipped P1.2/P1.3/P1.1 rows; generation is identical before and after the tag.

## File structure

Create:

- `src/Prayer/ValueObjects/CalculationProfile.php`
- `src/Prayer/Services/ProfileRegistry.php`
- `tests/Prayer/CalculationProfileTest.php`
- `tests/Prayer/ProfileRegistryTest.php`
- `docs/user/profiles.md`

Modify:

- `tools/generate_api_inventory.php` (flip the two class rows)
- `docs/artifacts/public-api-inventory.json` (regenerated by the generator, never hand-edited)
- `docs/user/api-reference.md`
- `ARCHITECTURE.md` (Services exception list + Prayer bullet)
- `docs/README.md` (P1 row status + plan link)
- `AGENTS.md` (Release B status sentence + Services exception sentence)
- `CONTEXT.md` (status paragraph)
- `docs/provenance.md` (profile subsection under Prayer metadata)
- `docs/user/migration.md`, `docs/user/errors.md`
- `docs_site/astro.config.mjs` (sidebar entry for the profiles page)
- `CHANGELOG.md`
- `docs/user/changelog.md` (regenerated by `composer changelog`)

No file under `src/Prayer/Enums`, `src/Prayer/ValueObjects/CalculationParameters.php`, `src/Prayer/Services/PrayerTimesCalculator.php`, `src/Qibla`, `src/Moon`, `src/Hijri` or `src/Astro` changes. No golden row changes. Tasks 1–2 do **not** commit: `ArchApiReferenceTest` requires every discovered class to be shipped and documented, so the core slice lands in one commit in Task 3 (same discipline as PR 6).

---

## Task 1: `CalculationProfile` value object

**Files:**
- Create: `tests/Prayer/CalculationProfileTest.php`, `src/Prayer/ValueObjects/CalculationProfile.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Prayer/CalculationProfileTest.php` with exactly this content:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ConfigurationException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use PHPUnit\Framework\TestCase;

/**
 * Immutable named policy identity: versioned ids, legacy aliases, metadata gates.
 */
final class CalculationProfileTest extends TestCase
{
    /**
     * A versioned profile exposes every field and derives its revision from the id.
     *
     * @return void
     */
    public function testVersionedProfileExposesIdentityAndMetadata(): void
    {
        $parameters = CalculationMethod::QATAR->defaultParameters();
        $profile = CalculationProfile::create(
            id: 'prayer.profile.community.example.v2',
            parameters: $parameters,
            authority: 'Example Authority',
            source: 'Example guidance 2026',
            version: '1.0',
            country: 'MY',
            language: LocaleId::fromString('ms-MY'),
            effectiveDate: CivilDate::fromYmd(2026, 1, 1),
        );

        self::assertSame('prayer.profile.community.example.v2', $profile->id);
        self::assertSame($parameters, $profile->parameters);
        self::assertSame('Example Authority', $profile->authority);
        self::assertSame('MY', $profile->country);
        self::assertSame('ms-MY', $profile->language?->__toString());
        self::assertSame('Example guidance 2026', $profile->source);
        self::assertSame('1.0', $profile->version);
        self::assertSame('2026-01-01', $profile->effectiveDate?->isoformat());
        self::assertSame(2, $profile->revision);
    }

    /**
     * Optional metadata defaults to null on a minimal versioned profile.
     *
     * @return void
     */
    public function testMinimalVersionedProfileDefaultsOptionalMetadataToNull(): void
    {
        $profile = self::createProfile('prayer.profile.community.minimal.v1');

        self::assertNull($profile->country);
        self::assertNull($profile->language);
        self::assertNull($profile->effectiveDate);
        self::assertSame(1, $profile->revision);
    }

    /**
     * A legacy alias wraps the enum defaults byte-for-byte with frozen identity fields.
     *
     * @return void
     */
    public function testLegacyAliasMatchesEnumDefaultsByteForByte(): void
    {
        $defaults = CalculationMethod::JAKIM->defaultParameters();
        $profile = CalculationProfile::legacyAlias(CalculationMethod::JAKIM);

        self::assertSame($defaults->toArray(), $profile->parameters->toArray());
        self::assertSame('prayer.profile.legacy.jakim', $profile->id);
        self::assertSame('prayer.method.jakim', $profile->source);
        self::assertSame(CalculationMethod::SOURCE_VERSION, $profile->version);
        self::assertNull($profile->authority);
        self::assertNull($profile->country);
        self::assertNull($profile->language);
        self::assertNull($profile->effectiveDate);
        self::assertNull($profile->revision);
    }

    /**
     * NONE has no defaults, so it has no alias; the configuration failure propagates.
     *
     * @return void
     */
    public function testLegacyAliasForNoneThrowsConfigurationException(): void
    {
        $this->expectException(ConfigurationException::class);

        CalculationProfile::legacyAlias(CalculationMethod::NONE);
    }

    /**
     * Malformed, reserved-namespace and overflowing ids are rejected by name.
     *
     * @return void
     */
    public function testCreateRejectsMalformedIds(): void
    {
        $ids = [
            'prayer.profile.legacy.jakim',
            'prayer.profile.legacy.jakim.v1',
            'prayer.profile.community.example',
            'prayer.profile.community.example.v0',
            'prayer.profile.community.example.v01',
            'prayer.profile.community..v1',
            'Prayer.profile.community.example.v1',
            'other.profile.community.example.v1',
            'prayer.profile.community.example.v' . str_repeat('9', 25),
        ];

        foreach ($ids as $id) {
            try {
                self::createProfile($id);
                self::fail(sprintf('expected ValidationException for id %s', $id));
            } catch (ValidationException $exception) {
                self::assertStringContainsString($id, $exception->getMessage());
            }
        }
    }

    /**
     * A non-legacy profile without authority metadata is rejected field by field.
     *
     * @return void
     */
    public function testCreateRejectsBlankAuthoritySourceAndVersion(): void
    {
        $base = CalculationMethod::QATAR->defaultParameters();
        $attempts = [
            'authority' => fn(): CalculationProfile => CalculationProfile::create(
                id: 'prayer.profile.community.blank.v1',
                parameters: $base,
                authority: '  ',
                source: 'source',
                version: '1.0',
            ),
            'source' => fn(): CalculationProfile => CalculationProfile::create(
                id: 'prayer.profile.community.blank.v1',
                parameters: $base,
                authority: 'Authority',
                source: '',
                version: '1.0',
            ),
            'version' => fn(): CalculationProfile => CalculationProfile::create(
                id: 'prayer.profile.community.blank.v1',
                parameters: $base,
                authority: 'Authority',
                source: 'source',
                version: ' ',
            ),
        ];

        foreach ($attempts as $field => $attempt) {
            try {
                $attempt();
                self::fail(sprintf('expected ValidationException for blank %s', $field));
            } catch (ValidationException $exception) {
                self::assertStringContainsString($field, $exception->getMessage());
            }
        }
    }

    /**
     * Country must be a two-letter uppercase ISO code when supplied.
     *
     * @return void
     */
    public function testCreateRejectsMalformedCountry(): void
    {
        foreach (['my', 'MYA', 'M1', ''] as $country) {
            try {
                CalculationProfile::create(
                    id: 'prayer.profile.community.country.v1',
                    parameters: CalculationMethod::QATAR->defaultParameters(),
                    authority: 'Authority',
                    source: 'source',
                    version: '1.0',
                    country: $country,
                );
                self::fail(sprintf('expected ValidationException for country %s', $country));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('country', $exception->getMessage());
            }
        }
    }

    /**
     * Minimal valid versioned profile for id/blank-field probes.
     *
     * @param string $id candidate profile id.
     * @return CalculationProfile Validated profile.
     */
    private static function createProfile(string $id): CalculationProfile
    {
        return CalculationProfile::create(
            id: $id,
            parameters: CalculationMethod::QATAR->defaultParameters(),
            authority: 'Example Authority',
            source: 'Example guidance 2026',
            version: '1.0',
        );
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

```bash
vendor/bin/phpunit tests/Prayer/CalculationProfileTest.php
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile" not found`.

- [ ] **Step 3: Write the minimal implementation**

Create `src/Prayer/ValueObjects/CalculationProfile.php` with exactly this content:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\ValueObjects;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;

/**
 * Immutable named identity over one validated `CalculationParameters` set.
 *
 * A profile holds identity and metadata only; every policy value lives in
 * `parameters`, which continues to own validation. Versioned ids are
 * `prayer.profile.<namespace>.<name>.v<int>` (the `legacy` namespace is
 * reserved); the trailing revision is derived from the id and has no
 * independent input. Legacy aliases exist only through `legacyAlias()` and
 * wrap the enum defaults byte-for-byte with no invented authority facts.
 * The profile never feeds astronomy directly: callers pass
 * `$profile->parameters` to the existing services.
 */
final readonly class CalculationProfile
{
    /** Revision derived from a versioned id's trailing `.v<int>`; null for legacy aliases. */
    public ?int $revision;

    /**
     * Bind one profile identity. Construction goes through the factories.
     *
     * @param string $id Immutable profile id.
     * @param CalculationParameters $parameters Policy values this profile names.
     * @param string|null $authority Publishing authority; null only on legacy aliases.
     * @param string|null $country ISO 3166-1 alpha-2 code, or null.
     * @param LocaleId|null $language Preferred presentation locale, or null.
     * @param string|null $source Source identity; null only on legacy aliases.
     * @param string|null $version Profile version label; null only on legacy aliases.
     * @param CivilDate|null $effectiveDate Date this revision takes effect, or null.
     * @param int|null $revision Derived revision, or null for legacy aliases.
     */
    private function __construct(
        public string $id,
        public CalculationParameters $parameters,
        public ?string $authority,
        public ?string $country,
        public ?LocaleId $language,
        public ?string $source,
        public ?string $version,
        public ?CivilDate $effectiveDate,
        ?int $revision,
    ) {
        $this->revision = $revision;
    }

    /**
     * Build a caller-defined versioned profile.
     *
     * @param string $id `prayer.profile.<namespace>.<name>.v<int>`; namespace `legacy` is reserved.
     * @param CalculationParameters $parameters Policy values this profile names.
     * @param string $authority Publishing authority; must be non-blank.
     * @param string $source Source identity; must be non-blank.
     * @param string $version Profile version label; must be non-blank.
     * @param string|null $country ISO 3166-1 alpha-2 code, or null.
     * @param LocaleId|null $language Preferred presentation locale, or null.
     * @param CivilDate|null $effectiveDate Date this revision takes effect, or null.
     * @return self Validated profile.
     */
    public static function create(
        string $id,
        CalculationParameters $parameters,
        string $authority,
        string $source,
        string $version,
        ?string $country = null,
        ?LocaleId $language = null,
        ?CivilDate $effectiveDate = null,
    ): self {
        $pattern = '/\Aprayer\.profile\.([a-z0-9][a-z0-9_-]*)\.([a-z0-9][a-z0-9_-]*(?:\.[a-z0-9][a-z0-9_-]*)*)\.v([1-9][0-9]*)\z/';

        if (preg_match($pattern, $id, $matches) !== 1 || $matches[1] === 'legacy') {
            throw new ValidationException(sprintf(
                "Profile id '%s' must match prayer.profile.<namespace>.<name>.v<int> with a namespace other than 'legacy'.",
                $id,
            ));
        }

        $revision = $matches[3];
        $maximum = (string) PHP_INT_MAX;

        if (strlen($revision) > strlen($maximum)
            || (strlen($revision) === strlen($maximum) && strcmp($revision, $maximum) > 0)) {
            throw new ValidationException(sprintf(
                "Profile id '%s' revision exceeds PHP_INT_MAX.",
                $id,
            ));
        }

        if ($country !== null && preg_match('/\A[A-Z]{2}\z/', $country) !== 1) {
            throw new ValidationException(sprintf(
                "Profile '%s' country '%s' must be a two-letter uppercase ISO code.",
                $id,
                $country,
            ));
        }

        return new self(
            $id,
            $parameters,
            self::requireNonBlank($id, 'authority', $authority),
            $country,
            $language,
            self::requireNonBlank($id, 'source', $source),
            self::requireNonBlank($id, 'version', $version),
            $effectiveDate,
            (int) $revision,
        );
    }

    /**
     * Build the frozen legacy alias for one method preset.
     *
     * The alias wraps `CalculationMethod::defaultParameters()` verbatim, so
     * its parameters are byte-for-byte the enum defaults. `NONE` has no
     * defaults and therefore no alias: its `ConfigurationException`
     * propagates unchanged.
     *
     * @param CalculationMethod $method Preset with shipped defaults.
     * @return self Alias profile named `prayer.profile.legacy.<enum value>`.
     */
    public static function legacyAlias(CalculationMethod $method): self
    {
        return new self(
            'prayer.profile.legacy.' . $method->value,
            $method->defaultParameters(),
            null,
            null,
            null,
            'prayer.method.' . $method->value,
            CalculationMethod::SOURCE_VERSION,
            null,
            null,
        );
    }

    /**
     * Reject a blank metadata field, naming the profile and the field.
     *
     * @param string $id Profile id being built.
     * @param string $field Metadata field name.
     * @param string $value Candidate value.
     * @return string The value, unchanged.
     */
    private static function requireNonBlank(string $id, string $field, string $value): string
    {
        if (trim($value) === '') {
            throw new ValidationException(sprintf(
                "Profile '%s' requires a non-blank %s.",
                $id,
                $field,
            ));
        }

        return $value;
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

```bash
vendor/bin/phpunit tests/Prayer/CalculationProfileTest.php
composer lint
```

Expected: all tests PASS (7 tests). Run `composer cs-fix` if PER formatting objects; re-run until `composer lint` output is clean. Do not commit yet (Task 3 lands the slice atomically).

## Task 2: `ProfileRegistry` service

**Files:**
- Create: `tests/Prayer/ProfileRegistryTest.php`, `src/Prayer/Services/ProfileRegistry.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Prayer/ProfileRegistryTest.php` with exactly this content:

```php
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
     * Default registers exactly the 18 aliases, in enum declaration order.
     *
     * @return void
     */
    public function testDefaultRegistersExactlyThe18LegacyAliasesInEnumOrder(): void
    {
        self::assertSame(array_keys(self::aliases()), ProfileRegistry::default()->keys());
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
```

- [ ] **Step 2: Run the test to verify it fails**

```bash
vendor/bin/phpunit tests/Prayer/ProfileRegistryTest.php
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry" not found`.

- [ ] **Step 3: Write the minimal implementation**

Create `src/Prayer/Services/ProfileRegistry.php` with exactly this content:

```php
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
```

- [ ] **Step 4: Run the tests to verify they pass**

```bash
vendor/bin/phpunit tests/Prayer/ProfileRegistryTest.php tests/Prayer/CalculationProfileTest.php
composer lint
```

Expected: all tests PASS (registry contributes 8). Run `composer cs-fix` if PER formatting objects; re-run until clean. Do not commit yet.

## Task 3: Flip the reserved inventory rows and document the public surface

**Files:**
- Modify: `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated), `docs/user/api-reference.md`, `ARCHITECTURE.md`, `docs/README.md`, `CONTEXT.md`, `AGENTS.md`

- [ ] **Step 1: Flip this PR's reserved class rows in the generator**

In `tools/generate_api_inventory.php`, extend `$shippedClasses` (currently lines 403–415) with:

```php
            'CalculationProfile' => 'v0.6.0',
            'ProfileRegistry' => 'v0.6.0',
```

and extend `$shippedNotes` (currently lines 417–429) with:

```php
            'CalculationProfile' => 'Shipped by P1.4 (PR 4); immutable named policy identity over CalculationParameters.',
            'ProfileRegistry' => 'Shipped by P1.4 (PR 4); keyed lookup of the 18 legacy profile aliases.',
```

The 18 `prayer.profile.legacy.*` rows are already `shipped` (first version `method-defaults-v2`) — leave the `legacyAliasIds()` loop untouched. `profile_id.community`, `profile_id.authority` and `alfalaq.profile` stay `reserved`.

- [ ] **Step 2: Regenerate the inventory and check it**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: `Wrote public API inventory: docs/artifacts/public-api-inventory.json`, then `Public API inventory is current: docs/artifacts/public-api-inventory.json`. In the JSON, the two class rows carry `first_version: "v0.6.0"` and `status: "shipped"`; the 18 alias rows are unchanged; `alfalaq.profile` is still `reserved`.

- [ ] **Step 3: Update the API reference**

Add this row after the `CalculationParameters` row in the Prayer table (`docs/user/api-reference.md`):

```markdown
| `Prayer\ValueObjects\CalculationProfile` | `create(string $id, CalculationParameters $parameters, string $authority, string $source, string $version, ?string $country = null, ?LocaleId $language = null, ?CivilDate $effectiveDate = null): self` (id grammar `prayer.profile.<namespace>.<name>.v<int>`, `legacy` namespace reserved, non-blank authority/source/version, alpha-2 country); `legacyAlias(CalculationMethod): self` (18 frozen aliases byte-for-byte equal to enum defaults, throws for `NONE`); public readonly `id`, `parameters`, `?authority`, `?country`, `?language`, `?source`, `?version`, `?effectiveDate`, `?int $revision` (derived from the id) |
```

Add this row after the `NightResolver` row in the same table:

```markdown
| `Prayer\Services\ProfileRegistry` | `default(): self` (registers exactly the 18 legacy aliases); `with(CalculationProfile): self` (new registry; rejects a duplicate id); `get(string $id): CalculationProfile` (unknown id throws `ValidationException`); `keys(): list<string>` |
```

- [ ] **Step 4: Update the architecture and contributor map**

In `ARCHITECTURE.md`, extend the Services exception list (line 90) by replacing `` `Hijri\Services\CalendarRegistry`) `` with `` `Hijri\Services\CalendarRegistry`, `Prayer\Services\ProfileRegistry`) `` and nothing else on that row.

In `ARCHITECTURE.md`, append one sentence to the Prayer bullet (lines 128–137), after the `SunnahCalculator` sentence:

```markdown
  `ProfileRegistry` resolves the 18 legacy aliases plus caller-registered
  profiles; a profile names `CalculationParameters` and never duplicates
  its policy values.
```

In `docs/README.md` line 48, make one sentence-level edit and change nothing else in the row: after `P1.1 core contract (\`LocaleId\`, \`FormatsLabels\`) has also landed.` insert exactly `P1.4 profile registry (\`CalculationProfile\`, \`ProfileRegistry\`) has also landed.`

The implementation list already links this plan (`[P1.4 core plan](plans/2026-12-09-release-b-pr4-profile-registry.md)`) — do not add it again. Keep the scope description, the `§11` sentence, the implementation list, and all five Release B readiness links unchanged.

- [ ] **Step 5: Update the project-status sentences**

In `CONTEXT.md`, replace lines 61–66 with:

```markdown
versioned as `0.5.0`**. On the `0.6.0` line P1.2 civil-time types, the P1.3
calendar manifest, `MonthStartTable` port, `MonthStartTableCalendar` adapter,
`CalendarRegistry`, the P1.1 core contract (`LocaleId`, `FormatsLabels`), and
the P1.4 profile registry (`CalculationProfile`, `ProfileRegistry`) have
landed. Still deferred:
P1.1 edge formatter package, P1.6 JSON Schema, and
P2.x configurable models, observation reports, magnetic model and caches.
```

In `AGENTS.md`, replace the Release B sentence (lines 36–42) with:

```markdown
complete and versioned as `0.5.0`**. Release B is in progress: P1.2 added the
opt-in civil-time types (`LocalDateContext`, `LocalWallTime`, `DayRollover`,
`LocalTimeDisambiguation`), P1.3 added the calendar manifest, `MonthStartTable`
port, `MonthStartTableCalendar` adapter and `CalendarRegistry`, P1.1 added
`LocaleId` and `FormatsLabels`, and P1.4 added the profile registry
(`CalculationProfile`, `ProfileRegistry`) on the `0.6.0` line; the rest of P1
and the remaining P2 programme stay deferred. Canonical facts: `docs/applicability.md`; validation
contract: `docs/validation.md`.
```

In `AGENTS.md`, make two edits in the `Services/` bullet:

1. Change `Three documented exceptions:` to `Four documented exceptions:`.
2. Replace the wrapped clause at lines 136–138:

```markdown
`Hijri\Services\CalendarRegistry` is an immutable
  keyed registry whose `with()`/`get()`/`keys()` are queries over an injected
  map rather than a single command.
```

with:

```markdown
`Hijri\Services\CalendarRegistry` and `Prayer\Services\ProfileRegistry` are
  immutable keyed registries whose `with()`/`get()`/`keys()` are queries over
  an injected map rather than a single command.
```

- [ ] **Step 6: Commit the whole core slice, then check the gate at this commit**

```bash
git add src/Prayer/ValueObjects/CalculationProfile.php tests/Prayer/CalculationProfileTest.php src/Prayer/Services/ProfileRegistry.php tests/Prayer/ProfileRegistryTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md ARCHITECTURE.md docs/README.md CONTEXT.md AGENTS.md
git commit -m "feat(prayer): add calculation profile and registry"
composer arch
```

Expected: `composer arch` is green at this commit — both new classes are discovered, `shipped` in the inventory and documented in the API reference, and the 18 alias rows remain shipped. No earlier commit contains a discovered-but-reserved new class.

## Task 4: Published profiles page, provenance subsection, migration and errors

**Files:**
- Create: `docs/user/profiles.md`
- Modify: `docs_site/astro.config.mjs`, `docs/provenance.md`, `docs/user/migration.md`, `docs/user/errors.md`

- [ ] **Step 1: Add the published profiles page**

Create `docs/user/profiles.md` with exactly this content:

```markdown
---
title: Calculation Profiles
description: Named, immutable prayer-policy identities — the 18 legacy aliases and caller-defined profiles.
---

# Calculation Profiles

A calculation profile names one validated set of prayer parameters so a
caller can select a policy by identity instead of rebuilding it. The
profile holds identity and metadata only — every angle, rule and offset
lives in `CalculationParameters`, which continues to own validation. No
profile changes a calculation result, adds a warning, or enters the
calculation-metadata envelope.

## Legacy aliases

`ProfileRegistry::default()` registers exactly 18 profiles, one per
`CalculationMethod` preset with shipped defaults. Each alias id is
`prayer.profile.legacy.<enum value>` — for example
`prayer.profile.legacy.jakim` — and its parameters are byte-for-byte the
enum defaults. `NONE` has no defaults and therefore no alias; it stays an
explicit `CalculationParameters::create()` recipe, as before.

```php
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$profile = ProfileRegistry::default()->get('prayer.profile.legacy.jakim');
$coords = Coordinates::fromDegrees(3.1390, 101.6869); // Kuala Lumpur
$date = CivilDate::fromYmd(2025, 3, 1);
$schedule = PrayerTimesCalculator::defaultFor($profile->parameters)
    ->calculate($coords, $date, $profile->parameters);
```

An unknown id throws `ValidationException`. There is no silent fallback
to another authority's profile.

## Caller-defined profiles

Code-defined profiles use a versioned id,
`prayer.profile.<namespace>.<name>.v<int>`, and must carry non-blank
authority, source and version metadata:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;

$profile = CalculationProfile::create(
    id: 'prayer.profile.community.example.v1',
    parameters: CalculationMethod::QATAR->defaultParameters()->withFajrAngle(18.5),
    authority: 'Example Authority',
    source: 'Example guidance 2026',
    version: '1.0',
);
$registry = ProfileRegistry::default()->with($profile);
```

A changed rule is a new revision id, never an edit: registering the same
id twice is rejected. Profiles are code-defined only in this release —
there is no remote loading and no data-file profile format. A new
religious or regional core profile additionally needs primary evidence,
a dated interpretation and a maintainer ADR before it can ship; until
then it remains a documented extension recipe like the example above.

## Adjustments still layer

A profile supplies the method adjustment layer. Caller adjustments add
on top through `PrayerAdjustments::combinedWith()` — a +5 method offset
plus a +3 caller offset yields +8, bounded to ±60 minutes per prayer —
so registering a profile can never override a caller's jurisdiction.

## See also

- [Calculation Methods](calculation-methods/) — the 18 presets behind the aliases
- [Calculation Metadata](calculation-metadata/) — what the provenance envelope records
- [Errors](errors/) — profile validation failures
```

- [ ] **Step 2: Wire the docs site and cross-link the contributor provenance page**

In `docs_site/astro.config.mjs`, insert after the Calculation Methods sidebar entry:

```javascript
        {
          label: 'Calculation Profiles',
          link: '/profiles/',
        },
```

In `docs/provenance.md`, insert this subsection immediately before `## Qibla metadata` (after the Prayer metadata section):

```markdown
### Calculation profiles (P1.4)

A `CalculationProfile` is caller-side selection metadata, not a new
provenance source: registering or resolving a profile changes nothing in
the schema `1.1` envelope. Legacy aliases carry
`source = prayer.method.<enum value>` and `version = method-defaults-v2`
(`CalculationMethod::SOURCE_VERSION`) — the same identity
`PrayerTimesCalculator::sourcesFor()` already emits — with null
authority/country/language/effective-date facts, because no
enum→authority mapping is shipped policy. Caller-defined profiles carry
their own authority, source and version strings; those strings are
profile metadata for the caller and the future `alfalaq.profile` schema
(PR 5), never keys in `CalculationMetadata::toArray()`.
```

- [ ] **Step 3: Migration and errors notes**

In `docs/user/migration.md`, insert this section immediately before `## See also`:

```markdown
### Calculation profiles are additive (Release B)

`CalculationProfile` and `ProfileRegistry` are new opt-in types. Every
`CalculationMethod` case, serialized value and default parameter set is
unchanged, and existing `defaultParameters()` callers need no migration.
Callers who want named selection can resolve
`prayer.profile.legacy.<enum value>` from `ProfileRegistry::default()`
and pass `$profile->parameters` where they previously passed
`$method->defaultParameters()`.
```

In `docs/user/errors.md`, extend the `ValidationException` paragraph by appending after the locale-tag sentence:

```markdown
Profile failures are validation failures too: a malformed profile id, a blank authority/source/version on a caller-defined profile, a malformed country code, a duplicate profile id at registration, and an unknown profile id at lookup all throw `ValidationException` naming the id or field; see [Calculation Profiles](../profiles/).
```

and append to the `ConfigurationException` paragraph:

```markdown
`CalculationProfile::legacyAlias(CalculationMethod::NONE)` propagates the same `ConfigurationException`, because `NONE` has no defaults and therefore no alias.
```

- [ ] **Step 4: Commit the published slice**

```bash
git add docs/user/profiles.md docs_site/astro.config.mjs docs/provenance.md docs/user/migration.md docs/user/errors.md
git commit -m "docs(profiles): publish calculation profiles page"
```

## Task 5: Changelog and verification

**Files:**
- Modify: `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Add the changelog entry**

Append this bullet to the `### Added` list in `CHANGELOG.md`, after the P1.1 core formatter contract bullet:

```markdown
- P1.4 profile registry and legacy aliases (Release B, PR 4): immutable
  `CalculationProfile` and keyed `ProfileRegistry` in `Prayer`. The
  default registry resolves exactly 18 legacy aliases
  (`prayer.profile.legacy.<enum value>`) whose parameters are
  byte-for-byte the `CalculationMethod` defaults; `NONE` has no alias and
  stays an explicit `CalculationParameters::create()` recipe.
  Caller-defined profiles are code-defined only, with versioned ids and
  required authority/source/version metadata. No signature, enum value,
  golden row, warning code, status meaning, metadata schema, `toArray()`
  shape or runtime dependency changed.
```

- [ ] **Step 2: Regenerate the published changelog and run the narrow gate**

```bash
composer changelog
composer changelog:check
composer validate --strict
composer api-inventory:check
composer lint
composer cs
composer stan
composer arch
composer test-unit
```

Expected: every command green; `composer stan` reports no errors (in particular the `list<string>` return of `ProfileRegistry::keys()` and the `?int $revision` promotion); the coverage ratchet is untouched.

- [ ] **Step 3: Run the full gate and commit the changelog slice**

```bash
composer ci
git add CHANGELOG.md docs/user/changelog.md
git commit -m "docs(changelog): record P1.4 profile registry"
```

Expected: `composer ci` green with the 95% coverage floor intact (lint + cs + stan + changelog:check + api-inventory:check + test). If `composer ci` surfaces a coverage dip in the new files, add the missing branch tests from Tasks 1–2 (blank-field, country, overflow and duplicate-id paths are the likely candidates) rather than lowering any floor.

Note for the pull request: this PR touches `src/`, `tests/` and `tools/`, so it is a signal path — add the `release-readiness` label when opening it so the sharded mutation gate runs; do not force-run mutation locally (~20 min) unless the user asks.

## Exit checks (fresh-eyes self-review)

- [ ] Design §7 covered: `CalculationProfile` fields match the spec list (`id`, `parameters`, `authority`, `country`, `language`, `source`, `version`, `effectiveDate`) plus derived `revision`; `ProfileRegistry::default()` registers the 18 aliases only; `with()`/`get()` semantics and unknown-id behaviour tested; legacy alias `toArray()` equality asserted per alias against a literal id→method map (independent oracle, not `cases()`-derived).
- [ ] Readiness acceptance fixtures: 18 aliases byte-for-byte; `NONE` has no alias; unknown ids throw; method adjustments sum with caller adjustments (+5/+3 = +8) and are never overridden; non-legacy profile with missing authority metadata rejected at construction; registry `default()` contains only aliases before any `with()`.
- [ ] Frozen constraints: no new warning code, status meaning, enum case, metadata schema key, golden row, runtime dependency, clock read or I/O; `CalculationMethod` and `CalculationParameters` untouched; no `Astro/` import; Profile, registry and tests reference only `Prayer`/`SharedKernel` types (no `Astro/` import).
- [ ] Inventory discipline: exactly two class rows flip in the feat commit; alias rows untouched; `alfalaq.profile`, `profile_id.community`, `profile_id.authority` still `reserved`; `composer api-inventory:check` green.
- [ ] Docs discipline: API reference rows, `ARCHITECTURE.md` exceptions + Prayer bullet, `docs/README.md` row, `CONTEXT.md`, `AGENTS.md` (status + exception sentences), published profiles page + sidebar, provenance subsection, migration/errors notes, changelog + regenerated page — all in the commits named above.
- [ ] No placeholders: every code block is complete; the blank-field test uses closures so each attempt throws independently.
