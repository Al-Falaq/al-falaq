# P2 — Astronomical Capability, Performance and Compatibility — Design Spec

- **Status:** Design complete and ready to freeze. No implementation is authorized
  by this document.
- **Date:** 2026-12-04.
- **Source:** `docs/artifacts/2026-11-11-project-improvement-report.md`, P2
  workstreams 13–20, decisions 2/3/5/6, and the Release A/D roadmap.
- **Companion:** [2026-12-04-p1-global-support-and-interoperability.md](2026-12-04-p1-global-support-and-interoperability.md).
  Its frozen register (§11) is an input to this spec, especially for P2.6.
- **Release target:** P2.6 is the only P2 unit in Release A and is the next
  implementation slice. P2.1–P2.4 follow in Release D; P2.5 belongs with
  Release C's batch work.
- **First executable unit:** P2.6, after these two specs are frozen. The rest is
  designed here but not authorized for implementation.

## 1. Purpose

P0 fixed the trust vocabulary, P1 fixes the global edge and interoperability
vocabulary. P2 does two different things:

1. **Capability expansion** (P2.1–P2.5): configurable models, richer Moon and
   Qibla outputs, additional jurisprudence profiles, and caller-owned caching.
   Each of these consumes a P1 identifier rather than inventing a parallel one.
2. **Compatibility closure** (P2.6): the public API inventory and the
   compatibility/deprecation policy. This is the Release A exit gate and must be
   implementable *now*, while P1 and the rest of P2 are still designs.

The sequencing requirement is explicit: P2.6 must honor the P1 spec without
waiting for P1 code. It does that by registering P1's reserved identifiers as
design-time facts (§9), by generating the inventory from namespaces rather than
a hard-coded class list, and by writing a compatibility policy that classifies
future P1 additions before they exist.

## 2. Frozen constraints

All P1 constraints (`docs/design/2026-12-04-p1-global-support-and-interoperability.md`
§2) carry forward. In particular:

1. Zero-dependency, offline, stateless core; no clock read or I/O in `src/`.
2. UTC-first math; `CivilDate` 1900–2100 unchanged; `forZone()` representation-only.
3. No legacy signature, result, exception, golden row, warning code, status
   meaning, schema `1.1`, ledger `1.0`, or method-enum change.
4. No new warning codes or status meanings without an ADR; additive schema keys
   are a minor bump, and a removal, rename, unit or meaning change is major with
   an ADR. Typed exceptions remain for invalid requests and no-result cases.
5. `Astro/` stays `@internal`; the `SolarDayEngine`/`MeanSolarCalculator` seam is
   unchanged. New internal adapters may need a P0.4 allow-list entry in the same
   commit that introduces them, with a reason.
6. Model options must never appear more precise than their input data. Defaults
   stay byte-for-byte identical; a new model revision gets a new identity.
7. Numeric or policy output changes need a before/after comparison, an ADR, a
   golden explanation and a changelog entry — even when the PHP API is compatible.
8. Compatibility identities (schema, profile, dataset, model revision) are
   independent of the Composer version and immutable once published.
9. There are three distinct version namespaces (P1 §9): wrapper
   `envelope_version = 1.0`, per-payload `schema_version` (start `1.0`; additive
   key = minor bump, removal/rename/unit/meaning = major with ADR), and the
   shipped common provenance envelope `1.1`, which does not move.

## 3. P1 identifiers consumed by P2

The P1 register is authoritative. This table states which identifier each P2
workstream consumes, so P2.6 can classify every future addition once.

