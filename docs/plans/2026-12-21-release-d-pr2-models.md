# Release D PR 2 — Models Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Implement the frozen P2.1 seams — `ObservationConditions`, the `RefractionModel` driven port with internal Astro adapters, `Moon\Contracts\DeltaTProvider` and `DeltaTValue` — behind opt-in factories, leaving `default()` and every numeric output byte-identical and flipping the pre-reserved inventory rows at `v0.8.0`.

**Architecture:** `ObservationConditions` is a `final readonly` SharedKernel value object carrying validated scalar inputs and a model *id* (never an Astro type). `RefractionModel` is a short-named driven port returning a correction in degrees; adapters stay internal under `Astro\Strategies` and are not inventory rows. `DeltaTProvider` is a short-named Moon port returning `DeltaTValue` (seconds + source id + range + applicability); the existing `Astro\Services\DeltaTProvider` keeps its name and is aliased at the call site to avoid the two-short-name PHP fatal. All wiring is opt-in via `with*()` copy methods; no existing signature, golden, warning, status or schema-`1.1` key order changes.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 2 row; gate section; `1 → 2 → 3`, gated by PR 1).
- Governing design: `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md` §4, §10, §12–§13 (P2.1); freezing ADR `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md` (must be merged before this branch starts).
- **Repositories:** `al-falaq/al-falaq` only. Named by identity but not edited here: `al-falaq/magnetic-declination`, `al-falaq/laravel`, `al-falaq/locale`, `al-falaq/hijri-data-saudi`.
- **In scope:** 4 core types/ports, internal Astro refraction adapters, 2 opt-in factory seams, any P0.4 allow-list entry in the same commit as a public seam, tests (defaults unchanged, opt-in effect, validation, ΔT range/extrapolation), inventory flips, api-reference, ADR link, changelog.
- **Out of scope:** numeric/default changes, new warning codes or statuses, new `CalculationMethod` cases, schema `1.1` key order changes, rich Moon outputs (PR 3), Qibla (PR 4), external packages, version bump or tag.

**Branch:** `impl/release-d-pr2-models`.

## Decisions this plan locks

1. Exact FQCNs: `AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions`, `AlFalaq\AlFalaq\SharedKernel\Contracts\RefractionModel`, `AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider`, `AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue`. The two ports keep short names (no `Interface` suffix — they are driven ports).
2. `ObservationConditions::standard()` reproduces today's defaults exactly: `pressureHpa = 1010.0`, `temperatureC = 10.0`, `horizonDipDeg = 0.0`, `refractionModelId = 'solar.refraction.standard'`, `solarRadiusArcmin = 16.0`. Every field is validated finite and in the documented range; it carries ids, not engine objects.
3. `RefractionModel::correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float` returns a correction in degrees, never an instant. Adapters live in `Astro\Strategies`, are `@internal`, and are **not** inventory rows. If any adapter becomes a public seam, add its exact FQCN to `tests/ArchShapeTest.php::PLACEMENT_EXCEPTIONS` and/or `tests/ArchApiReferenceTest.php::ASTRO_PUBLIC` in the **same commit** with a reason; otherwise keep the seam private and no allow-list entry is needed.
4. `PrayerTimesCalculator::withObservationConditions(ObservationConditions $conditions): self` is opt-in; `default()` and `defaultFor()` and all `calculate()`/`calculateWithMetadata()` signatures and outputs are unchanged.
5. `Moon\Contracts\DeltaTProvider::forDecimalYear(float $decimalYear): DeltaTValue`. `DeltaTValue` carries only scalar seconds, source id, valid range and applicability facts and never imports `Astro`. The internal `Astro\Services\DeltaTProvider` keeps its short name and is imported as `use AlFalaq\AlFalaq\Astro\Services\DeltaTProvider as EspenakDeltaT;` at the call site — both short names must never share one import block (AGENTS.md PHP-fatal gotcha).
6. The ΔT revision id is exactly `moon.delta-t.espenak-2005-2050.v1` for source `moon.delta-t.espenak-2005-2050`, range `2005..2050`. A year outside the defined computational range throws a typed exception; extrapolation reuses `ModelApplicability::extrapolated`, never a new warning code. A new table/range gets a new revision id, never a silent substitution.
7. `CrescentCalculator::withDeltaTProvider(DeltaTProvider $provider): self` is opt-in. The direct `?float $deltaTOverride` on `atSunset()`, `evaluate()` and `evaluateWithMetadata()` is preserved and wins when supplied; `default()` numeric output is unchanged.
8. **Same-commit registration.** Every implementation commit that adds a public class or identity (Tasks 1–3) also flips that identity's inventory row, regenerates `docs/artifacts/public-api-inventory.json` and adds its `docs/user/api-reference.md` entry, using the exact edits listed in Task 4. Do not run `composer arch` until those registration edits are staged; Task 4 is the final cross-check plus changelog, not a second registration commit. The four pre-reserved class rows and `dataset_id.delta_t` flip to `shipped` with `shipped_in: "v0.8.0"`; the ADR-frozen concrete source ids and the ΔT revision id are added as shipped rows at `v0.8.0`; generic grammar rows stay reserved; `docs/artifacts/public-api-inventory.json` is regenerated and the api-reference updated.

