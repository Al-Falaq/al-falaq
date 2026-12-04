# P0.4 Executable Architecture Conventions — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: use `superpowers:subagent-driven-development` or `superpowers:executing-plans` to implement task-by-task. Steps use `- [ ]` syntax for tracking.

**Goal:** add only the missing, non-vacuous architecture checks identified in
the P0.4 gap table, with scanner regression probes and documented exceptions;
touch no `src/` behavior and no public API.

**Architecture:** reflection-based helpers in `tests/ArchSupport.php`, consumed
by three new checks: strategy finality and port placement in
`tests/ArchShapeTest.php`, and Astro signature-leak detection in
`tests/ArchLayeringTest.php`. Each new check has an exact allow-list for
existing seams, a rot check for that list, a non-vacuity floor and a synthetic
probe. Documentation and changelog land in the final slice.

**Spec:** `docs/design/2026-12-04-executable-architecture-conventions.md`.

**Baseline (verified 2026-12-04):** `main` at the `v0.4.1` release commit
`f10310d`; `composer ci` 1075 tests / 52611 assertions, coverage 99.0%;
`composer arch` 32 tests / 504 assertions; `LibraryVersion::CURRENT = '0.4.1'`;
`CalculationMetadata::SCHEMA_VERSION = '1.1'`. Audit counts: 121 src class-likes,
21 final strategies, 9 Astro-typed public signatures, 4 service-contract
implementations, 23 context-SPI implementations.

---

### Task 1: Reflection helpers in `ArchSupport`

**Files:** modify `tests/ArchSupport.php`.

- [ ] **Step 1: Add a type extractor**