| P2 unit | Consumes from P1 | Why it must not invent a parallel identity |
|---|---|---|
| P2.1 models | `alfalaq.metadata` `1.1` assumptions map; `moon.delta-t.espenak-2005-2050` source id; P1 §11 model-revision treatment; `SharedKernel\Contracts` port style | New model ids join the existing source registry; applicability assumptions use existing scalar keys |
| P2.2 Moon | `alfalaq.moon.geometry` `1.0`, `alfalaq.moon.evaluation` `1.0`, `DecisionKind::OBSERVATION`, P1.7 export schemas | Rich outputs are new payloads under P1.6, not edits to `CrescentGeometry` |
| P2.3 Qibla | `alfalaq.qibla.outcome` `1.0`, `heading_reference=true_north`, `AlFalaq\Magnetic\<Model>` namespace, P1 §11 package treatment | A magnetic adapter is an optional package; the true-north result is immutable |
| P2.4 profiles | `prayer.profile.<namespace>.<name>.v<int>` and legacy aliases (P1 §7/§11), P1 §2.6 ADR gate | New jurisprudence is a profile revision, never a new `CalculationMethod` case |
| P2.5 caches/batch | `alfalaq.prayer.timetable` `1.0`, profile id, dataset id, schema ids from P1 §9, `LocalDateContext` | Cache keys and batch rows must carry the same identities as the results they describe |
| P2.6 inventory/policy | the entire P1 §11 register plus P2 §10 below | The generated inventory seeds from design-time identifiers while code is absent |

## 4. P2.1 — Solar, atmospheric and ΔT models

### Current seam

`MeanSolarCalculator`, `CrescentEphemeris` and `DeltaTProvider` encode model
constants internally. Moon already accepts a direct `?float $deltaTOverride`.
Applicability documents `refraction_model=standard`, `pressure_hpa=1010`,
`temperature_c=10`, caller elevation and the ΔT calibrated span `2005..2050`.

### Frozen design

Before code, the owner inventories every model constant, unit and validity
statement in `docs/prayer.md`, `docs/moon.md` and `docs/hijri.md`; that inventory
is an ADR, not a code change.

| Type | Namespace | Status |
|---|---|---|
| `ObservationConditions` | `SharedKernel\ValueObjects` | New immutable input value object |
| `RefractionModel` | `SharedKernel\Contracts` | New driven port (short name) |
| Model adapters | `Astro\Strategies` | Internal adapters; P0.4 allow-list as needed |
| `DeltaTProvider` | `Moon\Contracts` | New public driven port |
| `DeltaTValue` | `Moon\ValueObjects` | New value object: seconds + source id + range + applicability |

`ObservationConditions::standard()` reproduces today's behavior exactly and is
the default everywhere. It carries `pressureHpa`, `temperatureC`,
`horizonDipDeg`, `refractionModelId` and `solarRadiusArcmin`, all validated
finite and in documented ranges. Existing measurements already record these as
applicability assumptions, so adding model options does not change the
`Applicability` wire shape; new assumption keys are additive scalar entries.

`RefractionModel::correctionDegrees(float $trueAltitudeDeg, ObservationConditions): float`
returns a correction, never an instant. Adapters are selectable through opt-in
service factories such as `PrayerTimesCalculator::withObservationConditions()`;
`default()` is unchanged. Every model id is a new registered source,
`solar.refraction.<model>`, `solar.horizon-dip`, `solar.radius.<convention>`.

The ΔT seam evolves from an internal helper into a documented provider:

- `Moon\Contracts\DeltaTProvider::forDecimalYear(float): DeltaTValue`.
- The existing internal polynomial adapter keeps
  `moon.delta-t.espenak-2005-2050` with range `2005..2050` and its own revision
  id `moon.delta-t.espenak-2005-2050.v1`.
- `CrescentCalculator::withDeltaTProvider()` is opt-in; the direct
  `?float $deltaTOverride` remains for deterministic tests and reproduction.
- Historical table + bounded deterministic extrapolation; a year outside the
  defined computational range throws a typed exception. Extrapolation uses the
  existing `ModelApplicability` state `extrapolated`, never a new warning.
- Update policy: named revision, source manifest with SHA-256 digest, stated
  historical/future intervals, no network access by default, and deprecation of
  old revisions per P2.6.

**Naming and layering.** `Moon\Contracts\DeltaTProvider` is a new short-named
driven port; the internal `Astro\Services\DeltaTProvider` keeps its class name
and is aliased at the call site (`use ... as EspenakDeltaT`) so the two short
names never share one import block (the AGENTS.md PHP fatal gotcha).
`Moon\ValueObjects\DeltaTValue` carries only scalar id/version/range/seconds and
applicability facts and never imports `Astro`. Any new public-signature seam
that exposes an engine type needs a P0.4 allow-list entry with a reason in the
same commit.

