# Release D PR 5 — Magnetic Declination Adapter Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship an external, optional caller-supplied magnetic-declination adapter that implements the PR 4 driven port, with a source manifest and digest — while keeping the core zero-dependency, offline and honest that no built-in magnetic model exists.

**Architecture:** A new first-party package `al-falaq/magnetic-declination`, namespace `AlFalaq\Magnetic\<Model>`, version `0.1.0`, depends on the core but is never depended on by it. It implements `AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination::at(Coordinates, float): MagneticDeclination` by returning `MagneticDeclination` value objects built from caller-supplied/authoritative inert data. No geomagnetic coefficients are computed or invented here; the source, owner, epoch, validity range and uncertainty of any concrete `<Model>` must be accepted by an ADR in this package before the placeholder is named. The core receives only plain-`new` documentation recipes; `AlFalaq\Magnetic\*` stays `reserved`/`external` in the core inventory forever, so an absent package never fails a core gate.

**Tech Stack:** PHP 8.2+, Composer (own SemVer, `require: php >=8.2` and `al-falaq/al-falaq: ^0.8.0` as a normal dependency of the adapter), PHPUnit 11, PHPStan max, PER/PSR-12, source manifest with SHA-256 digest, package-local CI matrix; core docs only otherwise.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 5 row; dependency `4 → 5`).
- Governing design: P2 spec §6 (adapter namespace `AlFalaq\Magnetic\<Model>`), §10 (`AlFalaq\Magnetic\<Model>` reserved/external, package `0.1.0`), §2 constraint 6 (package boundary), §9.3 item 8 (external namespaces never fail the core gate); P3 §2 constraints 6 and 12 (adapters stay adapters, data packages stay inert), P3 §11 (manifest fields, digest, rollback identity); Release D design spec (`docs/design/2026-12-21-release-d-advanced-astronomy.md`, §3, §7, §10). These in-repo documents are the frozen contract.
- **Repository (primary, NEW):** `al-falaq/magnetic-declination` — namespace `AlFalaq\Magnetic\<Model>`, own `0.1.0` and own CI. This repository is created here; it is not a core package.
- **Repository (docs-only spill):** `al-falaq/al-falaq` — contributor and published integration recipes only, no `src/` change.
- **Branches:** `impl/release-d-pr5-magnetic-adapter` in `al-falaq/magnetic-declination`; `impl/release-d-pr5-magnetic-adapter-docs` in `al-falaq/al-falaq`.
- **In scope:** the adapter package's `composer.json`, `src/Magnetic/<Model>/`, inert data table + source manifest + digest, ADR that gates naming a concrete model, tests, package CI, README/DESIGN; core `docs/integrations.md`, `docs/user/integration.md`, `docs/user/qibla.md`, `CHANGELOG.md` + generated `docs/user/changelog.md`.
- **Out of scope:** naming WMM/IGRF or any concrete model without the package ADR; inventing or hard-coding coefficients; any core `src/` change; any core runtime dependency; flipping `AlFalaq\Magnetic\*` in the core inventory; network/file/clock I/O at runtime; new warning codes or status meanings; a release tag or GitHub Release.

## Decisions this plan locks