Add a private helper that flattens a `?\ReflectionType` into named type names,
handling `ReflectionNamedType`, `ReflectionUnionType` and
`ReflectionIntersectionType`. Add a `contractInterfaces(\ReflectionClass): array`
protected helper returning names of implemented interfaces containing
`\Contracts\`, sorted and unique.

- [ ] **Step 2: Add the Astro signature scanner**

Add `astroSignatureLeaks(\ReflectionClass): array` returning a sorted list of
`array{class, member, kind, name, type}` descriptors for public properties and
public/protected methods **declared by the inspected class** whose type names
start with `AlFalaq\AlFalaq\Astro\`. `kind` is `property`, `param` or `return`.
Docblock types and inherited/vendor members are out of scope by construction.

- [ ] **Step 3: Verify no `src/` change**

```bash
git diff --name-only | grep '^src/' && exit 1 || true
```

---

### Task 2: Strategy finality and placement gate

**Files:** modify `tests/ArchShapeTest.php`.

- [ ] **Step 1: Add `testStrategiesAreFinal`**

Iterate `srcClasses()`, select names containing `\Strategies\`, assert each
`ReflectionClass::isFinal()`, floor `assertGreaterThanOrEqual(21, $checked)`.
The error message must name the offending class.

- [ ] **Step 2: Add `testServiceContractsAreImplementedInServices`**

For each of the exact `SERVICE_CONTRACTS` entries, find implementers via
`ArchSupport::contractInterfaces()` over `srcClasses()`; assert at least one
implementer per contract (rot protection) and that every implementer's FQCN
contains `\Services\`. Floor: `assertGreaterThanOrEqual(4, $implementations)`.

- [ ] **Step 3: Add `testContextPortsAreImplementedInStrategies`**

Collect implemented interfaces that contain `\Contracts\`, excluding the four
service contracts, the `SharedKernel\Contracts\` cross-cutting contracts and
`IdentifiesCalculationSource`. For each implementation require `\Strategies\`
unless listed in a new exact `PLACEMENT_EXCEPTIONS` constant:

```php
private const PLACEMENT_EXCEPTIONS = [
    'AlFalaq\\AlFalaq\\Astro\\Services\\MeanSolarCalculator'
        => 'AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine',
    'AlFalaq\\AlFalaq\\Moon\\Services\\EphemerisConjunctionSearch'
        => 'AlFalaq\\AlFalaq\\Moon\\Contracts\\ConjunctionSearch',
];
```

Floor: `assertGreaterThanOrEqual(23, $implementations)`.

- [ ] **Step 4: Add rot and probe tests**

`testPlacementAllowListsDoNotRot`: each exception class still implements the
named interface. `testContractInterfaceExtractorFindsServiceAndPortInterfaces`:
assert `contractInterfaces()` on `PrayerTimesCalculator` includes the two
service contracts and on `Wgs84KarneyCalculator` includes `GeodesyCalculator`
and `IdentifiesCalculationSource`. Add a non-final probe fixture in the test
file and assert the finality scan would report it.

- [ ] **Step 5: Run the narrow gate**

```bash
vendor/bin/phpunit --no-coverage --filter 'testStrategiesAreFinal|testServiceContractsAreImplementedInServices|testContextPortsAreImplementedInStrategies|testPlacementAllowListsDoNotRot|testContractInterfaceExtractor' tests/ArchShapeTest.php
```

Expected: all green, with no `src/` change.

---

### Task 3: Astro signature-leak gate

**Files:** modify `tests/ArchLayeringTest.php`.

- [ ] **Step 1: Add the exact allow-list**

Add `ASTRO_SIGNATURE_EXEMPTIONS` keyed by descriptor string
`class::member kind name type`, with the 9 audit findings and a short reason
per entry (`public-integration` for the two `SolarDayEngine` signatures on
`PrayerTimesCalculator`; `internal-wiring` for the other seven). Keep the
`docs/integrations.md` promise explicit in the constant's docblock.

- [ ] **Step 2: Add `testAstroTypesDoNotLeakIntoPublicSignatures`**

Scan non-`Astro` `srcClasses()` with `astroSignatureLeaks()`; assert floor
`assertGreaterThanOrEqual(9, $found)`, then assert every descriptor is in the
allow-list. Error messages must name the class, member and type.

- [ ] **Step 3: Add the scanner probe and rot check**

Declare a fixture class at the bottom of the test file with an `Astro\ValueObjects\SolarTime`
property, an `Astro\Contracts\SolarDayEngine` parameter and an
`Astro\Services\KarneyInverse` return; assert the scanner returns exactly three
descriptors with the expected kinds. Add `testAstroSignatureAllowListDoesNotRot`
asserting each allow-list entry is still observed (and no stale entry remains).

- [ ] **Step 4: Verify**

```bash
composer arch
```

Expected: green; the new rule counts nine real seams and rejects a tenth.

---

### Task 4: Documentation and changelog

**Files:** modify `docs/README.md`, `CHANGELOG.md`, generated
`docs/user/changelog.md`, `AGENTS.md`, `CONTEXT.md`.

- [ ] **Step 1: Add the design spec and plan to the docs map**

Add a row to the **Design specs** table for
`design/2026-12-04-executable-architecture-conventions.md`, linking this plan.
`ArchDocsTest::testContributorDocsAreMapped` only scans top-level `docs/*.md`,
so no new top-level page is needed.

- [ ] **Step 2: Add the changelog entry**

Under `## [Unreleased]` → `### Added`, state: strategy finality and placement
checks; public Astro-signature leak gate with an explicit allow-list for the
documented wiring seams; scanner probes. Explicitly say no calculation, golden,
schema, warning, status or public API changed. Then regenerate:

```bash
composer changelog && composer changelog:check
```

Never hand-edit the generated page.

- [ ] **Step 3: Update tracking docs**

In `AGENTS.md` and `CONTEXT.md`, change P0.4 from deferred to landed; keep P2.6
and the P1/P2 programmes deferred and leave the Release A closure decision with
the owner. Do not claim a new release or version bump.

---

### Task 5: Final gates and commit

- [ ] **Step 1: Narrow, then full gates**

```bash
composer validate --strict
composer arch
composer ci
composer changelog:check
```

Coverage floor stays 95%; no baseline; no lowered floor. `composer mutation`
and `composer bench` need not be re-run for a tests-and-docs-only slice; report
that explicitly rather than claiming unverified results.

- [ ] **Step 2: Verify scope**

```bash
git diff --stat origin/main...HEAD   # full PR scope, from the merge base
git status --short                   # uncommitted changes, checked separately
```

The three-dot range compares the final tree with the merge base, so it covers
every commit in the PR; `git status --short` remains a separate check for
uncommitted work. Check: no `src/` file, no golden, no schema/version/warning/
status change; the new spec and plan are committed. Commit with a message
naming P0.4 and the new gates. Do not tag, push or create a PR without an
explicit request.

---

## Definition of done

- Gap table exists before assertions; every new rule has a probe and a stated
  false-positive risk in the spec.
- All 9 Astro seams and 2 placement exceptions are documented, not silently
  removed; allow-list rot checks pass.
- `composer arch`, `composer ci`, `changelog:check`, `validate --strict` green;
  no floor lowered, no vacuous assertion, no `src/` change.
- No version bump, schema change, golden re-pin, warning/status change, tag or
  GitHub Release.

## Rollback

Each task is one commit; revert the offending commit rather than weakening a
gate or deleting an allow-list entry to make a test pass.