Every option needs boundary tests, independent/reference vectors where the P0.3
ledger has an accepted family, and a documented list of which outputs it can
affect. No default numeric output changes.

## 5. P2.2 — Rich Moon outputs and observation workflow

### Current seam

`CrescentGeometry` already carries altitude, elongation, age, lag, azimuth,
illumination, ARCV and width; `CrescentVerdict` carries one criterion's score and
zone. Evaluation already reports `DecisionKind::OBSERVATION`.

### Frozen design

New outputs are **new payloads** with new P1.6 schema ids, not edits to the two
existing value objects.

| Type | Namespace | Schema id (reserved in §10) |
|---|---|---|
| `SkyPosition` | `Moon\ValueObjects` | `alfalaq.moon.sky_position` |
| `ConjunctionEvent` | `Moon\ValueObjects` | `alfalaq.moon.conjunction` |
| `MoonsetDiagnostics` | `Moon\ValueObjects` | `alfalaq.moon.moonset_diagnostics` |
| `IlluminationSample`, `MoonSeries` | `Moon\ValueObjects` | `alfalaq.moon.series` |
| `ObservationReport` | `Moon\ValueObjects` | `alfalaq.observation_report` |

Services (`ConjunctionCalculator`, `TopocentricPositionCalculator`,
`MoonsetDiagnosticsCalculator`, `SeriesCalculator`) are `final`, explicit-injection,
`default()` factories, and are separated from the four policy evaluators. Each
new field declares: reference frame (apparent geocentric vs topocentric), time
scale (UTC for instants, TT for ephemeris input), sampling interval, horizon and
atmosphere assumptions, and its null/undefined behavior. The existing
`crescent_criterion_is_not_observation` warning and `DECISION_REQUIRED` status
are the only decision vocabulary — there is no universal `visible: true|false`
abstraction and no new warning code.

An `ObservationReport` is caller-provided evidence with source, time, location
and criterion context. It is data, never a claim generated by the library, and
it never upgrades a criterion into an authority announcement. Characterization
fixtures, degenerate polar cases and the four-way distinction (geometric result,
visibility category, local observation, authority announcement) are mandatory.

## 6. P2.3 — Qibla uncertainty and magnetic heading

### Current seam

The spherical and WGS84/Karney paths are separate and golden-tested.
`QiblaResult::magneticHeading(mixed $declinationEast)` accepts and normalizes a
caller number. Applicability already records `heading_reference=true_north`,
`magnetic_declination_degrees=null`, and defers near-antipodal diagnostics.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `QiblaDiagnostics` | `Qibla\ValueObjects` | New value object; additive metadata key `diagnostics` |
| `MagneticDeclination` | `Qibla\ValueObjects` | New value object (degrees east-positive, model id, epoch, range, uncertainty) |
| `ProvidesMagneticDeclination` | `Qibla\Contracts` | New driven port |
| `MagneticHeading` | `Qibla\ValueObjects` | Distinct result object; new schema id |
| Adapters | `AlFalaq\Magnetic\<Model>` | Optional package from P1 §3 |

`QiblaResult::direction` remains the true-north geodetic answer and is never
overwritten. `magneticHeading()` keeps its exact signature and behavior.
`magneticHeadingWith(MagneticDeclination $declination): MagneticHeading` is the
new opt-in path; it records the model id, epoch, validity range and uncertainty
and is always identified as a magnetic heading, never as "the Qibla bearing".

`QiblaDiagnostics` reports convergence/near-antipodal diagnostics, documented
bearing precision and rounding. It is an additive key in
`alfalaq.qibla.outcome`, so that payload schema bumps `1.0` → `1.1` (minor;
consumers ignore unknown keys). The common provenance envelope stays `1.1`, and
the result shape `direction_degrees`/`distance_km` is not redefined. Missing or out-of-range model data and an invalid epoch are typed
exceptions — `unavailable` remains a documentation state only and never appears
in a successful outcome. Tests cover sign convention, epoch, missing/out-of-range
data, pole/near-antipodal cases, rounding and the existing Makkah-self clamp.
Compass calibration is documentation in an integration package, not a library
feature.

## 7. P2.4 — Additional jurisprudence profiles

