# Magnetism PR 2 — Core `Geomagnetism` Contract, Qibla Integration and Schemas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver the intentional breaking core contract authorized by accepted ADR v2: a public `Geomagnetism` context with one request-based model port and immutable request/evaluation value objects, evaluation-based Qibla magnetic heading, schemas `alfalaq.geomagnetic_evaluation` 1.0 and `alfalaq.magnetic_heading` 2.0, generated inventory and same-commit documentation sync.

**Architecture:** All new public types live under `src/Geomagnetism/{Contracts,ValueObjects}/` following the shipped conventions (`final readonly` VOs with validated constructors, short-named driven port, `SerializesToSchema`, inline docblocks with `@param`/`@return`). Core derives declination, inclination, horizontal and total intensity from the provider's NED field components so packages cannot disagree about derived values, and carries nullable typed `DeclinationAccuracy` and `CompassZoneAssessment` facts. `QiblaResult::magneticHeadingFrom(GeomagneticEvaluation)` delegates east-positive subtraction and unwinding to the preserved scalar `magneticHeading(mixed $declinationEast)` path. No model, coefficient, kernel dependency, clock read or I/O enters core.

**Tech Stack:** PHP 8.2+, `@PER` via php-cs-fixer, PHPStan max + strict-rules, PHPUnit 11, checked-in JSON Schema 2020-12 documents and fixtures, namespace-driven API inventory generator, `declare(strict_types=1)` everywhere.

---

## Sources and scope

