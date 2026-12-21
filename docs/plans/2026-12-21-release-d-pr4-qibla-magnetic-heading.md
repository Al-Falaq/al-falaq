# Release D PR 4 — Qibla Magnetic Heading Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add Qibla uncertainty diagnostics as an additive payload key and a fully identified magnetic heading as an opt-in sibling — without touching the true-north answer, the legacy `magneticHeading()` signature, any warning code, or any status meaning.

**Architecture:** All new public types live in `Qibla\ValueObjects` and one short-named driven port in `Qibla\Contracts`. Diagnostics are built from the same private geodetic `solve()` seam that produces the result (never by recomputing astronomy or reading a clock) and surface as a top-level additive `diagnostics` key of `alfalaq.qibla.outcome`, bumping that payload `1.0 → 1.1`. `QiblaResult::direction` stays the immutable true-north geodetic answer; `magneticHeading(mixed $declinationEast): float` keeps its exact signature and numeric behavior; `magneticHeadingWith(MagneticDeclination): MagneticHeading` is a new opt-in sibling that records model id, epoch, validity range and uncertainty and is always labeled magnetic, never "the Qibla bearing". The concrete declination adapter is an external package (`AlFalaq\Magnetic\<Model>`, PR 5); this PR ships only the port and value types and leaves that namespace `reserved`/`external` in the core inventory.

**Tech Stack:** PHP 8.2+, PER/PSR-12 via php-cs-fixer (`@PER`), PHPStan max + strict-rules, PHPUnit 11, checked-in JSON Schemas, namespace-driven API inventory generator, `declare(strict_types=1)` everywhere.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 4 row; dependency order `4 → 5`).
- Governing design: P2 spec §6 (P2.3 frozen design), §10 (reserved register), §2 (frozen constraints), §12 verification, §13 acceptance; Release D design spec (`docs/design/2026-12-21-release-d-advanced-astronomy.md`, §7, §10). These in-repo documents are the frozen contract.
- **Repository:** `al-falaq/al-falaq` only. No external repository is edited; `al-falaq/magnetic-declination` is named in docs as the future adapter owner but is not implemented here.
- **Branch:** `impl/release-d-pr4-qibla-magnetic-heading`.
- **In scope:** `src/Qibla/ValueObjects/QiblaDiagnostics.php`, `src/Qibla/ValueObjects/MagneticDeclination.php`, `src/Qibla/ValueObjects/MagneticHeading.php`, `src/Qibla/Contracts/ProvidesMagneticDeclination.php`, additive `diagnostics` key in `QiblaCalculationOutcome::toArray()`, new `magneticHeadingWith()` on `QiblaResult`, diagnostics derivation in `QiblaCalculator`, reserved-register flips and schema-version edits in `tools/generate_api_inventory.php`, regenerated `docs/artifacts/public-api-inventory.json`, schema version `1.1` for `alfalaq.qibla.outcome` plus new `alfalaq.magnetic_heading` schema/fixtures, `tests/Qibla/*`, `docs/user/qibla.md`, `docs/user/api-reference.md`, `docs/qibla.md`, `CHANGELOG.md` + generated `docs/user/changelog.md`.
- **Out of scope:** any change to `direction_degrees` / `distance_km` or their key order; any change to `magneticHeading(mixed $declinationEast): float`; new warning codes or `CalculationStatus` meanings; `unavailable` as a successful outcome; a built-in magnetic model or WMM/IGRF coefficients; a change to `AlFalaq\Magnetic\*` (stays `reserved`/`external` forever); a core runtime dependency, clock read or I/O; a version bump or tag.

## Decisions this plan locks