This is policy research before code. For every candidate: primary or authoritative
source, translated interpretation, geographic and effective scope, exact numeric
rules, disputed alternatives and test vectors. The ADR must classify the
difference as a Fajr/Isha angle, fixed-minute convention, Asr shadow rule,
safety margin, imsak boundary, Ramadan rule or high-latitude policy.

New rules are expressed as values in a `CalculationProfile` revision
(`prayer.profile.<namespace>.<name>.v<int>`) or as a new driven port plus
adapter reviewed in the same ADR. A new `CalculationMethod` enum case is not the
shortcut: it would break the frozen 19-case surface. A profile without a source
or indistinguishable from an existing preset stays a documented extension
recipe. No profile silently overrides caller adjustments or jurisdictional
choices (P1 §7).

## 8. P2.5 — Caches and batch APIs

### Current seam

`TimetableService::monthly()` loops over the single-day source of truth and
returns a list of schedules. No cache exists.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `CacheKey` | `SharedKernel\ValueObjects` | Deterministic SHA-256 of a canonical key record |
| `CalculationCache` | `SharedKernel\Contracts` | New driven port; caller-owned implementation |
| `BatchTimetableService` | `Prayer\Services` | New `final` service with `default()` |

The core provides no static and no global cache. A cache is caller-owned through
`CalculationCache::get(CacheKey): mixed` / `put(CacheKey, mixed): void`; a caller
may implement it immutably if desired. The key record includes coordinates,
elevation, date, model/engine id, ΔT inputs, calendar/profile/dataset ids, **a
canonical snapshot of every result-affecting `CalculationParameters` field**
(the stable `CalculationParameters::toArray()` shape: method, Madhab, Fajr angle,
Isha and Maghrib rules, high-latitude and polar rules, offsets, Ramadan flag,
elevation and both adjustment layers), and any locale or display policy that
affects a result, plus the schema ids from P1 §9. "All adjustments" alone is
not enough: two requests with different custom Fajr angles must not share a key.
A profile id does not replace this snapshot, because caller layers still apply
on top of it. For instant-dependent Moon results (§5), the key record also
includes the **full UTC sampling instant and the sampling interval** where one
applies: a bare civil date is not enough to distinguish two sky-position samples
on the same date. A result whose value changes with an instant that is absent
from the key must not be cached; the caller supplies that instant explicitly.
Cache *key* formatting is an internal detail; the key *inputs* are public
vocabulary that P2.6 must not rename.

`BatchTimetableService` delegates **per day inside its own loop** to the
single-day `PrayerTimesCalculator::calculateWithMetadata()` — the source of
truth — not to `TimetableService::monthlyWithMetadata()`. A catch around the
whole-month call could not recover earlier rows or reach later days; a
per-day delegate can. Global validation (month, coordinates,
parameters/profile validation) happens before the loop and throws; the existing
`monthlyWithMetadata()` behavior is unchanged. It defines ordering (location,
then date), bounded memory, and partial failure as a per-row outcome rather
than a whole-batch exception. Because the shipped `PrayerTimesCalculator::run()`
throws `UndefinedScheduleException` (and `AstronomicalException` when Asr is
undefined), **the batch service catches those two per-day exceptions around
each day's call**.

A no-result day produces a `BatchRow` with `date`, requested location,
`outcome: null` and a `failure` fact carrying the exception identity. Its
coordinates, date and active polar rule come from **the batch's own loop inputs
and parameters** — not from exception members: `UndefinedScheduleException`
exposes matching public fields, but a plain `AstronomicalException` (undefined
Asr) carries only a message. For an Asr failure the recorded rule is the polar
rule that was active in the supplied parameters, or `null` when no polar rule
applied. The failure row carries **no `CalculationStatus`, no applicability
block and no new status**: the frozen P0 rule says
`unavailable` is a documentation state for rejected inputs with *no* successful
outcome and *no* serialized applicability block, while `INDETERMINATE` means
available outputs are still returned. Successful rows keep the frozen
`CalculationStatus`/`ApplicabilityState` vocabulary unchanged; single-day and
monthly services keep their throwing behavior. `BatchRow` gets its own P1.6
schema id in §10. Tests cover hit equivalence, collision resistance for
materially different parameters, immutability/mutation assumptions and
concurrent-read assumptions. Benchmark cold and warm single-day, month, year,
multi-location, Moon, Qibla and Hijri paths before and after; keep the loose CI
tripwires and the aspirational product budgets separate.