1. The package is `al-falaq/magnetic-declination`, version `0.1.0`, namespace `AlFalaq\Magnetic\<Model>`, at `main`. It requires `php >=8.2` and the core `^0.8.0`; the core's `require` stays `php`-only and never lists this package. Because PR 5 merges **before** the `0.8.0` version bump (PR 9) and before the `v0.8.0` tag (post-merge per `RELEASING.md`), CI **adds** a path repository that pins the sibling core checkout to `0.8.0` via a CI-only `composer config` command (Task 3 Step 3). The committed package `composer.json` keeps only `require: php >=8.2` plus `al-falaq/al-falaq: ^0.8.0`: a normal checkout without `../al-falaq` must remain installable once core 0.8.0 exists. The CI-only override never changes core `composer.json` and never weakens the published constraint. The package's `0.1.0` tag is cut only after core `v0.8.0` exists.
2. The concrete adapter implements the PR 4 port exactly: `at(AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates $coordinates, float $decimalYear): AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination`. Method name and signature are frozen here; no `Interface` suffix is added to the port.
3. Declination values are **caller-supplied/authoritative** and shipped as `final readonly` inert arrays with a source manifest, SHA-256 digest and rollback identity. No field is recomputed from a model at runtime; no network access, file read or clock read occurs in the adapter.
4. **Model-source gate:** no concrete `<Model>` name, coefficients, owner, epoch or validity range may be written until an ADR in this package accepts a primary source with access date, version and licence, a named maintenance owner, and a dated interpretation. Until then the package ships a documented research/example recipe only — no WMM/IGRF data and no invented constants.
5. `AlFalaq\Magnetic\*` remains `reserved`/`external` in `docs/artifacts/public-api-inventory.json` forever; `composer api-inventory:check` and `composer ci` must pass with the package absent.
6. The heading is always identified as magnetic with its model/epoch/range/uncertainty and is never presented as "the Qibla bearing"; `unavailable` is never a successful outcome.
7. Core docs use plain-`new` recipes with explicit coordinates and epoch; external-package snippets are never executed inside core dev dependencies. Any new published page gets a `docs/README.md` map row in the same commit (`ArchDocsTest::testDocsMapLinksResolve`).

---

## Task 1 (repository `al-falaq/magnetic-declination`): Scaffold and implement the port (TDD)

**Files:** `composer.json`, `phpunit.xml`, `phpstan.neon`, `src/Magnetic/Example/ExampleDeclinationProvider.php` (placeholder only, see decision 4), `src/Magnetic/Example/data/declination.php`, `tests/DeclinationProviderTest.php`, `README.md`, `DESIGN.md`

- [ ] **Step 1: Write the failing test against the core port**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Magnetic\Tests;

use AlFalaq\AlFalaq\Qibla\Contracts\ProvidesMagneticDeclination;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Magnetic\Example\ExampleDeclinationProvider;
use PHPUnit\Framework\TestCase;

final class DeclinationProviderTest extends TestCase
{
    /** @return array<string, mixed> Explicit inert fixture: valid 2020..2030, never 1900. */
    private static function fixtureData(): array
    {
        return [
            'valid_from' => 2020.0,
            'valid_to' => 2030.0,
            'degrees_east' => 10.5,
            'uncertainty_degrees' => 0.25,
        ];
    }

    public function testProviderImplementsTheCorePortWithCallerSuppliedData(): void
    {
        $provider = new ExampleDeclinationProvider(self::fixtureData());

        self::assertInstanceOf(ProvidesMagneticDeclination::class, $provider);

        $declination = $provider->at(Coordinates::fromDegrees(3.1390, 101.6869), 2026.5);

        self::assertInstanceOf(MagneticDeclination::class, $declination);
        // Assert the injected value survives: a provider returning 0.0 must fail.
        self::assertSame(10.5, $declination->degreesEast);
        self::assertSame(0.25, $declination->uncertaintyDegrees);
        self::assertSame('example.authoritative.research-only.v1', $declination->modelId);
    }

    public function testOutOfRangeEpochThrowsTypedException(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);

