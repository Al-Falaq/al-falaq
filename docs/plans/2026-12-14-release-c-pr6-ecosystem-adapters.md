# Release C PR 6 — Ecosystem Adapters Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let the existing first-party Laravel bridge opt into the core facade and cache port additively, and publish named-owner recipes for the other ecosystems — without changing any bridge signature or putting a framework type in core.

**Architecture:** The bridge remains a configuration/clock/container layer. It adds a facade-delegating path behind its existing `AlFalaqService` contract and an optional `CalculationCache` adapter around Laravel's cache store; all 16 frozen bridge signatures, its clock seam and its version-keyed cache contract stay intact. Other ecosystems stay prose recipes until an owner is named.

**Tech Stack:** PHP 8.2, Laravel 12/13, Testbench 10/11, PHPUnit, Larastan/Pint, PHPStan max, zero framework types in core.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 6 row; existing first-party repositories table).
- Governing design: P3 spec §3, §5, §7; P1 §8; P2 §8.
- **Repository (primary spill):** `al-falaq/laravel` — existing first-party bridge at `main`, namespace `AlFalaq\Laravel\*`, v0.1.0, owner **al-falaq core team**, DESIGN.md §11.1 freezes 16 `AlFalaqService` methods and §15 freezes the version-keyed monthly cache.
- **Repositories named in docs only:** `al-falaq/locale` (label source for bridge examples), `al-falaq/hijri-data-saudi` (explicit dataset key example), and future `al-falaq/symfony` / `al-falaq/wordpress` / `al-falaq/psr15` recipes.
- **Core repository edits:** contributor/published integration docs and a docs-map row only — no `src/` change.
- **In scope:** bridge additive minor `0.2.0`, parity tests, core docs recipes, CI matrix evidence.
- **Out of scope:** new bridge signatures, changed core facade signatures, new warning/status codes, cache of provenance outcomes, Symfony/WordPress/PSR-15 packages (no owner yet).

**Branches:** `impl/release-c-pr6-laravel-adoption` in `al-falaq/laravel`; `impl/release-c-pr6-adapter-docs` in `al-falaq/al-falaq`.

## Decisions this plan locks

1. Every one of the 16 `AlFalaqService` signatures in `al-falaq/laravel` DESIGN §11.1 stays source-compatible; the core facade is adopted *behind* them, not exposed as a replacement.
2. The bridge's clock is still the only clock read; the core facade is called only with explicit date/instant inputs.
3. The optional core `CalculationCache` adapter wraps Laravel's cache store but keeps the existing key record (coordinates, year/month, complete `CalculationParameters::toArray()`, `LibraryVersion::CURRENT`, `CalculationMethod::SOURCE_VERSION`, package version, discriminator).
4. Custom calculators without a discriminator still bypass the cache (DESIGN §15.4); this is never weakened by the adapter.
5. Recipes state supported versions and a maintenance owner or remain explicitly "recipe only".

---

## Task 1 (Repository: `al-falaq/laravel`): Opt into the core facade additively

**Files:** `src/Services/AlFalaqManager.php`, `src/Contracts/AlFalaqService.php` (read-only check), `tests/ParityTest.php`

- [ ] **Step 1: Add a failing parity test for the adopted path**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use AlFalaq\AlFalaq\AlFalaq as CoreFacade;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Facades\AlFalaq;
use Orchestra\Testbench\TestCase;

final class FacadeAdoptionParityTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [\AlFalaq\Laravel\AlFalaqServiceProvider::class];
    }

    public function testBridgeFacadeMatchesDirectCoreFacade(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $parameters = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(
            CoreFacade::default()->prayerTimes($coordinates, $date, $parameters)->toArray(),
            AlFalaq::prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
    }
}
```

- [ ] **Step 2: Run to verify the bridge still returns the same shape**

```bash
vendor/bin/phpunit tests/FacadeAdoptionParityTest.php --no-coverage
```

Expected: PASS with the current manager; if a difference appears, the bridge is wrong, not the core.

- [ ] **Step 3: Refactor the manager to delegate to the core facade**

In `src/Services/AlFalaqManager.php`, add three explicit collaborators to the constructor — `CoreFacade $core`, `CoordinatesFactory $coordinatesFactory` and `CivilDateResolver $dates` — and update the provider binding accordingly. These collaborators actually exist (`CoordinatesFactory::requireCoordinates()`, `CivilDateResolver::resolve()`); the manager previously had no `$dates` property or `resolveCoordinates()` helper. Make `prayerTimes()` delegate:

```php
public function prayerTimes(
    Coordinates|array|null $coordinates = null,
    \DateTimeInterface|string|CivilDate|null $date = null,
    CalculationParameters|array|null $parameters = null,
    ?\DateTimeZone $zone = null,
): \AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule {
    $params = $parameters instanceof CalculationParameters
        ? $parameters
        : $this->parameters->from($parameters ?? []);

    return $this->core->prayerTimes(
        $this->coordinatesFactory->requireCoordinates($coordinates),
        $this->dates->resolve($date, $zone),
        $params,
    );
}
```

`CalculationParametersFactory::from()` requires an `array`, so a passed
`CalculationParameters` object is used verbatim and only arrays/null go through
the factory. Keep the existing signature verbatim; do not add a `prayers()`
alias (DESIGN D17). Re-run the whole parity suite:

```bash
vendor/bin/phpunit --group parity --no-coverage
```

- [ ] **Step 4: Widen the bridge's supported core range** — the facade and
  `CalculationCache` port ship in core 0.7.0, so change `composer.json`'s
  `require.al-falaq/al-falaq` from `^0.5.0 || ^0.6.0` to
  `^0.5.0 || ^0.6.0 || ^0.7.0` (never narrow it), then run
  `composer validate --strict` and re-run the bridge CI matrix.

- [ ] **Step 5: Commit in the Laravel repository**

```bash
git add src/Services/AlFalaqManager.php tests/FacadeAdoptionParityTest.php composer.json
git commit -m "feat(bridge): opt into core facade behind existing signatures"
```

## Task 2 (Repository: `al-falaq/laravel`): Optional core cache adapter

**Files:** `src/Caching/CoreCacheAdapter.php`, `tests/CacheTest.php`, `config/alfalaq.php`

- [ ] **Step 1: Write the failing cache test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Tests;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;
use AlFalaq\Laravel\Caching\CoreCacheAdapter;
use Orchestra\Testbench\TestCase;

final class CoreCacheAdapterTest extends TestCase
{
    public function testKeyIncludesLibraryVersionAndParameters(): void
    {
        $a = CoreCacheAdapter::keyFor(['coordinates' => [3.139, 101.6869], 'parameters' => ['method' => 'jakim'], 'version' => '0.6.0']);
        $b = CoreCacheAdapter::keyFor(['coordinates' => [3.139, 101.6869], 'parameters' => ['method' => 'jakim'], 'version' => '0.7.0']);

        self::assertNotSame($a->hash(), $b->hash());
        self::assertInstanceOf(CacheKey::class, $a);
    }
}
```