## 9. P2.6 — Public API inventory and compatibility policy

This is the section that gets implemented next. It follows report decision 5
and replaces no existing design decision.

### 9.1 Inventory decision

Keep the readable hand-authored `docs/user/api-reference.md`. Add a generated,
checked-in inventory artifact `docs/artifacts/public-api-inventory.json`
(schema `1.0`) produced by `tools/generate_api_inventory.php` and checked by a
new `composer api-inventory:check` script plus `ArchApiReferenceTest`. Do not
replace usage guidance with reflection output.

The inventory has three sections:

1. `classes` — FQCN, role (`Contracts`, `Services`, `Strategies`, `ValueObjects`,
   `Enums`, `Exceptions`, `Traits`, root facade), namespace, key members and
   the package version in which it first appeared.
2. `schemas` — every P1 §9 schema id and version, plus P2 §10 ids as they ship.
3. `reserved_identifiers` — seeded from P1 §11 and P2 §10 with `owner_spec`,
   `first_version`, `kind`, `scope` and a note, and with the **status the
   register actually assigns**: already-shipped facts (`uqu`, `alfalaq.metadata`,
   `warning_codes.frozen`, `calculation_status.frozen`, and the 18 legacy profile
   aliases; `NONE` has no defaults and no alias) are `shipped` from day one;
   every other row is
   `reserved`. When a workstream ships, the same commit flips its rows to
   `shipped` and adds the class/schema entries.

This inventory **supersedes only the class-inventory part** of the P0.4
design spec's deferral row ("serializable public types in a reference/schema
inventory — deferred to P1.6"). It is a public API/class inventory with a list
of reserved schema ids; it is not a schema inventory and performs no
serializable-type `toArray()` check. That part of the deferral **still stands**
and belongs to P1.6. `docs/design/2026-12-04-executable-architecture-conventions.md`
is left unchanged; this paragraph is the reconciliation.

**Report item 19 is already half-delivered in the tree.** `CalculationParameters`
ships one validated copy mechanism: a `private copyWith()` with 14 named
parameters that all `with*()` methods delegate to, backed by `HasWithersGuard`
and `ValidatesFinite`. No wither refactor is authorized in P2.6 — it would be
churn on already-shipped code. The remaining half of item 19 is the generated
inventory specified here. The inventory's `first_version` field is sourced from
`CHANGELOG.md` and git tags, never inferred from `LibraryVersion`.

### 9.2 Compatibility policy decision

- SemVer for the Composer package. Public API = documented classes, method
  signatures, enum cases, exception guarantees and documented calculation
  semantics. Additive PHP API = minor; removal, signature incompatibility or
  unannounced semantic change = major.
- Deprecate for at least one minor release and provide a migration note before
  removal. `Astro/` is never promotable without a major release and an ADR.
- JSON schemas, profile ids, dataset ids and model revisions version
  independently of the package. A changed rule/source/range gets a new identity.
  Generated data artifacts carry SHA-256 digests and source manifests.
- Numeric-output bug fixes require source evidence, changed-vector review and a
  changelog entry even when the API stays compatible. Corrected goldens are
  linked to both.
- PHP support follows `AGENTS.md` (8.2/8.3/8.4 matrix); the `config.platform.php`
  pin must stay.
- `docs/user/compatibility.md` is the published policy page; it is wired into
  `docs_site/astro.config.mjs` and regenerates the changelog snapshot normally.

### 9.3 Forward-compatibility with P1 — the mandatory gates

These are the concrete ways P2.6 honors the P1 spec while P1 is unimplemented:

1. **Seed from design, not code.** The inventory's `reserved_identifiers`
   section is populated from P1 §11 and P2 §10 before any of those classes
   exist. It is a design-time fact, not a reflection result.
2. **Namespace-driven generator.** The generator discovers public classes by
   scanning `src/` namespaces, never a hard-coded class list. The existing
   `ArchApiReferenceTest` floors of 80 are **not raised**, and no new floor or
   expected count encodes P1/P2 class counts; missing reserved namespaces are
   skipped, while a *present but undocumented* class always fails.