        (new ExampleDeclinationProvider(self::fixtureData()))->at(Coordinates::fromDegrees(3.1390, 101.6869), 1900.0);
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/DeclinationProviderTest.php --no-coverage
```

Expected: FAIL — package/port implementation absent.

- [ ] **Step 3: Implement** — `final` provider, explicit constructor injection of an inert data array (no default source, no network), `at()` validates the epoch against the declared range and returns a `MagneticDeclination` built from the caller-supplied degrees and finite uncertainty in that array. The data file returns a `final readonly` array literal only; no autoload side effects, no I/O. Keep the placeholder id `example.authoritative.research-only.v1` until decision 4 is satisfied.

- [ ] **Step 4: Verify**

```bash
vendor/bin/phpunit --no-coverage
vendor/bin/phpstan analyse --no-progress
composer validate --strict
```

## Task 2 (repository `al-falaq/magnetic-declination`): Source manifest, digest and model gate (TDD)

**Files:** `docs/source-manifest.json`, `docs/SOURCE.md`, `docs/governance/model-admission-adr.md`, `tools/verify_manifest.php`, `tests/ManifestTest.php`

- [ ] **Step 1: Write the failing test** — a test that rejects a manifest whose digest does not match the canonical data array and rejects a record missing source access date, version, licence or owner:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Magnetic\Tests;

use PHPUnit\Framework\TestCase;

final class ManifestTest extends TestCase
{
    public function testDigestMismatchFails(): void
    {
        $output = [];
        $exitCode = 0;
        exec('php tools/verify_manifest.php --manifest tests/fixtures/bad-digest.json 2>&1', $output, $exitCode);

        self::assertNotSame(0, $exitCode);
        self::assertStringContainsString('digest', implode("\n", $output));
    }

    public function testManifestFieldsAreRequired(): void
    {
        $manifest = (string) file_get_contents(__DIR__ . '/../docs/source-manifest.json');

        foreach (['dataset_id', 'revision', 'source_url', 'access_date', 'version', 'license', 'owner', 'valid_from', 'valid_to', 'sha256', 'previous_revision'] as $field) {
            self::assertStringContainsString('"' . $field . '"', $manifest);
        }
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/ManifestTest.php --no-coverage
```

- [ ] **Step 3: Implement the manifest and verifier** — canonical `sha256` over the data array; a verifier that checks schema, digest, monotonic ranges and that no executable code or autoload side effect ships with the data. Add `docs/governance/model-admission-adr.md` using the eight P3 §10 fields (identifier, source with access date/version/licence, dated interpretation, scope + non-scope, alternatives/dissent, vectors with before/after, named independent domain reviewer + maintainer, migration classification/changelog/migration note). Leave it explicitly **unfilled / research** until decision 4 is met; do not name a concrete model.

```bash
php tools/verify_manifest.php --manifest docs/source-manifest.json
vendor/bin/phpunit --no-coverage
```

## Task 3 (repository `al-falaq/magnetic-declination`): Package CI (TDD for the gate)

**Files:** `.github/workflows/test.yml`, `DESIGN.md`

- [ ] **Step 1: Write a tool test that asserts no network/I/O in `src/`** — use PHPStan rules or a PHPUnit token-scan test forbidding `curl_`, `file_get_contents`, `fopen`, `exec`, `shell_exec`, `date(`, `DateTimeImmutable::now` under `src/`.
- [ ] **Step 2: Run it and confirm it fails on a seeded violation, then passes when removed** — prove the gate is non-vacuous.

```bash
vendor/bin/phpunit tests/NoIoTest.php --no-coverage
```

- [ ] **Step 3: Add CI** — ubuntu, PHP 8.2/8.3/8.4 matrix, `composer validate --strict`, lint, cs, stan, PHPUnit, manifest verifier, and no-core-runtime-dependency assertion (core `composer.json` unchanged is checked in the core PR). Place the core checkout at `../al-falaq` and configure the path repository **in CI only** — do not commit it to the package's root `composer.json`, so a normal checkout without `../al-falaq` still installs against the released core 0.8.0:

```bash
composer config --json repositories.core '{"type":"path","url":"../al-falaq","options":{"versions":{"al-falaq/al-falaq":"0.8.0"}}}'
composer validate --strict
composer install --no-interaction --no-progress
composer show al-falaq/al-falaq | grep -E '^versions'
```

Expected: the core resolves to the pinned `0.8.0` path package in CI; no `Could not find a version` error. `composer validate --strict` alone does **not** prove dependency resolution, so once core `0.8.0` is published, also run a clean-checkout `composer install --no-interaction --no-progress` with **no** path repository and no path-based `composer.lock` against the available `0.8.0` package, then re-check that published install after the core release. That check proves installability for a normal adapter checkout; the pre-tag CI job covers only the sibling-core path case. Actions pinned to full commit SHAs with a `# vX.Y.Z` comment. Do not add a second tag-triggered workflow here; tag/release is a separate decision.

## Task 4 (repository `al-falaq/al-falaq`): Publish core recipes only

**Files:** `docs/integrations.md`, `docs/user/integration.md`, `docs/user/qibla.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Add a plain-`new` recipe** — in `docs/integrations.md` and `docs/user/integration.md`, show constructing an external provider with explicit coordinates and decimal-year epoch, calling `at()`, and passing the resulting VO to `QiblaResult::magneticHeadingWith()`. State: optional package `al-falaq/magnetic-declination` `0.1.0`, namespace `AlFalaq\Magnetic\<Model>`, no core runtime dependency, no clock read, no network. Add one sentence to `docs/user/qibla.md` pointing to the optional adapter and repeating "no built-in magnetic model". Do **not** execute external snippets from core tests or add the package to core dev dependencies.

- [ ] **Step 2: Add docs-map rows only if a new page is added** — these are existing pages, so no new `docs/README.md` row is needed; if a new page is created, add its row in the same commit.

- [ ] **Step 3: Verify the core is unaffected by the absent package**

```bash
composer api-inventory:check
composer arch
(cd docs_site && npm run build)
composer changelog
composer changelog:check
```

- [ ] **Step 4: Commit core docs**

```bash
git add docs/integrations.md docs/user/integration.md docs/user/qibla.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs(magnetic): publish optional declination adapter recipe"
```

## Task 5: Gates, commits and reviewer pass

- [ ] **Step 1: Package CI** — all matrix legs green in `al-falaq/magnetic-declination`: `composer validate --strict`, lint, cs, stan, `vendor/bin/phpunit --no-coverage`, `php tools/verify_manifest.php --manifest docs/source-manifest.json`.
- [ ] **Step 2: Core gates** — `composer api-inventory:check`, `composer arch`, `composer changelog:check`, `composer validate --strict`, then `composer ci` (95% coverage ratchet). Confirm the `AlFalaq\Magnetic\*` row is still `reserved`/`external` and the core `composer.json` still has no adapter dependency.
- [ ] **Step 3: Commit in the adapter repository**

```bash
git add composer.json phpunit.xml phpstan.neon src tests docs tools README.md DESIGN.md .github/workflows/test.yml
git commit -m "feat(magnetic): add caller-supplied declination port adapter"
```

- [ ] **Step 4: Reviewer pass** — `al-falaq-reviewer` over `origin/main...HEAD` in each repository; fix actionable findings before recording the pass.

## Reviewer pass

- [ ] Run the read-only `al-falaq-reviewer` over `origin/main...HEAD` in `al-falaq/magnetic-declination` and in `al-falaq/al-falaq`; resolve actionable findings, then re-run both gates.
- [ ] The adapter repository touches `src/`, `tests/` and `tools/`, so open it with `release-readiness` if that repository opts into the sharded Infection workflow; do **not** force-run `composer mutation` locally or on an unlabeled PR. The core side is docs-only and needs no mutation gate.
- [ ] Reviewer checks specifically: no invented coefficients or concrete model name before the ADR, no I/O/network/clock in the package `src/`, no core runtime dependency, no inventory flip, and headings still labeled magnetic rather than "the Qibla bearing".

## Exit checks (fresh-eyes self-review)

- [ ] `al-falaq/magnetic-declination` is `0.1.0`, namespace `AlFalaq\Magnetic\<Model>`, own CI green, and implements `ProvidesMagneticDeclination::at()` exactly as locked.
- [ ] Declination values are caller-supplied/authoritative, data is inert, the source manifest and SHA-256 digest verify, and a missing or out-of-range epoch throws a typed exception.
- [ ] No concrete model, owner or coefficient was named without the package ADR; the ADR remains research until source and reviewer are accepted.
- [ ] The core is unchanged in `src/`; `require` stays `php`-only; `AlFalaq\Magnetic\*` stays `reserved`/`external`; a missing package does not fail `api-inventory:check` or `ci`.
- [ ] Core docs carry a plain-`new` recipe in both trees and state "no built-in magnetic model"; no external snippet runs in core dev dependencies.
- [ ] No new warning code, status meaning, golden row or version bump; no tag or GitHub Release created.