---

## Task 1: Test-first `ObservationConditions`

**Files:** create `tests/SharedKernel/ObservationConditionsTest.php`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\TestCase;

final class ObservationConditionsTest extends TestCase
{
    public function testStandardReproducesTheDocumentedDefaults(): void
    {
        $c = ObservationConditions::standard();

        self::assertSame(1010.0, $c->pressureHpa);
        self::assertSame(10.0, $c->temperatureC);
        self::assertSame(0.0, $c->horizonDipDeg);
        self::assertSame('solar.refraction.standard', $c->refractionModelId);
        self::assertSame(16.0, $c->solarRadiusArcmin);
    }

    public function testRejectsNonFinitePressure(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);
        $this->expectExceptionMessageMatches('/finite/');

        ObservationConditions::standard()->withPressureHpa(NAN);
    }

    public function testRejectsOutOfRangeTemperature(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);

        ObservationConditions::standard()->withTemperatureC(-273.15);
    }

    public function testCopyMethodLeavesOriginalUnchanged(): void
    {
        $base = ObservationConditions::standard();
        $changed = $base->withRefractionModelId('solar.refraction.bennett');

        self::assertSame('solar.refraction.standard', $base->refractionModelId);
        self::assertSame('solar.refraction.bennett', $changed->refractionModelId);
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/SharedKernel/ObservationConditionsTest.php --no-coverage
```

Expected: FAIL — class not found.

- [ ] **Step 3: Implement the value object** at `src/SharedKernel/ValueObjects/ObservationConditions.php`: `final readonly`, validated constructor (private, reached through `standard()` and `with*()` copy methods that follow the existing `HasWithersGuard`/`ValidatesFinite` convention), a docblock summary on the class and every public method plus `@param`/`@return` for all typed values. Validate finite and within the ranges transcribed in the PR 1 ADR; do **not** add an `Astro` import.

- [ ] **Step 4: Green, commit**

```bash
vendor/bin/phpunit tests/SharedKernel/ObservationConditionsTest.php --no-coverage
composer arch
git add src/SharedKernel/ValueObjects/ObservationConditions.php tests/SharedKernel/ObservationConditionsTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(models): add validated ObservationConditions value object"
```

## Task 2: Test-first `RefractionModel` and opt-in prayer wiring

**Files:** create `tests/SharedKernel/RefractionModelTest.php`; modify `tests/Prayer/PrayerTimesCalculatorTest.php`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Contracts\RefractionModel;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\TestCase;

final class RefractionModelTest extends TestCase
{
    public function testCorrectionIsDegreesAndReceivesTheConditions(): void
    {
        $seen = null;
        $model = new class implements RefractionModel {
            public ?ObservationConditions $seen = null;

            public function correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float
            {
                $this->seen = $conditions;

                return 0.5;
            }
        };

        self::assertSame(0.5, $model->correctionDegrees(10.0, ObservationConditions::standard()));
        self::assertSame('solar.refraction.standard', $model->seen->refractionModelId);
    }

    public function testStandardConditionsProduceByteIdenticalPrayerOutput(): void
    {
        $c = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869);
        $d = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate::fromYmd(2026, 12, 14);
        $p = \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters();

        $default = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->calculate($c, $d, $p)->toArray();
        $optIn = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->withObservationConditions(ObservationConditions::standard())
            ->calculate($c, $d, $p)->toArray();

        self::assertSame($default, $optIn);
    }

    public function testNonStandardConditionsAreAnOptInDifference(): void
    {
        $c = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869);
        $d = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate::fromYmd(2026, 12, 14);
        $p = \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters();

        $base = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->calculate($c, $d, $p)->toArray();
        $changed = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()
            ->withObservationConditions(ObservationConditions::standard()->withPressureHpa(980.0))
            ->calculate($c, $d, $p)->toArray();

        self::assertNotSame($base, $changed);
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/SharedKernel/RefractionModelTest.php --no-coverage
```

Expected: FAIL — port and `withObservationConditions()` missing.

- [ ] **Step 3: Implement the port, the internal adapters and the opt-in wiring** — `src/SharedKernel/Contracts/RefractionModel.php` (interface only, short name, docblocked), internal adapters under `src/Astro/Strategies/` (not inventory rows), and `withObservationConditions()` on `PrayerTimesCalculator` as a copy method that selects the adapter by `refractionModelId`. If an adapter has to be a public seam, add its exact FQCN to the P0.4 allow-list arrays in `tests/ArchShapeTest.php` and `tests/ArchApiReferenceTest.php` in this same commit, each with a one-line reason; otherwise keep it internal and add no entry.
- [ ] **Step 4: Green and commit**

```bash
vendor/bin/phpunit tests/SharedKernel/RefractionModelTest.php --no-coverage
vendor/bin/phpunit tests/Prayer/PrayerTimesCalculatorTest.php --no-coverage
composer arch
git add src/SharedKernel/Contracts/RefractionModel.php src/Astro/Strategies src/Prayer/Services/PrayerTimesCalculator.php tests/SharedKernel/RefractionModelTest.php tests/ArchShapeTest.php tests/ArchApiReferenceTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(models): add RefractionModel port and opt-in prayer observation conditions"
```

Only include the two arch test files in `git add` if an allow-list entry was actually required.

## Task 3: Test-first `DeltaTProvider` and `DeltaTValue`

**Files:** create `tests/Moon/DeltaTProviderTest.php`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Moon;

use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;

final class DeltaTProviderTest extends TestCase
{
    public function testEspenakRevisionIdentityAndRange(): void
    {
        $value = CrescentCalculator::default()->deltaTProviderForTest()->forDecimalYear(2026.5);

        self::assertInstanceOf(DeltaTValue::class, $value);
        self::assertSame('moon.delta-t.espenak-2005-2050.v1', $value->sourceId);
        self::assertSame(2005, $value->validFrom);
        self::assertSame(2050, $value->validThrough);
        self::assertTrue(is_finite($value->seconds));
    }

    public function testYearOutsideComputationalRangeThrowsTypedException(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException::class);
        $this->expectExceptionMessageMatches('/2005.*2050/');

        CrescentCalculator::default()->deltaTProviderForTest()->forDecimalYear(1960.0);
    }

    public function testExtrapolationReusesExistingStateAndAddsNoWarningCode(): void
    {
        $provider = new class implements DeltaTProvider {
            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                return DeltaTValue::extrapolated(69.0, 'moon.delta-t.espenak-2005-2050.v1', 2005, 2050);
            }
        };

        $value = $provider->forDecimalYear(2051.0);

        self::assertSame('extrapolated', $value->applicability->value);
        self::assertCount(8, \AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode::cases());
        self::assertCount(5, \AlFalaq\AlFalaq\SharedKernel\Enums\CalculationStatus::cases());
    }

    public function testDirectOverrideStillWinsOverAnInjectedProvider(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);
        $provider = new class implements DeltaTProvider {
            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                return DeltaTValue::exact(0.0, 'moon.delta-t.custom.v1', 2005, 2050);
            }
        };

        $base = CrescentCalculator::default()->atSunset($c, $d, 69.0)->toArray();
        $injected = CrescentCalculator::default()->withDeltaTProvider($provider)->atSunset($c, $d, 69.0)->toArray();

        self::assertSame($base, $injected);
    }

    public function testDefaultMoonOutputIsUnchanged(): void
    {
        $c = Coordinates::fromDegrees(3.1390, 101.6869);
        $d = CivilDate::fromYmd(2026, 12, 14);

        self::assertSame(
            CrescentCalculator::default()->atSunset($c, $d)->toArray(),
            CrescentCalculator::default()->withDeltaTProvider(
                CrescentCalculator::default()->deltaTProviderForTest()
            )->atSunset($c, $d)->toArray(),
        );
    }
}
```

Replace `deltaTProviderForTest()` with the actual public seam chosen during implementation; it must expose only the `DeltaTProvider` port type, never the internal `Astro` class. Keep the assertions identical.

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Moon/DeltaTProviderTest.php --no-coverage
```