3. **Two-way plus reserved check.** `ArchApiReferenceTest` keeps the existing
   documented↔discovered bidirectional check and gains a third rule: a reserved
   identifier that now exists must be documented and `shipped` in the same
   commit. Non-vacuity probes: a synthetic reserved class is detected when
   present, and a shipped-but-undocumented class is detected.
4. **Policy forward declarations.** The compatibility page states that future
   classes under the reserved namespaces, new schema ids, profile revisions,
   dataset revisions and the facade are *additive minor* changes; consumers must
   ignore unknown keys; renaming or removing a reserved identity is *major* and
   needs an ADR.
5. **No premature ownership.** P2.6 registers P1's schema ids but never bumps,
   renames or version-authors them; P1.6 owns schema content. `WarningCode`,
   `CalculationStatus`, `CalculationMetadata` schema `1.1`, the validation
   ledger `1.0` and all legacy results are untouched.
6. **Migration fixtures designed now.** One additive example (a new reserved
   profile/schema id), one deprecated example and one breaking example are
   specified as test cases in the P2.6 plan. The additive fixture deliberately
   names a P1 reserved id so P1 implementers know exactly what to add.
7. **Single source of truth.** The inventory is generated by one command,
   validated in CI, and `docs/user/api-reference.md` is checked against it for
   completeness. A schema change requires a compatibility classification and a
   changelog entry in the same commit.
8. **Optional packages are documentation-only in the core inventory.** The
   generator scans only `AlFalaq\AlFalaq\*`; reserved external namespaces
   (`AlFalaq\Locale\*`, `AlFalaq\Data\Hijri\*`, `AlFalaq\Export\*`,
   `AlFalaq\Cli\*`, `AlFalaq\Bridge\*`, `AlFalaq\Magnetic\*`) are seeded as
   `status: reserved, scope: external` so a missing optional package is never a
   core gate failure. They become enforced only in their own package tests.

### 9.4 Verification for this slice

`composer api-inventory:check`, `composer arch`, `composer changelog:check`,
`composer ci`, `composer validate --strict`. The `api-inventory:check` script is
added to `composer.json` **and** wired into the PHP 8.4 quality job in
`.github/workflows/test.yml` (next to `changelog:check`); `composer ci` alone is
not enough because CI runs the individual commands. No numeric golden, warning
code, status meaning, schema version or `src/` behavior change is permitted in
P2.6. No tag or GitHub Release is created by this slice.

## 10. P2 reserved identifier register

Seeded into the P2.6 inventory alongside P1 §11.

| Identifier family | Grammar / value | First version | Owner | P2.6 treatment |
|---|---|---|---|---|
| `SharedKernel\ValueObjects\ObservationConditions` | FQCN | package minor | §4 | Additive minor; default reproduces current behavior |
| `SharedKernel\Contracts\RefractionModel` | driven port | package minor | §4 | Additive contract; adapters internal |
| Model source ids | `solar.refraction.<model>`, `solar.horizon-dip`, `solar.radius.<convention>` | `v1` | §4 | Immutable ids; a changed model → new revision |
| ΔT provider port and value | `Moon\Contracts\DeltaTProvider`, `Moon\ValueObjects\DeltaTValue` | package minor | §4 | Additive; direct override preserved |
| ΔT revision | `moon.delta-t.<model>.v<int>` | `v1` | §4 | Immutable; digest and range in manifest |
| Moon payload schemas | `alfalaq.moon.sky_position`, `alfalaq.moon.conjunction`, `alfalaq.moon.moonset_diagnostics`, `alfalaq.moon.series`, `alfalaq.observation_report` | `1.0` | §5 | Independent of package version; additive minor |
| `QiblaDiagnostics` metadata key | `diagnostics` in `alfalaq.qibla.outcome` | `1.1` (minor from `1.0`) | §6 | Additive payload key; common envelope stays `1.1` |
| `alfalaq.magnetic_heading` | schema id | `1.0` | §6 | New payload, never replaces `direction` |
| `AlFalaq\Magnetic\<Model>` namespace | reserved packages | package `0.1.0` | §6 | Reserved; no core SemVer impact |
| Profile revisions | `prayer.profile.<namespace>.<name>.v<int>` | `v1` | §7 | Immutable; defined by P1 §7, used here |
| New `CalculationMethod` cases | forbidden | — | §7 | Major-only with ADR; prefer a profile revision |
| `CacheKey`, `CalculationCache`, `BatchTimetableService` | FQCN | package minor | §8 | Additive minor; cache key format internal |
| `BatchRow` / `alfalaq.batch.row` | `Prayer\ValueObjects\BatchRow` + schema id | `1.0` | §8 | No-result row carries `outcome: null` + failure fact; no new status |
| Compatibility artifact | `docs/artifacts/public-api-inventory.json` | `1.0` | §9 | Generated, checked in, CI-validated |
| Compatibility page | `docs/user/compatibility.md` | package minor | §9 | Published forward declarations above |
| Warning codes / statuses | eight codes, five meanings | frozen | §2 | No change; an ADR is required to amend |