- Governing design: [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md) (§2–§4, §7 gates 1–3, §8, §9), [PR 1 API design review](2026-12-28-magnetism-pr1-api-design-review.md) (frozen names, invariants and wire shapes), [accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md) (Migration, §1, §6).
- Dependency: PR 1 merged first. PR 3 (kernel) and PR 4 (WMM2025) depend on this PR's stable contract.
- **Repository:** `al-falaq/al-falaq` only.
- **Branch:** `impl/magnetism-pr2-core-contract-and-schemas`.
- **In scope:** `src/Geomagnetism/`, `src/Qibla/ValueObjects/QiblaResult.php`, `src/Qibla/ValueObjects/MagneticHeading.php`, removal of `src/Qibla/ValueObjects/MagneticDeclination.php` and `src/Qibla/Contracts/ProvidesMagneticDeclination.php`, `docs/schemas/alfalaq.geomagnetic_evaluation.*` (new) and `docs/schemas/alfalaq.magnetic_heading.*` (updated), `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `tests/Geomagnetism/`, migrated `tests/Qibla/`, `tests/SharedKernel/SchemaDocumentsTest.php`, `tests/Goldens/Validation/ReleaseDProducerFactsTest.php`, and the same-commit doc sync listed in design spec §8.
- **Out of scope:** any geomagnetic coefficient or model implementation; kernel code or dependency; `AlFalaq\Magnetic\*` inventory flip (stays `reserved`/`external` forever); model-package constraints; new warning codes, status meanings or `unavailable` success outcome; version bump or tag; editing versioned `docs/user/vX.Y.Z/**` snapshots or historical plans/designs.

## Decisions this plan locks

1. **Single normative API source:** PR 1's review record (`docs/artifacts/2026-12-28-geomagnetism-api-design-review.md`) owns the exact public names, signatures, constructor invariants, `CalculationSource` identity rules and JSON payload shapes. The test bullets below exercise that record; they are not a second normative copy and must be updated from it if it changes.
2. Field derivation and error semantics follow design spec §3.3 (NED-derived east-positive declination, inclination, `H` and `F`; `ValidationException` on non-finite input or degenerate `H = 0`; no `NaN`, status or `unavailable` key).
3. The preserved and removed v1 APIs follow the normative record; `QiblaResult::direction`, `toArray()`, all prayer/Moon/Hijri/Qibla geodesy goldens and common metadata `alfalaq.metadata` 1.1 stay byte-identical.
4. `tools/generate_api_inventory.php` updates `SHIPPED_SCHEMA_VERSIONS` for `alfalaq.magnetic_heading` from `'v0.8.0'` to the breaking major tag (`'v1.0.0'`), registers `alfalaq.geomagnetic_evaluation` `1.0`, removes the superseded class rows and adds `Geomagnetism` class rows in the same commit. `AlFalaq\Magnetic\*` stays `reserved`/`external`.
5. `tests/SharedKernel/SchemaDocumentsTest.php` is **not** in `#[Group('arch')]` — `composer arch` does not run it. Run `vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php --no-coverage` explicitly in addition to `composer ci` and `composer arch`.

---

## Task 1: Request value objects and driven port (TDD)

**Files:** `tests/Geomagnetism/GeomagneticRequestTest.php` (new), `src/Geomagnetism/ValueObjects/GeomagneticEpoch.php`, `GeomagneticHeight.php`, `GeomagneticRequest.php`, `src/Geomagnetism/Contracts/GeomagneticModel.php` (new)

- [ ] **Step 1: Write failing tests** — (a) `GeomagneticEpoch::fromCivilDate(CivilDate::fromYmd(2025, 1, 1))->decimalYear() === 2025.0`, day 2 gives `2025 + 1/365.25`, non-finite decimal year throws `ValidationException`; (b) `GeomagneticHeight::surface()->kilometres() === 0.0`, `fromKilometres(NAN)` throws, and finite negative HAE is accepted by core (each model rejects heights outside its declared interval); (c) `GeomagneticRequest` requires all three arguments with no implicit height default; (d) `GeomagneticModel` has exactly one method `evaluate(GeomagneticRequest): GeomagneticEvaluation`.
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Geomagnetism/GeomagneticRequestTest.php --no-coverage
```

- [ ] **Step 3: Implement** — `final readonly` VOs using `ValidatesFinite`, docblocks on class and every public method with `@param`/`@return`, short-named `Contracts\GeomagneticModel` interface. No clock read, no I/O.

```bash
vendor/bin/phpunit tests/Geomagnetism/GeomagneticRequestTest.php --no-coverage
```

## Task 2: Evaluation and optional assessment value objects (TDD)

**Files:** `tests/Geomagnetism/GeomagneticEvaluationTest.php` (new), `tests/Geomagnetism/AssessmentTest.php` (new), `src/Geomagnetism/ValueObjects/DeclinationAccuracy.php`, `CompassZoneAssessment.php`, `GeomagneticEvaluation.php` (new)

- [ ] **Step 1: Write failing tests** — assert (a) NED validation rejects non-finite components; (b) derived declination from `(N=0, E=10, D=0)` is `90.0` east-positive, inclination `0.0`, `H=10`, `F=10`; (c) degenerate `H = 0` (`N=0, E=0`) and finite extreme components whose derived `H`/`F` overflow (e.g. `N = E = 1.7e308`) throw `ValidationException`, never `INF`/`NaN`, so `toArray()` stays JSON-safe; (d) `modelFamily`/`modelRevision` reject blank or malformed UTF-8; (e) `evaluatorSource`/`coefficientSource` are `CalculationSource` values and `toArray()` includes their digest/range/version verbatim, while either nested source with a blank or malformed UTF-8 `version` or `range` throws `ValidationException`, and a `coefficientSource` with `null` `digest` or `null` `range` (e.g. built by `CalculationSource::algorithm()` or `callerInput()`) throws `ValidationException` (both enforced in `GeomagneticEvaluation`'s constructor per PR 1's normative record; `CalculationSource` factories already reject blank); (f) `declinationAccuracy` and `compassZoneAssessment` accept `null` and serialize `null` explicitly; (g) `CompassZoneAssessment` accepts arbitrary scheme/zone ids without a closed core enum, and its supporting `CalculationSource` (like `DeclinationAccuracy`'s) rejects blank or malformed UTF-8 `version`/`range` under the nested-source guard; (h) `DeclinationAccuracy` accepts `0.0` as an ordinary numeric value and validates its supporting `CalculationSource`; (i) `schemaId()` is `alfalaq.geomagnetic_evaluation` `1.0` and `toArray()` has no `status`, `applicability_status` or `unavailable` key.
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Geomagnetism --no-coverage
```

- [ ] **Step 3: Implement** — `final readonly` VOs implementing `SerializesToSchema` on `GeomagneticEvaluation`; derive field quantities in one private method from NED components using `hypot()` for `H`/`F` and reject any non-finite derived intensity with `ValidationException`; validate finite inputs, nested source `version`/`range` UTF-8/blank strings, non-null `coefficientSource->digest`/`range`, and the same UTF-8/blank guard on assessment supporting sources in the evaluation/assessment constructors so `toArray()` stays JSON-safe and pinned coefficient identity is preserved; no duplicated provider-supplied derived values.

```bash
vendor/bin/phpunit tests/Geomagnetism --no-coverage
```

## Task 3: Qibla integration and breaking replacement (TDD)

**Files:** `tests/Qibla/MagneticHeadingTest.php`, `tests/Qibla/QiblaResultTest.php`, `src/Qibla/ValueObjects/QiblaResult.php`, `src/Qibla/ValueObjects/MagneticHeading.php`; delete `src/Qibla/ValueObjects/MagneticDeclination.php`, `src/Qibla/Contracts/ProvidesMagneticDeclination.php`, `tests/Qibla/MagneticDeclinationTest.php`

- [ ] **Step 1: Write failing tests** — replace `magneticHeadingWith()` cases with `magneticHeadingFrom(GeomagneticEvaluation)`, assert `heading_reference: 'magnetic'`, `derived_from: 'qibla_true_north'`, nested `evaluation` payload, no rounding of `QiblaResult::direction`, and `schemaId()` = `alfalaq.magnetic_heading` `2.0`; add a reflection guard that `magneticHeading(mixed $declinationEast): float` signature is unchanged and that `ProvidesMagneticDeclination`/`MagneticDeclination` no longer exist.
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Qibla --no-coverage
```

- [ ] **Step 3: Implement** — add `magneticHeadingFrom()` delegating east-positive subtraction/unwinding to `magneticHeading()` and `Angle::normalized()`, store the `GeomagneticEvaluation` on `MagneticHeading`, update `schemaId()` and `toArray()` to the 2.0 nested shape, remove the two superseded classes. Do not change the scalar `magneticHeading()` body.

```bash
vendor/bin/phpunit tests/Qibla --no-coverage
```

## Task 4: Schemas, fixtures and generator registration

**Files:** `docs/schemas/alfalaq.geomagnetic_evaluation.{schema,valid,invalid}.json` (new), `docs/schemas/alfalaq.magnetic_heading.{schema,valid,invalid,invalid-reference}.json`, `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `tests/SharedKernel/SchemaDocumentsTest.php`, `tests/Goldens/Validation/ReleaseDProducerFactsTest.php`

- [ ] **Step 1: Add/update schema documents and fixtures** — freeze the PR 1 JSON shapes (including nested key names/types); include fixtures for (a) evaluation with accuracy and compass assessment, (b) evaluation with both `null`, (c) heading 2.0 with nested evaluation evidence, (d) invalid cases for **JSON-representable** violations only: degenerate `H = 0` NED, implicit height (omitted key), status-like keys and missing identity. JSON has no `NaN`/`Infinity` literals and `1e999` decodes to `INF`, which the shipped `JsonSchemaValidator` accepts as a `number`; non-finite inputs stay covered by the direct constructor tests in Tasks 1–2. Remove flat v1 `model_id`/`epoch`/`valid_range`/`uncertainty_degrees` keys from `alfalaq.magnetic_heading` 2.0.
- [ ] **Step 2: Update generator and inventory** — implement Decision 4; regenerate inventory:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

- [ ] **Step 3: Update schema-version expectations and live-payload tests** — in `tests/SharedKernel/SchemaDocumentsTest.php` whitelist `alfalaq.magnetic_heading` `2.0` and `alfalaq.geomagnetic_evaluation` `1.0` in `testSchemaVersionsStayIndependent`, register every extra JSON-representable valid/invalid fixture (including implicit height) in `testAdditionalFixturesFollowTheirExpectedOutcome`, and migrate the live magnetic heading test; migrate `tests/Goldens/Validation/ReleaseDProducerFactsTest.php` off `MagneticDeclination`.

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php --no-coverage
vendor/bin/phpunit tests/Goldens/Validation/ReleaseDProducerFactsTest.php --no-coverage
```

## Task 5: Same-commit docs sync

**Files:** `.github/workflows/mutation.yml`, `AGENTS.md`, `CONTRIBUTING.md`, `docs/README.md`, `docs/qibla.md`, `docs/integrations.md`, `docs/user/qibla.md`, `docs/user/api-reference.md`, `docs/user/integration.md`, `docs/user/migration.md`, `docs/user/calculation-metadata.md`, `docs/user/compatibility.md`, `README.md`, `ARCHITECTURE.md`, `CONTEXT.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Sync all current docs** — update API reference and guides for the new `Geomagnetism` context and removed v1 symbols, add `Geomagnetism` to the public-API context list in `docs/user/compatibility.md`, **remove `AlFalaq\Magnetic\*` from that page's "Forward declarations for planned work" list and state explicitly that it stays external and never flips from `reserved` to `shipped` in core**, add `Geomagnetism` to `.github/workflows/mutation.yml`'s matrix and to the documented `src/` context lists in `AGENTS.md` and `CONTRIBUTING.md` in this same pre-commit step, document the intentional breaking migration and record the breaking entry in `CHANGELOG.md`; regenerate the published changelog:

```bash
composer changelog
composer changelog:check
```

- [ ] **Step 2: Verify versioned snapshots are untouched**

```bash
git diff --stat -- docs/user/v0.8.0 docs/user/v0.8.1 docs/user/v0.8.2 docs/plans
```

Expect empty output.

## Task 6: Gates, commit and reviewer pass

- [ ] **Step 1: Full core gate**

```bash
composer validate --strict
composer ci
composer arch
composer api-inventory:check
vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php --no-coverage
```

- [ ] **Step 2: Commit before the reviewer pass** — `al-falaq-reviewer` checks `origin/main...HEAD`, so commit the implementation before invoking it.

```bash
git add -A
git commit -m "feat(geomagnetism): ship request-based contract, Qibla integration and schemas"
```

- [ ] **Step 3: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; commit fixes for actionable findings, then re-run the reviewer against the updated range and re-run all gates above.

- [ ] **Step 4: Mutation gate** — confirm the Task 5 edits to `.github/workflows/mutation.yml`, `AGENTS.md` and `CONTRIBUTING.md` are in the commit reviewed by Step 3, then open this PR with the `release-readiness` label to trigger the sharded mutation gate on the updated matrix; do **not** force-run `composer mutation` locally or add it to `test.yml`.

## Exit checks (fresh-eyes self-review)

- [ ] `GeomagneticModel::evaluate(GeomagneticRequest): GeomagneticEvaluation` and all PR 1 frozen names/invariants are implemented exactly; `alfalaq.geomagnetic_evaluation` 1.0 and `alfalaq.magnetic_heading` 2.0 fixtures validate.
- [ ] `QiblaResult::magneticHeading(mixed $declinationEast)`, true-north `direction`, `toArray()` and every existing golden are byte-identical; no new warning code, status meaning or `unavailable` success outcome.
- [ ] `SHIPPED_SCHEMA_VERSIONS` pin for `alfalaq.magnetic_heading` is updated to the breaking major tag; `AlFalaq\Magnetic\*` stays `reserved`/`external`; core `require` stays `php`-only.
- [ ] No model coefficients, kernel code, clock read, I/O or version bump/tag; `composer ci`, `composer arch`, `composer api-inventory:check`, `composer changelog:check`, `composer validate --strict` and `SchemaDocumentsTest` pass.