Expected: FAIL — port/value/factory missing.

- [ ] **Step 3: Implement the port, value object and opt-in wiring** — `src/Moon/Contracts/DeltaTProvider.php`, `src/Moon/ValueObjects/DeltaTValue.php` (never imports `Astro`), an internal Espenak adapter that implements both the existing `Astro\Contracts` source interface and the new Moon port, and `CrescentCalculator::withDeltaTProvider()`. At the call site use `use AlFalaq\AlFalaq\Astro\Services\DeltaTProvider as EspenakDeltaT;` so the two short names never collide. Preserve every `?float $deltaTOverride` parameter and its finite validation.
- [ ] **Step 4: Green and commit**

```bash
vendor/bin/phpunit tests/Moon/DeltaTProviderTest.php --no-coverage
vendor/bin/phpunit tests/Goldens/MoonGoldensTest.php --no-coverage
composer arch
git add src/Moon/Contracts/DeltaTProvider.php src/Moon/ValueObjects/DeltaTValue.php src/Moon/Services/CrescentCalculator.php src/Astro tests/Moon/DeltaTProviderTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(moon): add DeltaTProvider port, DeltaTValue and opt-in CrescentCalculator seam"
```

## Task 4: Flip inventory rows, document, and gate

**Files:** `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated), `docs/user/api-reference.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated).