- [ ] **Step 2: Implement the adapter**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Laravel\Caching;

use AlFalaq\AlFalaq\SharedKernel\Contracts\CalculationCache;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;
use Illuminate\Contracts\Cache\Repository;

/** Optional adapter from the core cache port to Laravel's cache store. */
final class CoreCacheAdapter implements CalculationCache
{
    public function __construct(private readonly Repository $store, private readonly string $prefix = 'alfalaq:') {}

    /** Derive a core key from the complete canonical record. */
    public static function keyFor(array $record): CacheKey
    {
        return CacheKey::fromRecord($record);
    }

    /** Read a cached value; a miss returns null. */
    public function get(CacheKey $key): mixed
    {
        return $this->store->get($this->prefix . $key->hash());
    }

    /** Store a value under the deterministic key. */
    public function put(CacheKey $key, mixed $value): void
    {
        $this->store->forever($this->prefix . $key->hash(), $value);
    }
}
```

- [ ] **Step 3: Verify and commit**

```bash
vendor/bin/phpunit --no-coverage && vendor/bin/pint --test && vendor/bin/phpstan analyse --no-progress
git add src/Caching/CoreCacheAdapter.php tests/CacheTest.php config/alfalaq.php
git commit -m "feat(bridge): add opt-in core cache adapter"
```

Expected: all four matrix legs green (Laravel 12/PHP 8.2, 13/8.3, 13/8.4, static).

## Task 3 (Repository: `al-falaq/al-falaq`): Publish recipes and sync docs

**Files:** `docs/integrations.md`, `docs/user/integration.md`, `docs/README.md`

- [ ] **Step 1: Add a framework-neutral adapters section**

Document: `al-falaq/laravel` (existing, 0.2.0, core range, owner al-falaq core team, facade adoption and optional `CalculationCache` adapter), with plain-`new`/container snippets that use explicit clocks and zones. Add **recipe-only** rows for Symfony, WordPress and PSR-15 stating that no package or owner exists yet. Name `al-falaq/locale` and `al-falaq/hijri-data-saudi` as the label/dataset sources used in the examples; do not execute external-package snippets inside `docs/integrations.md` (core dev deps do not include them) — publish those in `docs/user/` prose and links.

- [ ] **Step 2: Verify and commit**

```bash
(cd docs_site && npm run build)
composer arch
git add docs/integrations.md docs/user/integration.md docs/README.md
git commit -m "docs(adapters): publish bridge adoption and recipe status"
```

## Task 4: Gates and reviewer pass

- [ ] **Step 1: Run both repositories' gates** — `composer ci` in `al-falaq/laravel` (including static boundary check for `Astro\` imports and no core class declarations) and `composer ci` in core.
- [ ] **Step 2: Reviewer pass** — run `al-falaq-reviewer` over each repo's `origin/main...HEAD`; fix actionable findings. Core PR 10 records the bridge identity in the API reference without flipping its external inventory row.

## Exit checks

- [ ] `al-falaq/laravel` named by repository; its 16 signatures, clock seam and discriminator contract unchanged; its core constraint includes `^0.7.0`.
- [ ] No framework type, facade or container appears in core `src/`; no `Astro\` import in the bridge.
- [ ] The optional `CalculationCache` adapter preserves the full P2 §8 key record.
- [ ] Symfony/WordPress/PSR-15 are recipe-only, with owner status stated honestly.
- [ ] `al-falaq/locale` and `al-falaq/hijri-data-saudi` named where their identities appear.
