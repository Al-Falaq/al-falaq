# Geomagnetism Contract and Model Placement — Design Spec

- **Status:** Design complete, derived from the accepted ADR; no implementation
  is authorized by this document on its own.
- **Date:** 2026-12-28.
- **Authority:** [ADR — Geomagnetic model API and package architecture](../governance/magnetic-model-placement-and-extension-adr.md),
  `governance.adr.magnetic-model-placement-and-extension.v2`, accepted
  2026-12-28. Independent geomagnetism domain reviewer (named organization):
  **Civil Aviation Authority of Malaysia (CAAM) & Airlines**. Al-falaq reviewer
  / core maintainer/owner (named person): **Azahari Zaman
  (azaharizaman@gmail.com), Core Maintainer**. The separate `al-falaq-reviewer`
  implementation pass runs at the implementation PR. Where a wording detail in
  this spec and the ADR ever diverge, the ADR governs.
- **Companion:** [Project adoption and governance report](../artifacts/2026-12-26-project-adoption-governance-report.md)
  (third amendment and E0–E4 gates), [Release D design](2026-12-21-release-d-advanced-astronomy.md)
  (P2.3 external-only magnetic boundary) and [governance review rule](../governance/README.md).
  This is the implementation-oriented conversion of the accepted ADR; it adds
  no competing policy identity and does not reopen the Release D decisions it
  intentionally supersedes.
- **Delivery scope:** core `Geomagnetism` context and Qibla integration, the
  shared pure-PHP numerical kernel and conformance suite, and the WMM2025
  reference provider. `magnetic-wmmhr2025` and `magnetic-igrf14` are
  **intentionally deferred** from implementation and admission; all three
  placeholder repositories are created and reserved (§5).
- **Release target:** next stable major core release, targeted as `1.0.0`, and
  kernel `1.0.0` — compatibility baselines, not a release date or a
  production-readiness claim.

## 1. Purpose

Release D (P2.3) shipped a scalar declination port
(`ProvidesMagneticDeclination::at(Coordinates, float): MagneticDeclination`) and
a magnetic heading derived from a caller-supplied `MagneticDeclination`. That
contract has no admitted production model yet. Accepted ADR v2 replaces it
before such a model exists, so future model inputs and diagnostics do not
accumulate capability interfaces or force WMM-specific facts onto every model.

The design has three goals:

1. One stable, request-based core port with explicit location, epoch and
   ellipsoid-height inputs, and one complete field evaluation result.
2. A shared numerical kernel below the model packages so the precision-sensitive
   geodetic and spherical-harmonic math has one reviewed implementation.
3. Model-owned coefficients, validity, accuracy and compass guidance, with
   optional assessments represented explicitly and honestly absent when a model
   publishes none.

Repository reservation and model admission stay separate concerns. Reserving a
placeholder repository protects the name; it does not admit a model, publish a
package, or assert any model-specific formula or threshold.

## 2. Frozen constraints and intentional breaks

### 2.1 Constraints carried forward

1. Core stays offline, stateless and zero-runtime-dependency: `require: php >=8.2`,
   `config.platform.php = 8.2.0`, SPL + `\DateTimeImmutable` only; no I/O,
   network, file reads or clock read inside `src/`. Instants, zones and model
   evidence are caller-supplied.