- [ ] **Step 1: Cross-check the flips already staged in Tasks 1–3 and add the remaining notes**

The exact edits below belong in the implementation commits (decision 8), not in a separate registration commit. Verify they are present in the staged generator/artifact/api-reference; if a slice is missing, amend that implementation commit. In `tools/generate_api_inventory.php`, add to `$shippedClasses` (around lines 443–465):

```php
            'ObservationConditions' => 'v0.8.0',
            'RefractionModel' => 'v0.8.0',
            'DeltaTProvider' => 'v0.8.0',
            'DeltaTValue' => 'v0.8.0',
```

and matching entries to `$shippedNotes` (the generator throws `LogicException('Missing shipped note for …')` without them):

```php
            'ObservationConditions' => 'Shipped by P2.1 (PR 2); validated scalar atmosphere/horizon inputs, default reproduces current behavior.',
            'RefractionModel' => 'Shipped by P2.1 (PR 2); driven port returning a correction in degrees; adapters internal.',
            'DeltaTProvider' => 'Shipped by P2.1 (PR 2); Moon driven port; direct ?float override preserved.',
            'DeltaTValue' => 'Shipped by P2.1 (PR 2); scalar seconds, source id, range and applicability; no Astro import.',
```

- [ ] **Step 2: Flip the source-id and dataset rows** in the same file:

Replace the generic source-id block (around lines 586–589) with grammar rows kept reserved plus ADR-frozen concrete ids shipped:

```php
        foreach (['solar.refraction.<model>', 'solar.radius.<convention>', 'moon.delta-t.<model>.v<int>'] as $id) {
            $add($id, 'source_id', 'reserved', 'core', 'P2 §4 / P2 §10', 'v1', 'Immutable id grammar; concrete ids ship with the PR 1 ADR.');
        }
        $add('solar.horizon-dip', 'source_id', 'shipped', 'core', 'P2 §4 / PR 1 ADR', 'v1', 'Horizon-dip id frozen by the PR 1 ADR.', false, false, 'v0.8.0');
        foreach (['solar.refraction.standard', 'solar.radius.standard', 'moon.delta-t.espenak-2005-2050.v1'] as $id) {
            $add($id, 'source_id', 'shipped', 'core', 'P2 §4 / PR 1 ADR', 'v1', 'Concrete model/revision id frozen by the PR 1 ADR.', false, false, 'v0.8.0');
        }
```