1. `Qibla\ValueObjects\QiblaDiagnostics` is exposed as a top-level additive `diagnostics` key in the `alfalaq.qibla.outcome` payload. The `result` block (`direction_degrees`, `distance_km`) and the common provenance envelope `alfalaq.metadata` at `1.1` are unchanged. `alfalaq.qibla.outcome` moves `1.0 → 1.1` (minor; consumers ignore unknown keys).
2. `schema_key.qibla.diagnostics` flips `reserved → shipped` in `v0.8.0` with `minor = true` and `unknown_key_tolerance = true`; `alfalaq.qibla.outcome` gets `'alfalaq.qibla.outcome' => 'v0.8.0'` in `SHIPPED_SCHEMA_VERSIONS` so its `shipped_in` records the release, not the string `1.1`.
3. `Qibla\ValueObjects\MagneticDeclination` is `final readonly`, east-positive degrees, with model id, epoch, validity range, uncertainty and a documented source identity. All fields are validated finite/in-range; a missing or out-of-range value, an invalid epoch or an empty model id throws the existing typed `ValidationException`. No new exception hierarchy and no new warning code.
4. `Qibla\Contracts\ProvidesMagneticDeclination` is a short-named driven port (no `Interface` suffix) with the single method `at(Coordinates $coordinates, float $decimalYear): MagneticDeclination`. The core declares the port but never implements it; PR 5's external package implements it.
5. `Qibla\ValueObjects\MagneticHeading` is a distinct result object with schema id `alfalaq.magnetic_heading` at `1.0`. Its wire shape identifies `heading_reference: 'magnetic'` and `derived_from: 'qibla_true_north'`, plus `heading_degrees` in `[0, 360)`, `model_id`, `epoch`, `valid_range` and `uncertainty_degrees`. It never claims to be "the Qibla bearing".
6. Sign convention stays east-positive subtraction: heading = normalize(true-north direction − declination), reusing `Angle::normalized()` as the single unwind owner. `magneticHeading(mixed $declinationEast): float` is byte-identical; `magneticHeadingWith(MagneticDeclination $declination): MagneticHeading` is additive.
7. Diagnostics and heading facts come from the existing private `solve()` trace and the caller-supplied declination — never from a second astronomy computation and never from a clock read. Pole/near-antipodal and Makkah-self are diagnostic facts with the existing bearing clamp, not failures; `unavailable` is never in a successful outcome.
8. All four new class identities (`QiblaDiagnostics`, `MagneticDeclination`, `MagneticHeading`, `ProvidesMagneticDeclination`) flip to `shipped` with `shipped_in = v0.8.0` in the same commit that adds their source files. `AlFalaq\Magnetic\*` stays `reserved`/`external` and its absence never fails the core gate.
9. No public signature exposes an `Astro/` type. If `composer arch` (P0.4 gates) flags one anyway, add an allow-list entry with a reason in the same commit; do not change `Astro/` visibility.

---

## Task 1: Diagnostics value object and additive payload key (TDD)

**Files:** `tests/Qibla/QiblaDiagnosticsTest.php` (new), `tests/Qibla/QiblaMetadataTest.php` (extend), `src/Qibla/ValueObjects/QiblaDiagnostics.php` (new), `src/Qibla/ValueObjects/QiblaCalculationOutcome.php`, `src/Qibla/Services/QiblaCalculator.php`, `docs/schemas/alfalaq.qibla.outcome.schema.json`, `docs/schemas/alfalaq.qibla.outcome.valid.json`

- [ ] **Step 1: Write the failing tests** — assert (a) `QiblaDiagnostics` validates finite convergence/precision values and exposes a documented `nearAntipodal` fact, (b) `QiblaCalculationOutcome::toArray()` contains `result`, `metadata` and an additive `diagnostics` key, (c) the `result` block is exactly `['direction_degrees' => ..., 'distance_km' => ...]` with unchanged order, and (d) the metadata block still has its seven common keys at `schema_version`/envelope `1.1` with `heading_reference === 'true_north'` and `magnetic_declination_degrees === null`:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationOutcome;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaDiagnostics;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\TestCase;

final class QiblaDiagnosticsTest extends TestCase
{
    public function testToArrayKeepsResultBlockAndAddsDiagnostics(): void
    {
        $outcome = self::outcome();

        self::assertSame(
            ['direction_degrees', 'distance_km'],
            array_keys($outcome->toArray()['result']),
        );
        self::assertSame('true_north', $outcome->toArray()['metadata']['heading_reference']);
        self::assertNull($outcome->toArray()['metadata']['magnetic_declination_degrees']);
        self::assertArrayHasKey('diagnostics', $outcome->toArray());
    }

    public function testDiagnosticsRejectsNonFinitePrecision(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);