2. `Astro/` remains `@internal`; userland must not import it. Public core types
   live in `src/{Context}/{Role}/` under PSR-4 `AlFalaq\AlFalaq\`, with inline
   docblocks, `declare(strict_types=1)` and PHPStan max + strict-rules clean.
3. No new warning code, status meaning, `unavailable` outcome or
   `applicability_status` semantics for model diagnostics. `unavailable`
   remains a rejected-input documentation state, never a successful outcome.
   Model accuracy and compass guidance are typed optional facts, not statuses.
4. Schema versions remain independent of the Composer version and of the common
   metadata envelope `1.1`. Schema ids follow `SchemaId`'s
   `alfalaq.<domain>(.<payload>)?` grammar with two-part `<major>.<minor>`
   versions; `CalculationSource` ids are lowercase `[a-z0-9][a-z0-9._-]*` and
   digests are lowercase 64-character SHA-256.
5. `AlFalaq\Magnetic\*` stays `reserved`/`external` in the generated public API
   inventory forever. No model class, coefficient or kernel code enters core.
6. Compatibility identities (schema versions, model family + revision,
   coefficient digest, evaluator source) are immutable and independent of
   Composer release numbers. A changed rule, source or validity range receives
   a new immutable revision, never a silent rewrite of an old result.

### 2.2 Intentional breaking changes authorized by ADR v2

The ADR explicitly rejects keeping the v1 port/schema unchanged for
compatibility, because no admitted production model uses it and preserving it
would make later extension more expensive. The core implementation therefore
performs one breaking API and schema release:

| Removed / replaced | Replacement |
|---|---|
| `Qibla\Contracts\ProvidesMagneticDeclination` (`at(Coordinates, float): MagneticDeclination`) | `Geomagnetism\Contracts\GeomagneticModel::evaluate(GeomagneticRequest): GeomagneticEvaluation` |
| `Qibla\ValueObjects\MagneticDeclination` (scalar declination + model id/epoch/range/uncertainty) | `Geomagnetism\ValueObjects\GeomagneticEvaluation` (full NED field + derived quantities + model/data identity + optional typed assessments) |
| `QiblaResult::magneticHeadingWith(MagneticDeclination): MagneticHeading` | `QiblaResult::magneticHeadingFrom(GeomagneticEvaluation): MagneticHeading` |
| `alfalaq.magnetic_heading` `1.0` flat payload | `alfalaq.magnetic_heading` `2.0` with nested evaluation evidence |
| — | new `alfalaq.geomagnetic_evaluation` `1.0` payload |

`QiblaResult::direction` (true-north bearing), `toArray()` (`direction_degrees`,
`distance_km`), the scalar `QiblaResult::magneticHeading(mixed $declinationEast)`
signature and arithmetic (including its `ValidationException` checks) and all
existing prayer, Moon, Hijri and Qibla geodesy goldens stay unchanged. The magnetic heading remains explicitly derived from
`qibla_true_north`, with no rounding of the true-north bearing or its magnetic
sibling.

## 3. Core `Geomagnetism` context

Core owns the request/result contract and the derivation arithmetic; it owns no
geomagnetic model, coefficients, epoch table, accuracy formula or zone scheme.

### 3.1 Driven port

`AlFalaq\AlFalaq\Geomagnetism\Contracts\GeomagneticModel` (short name, no
`Interface` suffix, one `Contracts/` interface):

```php
interface GeomagneticModel
{
    public function evaluate(GeomagneticRequest $request): GeomagneticEvaluation;
}
```

There is one operation. A provider evaluates the complete request; no sibling
`atHeight()` capability interface exists and no non-zero height can be silently
ignored. Core never discovers, auto-loads or requires a provider; consumers
construct the selected model explicitly.

### 3.2 Request value objects (all `final readonly`, validated constructors)

- `GeomagneticRequest` holds `Coordinates $coordinates`, `GeomagneticEpoch
  $epoch` and `GeomagneticHeight $heightAboveEllipsoidKm`. All three are
  required constructor arguments with no implicit height default. A caller who
  wants the ellipsoid surface supplies the named surface value (for example
  `GeomagneticHeight::surface()`), never an omitted argument.
- `GeomagneticEpoch` owns decimal-year construction and its civil-date
  conversion: `fromDecimalYear(float)` and `fromCivilDate(CivilDate)` using
  `year + (dayOfYear - 1) / 365.25`, as documented in the ADR's Interpretation
  row. It exposes the finite decimal year; providers do not reimplement that
  conversion.
- `GeomagneticHeight` is a typed finite height in **kilometres above the WGS84
  ellipsoid (HAE)** — never terrain elevation, `elevationM` (metres used by
  `Prayer`) or mean-sea-level height. Core enforces finiteness only; each model
  declares and enforces its own supported HAE interval. Geoid conversion is out
  of scope.

Core rejects non-finite request values with `ValidationException`. Provider
coverage violations (height or epoch outside the declared interval) are also
rejected with `ValidationException`, never converted into a success status.

### 3.3 Evaluation value objects

- `GeomagneticEvaluation` (`final readonly`, implements
  `SerializesToSchema`) contains:
  - `GeomagneticRequest $request`;
  - a stable lowercase model-family id and an immutable model revision;
  - `CalculationSource $evaluatorSource` (algorithm source with evaluator
    source/version and, when known, range) and `CalculationSource
    $coefficientSource` (generated/official data source with lowercase SHA-256
    digest, range and optional version);
  - local geodetic north/east/down field components in nanoteslas;
  - `?DeclinationAccuracy $declinationAccuracy`;
  - `?CompassZoneAssessment $compassZoneAssessment`.

  Core derives, from the NED components and never from duplicated provider
  fields, east-positive `declinationDegrees` (`atan2(E, N)`),
  `inclinationDegrees` (`atan2(D, H)`), horizontal intensity
  `H = sqrt(N² + E²)` and total intensity `F = sqrt(N² + E² + D²)`. Non-finite
  inputs or a degenerate `H = 0` that cannot yield a declination raise
  `ValidationException`; they never produce `NaN`, `status`,
  `applicability_status` or `unavailable`.

- `DeclinationAccuracy` (`final readonly`) states the measured quantity, unit,
  metric/basis id, numeric value and supporting `CalculationSource`. A model
  with no citable declination-accuracy estimate returns `null` on the
  evaluation. `0.0` remains an ordinary numeric value and never means unknown.
  Callers cannot invent an accuracy estimate inside core.

- `CompassZoneAssessment` (`final readonly`) carries a scheme id and a
  scheme-defined zone id. It is not a status. The zone vocabulary is not a
  closed core enum: a new scheme can add stable zone ids without changing core
  status or warning vocabularies. `null` means the model does not declare a
  zone scheme. Including horizontal intensity in the evaluation lets a consumer
  inspect the measurement a scheme classified.

Model identity distinguishes the stable family id from the immutable revision.
Serialized evaluations carry the coefficient-data digest and evaluator
source/version through `CalculationSource` values, so a stored magnetic heading
identifies the exact model data and evaluator that produced it; a Composer
package version alone is not provenance. `CalculationSource::algorithm()` permits
a `null` version; in that case the immutable model revision identifies the
evaluator revision, and no extra non-null version constraint is imposed.

## 4. Qibla integration and payload schemas

`QiblaResult::magneticHeadingFrom(GeomagneticEvaluation $evaluation):
MagneticHeading` delegates east-positive subtraction and angle unwinding to the
existing `magneticHeading(mixed $declinationEast)` / `Angle::normalized()` path and stores the
`GeomagneticEvaluation` on the returned `MagneticHeading`. The compact
scalar-declination operation and the true-north `direction` stay separate and
clearly named.

Two versioned schemas ship together in the core major release:

| Schema id | Version | Shape |
|---|---|---|
| `alfalaq.geomagnetic_evaluation` | `1.0` | Request (coordinates, decimal-year epoch, explicit HAE), model family + immutable revision, evaluator and coefficient `CalculationSource` objects, NED nanotesla components, core-derived declination/inclination/H/F, and `declination_accuracy` / `compass_zone_assessment` as explicit `null` or typed objects. No `status`, `applicability_status` or `unavailable` key. |
| `alfalaq.magnetic_heading` | `2.0` | `heading_degrees`, `heading_reference: "magnetic"`, `derived_from: "qibla_true_north"`, and a nested `evaluation` carrying the full `alfalaq.geomagnetic_evaluation` evidence. No rounded bearing, no flat v1 `model_id` / `epoch` / `valid_range` / `uncertainty_degrees` keys, and no status keys. |

`MagneticHeading::schemaId()` returns `alfalaq.magnetic_heading` at `2.0`;
`GeomagneticEvaluation::schemaId()` returns `alfalaq.geomagnetic_evaluation` at
`1.0`. Both implement `SerializesToSchema`; `toArray()` is the only serializer
and wrappers reuse it verbatim.

Checked-in schema documents under `docs/schemas/` and their `valid` / `invalid`
fixtures must cover: an evaluation with accuracy and compass assessment, an
evaluation with both absent (`null`), a magnetic heading containing the nested
evaluation evidence, and invalid cases for **JSON-representable** violations —
degenerate `H = 0` NED, implicit height (omitted key), status-like keys, and
missing model/data identity. Non-finite numeric inputs (`NaN`, `INF`) have no
JSON representation and are rejected by direct constructor tests in PR 2, not
by JSON fixtures.

## 5. Repository boundaries and reservation status

Dependency direction (from the ADR §2):

```text
al-falaq/al-falaq
  public Geomagnetism request/result/port; Qibla heading arithmetic
  runtime require: php >= 8.2 only
           ▲
           │ implements GeomagneticModel; uses shared numerical kernel
           │