## 11. Sequencing and release mapping

| Order | Unit | Release | Depends on |
|---|---|---|---|
| 0 | Freeze P1 and P2 specs | — | P0 specs, improvement report |
| 1 | P2.6 inventory + compatibility policy | A | P1 §11 register, P2 §10 register |
| 2 | P1.6 schemas, P1.4 profiles, P1.2 civil time, P1.3 calendar data | B | P1 §11, P2.6 classification |
| 3 | P1.5 facade, P1.1 locale, P1.7 exports/adapters | B/C | P1.4, P1.2, P1.3, P1.6 |
| 4 | P2.5 caches/batch | C | P1.5, P1.6 |
| 5 | P2.1 models, P2.2 Moon, P2.3 Qibla, P2.4 profiles | D | P1.4, P1.6, P2.6 identity rules |

P2.6 does not wait for step 2, and step 2 does not renegotiate identities that
step 1 classified. Each shipped workstream flips its reserved rows to `shipped`
in the same commit that adds the classes or schemas.

## 12. Verification plan

Per shipped slice: narrow commands first
(`composer api-inventory:check` where relevant, `composer arch`,
`composer changelog:check`, `composer validate --strict`), then `composer ci`
(95% coverage ratchet) and the package-specific checks. Additional:

- Model and Moon work: independent/reference vectors from the P0.3 ledger where
  an accepted family exists; honest no-source findings where none exists;
  boundary and degenerate-polar fixtures.
- Qibla work: sign/epoch/out-of-range, near-antipodal and Makkah-self tests.
- Profile work: ADR/source review plus alias and contradiction tests.
- Cache/batch work: hit equivalence, collision resistance, ordering, bounded
  memory, partial-failure status and cold/warm benchmark comparison.
- P2.6 only: inventory completeness probes, forward-declaration contract test,
  migration fixtures, no-behavior-change assertion.
- Any numeric change: before/after output comparison, explanation for every
  changed golden row, changelog entry and linked ADR/source decision.

## 13. Acceptance criteria

1. P2.6 can be implemented with P1 entirely unimplemented, and its inventory
   still names every reserved P1 identity with `status: reserved`.
2. The generated inventory is namespace-driven, CI-validated, non-vacuous, and
   paired with the unchanged readable API reference page.
3. The compatibility page classifies future P1 additions as additive minor and
   renames/removals as major; deprecation is at least one minor release with a
   migration note.
4. P2.1–P2.5 introduce no new warning code or status meaning, no changed default
   output, and no changed legacy result; every new model/profile/dataset/schema
   identity is immutable and documented.
5. A magnetic heading is always identified with its model and epoch; a Moon
   criterion is never an automatic sighting; an observation report is evidence,
   not a generated claim.
6. `composer ci` is green with all floors intact; inventory, API reference,
   docs map, provenance/applicability pages, changelog and generated page agree.
7. The three version namespaces are documented and unmixed; the shipped
   `CalculationParameters::copyWith()` mechanism is recorded in the inventory
   and no wither refactor is authorized.

## 14. Out of scope

No implementation, plan file, code, generated inventory, published compatibility
page, changelog edit or release tag is part of this document. P3 adoption,
benchmark dashboard, governance process and supply-chain hardening are not
specified here; they remain independent non-code workstreams in the report.