        new QiblaDiagnostics(NAN, false);
    }

    private static function outcome(): QiblaCalculationOutcome
    {
        // Self-contained fixture: explicit coordinates, no clock read. Do not
        // call QiblaMetadataTest helpers — they are private to that class.
        return QiblaCalculator::default()->calculateWithMetadata(
            Coordinates::fromDegrees(3.1390, 101.6869),
        );
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Qibla/QiblaDiagnosticsTest.php --no-coverage
```

Expected: FAIL — class/key absent.

- [ ] **Step 3: Implement the value object** — `final readonly`, validated ctor, docblock summary on the class and every public method, `@param` for each parameter and `@return` for each non-void return (hard gate `ArchDocsTest`). Derive the instance in `QiblaCalculator` from the same private `solve()` facts already used for the result and metadata; do not re-run the solver, do not read `\DateTimeImmutable::now()`. Wire the additive key on `QiblaCalculationOutcome::toArray()` by appending `diagnostics` **last**, so `result`/`metadata` order and every golden row stay byte-identical:

```php
public function toArray(): array
{
    return [
        'result' => $this->result->toArray(),
        'metadata' => $this->metadata->toArray(),
        'diagnostics' => $this->diagnostics?->toArray(),
    ];
}
```

Add one trailing `?QiblaDiagnostics $diagnostics = null` to the `final readonly` constructor so existing two-argument call sites keep working unchanged (source-compatible additive param; do not reorder or rename the first two). The legacy `calculate()` path never populates it; only the metadata path does. This is the one additive constructor extension in Release D — record it in the changelog and verify with a reflection test that the first two positional parameters are still `QiblaResult` then `QiblaCalculationMetadata`.

- [ ] **Step 4: Update the schema** — in `docs/schemas/alfalaq.qibla.outcome.schema.json` set `"x-schema-version": "1.1"`, add a `diagnostics` property to the top-level `properties` (`type: object`, `nullable: true` semantics via `["object", "null"]`), keep `required: ["result", "metadata"]` so old consumers still validate, and add a valid fixture row carrying `diagnostics`. Confirm the golden files and `tests/Goldens/` are untouched.

- [ ] **Step 5: Run narrow checks**

```bash
vendor/bin/phpunit tests/Qibla --no-coverage
composer arch
```

## Task 2: MagneticDeclination value object and driven port (TDD)

**Files:** `tests/Qibla/MagneticDeclinationTest.php` (new), `src/Qibla/ValueObjects/MagneticDeclination.php` (new), `src/Qibla/Contracts/ProvidesMagneticDeclination.php` (new)

- [ ] **Step 1: Write the failing tests** — cover east-positive degrees in `[-180, 180]`, non-finite value, empty model id, epoch outside the declared `valid_from`/`valid_to`, reversed range, negative uncertainty, and that the port is an interface with the frozen signature `at(Coordinates, float): MagneticDeclination`:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

final class MagneticDeclinationTest extends TestCase
{
    public function testEastPositiveValueWithAllProvenanceFields(): void
    {
        $declination = new MagneticDeclination(10.5, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25);

        self::assertSame(10.5, $declination->degreesEast);
        self::assertSame('custom.authoritative.v1', $declination->modelId);
        self::assertSame(2026.5, $declination->epoch);
        self::assertSame(0.25, $declination->uncertaintyDegrees);
    }

    public function testEpochOutsideDeclaredRangeIsRejected(): void
    {
        $this->expectException(ValidationException::class);

        new MagneticDeclination(10.5, 'custom.authoritative.v1', 2019.0, 2020.0, 2030.0, 0.25);
    }

    public function testPortSignatureIsFrozen(): void
    {
        $method = new \ReflectionMethod(ProvidesMagneticDeclination::class, 'at');

        self::assertSame('at', $method->getName());
        self::assertSame('AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination', (string) $method->getReturnType());
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Qibla/MagneticDeclinationTest.php --no-coverage
```

- [ ] **Step 3: Implement** — `final readonly` VO with full docblocks, validated ctor using the existing `ValidationException`; interface-only port in `Contracts/` with one documented method. Do **not** add an `Interface` suffix, do **not** import `Astro/`, and do **not** give the core an implementation (PR 5 owns that).

- [ ] **Step 4: Run narrow checks**

```bash
vendor/bin/phpunit tests/Qibla/MagneticDeclinationTest.php --no-coverage
composer stan
```

## Task 3: MagneticHeading and `magneticHeadingWith()` (TDD)

**Files:** `tests/Qibla/MagneticHeadingTest.php` (new), `tests/Qibla/QiblaResultTest.php` (extend), `src/Qibla/ValueObjects/MagneticHeading.php` (new), `src/Qibla/ValueObjects/QiblaResult.php`, `docs/schemas/alfalaq.magnetic_heading.schema.json` + valid/invalid fixtures (new)

- [ ] **Step 1: Write the failing tests** — sign convention (east-positive subtraction; 55.825083 − 10 = 45.825083 to within `1e-9`; west declination adds), zero declination returns the true-north bearing, wrapping across 0/360, documented rounding, Makkah-self (direction 0.0, no `unavailable`), a pole/near-antipodal input produces a magnetic heading without a new status, recorded model/epoch/range/uncertainty, and that `magneticHeading()` still rejects bool/string/non-finite exactly as before:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Qibla;

use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticHeading;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use PHPUnit\Framework\TestCase;

final class MagneticHeadingTest extends TestCase
{
    public function testEastDeclinationIsSubtractedAndProvenanceIsRecorded(): void
    {
        $heading = (new QiblaResult(55.825083, 10943.598))->magneticHeadingWith(
            new MagneticDeclination(10.0, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25),
        );

        self::assertInstanceOf(MagneticHeading::class, $heading);
        self::assertTrue(abs($heading->headingDegrees - 45.825083) <= 1e-9);
        self::assertSame('magnetic', $heading->toArray()['heading_reference']);
        self::assertSame('qibla_true_north', $heading->toArray()['derived_from']);
        self::assertSame('custom.authoritative.v1', $heading->toArray()['model_id']);
        self::assertSame(2026.5, $heading->toArray()['epoch']);
        self::assertSame(0.25, $heading->toArray()['uncertainty_degrees']);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }

    public function testMakkahSelfProducesAHeadingNotAnUnavailableOutcome(): void
    {
        $heading = (new QiblaResult(0.0, 0.0))->magneticHeadingWith(
            new MagneticDeclination(10.0, 'custom.authoritative.v1', 2026.5, 2020.0, 2030.0, 0.25),
        );

        self::assertSame(350.0, $heading->headingDegrees);
        self::assertArrayNotHasKey('status', $heading->toArray());
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Qibla/MagneticHeadingTest.php --no-coverage
```

- [ ] **Step 3: Implement the additive method** — keep `magneticHeading(mixed $declinationEast): float` verbatim (same validation, same `Angle::normalized()` call); add `magneticHeadingWith(MagneticDeclination $declination): MagneticHeading` that reuses the same arithmetic and normalization, then constructs the VO with a documented rounding precision. `final readonly`, validated ctor, full docblocks. Always label `heading_reference = 'magnetic'` and `derived_from = 'qibla_true_north'`.

- [ ] **Step 4: Add the schema** — `docs/schemas/alfalaq.magnetic_heading.schema.json` with `"$id": "alfalaq.magnetic_heading"`, `"x-schema-version": "1.0"`, `additionalProperties: false`, required `heading_degrees`, `heading_reference`, `derived_from`, `model_id`, `epoch`, `valid_range`, `uncertainty_degrees`. Add one valid and one invalid fixture (e.g. out-of-range heading) under `docs/schemas/`.

- [ ] **Step 5: Verify the legacy surface is byte-identical**

```bash
vendor/bin/phpunit tests/Qibla --no-coverage
vendor/bin/phpunit --filter testToArrayHasTheWireShape tests/Qibla/QiblaResultTest.php --no-coverage
```

## Task 4: Flip the reserved register and publish docs

**Files:** `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated), `docs/user/qibla.md`, `docs/user/api-reference.md`, `docs/qibla.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Edit the generator's exact rows**

  - In `SHIPPED_SCHEMA_VERSIONS` (line ~45) add `'alfalaq.qibla.outcome' => 'v0.8.0',`.
  - In `schemaRows()` (line ~346) change `['alfalaq.qibla.outcome', '1.0', 'shipped', 'P1 §9']` to `['alfalaq.qibla.outcome', '1.1', 'shipped', 'P1 §9']`, and change `['alfalaq.magnetic_heading', '1.0', 'reserved', 'P2 §10']` to `... 'shipped', 'P2 §10'`.
  - In `reserved()`: change the `schema_key.qibla.diagnostics` row to `status = 'shipped'`, keep `minor = true`, `unknown = true`, and pass `'v0.8.0'` as the tenth `$shippedIn` argument.
  - In `$classOwners` add `QiblaDiagnostics`, `MagneticDeclination`, `MagneticHeading`, `ProvidesMagneticDeclination` mapped to `'P2 §6 / P2 §10'`.
  - In `$shippedClasses` add all four mapped to `'v0.8.0'`.
  - In `$shippedNotes` add one note per class, e.g. `QiblaDiagnostics => 'Shipped by P2.3 (PR 4); additive diagnostics key on alfalaq.qibla.outcome 1.1.'`, `MagneticDeclination => 'Shipped by P2.3 (PR 4); east-positive declination value with model id, epoch, range and uncertainty.'`, `MagneticHeading => 'Shipped by P2.3 (PR 4); magnetic sibling of the immutable true-north bearing.'`, `ProvidesMagneticDeclination => 'Shipped by P2.3 (PR 4); driven port implemented by optional external packages.'`.
  - **Do not** flip the `AlFalaq\Magnetic\*` namespace row — it stays `reserved`/`external` forever, so a missing package can never fail the core gate.

- [ ] **Step 2: Regenerate and check the inventory**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
composer arch
```

- [ ] **Step 3: Update pages** — in `docs/user/qibla.md` add the magnetic-heading section (east-positive sign, epoch/range/uncertainty, "never the Qibla bearing", pointer to the future optional adapter); in `docs/user/api-reference.md` document the four new public types and the additive `diagnostics` key, noting consumers ignore unknown keys; in `docs/qibla.md` record the solve-trace derivation and the schema `1.0 → 1.1` change. Add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md`, then regenerate the published page. These are existing pages, so no new `docs/README.md` map row is required; if any new page is added, its map row lands in the same commit (`ArchDocsTest::testDocsMapLinksResolve`).

```bash
composer changelog
composer changelog:check
(cd docs_site && npm run build)
```

## Task 5: Gates, commits and reviewer pass

- [ ] **Step 1: Narrow verification**

```bash
vendor/bin/phpunit tests/Qibla --no-coverage
vendor/bin/phpunit --group arch --no-coverage
composer api-inventory:check
composer changelog:check
composer validate --strict
```

- [ ] **Step 2: Full gate** — `composer ci` (lint + cs + stan + changelog:check + api-inventory:check + `composer test` at the **95% coverage ratchet**; never lower the floor). Add a `## [0.8.0]`-ready `### Added`/`### Changed` note only in the integration PR; this PR edits `## [Unreleased]` only. No tag, no GitHub Release.

- [ ] **Step 3: Commit in logical units**

```bash
git add src/Qibla docs/qibla.md docs/schemas/alfalaq.qibla.outcome.schema.json docs/schemas/alfalaq.qibla.outcome.valid.json docs/schemas/alfalaq.qibla.outcome.invalid.json docs/schemas/alfalaq.magnetic_heading.schema.json docs/schemas/alfalaq.magnetic_heading.valid.json docs/schemas/alfalaq.magnetic_heading.invalid.json tests/Qibla tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(qibla): add diagnostics payload and magnetic heading types"

git add docs/user/qibla.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs(qibla): add P2.3 release note and user guide"
```

- [ ] **Step 4: Reviewer pass** — `al-falaq-reviewer` over `origin/main...HEAD`; fix actionable findings before recording the pass.

## Reviewer pass

- [ ] Run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; resolve every actionable finding, then re-run `composer ci`.
- [ ] Because this PR touches `src/`, `tests/` and `tools/`, open it with the `release-readiness` label. That label — not this plan — triggers the sharded Infection workflow. Do **not** force-run `composer mutation` locally or on an unlabeled PR; do not add it to `test.yml` or add a `push` trigger.
- [ ] The reviewer should verify specifically: no `unavailable` in a success outcome, no new warning/status, no change to `direction_degrees`/`distance_km` order, no signature change to `magneticHeading()`, no `Astro/` leakage, and no flipped `AlFalaq\Magnetic\*` row.

## Exit checks (fresh-eyes self-review)

- [ ] `alfalaq.qibla.outcome` is `1.1`, `alfalaq.metadata` common envelope is still `1.1`, and `alfalaq.magnetic_heading` is a `1.0` sibling schema.
- [ ] `QiblaResult::toArray()` and the `result` block of the outcome are byte-identical to `main`; every legacy Qibla golden vector is unchanged.
- [ ] `magneticHeading(mixed $declinationEast): float` is unchanged; `magneticHeadingWith()` is additive and always reports `heading_reference: 'magnetic'`, never "the Qibla bearing".
- [ ] Missing/out-of-range declination, invalid epoch, empty model id and non-finite inputs throw typed `ValidationException`; pole/near-antipodal and Makkah-self produce facts or headings, never `unavailable`.
- [ ] The four class identities and `schema_key.qibla.diagnostics` are `shipped` in `v0.8.0` in the regenerated inventory; `AlFalaq\Magnetic\*` remains `reserved`/`external`.
- [ ] All new classes/methods satisfy `ArchDocsTest`; PHPStan max + `@PER` are clean; `composer ci` is green with the 95% ratchet intact; no version bump or tag.