al-falaq/magnetic-wmm2025 ─┐
al-falaq/magnetic-wmmhr2025 ├── one model per repository
al-falaq/magnetic-igrf14 ───┘
           │
           ▼
al-falaq/geomagnetic-kernel
  pure numerical primitives; no model coefficients or policy
```

All three model placeholder repositories are created and reserved under the
`Al-Falaq` GitHub organization as empty name reservations (verified empty on
2026-12-28, default branch `main`):

| Repository | Role in this spec | State |
|---|---|---|
| [`Al-Falaq/magnetic-wmm2025`](https://github.com/Al-Falaq/magnetic-wmm2025) | First reference provider for the shared evaluator; admission record prepared and CI-validated against commit-pinned core/kernel checkouts, with final admission/publication gated by the compatibility matrix and stable tags (§7) | Created and reserved; empty placeholder |
| [`Al-Falaq/magnetic-wmmhr2025`](https://github.com/Al-Falaq/magnetic-wmmhr2025) | **Intentionally deferred**; queued higher-degree model with its own future admission record | Created and reserved; empty placeholder, no package, coefficients, vectors or release |
| [`Al-Falaq/magnetic-igrf14`](https://github.com/Al-Falaq/magnetic-igrf14) | **Intentionally deferred**; queued epoch-interpolation model whose accuracy and compass assessment may be absent | Created and reserved; empty placeholder, no package, coefficients, vectors or release |
| `Al-Falaq/geomagnetic-kernel` | Shared pure-PHP numerical kernel + development-only conformance suite | Proposed repository; no code until the API design review gate settles the kernel boundary |

Reservation is name protection only. The deferred repositories do not depend on
`magnetic-wmm2025` (the queue is an evidence-work sequence, not a package
dependency chain), do not appear as shipped core classes, and do not receive an
admission record in this work. Each is admitted only when its own eight-field
record, pinned source/digest, official vectors, independent cross-check and
conformance run pass. Admitted model packages target core `^1.0.0` and a stable
`al-falaq/geomagnetic-kernel` release; no model package ships against the
superseded `^0.9.0` additive contract. Revisit in-core model placement only
through a new ADR.

`al-falaq/magnetic-declination` (`v0.1.0`,
`AlFalaq\Magnetic\Example\ExampleDeclinationProvider`) stays a retired research
preview: mark it abandoned/delisted, remove it from normal package discovery,
preserve its immutable tag and commit for audit, and clearly label the example
synthetic. It is never installed as a real model provider.

## 6. Shared kernel and conformance suite

`al-falaq/geomagnetic-kernel` is a first-party pure-PHP package used by model
packages, never by core. It owns reusable geodetic/geocentric conversion and
spherical-harmonic field evaluation primitives, including supported
degree/order and coefficient normalization machinery. It owns no model
coefficients, model epochs, validity decisions, compass zones, accuracy claims,
model identities or wire schemas.

The kernel repository also publishes a reusable development-only conformance
suite for the core request/result contract. Third-party providers may implement
`GeomagneticModel` with their own evaluator, but can run the same suite.
Kernel and core have independent semantic versioning and must reach stable
`1.0.0` tags with a passing compatibility matrix before any model package is
published. First-party model packages declare core `^1.0.0` and a stable kernel
constraint (never the superseded `^0.9.0` additive contract) and validate
against commit-pinned core/kernel checkouts before those tags exist; final
admission/publication waits for the matrix and tags (§7). Third-party providers
may use their own evaluator without a kernel dependency.

## 7. Evidence and model admission

Per the ADR, model-specific formulas, thresholds, coefficient epochs, validity
ranges and official comparison vectors belong in each model's own admission
record — **not** in this architecture design spec. The WMM2025 reference
provider's admission record pins the exact source file and SHA-256 digest,
declares its supported epoch and HAE interval, supplies official and independent
vectors, and provides dated sources for any accuracy or compass-zone assessment
it declares. A model with no citable accuracy estimate declares `null` rather
than inventing an uncertainty or borrowing another model's semantics.

Evidence gates, in order:

1. **API design review (before core/kernel implementation):** settle public type
   names, constructor invariants, exact evaluation and heading schema shapes,
   and `CalculationSource` identity rules described in §3–§4.
2. **Named domain reviewer sign-off (`Civil Aviation Authority of Malaysia
   (CAAM) & Airlines`, per ADR §6):** review units, NED signs, geodetic
   conversion, height datum, epoch semantics and every model-specific accuracy
   statement. Model-specific accuracy statements are not accepted without this
   sign-off and a dated citable source.
3. **Core contract gate:** request units and invariants, NED sign conventions,
   field-derived declination/intensity consistency, exact model/data identity,
   and Qibla magnetic-heading derivation; `composer ci`, `composer arch`,
   `composer api-inventory:check`, and schema validation for both schemas.
4. **Kernel gate:** official and independent field vectors across representative
   degree/order, epoch, height and polar cases; kernel contains no coefficients
   or model policies.
5. **Model admission gate (per package):** eight-field admission record, pinned
   source digest verification, official vectors, independent cross-check,
   coverage-boundary cases, and shared conformance suite run.

Core `1.0.0` and kernel `1.0.0` are compatibility baselines, not release dates
or production-readiness claims. A provider may be implemented and CI-validated
against commit-pinned core/kernel checkouts before those tags exist, with its
admission record held conditional; no model package is published until both
interfaces have stable tags and a passing compatibility matrix.

## 8. Registration and documentation sync at implementation

The core breaking release must update every generated or checked-in register in
the same commit as the code, including:

- `tools/generate_api_inventory.php`: register `alfalaq.geomagnetic_evaluation`
  `1.0`, move `alfalaq.magnetic_heading` from `1.0` shipped to `2.0` **and**
  update `SHIPPED_SCHEMA_VERSIONS` (currently
  `'alfalaq.magnetic_heading' => 'v0.8.0'`) to the breaking major tag so the
  generated `shipped_in` is not pinned to `v0.8.0`; remove the superseded
  `ProvidesMagneticDeclination` / `MagneticDeclination` class rows, add the
  `Geomagnetism` context class rows, and keep `AlFalaq\Magnetic\*`
  `reserved`/`external`. Regenerate `docs/artifacts/public-api-inventory.json`
  and verify `composer api-inventory:check`.
- `tests/SharedKernel/SchemaDocumentsTest.php`: update the version expectations
  in `testSchemaVersionsStayIndependent` for `alfalaq.magnetic_heading` `2.0`
  and `alfalaq.geomagnetic_evaluation` `1.0`, add fixtures and live-payload
  validation for both, and migrate the magnetic-heading live test.
- Tests and fixtures that import `MagneticDeclination` or
  `magneticHeadingWith()`, including `tests/Qibla/MagneticDeclinationTest.php`,
  `tests/Qibla/MagneticHeadingTest.php`, `tests/Qibla/QiblaResultTest.php`,
  `tests/SharedKernel/SchemaDocumentsTest.php` and
  `tests/Goldens/Validation/ReleaseDProducerFactsTest.php`.
- Contributor and current published guides (`AGENTS.md`, `docs/README.md`,
  `docs/qibla.md`, `docs/integrations.md`, `docs/user/qibla.md`,
  `docs/user/api-reference.md`, `docs/user/integration.md`,
  `docs/user/migration.md`, `docs/user/calculation-metadata.md`,
  `docs/user/compatibility.md` — widening its public-API context list to
  include `Geomagnetism`), plus `README.md`, `ARCHITECTURE.md`, `CONTEXT.md`,
  `CHANGELOG.md` and the regenerated `docs/user/changelog.md`. Versioned
  `docs/user/vX.Y.Z/**` snapshots and historical design/plan documents remain
  immutable records of their own releases.

## 9. ADR compliance traceability

| Accepted ADR v2 clause | Design spec |
|---|---|
| Identifier / status / named reviewers (accepted 2026-12-28) | Header |
| Interpretation (WGS84 geodetic, HAE km, `year + (dayOfYear - 1) / 365.25`, NED nT, east-positive declination, optional typed assessments) | §3.2, §3.3 |
| Scope and explicit non-scope | §2.1, §3, §5, §6 |
| Alternatives / dissent (reject sibling `atHeight`, duplicated evaluators, umbrella repo, in-core model, required uncertainty, v1 compatibility) | §1, §2.2, §3.1, §5, §6 |
| Vectors (core contract, kernel suite, per-model admission, schema examples) | §4, §7 |
| Reviewers (named organization + named person; `al-falaq-reviewer` separate) | Header |
| Migration (`GeomagneticModel::evaluate`, evaluation-based heading, schema `1.0` / `2.0`, core `1.0.0` and kernel `1.0.0` baselines) | §2.2, §4, §7, §8 |
| §1 Decision (request/result types, derived quantities, nullable accuracy/zone, model identity, Qibla consumption) | §3, §4 |
| §2 Dependency and ownership boundaries | §5, §6 |
| §3 Model package set, admission, deferred queue and reserved names | §5, §7 |
| §4 Alternatives and trade-offs | §1, §2.2, §5, §6 |
| §5 Consequences and controls (risk table) | §2.1, §3.3, §5, §7 |
| §6 Acceptance and implementation gates | Header, §7, §8 |

## 10. Related records

- [Accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md)
  — binding policy decision; this spec is its design conversion.
- [Project adoption and governance report](../artifacts/2026-12-26-project-adoption-governance-report.md)
  — dated third amendment, E0–E4 gates and Release F governance recommendations.
- [Release D design](2026-12-21-release-d-advanced-astronomy.md) — P2.3
  external-only magnetic boundary that ADR v2 intentionally replaces at the
  contract level while preserving its core model-free policy.

## 11. Implementation plans

One plan per PR, in dependency order:

1. [PR 1 — API design review and contract freeze](../plans/2026-12-28-magnetism-pr1-api-design-review.md) (core, docs only).
2. [PR 2 — Core `Geomagnetism` contract, Qibla integration and schemas](../plans/2026-12-28-magnetism-pr2-core-contract-and-schemas.md) (core).
3. [PR 3 — Shared numerical kernel](../plans/2026-12-28-magnetism-pr3-shared-kernel.md) (`al-falaq/geomagnetic-kernel`).
4. [PR 4 — WMM2025 reference provider and admission record](../plans/2026-12-28-magnetism-pr4-wmm2025-provider.md) (`al-falaq/magnetic-wmm2025`).
5. [PR 5 — Compatibility matrix, preview retirement and deferred reservation verification](../plans/2026-12-28-magnetism-pr5-compatibility-and-preview-retirement.md) (core + `al-falaq/magnetic-declination`).