Remove `dataset_id.delta_t` from the reserved loop at line 524 and add a dedicated shipped row:

```php
        $add('dataset_id.delta_t', 'dataset_id', 'shipped', 'core', 'P1 §6 / P2 §4', 'v1', 'ΔT dataset identity; revision moon.delta-t.espenak-2005-2050.v1.', false, false, 'v0.8.0');
```

- [ ] **Step 3: Regenerate and check**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: the four classes, the three concrete ids, `solar.horizon-dip`, `dataset_id.delta_t` and the ΔT revision are `shipped` at `v0.8.0`; Moon-payload, Qibla and profile rows stay reserved.

- [ ] **Step 4: Document** — add `docs/user/api-reference.md` entries for the four types and the new source-id rows, link the PR 1 ADR from each entry, and add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md` stating that the P2.1 seams are additive and contain the explicit sentence: "no new warning code, status meaning, golden row, `toArray()` key order, enum case or metadata schema `1.1` change; `default()` and all numeric outputs are byte-identical." Then `composer changelog`.
- [ ] **Step 5: Commit doc/inventory changes together**

```bash
git add CHANGELOG.md docs/user/changelog.md
git commit -m "docs(models): add P2.1 changelog entry and ADR link"
```

## Verification (final)

Narrow first, then the full gate (95% coverage ratchet intact):

```bash
vendor/bin/phpunit --filter 'ObservationConditions|RefractionModel|DeltaTProvider' --no-coverage
vendor/bin/phpunit tests/Goldens/MoonGoldensTest.php --no-coverage
composer api-inventory:check
composer arch
composer changelog:check
composer validate --strict
composer lint && composer cs && composer stan && composer test-unit
composer ci
```

Expected: green; generated inventory matches the committed artifact; no golden row changed; `warning_codes.frozen` and `calculation_status.frozen` still report eight codes and five meanings.

## Commit messages

- `feat(models): add validated ObservationConditions value object`
- `feat(models): add RefractionModel port and opt-in prayer observation conditions`
- `feat(moon): add DeltaTProvider port, DeltaTValue and opt-in CrescentCalculator seam`
- `docs(models): add P2.1 changelog entry and ADR link`

## Reviewer pass

Run the read-only `al-falaq-reviewer` over `origin/main...HEAD` and fix actionable findings before merge. This PR touches `src/`, `tests/` and `tools/`, so open it with the `release-readiness` label; **do not force-run** `composer mutation` — the label triggers `.github/workflows/mutation.yml`, which shards per context. Confirm the diff contains no changed golden, warning code, status meaning, `toArray()` key order, enum case, schema `1.1` key or runtime dependency.

## Exit checks (fresh-eyes self-review)

- [ ] `standard()` reproduces the documented defaults exactly and a non-standard setting is the only way to change output.
- [ ] `RefractionModel` returns degrees, never an instant; adapters are internal and no Astro type leaks into a public signature.
- [ ] Any new public Astro seam has a P0.4 allow-list entry in the same commit with a reason; otherwise no entry was added.
- [ ] `Moon\Contracts\DeltaTProvider` and `Astro\Services\DeltaTProvider` never share one import block; the alias is present at the call site.
- [ ] `moon.delta-t.espenak-2005-2050.v1`, range `2005..2050`, out-of-range typed exception and `extrapolated` state are all tested; eight warning codes and five statuses unchanged.
- [ ] The direct `?float $deltaTOverride` path is preserved and wins over an injected provider; `default()` output is byte-identical to `main`.
- [ ] Inventory rows flipped in the same commit as code, with `shipped_in: "v0.8.0"`; api-reference, changelog and generated page agree.
- [ ] `composer api-inventory:check`, `composer arch` and `composer ci` are green with the 95% ratchet.
