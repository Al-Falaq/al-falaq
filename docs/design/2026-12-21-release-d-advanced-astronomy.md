# Release D — Advanced Astronomy — Design Spec

- **Status:** Design complete and ready to freeze. No implementation is authorized
  by this document.
- **Date:** 2026-12-21.
- **Source:** `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md`
  (§4–§7, §10–§14 — the frozen P2 capability design), the Release D roadmap in
  `docs/artifacts/2026-11-11-project-improvement-report.md` ("Release D — Advanced
  astronomy"), and report decisions 2/4/5/6.
- **Companion:** the frozen
  [P1 — Global Support and Interoperability](2026-12-04-p1-global-support-and-interoperability.md),
  [P2 — Astronomical Capability, Performance and Compatibility](2026-12-04-p2-astronomical-capability-and-compatibility.md)
  and [P3 — Ecosystem Delivery and Adoption](2026-12-14-p3-ecosystem-delivery-and-adoption.md)
  specs. This is the fourth spec in the same series: it **consumes** their frozen
  vocabulary and identifier registers and adds no competing identity.
- **Release target:** `0.8.0` on the core line (proposed; not bumped here).
  P2.1–P2.4 are the code units; the five Release D roadmap bullets are the
  workstreams that ship inside the release.
- **First executable unit:** none. The delivery/commit order is defined by
  `docs/artifacts/2026-12-21-release-d-pr-plan.md` and its per-PR plans in
  `docs/plans/`.

## 1. Purpose

P0 made the kernel auditable, P1 made it globally configurable, P2 closed
compatibility and designed the remaining capability, and P3 turned the shipped
kernel into an end-to-end ecosystem workflow. Release D delivers the capability
that P2 deliberately deferred: configurable solar/atmospheric and ΔT models
(P2.1), richer Moon geometry and observation-report workflows (P2.2), Qibla
uncertainty diagnostics and magnetic heading (P2.3), and additional
jurisprudence profiles (P2.4).

Two different kinds of work meet here:

1. **Capability units already frozen elsewhere** — P2.1–P2.4. Their public
   vocabulary, placement and identities are fixed in P2 §4–§7 and §10; this spec
   restates only the parts that govern Release D sequencing and verification,
   and it does not reopen those identities.
2. **Evidence and policy work** — the two ADR PRs (model/source inventory and
   profile research) and the validation closure. These are the gates that turn
   "more capability" into "trustworthy capability": P2 §2 requires that model
   options never appear more precise than their inputs, and the report's Release
   D exit gate requires every advanced output to carry model version, input
   assumptions, uncertainty/applicability status and independent validation
   evidence.

The most important property of this spec is the same as P2 §10 and P3 §12: every
new *identifier* is fixed before code exists, so the generated inventory can
classify Release D additions before they ship and no implementer can silently
rename an identity the compatibility policy has already classified.

**Adoption work is complete.** Release C (`0.7.0`) shipped the facade, batch/cache,
export/CLI packages, adapters, benchmark, comparison, governance and supply-chain
work. No Release D unit reopens any P3 identity, and no framework/data/locale
package is in scope here (§3).

## 2. Frozen constraints

All P1 §2, P2 §2 and P3 §2 constraints carry forward unchanged. In particular:

1. Zero-dependency, offline, stateless core: `require: php` only; no I/O,
   network, file reads, or clock read inside `src/`. Instants, zones and
   observation evidence are caller-supplied.
2. UTC-first astronomy; `CivilDate` stays 1900–2100; `forZone()` is
   representation-only; no zone is inferred from coordinates.
3. No change to any existing signature, return type, exception, golden row,
   `toArray()` key order, `LibraryVersion`, metadata schema `1.1`, validation
   ledger `1.0`, warning code, status meaning, or method-enum case. All additions
   are opt-in siblings or additive keys behind a new serialization path.
4. No new warning codes or status meanings. `unavailable` remains a rejected-
   input documentation state, never a successful outcome; `extrapolated` stays an
   existing `ModelApplicability`/`ApplicabilityState` value. A Release D condition
   is surfaced with an existing code, an applicability fact, a typed exception,
   or an additive schema key.
5. Three version namespaces stay separate: wrapper `envelope_version = 1.0`,
   per-payload `schema_version` (start `1.0`; additive key = minor bump,
   removal/rename/unit/meaning = major with ADR), and shipped common provenance
   `1.1`. `alfalaq.qibla.outcome` takes an additive `diagnostics` key and moves
   `1.0` → `1.1` (minor); consumers ignore unknown keys. This is a payload minor
   bump, not a core major.
6. Model options must never appear more precise than their input data.
   `default()` and every existing numeric output stay byte-for-byte identical;
   a new model, dataset revision or profile is an opt-in sibling with a new
   identity, never a silent replacement.
7. Numeric or policy output changes need a before/after comparison, an ADR, a
   golden explanation and a changelog entry — even when the PHP API is
   compatible. A changed rule/source/range gets a new immutable revision id.
8. Compatibility identities (schema, profile, dataset, model revision) are
   independent of the Composer version and immutable once published.
9. `Astro/` remains `@internal`, with the unchanged `SolarDayEngine` /
   `MeanSolarCalculator` wiring exception. New internal model adapters are not
   inventory rows; any new public-signature seam that exposes an engine type
   needs a P0.4 allow-list entry with a reason in the **same commit**.
10. Governance of tests: no coverage floor lowered (95 stays), no baseline
    added; new rules need non-vacuous probes; mutation stays
    `release-readiness`-label-gated; there is no second tag-triggered workflow.
11. Driven ports keep short names in `Contracts/`; service contracts keep the
    `Interface` suffix. Short names in `Contracts/` and `Services/` never share
    one import block (the AGENTS.md PHP fatal gotcha).

## 3. Package boundary and namespace reservations

P1 §3 and P3 §3 remain authoritative. This table states the concrete Release D
owners.

| Unit | Package / namespace | Contains | Must not contain |
|---|---|---|---|
| Core kernel | `al-falaq/al-falaq`, `AlFalaq\AlFalaq\*` | Observation conditions, refraction port, ΔT port/value, rich Moon VOs + services, Qibla diagnostics + magnetic heading VOs + port, profile revisions, orchestration | intl/CLDR data, tzdb, authority downloads, framework types, I/O, a built-in magnetic model |
| Magnetic declination adapter (new) | `al-falaq/magnetic-declination`, `AlFalaq\Magnetic\<Model>` | Caller-supplied/authoritative declination adapter behind `ProvidesMagneticDeclination`; own version, source manifest, CI | Calculation logic, changes to `QiblaResult::direction`, framework types in core |
| Existing first-party bridges/data | `al-falaq/laravel`, `al-falaq/locale`, `al-falaq/hijri-data-saudi` | **Not edited in Release D.** Their namespaces stay `reserved`/`external` | Any Release D change (adoption was completed in Release C) |

The core ships **contracts and plain-`new` recipes only**; it never requires a
magnetic adapter. `AlFalaq\Magnetic\*` is seeded as `status: reserved, scope:
external` in the core inventory and stays that way forever, so a missing optional
package is never a core gate failure. The adapter is enforced only in its own
package tests. Internal refraction/ΔT adapters live in `Astro\Strategies` /
`Astro\Services` and are `@internal`.

## 4. Identities consumed from P1/P2/P3 (do not renegotiate)

These are listed so every plan can point at the frozen source rather than invent
a parallel name. No Release D unit renegotiates them.

| Consumed identity | Frozen in | Used by |
|---|---|---|
| `alfalaq.metadata` `1.1` assumptions map; existing `refraction_model`/`pressure_hpa`/`temperature_c` scalar keys | P2 §4, P1 §9 | PR 2 model options (keys reused, not renamed; new keys additive) |
| `moon.delta-t.espenak-2005-2050` source id, range `2005..2050`, revision `moon.delta-t.espenak-2005-2050.v1` | P2 §4, P1 §11 | PR 2 ΔT provider seam |
| `alfalaq.moon.geometry` `1.0`, `alfalaq.moon.evaluation` `1.0`, `DecisionKind::OBSERVATION`, `crescent_criterion_is_not_observation`, `DECISION_REQUIRED` | P2 §5 | PR 3 rich Moon payloads; the only decision vocabulary |
| `alfalaq.qibla.outcome` `1.0` → `1.1` (additive `diagnostics`), `heading_reference=true_north`, `direction_degrees`/`distance_km` shape | P2 §6, P1 §9 | PR 4 Qibla diagnostics and magnetic heading |
| `AlFalaq\Magnetic\<Model>` namespace reservation | P1 §3, P2 §6, P2 §9.3 | PR 5 optional adapter (external scope) |
| `prayer.profile.<namespace>.<name>.v<int>` plus the 18 legacy aliases; `NONE` has no defaults/alias | P1 §7, §11, P2 §7 | PR 6/7 profile revisions (no new `CalculationMethod` case) |
| P0.3 validation ledger `1.0`, source categories and per-field tolerances | P0.3, P2 §12 | PR 8 validation evidence and honest no-source findings |
| Warning codes (eight), `CalculationStatus` meanings (five) | Release A | All outputs; never redefined |
| Generated inventory, `SHIPPED_SCHEMA_VERSIONS`, `status: reserved → shipped` same-commit rule, compatibility policy | P2 §9, P2.6 | Every core PR that adds a class/schema id |
| P1.6 schema/serializer core and P3 governance ADR template | P1 §6/§9, P3 §10 | New payload schemas; the profile-research ADR format |

## 5. P2.1 — Solar, atmospheric and ΔT models

### Current seam

`MeanSolarCalculator`, `CrescentEphemeris` and the internal ΔT helper encode
model constants internally. Moon already accepts a direct `?float $deltaTOverride`.
Applicability documents `refraction_model=standard`, `pressure_hpa=1010`,
`temperature_c=10`, caller elevation and the ΔT calibrated span `2005..2050`.

### Frozen design (from P2 §4)

Before code, the owner inventories every model constant, unit and validity
statement in `docs/prayer.md`, `docs/moon.md` and `docs/hijri.md`; that inventory
is an ADR (PR 1), not a code change. It freezes the concrete refraction,
horizon-dip and solar-radius source ids and the ΔT revision policy.

| Type | Namespace | Status |
|---|---|---|
| `ObservationConditions` | `SharedKernel\ValueObjects` | New immutable input value object |
| `RefractionModel` | `SharedKernel\Contracts` | New driven port (short name) |
| Model adapters | `Astro\Strategies` | Internal adapters; P0.4 allow-list as needed |
| `DeltaTProvider` | `Moon\Contracts` | New public driven port |
| `DeltaTValue` | `Moon\ValueObjects` | New value object: seconds + source id + range + applicability |

`ObservationConditions::standard()` reproduces today's behavior exactly and is
the default everywhere. It carries `pressureHpa`, `temperatureC`,
`horizonDipDeg`, `refractionModelId` and `solarRadiusArcmin`, all validated finite
and in documented ranges. Existing measurements already record these as
applicability assumptions, so adding model options does not change the
`Applicability` wire shape; new assumption keys are additive scalar entries in
the existing map (e.g. `reference_frame`, `time_scale`, `sampling_interval`,
`horizon_assumption`). The existing `refraction_model`/`pressure_hpa`/
`temperature_c` keys are reused, not renamed.

`RefractionModel::correctionDegrees(float $trueAltitudeDeg, ObservationConditions): float`
returns a correction, never an instant. Adapters are selectable through opt-in
service factories such as `PrayerTimesCalculator::withObservationConditions()`;
`default()` is unchanged. Every model id is a new registered source,
`solar.refraction.<model>`, `solar.horizon-dip`, `solar.radius.<convention>`,
with the concrete ids frozen by the PR 1 ADR.

The ΔT seam evolves from an internal helper into a documented provider:

- `Moon\Contracts\DeltaTProvider::forDecimalYear(float): DeltaTValue`.
- The existing internal polynomial adapter keeps
  `moon.delta-t.espenak-2005-2050` with range `2005..2050` and its own revision
  id `moon.delta-t.espenak-2005-2050.v1`; no new table revision is invented
  without an accepted source.
- `CrescentCalculator::withDeltaTProvider()` is opt-in; the direct
  `?float $deltaTOverride` remains for deterministic tests and reproduction.
- Historical table + bounded deterministic extrapolation; a year outside the
  defined computational range throws a typed exception. Extrapolation uses the
  existing `extrapolated` applicability state, never a new warning.
- Update policy: named revision, source manifest with SHA-256 digest, stated
  historical/future intervals, no network access by default, and deprecation of
  old revisions per P2 §9.2. Dataset id `dataset_id.delta_t`.

**Naming and layering.** `Moon\Contracts\DeltaTProvider` is a new short-named
driven port; the internal `Astro\Services\DeltaTProvider` keeps its class name and
is aliased at the call site (`use ... as EspenakDeltaT`) so the two short names
never share one import block. `Moon\ValueObjects\DeltaTValue` carries only scalar
id/version/range/seconds and applicability facts and never imports `Astro`.
Internal refraction adapters are `@internal` and are not inventory rows; a new
public seam exposing an engine type needs a P0.4 allow-list entry in the same
commit.

Every option needs boundary tests, independent/reference vectors where the P0.3
ledger has an accepted family, and a documented list of which outputs it can
affect. No default numeric output changes.

## 6. P2.2 — Rich Moon outputs and observation workflow

### Current seam

`CrescentGeometry` already carries altitude, elongation, age, lag, azimuth,
illumination, ARCV and width; `CrescentVerdict` carries one criterion's score and
zone. Evaluation already reports `DecisionKind::OBSERVATION`.

### Frozen design (from P2 §5)

New outputs are **new payloads** with new P1.6 schema ids, not edits to the two
existing value objects.

| Type | Namespace | Schema id (reserved in §10) |
|---|---|---|
| `SkyPosition` | `Moon\ValueObjects` | `alfalaq.moon.sky_position` |
| `ConjunctionEvent` | `Moon\ValueObjects` | `alfalaq.moon.conjunction` |
| `MoonsetDiagnostics` | `Moon\ValueObjects` | `alfalaq.moon.moonset_diagnostics` |
| `IlluminationSample`, `MoonSeries` | `Moon\ValueObjects` | `alfalaq.moon.series` |
| `ObservationReport` | `Moon\ValueObjects` | `alfalaq.observation_report` |

Services (`Moon\Services\ConjunctionCalculator`,
`TopocentricPositionCalculator`, `MoonsetDiagnosticsCalculator`,
`SeriesCalculator`) are `final`, explicit-injection, `default()` factories, and
are separated from the four policy evaluators. Each new field declares: reference
frame (apparent geocentric vs topocentric), time scale (UTC for instants, TT for
ephemeris input), sampling interval, horizon and atmosphere assumptions, and its
null/undefined behavior. The sampling instant is caller-supplied; the domain
never reads a clock.

The existing `crescent_criterion_is_not_observation` warning and
`DECISION_REQUIRED` status are the only decision vocabulary — there is no
universal `visible: true|false` abstraction and no new warning code.

An `ObservationReport` is caller-provided evidence with source, time, location
and criterion context. It is data, never a claim generated by the library, and it
never upgrades a criterion into an authority announcement. Characterization
fixtures, degenerate polar cases and the four-way distinction — **geometric
result, visibility category, local observation, authority announcement** — are
mandatory. PR 3 consumes the PR 2 ΔT/atmosphere seam.

## 7. P2.3 — Qibla uncertainty and magnetic heading

### Current seam

The spherical and WGS84/Karney paths are separate and golden-tested.
`QiblaResult::magneticHeading(mixed $declinationEast)` accepts and normalizes a
caller number. Applicability already records `heading_reference=true_north`,
`magnetic_declination_degrees=null`, and defers near-antipodal diagnostics.

### Frozen design (from P2 §6)

| Type | Namespace | Status |
|---|---|---|
| `QiblaDiagnostics` | `Qibla\ValueObjects` | New value object; additive metadata key `diagnostics` |
| `MagneticDeclination` | `Qibla\ValueObjects` | New value object (degrees east-positive, model id, epoch, range, uncertainty) |
| `ProvidesMagneticDeclination` | `Qibla\Contracts` | New driven port (short name) |
| `MagneticHeading` | `Qibla\ValueObjects` | Distinct result object; new schema id |
| Adapters | `AlFalaq\Magnetic\<Model>` | Optional package from P1 §3 |

`QiblaResult::direction` remains the true-north geodetic answer and is never
overwritten. `magneticHeading()` keeps its exact signature and behavior.
`magneticHeadingWith(MagneticDeclination $declination): MagneticHeading` is the
new opt-in path; it records the model id, epoch, validity range and uncertainty
and is always identified as a magnetic heading, never as "the Qibla bearing".

`QiblaDiagnostics` reports convergence/near-antipodal diagnostics, documented
bearing precision and rounding. It is an additive key `diagnostics` in
`alfalaq.qibla.outcome`, so that payload schema bumps `1.0` → `1.1` (minor;
consumers ignore unknown keys), applied through `SHIPPED_SCHEMA_VERSIONS`. The
common provenance envelope stays `1.1`, and the result shape
`direction_degrees`/`distance_km` is not redefined. Missing or out-of-range model
data and an invalid epoch are typed exceptions — `unavailable` remains a
documentation state only and never appears in a successful outcome. Tests cover
sign convention, epoch, missing/out-of-range data, pole/near-antipodal cases,
rounding and the existing Makkah-self clamp. Compass calibration is documentation
in an integration package, not a library feature.

PR 4 ships the core port and VOs; PR 5 is the optional adapter in a separate
repository and stays `reserved`/`external` in the core inventory.

## 8. P2.4 — Additional jurisprudence profiles

This is policy research before code (PR 6 ADR), then a narrow implementation
(PR 7). For every candidate: primary or authoritative source, translated
interpretation, geographic and effective scope, exact numeric rules, disputed
alternatives and test vectors. The ADR must classify the difference as a
Fajr/Isha angle, fixed-minute convention, Asr shadow rule, safety margin, imsak
boundary, Ramadan rule or high-latitude policy. It follows the P3 §10 governance
record format (source, interpretation, scope, alternatives/dissent, vectors,
independent domain reviewer, migration) and freezes concrete profile ids using
`prayer.profile.<namespace>.<name>.v<int>`.

New rules are expressed as values in a `CalculationProfile` revision or as a new
driven port plus adapter reviewed in the same ADR. A new `CalculationMethod` enum
case is **not** the shortcut: it would break the frozen 19-case surface and stays
`method_case.new` reserved/forbidden. A profile without a source or
indistinguishable from an existing preset stays a documented extension recipe.
No profile silently overrides caller adjustments or jurisdictional choices
(P1 §7). `profile_id.community` and `profile_id.authority` flip to `shipped` only
when concrete revisions ship.

## 9. Validation evidence and the exit gate

The report's Release D exit gate is:

> advanced outputs expose model version, input assumptions, uncertainty/applicability status, and independent validation evidence.

PR 8 proves each of the four clauses across the shipped advanced outputs:

- **Model version** — every new model, profile, dataset and schema identity is
  immutable and carried in the output's provenance/metadata: refraction and ΔT
  source ids and revision ids (`moon.delta-t.<model>.v<int>`), profile revisions,
  and the schema ids whose additive keys moved `alfalaq.qibla.outcome` to `1.1`.
- **Input assumptions** — `ObservationConditions` fields and the additive scalar
  assumption keys in `alfalaq.metadata` (reusing `refraction_model`,
  `pressure_hpa`, `temperature_c`), plus declared reference frame, time scale and
  sampling interval for Moon payloads. `ObservationConditions::standard()` is the
  documented baseline that reproduces today's behavior.
- **Uncertainty/applicability status** — existing applicability facts and states
  only: calibrated/extrapolated ΔT via the existing `extrapolated` state,
  `heading_reference=true_north` with recorded magnetic model/epoch/uncertainty,
  `DECISION_REQUIRED` with `crescent_criterion_is_not_observation`, and the
  four-way geometric/visibility/observation/authority distinction. No new
  warning code or status meaning; `unavailable` is never a successful outcome.
- **Independent validation evidence** — P0.3-ledger vectors and before/after
  comparisons where an accepted family exists, with source category, access date,
  tolerance and golden explanation for every changed row.

Where P0.3 has **no accepted family** (Prayer, Moon and Hijri have explicit
no-source findings from C2), PR 8 records honest no-source findings rather than
inventing an oracle: it states the gap, the candidate sources rejected and why,
and the bounded fixture/vector coverage that stands in for an independent family.
An ADR-backed source must be accepted into the ledger before a numeric claim is
presented as independently validated. This is the same honesty rule the P2 §12
verification plan and the C2 evidence ADR established.

## 10. Reserved identifier register

Frozen here before code. Two groups: identifiers already reserved in P2 §10 /
`tools/generate_api_inventory.php` (flip to `shipped` in the implementing commit),
and identifiers new to this spec (seed in the implementing commit). Columns are
status, scope, first_version, owner section and treatment. No concrete model,
profile or dataset id is invented in this planning branch — the PR 1 and PR 6
ADRs freeze those.

### 10.1 Pre-reserved in P2 §10 — flip to `shipped` in the implementing commit

| Identifier | Status (now → ship) | Scope | first_version | Owner § | Treatment |
|---|---|---|---|---|---|
| `SharedKernel\ValueObjects\ObservationConditions` | reserved → shipped | core | package minor | §5 | Additive minor; `standard()` reproduces current behavior |
| `SharedKernel\Contracts\RefractionModel` | reserved → shipped | core | package minor | §5 | Additive short-named driven port; adapters internal |
| `Moon\Contracts\DeltaTProvider` | reserved → shipped | core | package minor | §5 | Additive short-named driven port; direct override preserved |
| `Moon\ValueObjects\DeltaTValue` | reserved → shipped | core | package minor | §5 | Additive scalar id/version/range/seconds/applicability |
| `solar.refraction.<model>`, `solar.radius.<convention>`, `moon.delta-t.<model>.v<int>` (grammar) | reserved (permanent) | core | `v1` | §5 | Grammar patterns, not shippable ids; PR 2 keeps these rows reserved; PR 9 must not assert them shipped |
| `solar.horizon-dip`, concrete `solar.refraction.<model>` / `solar.radius.<convention>` ids | reserved → shipped | core | `v1` | §5 | Immutable concrete ids frozen by the PR 1 ADR; changed model → new revision |
| `moon.delta-t.espenak-2005-2050.v1` | reserved → shipped (keep existing) | core | `v1` | §5 | Existing polynomial revision; a new table revision only if a source is accepted |
| `dataset_id.delta_t` | reserved → shipped | core | `v1` | §5 | Immutable dataset identity; SHA-256 manifest, stated intervals |
| `alfalaq.moon.sky_position`, `alfalaq.moon.conjunction`, `alfalaq.moon.moonset_diagnostics`, `alfalaq.moon.series`, `alfalaq.observation_report` | reserved → shipped | core | `1.0` | §6 | New payload schemas; independent of package version; additive minor |
| `alfalaq.magnetic_heading` | reserved → shipped | core | `1.0` | §7 | New payload, never replaces `direction` |
| `schema_key.qibla.diagnostics` / `alfalaq.qibla.outcome` | reserved → shipped | core | `1.1` (minor from `1.0`) | §7 | Additive payload key via `SHIPPED_SCHEMA_VERSIONS`; common envelope stays `1.1` |
| `profile_id.community`, `profile_id.authority` | reserved → shipped | core | `v1` | §8 | Flip only when concrete profile revisions ship |
| `AlFalaq\Magnetic\*` namespace | reserved (permanent) | external | package `0.1.0` | §3, §7 | External scope forever in core inventory; never fails core gate; enforced in its own package |

### 10.2 New in this spec — seed in the implementing commit

| Identifier | Status (now → ship) | Scope | first_version | Owner § | Treatment |
|---|---|---|---|---|---|
| `Moon\ValueObjects\SkyPosition`, `ConjunctionEvent`, `MoonsetDiagnostics`, `IlluminationSample`, `MoonSeries`, `ObservationReport` | new → shipped | core | package minor | §6 | Additive minor; new payload VOs, not edits to `CrescentGeometry`/`CrescentVerdict` |
| `Moon\Services\ConjunctionCalculator`, `TopocentricPositionCalculator`, `MoonsetDiagnosticsCalculator`, `SeriesCalculator` | new → shipped | core | package minor | §6 | `final`, explicit injection, `default()`; separate from the four evaluators |
| `Qibla\ValueObjects\QiblaDiagnostics`, `MagneticDeclination`, `MagneticHeading` | new → shipped | core | package minor | §7 | Additive minor; `MagneticHeading` identified by model/epoch/uncertainty |
| `Qibla\Contracts\ProvidesMagneticDeclination` | new → shipped | core | package minor | §7 | Additive short-named driven port; adapter external |
| `prayer.profile.<namespace>.<name>.v<int>` | new → shipped | core | `v1` | §8 | Concrete ids frozen by PR 6 ADR, never invented here; immutable; no new method case |
| Additive scalar assumption keys (`reference_frame`, `time_scale`, `sampling_interval`, `horizon_assumption`) | new → shipped | core | additive to `alfalaq.metadata` `1.1` | §5, §6 | New keys additive; existing `refraction_model`/`pressure_hpa`/`temperature_c` reused, not renamed |
| `method_case.new` | reserved (forbidden) | core | — | §8 | Major-only with ADR; prefer a profile revision |
| Warning codes (eight), statuses (five) | shipped (frozen) | core | frozen | §2 | No change; an ADR required to amend |

Internal Astro refraction adapters are `@internal` and are **not** inventory rows
(the generator excludes `Astro/` except `SolarDayEngine` + `MeanSolarCalculator`).
If a new adapter becomes a public seam, add a P0.4 allow-list entry in the same
commit. `first_version` is pinned by `shipped_in`, never read from a live tag, so
generation is identical before and after tagging.

## 11. Cross-workstream dependency order

Design-level order (the commit order is defined by the PR-plan artifact):

```
P2.1 model inventory ADR  →  P2.1 models  →  P2.2 rich Moon
P2.3 core (Qibla)  →  P2.3 optional magnetic adapter (external)
P2.4 profile research ADR  →  P2.4 profile revisions
{P2.2, P2.3 adapter, P2.4}  →  validation closure  →  Release D integration (0.8.0 prep)
```

- P2.2's rich Moon services consume the PR 2 ΔT/atmosphere seam, so model options
  land before Moon payloads.
- The magnetic adapter (PR 5) implements the `ProvidesMagneticDeclination` port
  frozen by P2.3 core (PR 4); the true-north `direction` is never changed.
- Profile revisions (PR 7) implement only what the PR 6 research ADR freezes; no
  id or rule is invented in code.
- Validation closure (PR 8) proves the exit gate for the accumulated advanced
  outputs and therefore follows all three capability chains.
- Release D integration (PR 9) verifies the inventory/docs/version and is last;
  the `0.8.0` tag is created **after** PR 9 merges, never on its head. No P3
  identity is touched, and no external repository is edited by core PRs.

## 12. Definition of ready

| Unit | Policy owner | Evidence gate | Acceptance fixture gate |
|---|---|---|---|
| P2.1 model inventory ADR | Domain/API team | Every model constant/unit/validity inventoried; source ids and ΔT revision policy agreed | ADR with concrete ids; no `src/` change |
| P2.1 models | Domain/API team | Model options opt-in; `standard()` reproduces current behavior; no default drift | Boundary tests, independent vectors where accepted, P0.4 entry if public seam |
| P2.2 rich Moon | Domain/API team | Reference frame/time scale/interval/horizon declared per field; four-way distinction agreed | Five schema fixtures, degenerate polar cases, `ObservationReport` is evidence not claim |
| P2.3 core (Qibla) | Domain/API team | Additive `diagnostics`; `magneticHeading()` signature frozen; sign/epoch/range agreed | `1.0→1.1` payload bump, envelope stays `1.1`, near-antipodal/Makkah-self tests |
| P2.3 magnetic adapter | Adapter owner (external repo) | Named model owner, source manifest, supported core range stated | Own CI/parity; core gate never requires it |
| P2.4 profile research ADR | Domain reviewers + maintainers | Source, interpretation, scope, dissent, vectors, independent reviewer, migration | ADR freezes concrete `prayer.profile.*` ids; no-core-change assertion |
| P2.4 profile revisions | Domain/API team | ADR-backed ids only; no silent override; no new method case | Revision/alias/contradiction tests; profile rows flip |
| Validation closure | Release/validation team | Accepted families and honest no-source findings recorded | Four exit-gate clauses evidenced per advanced output |
| Release D integration | Release team | Inventory/docs/version agree; `0.8.0` proposed | `composer ci` green, api-inventory check, docs map, changelog/snapshot |

## 13. Verification plan

Narrow commands first (`composer lint`, `composer cs`, `composer stan`,
`composer arch`, `composer test-unit`, `composer api-inventory:check`,
`composer changelog:check`, `composer validate --strict`), then `composer ci`
with the 95% coverage ratchet intact. Per unit:

- **Models/Moon:** independent/reference vectors from the P0.3 ledger where an
  accepted family exists; honest no-source findings where none exists; boundary
  and degenerate-polar fixtures; before/after comparison proving `default()` and
  every shipped numeric output are byte-identical.
- **Qibla:** sign convention, epoch, missing/out-of-range data, pole/near-antipodal
  cases, rounding and the Makkah-self clamp; assert `direction` unchanged and the
  payload bump is additive only.
- **Magnetic adapter:** verified in its own repository; core asserts the port is
  satisfiable by a plain-`new` recipe and that an absent package never fails the
  core gate.
- **Profiles:** ADR/source review plus alias and contradiction tests; assert no
  new `CalculationMethod` case and no silent override of caller adjustments.
- **Validation closure:** ledger vectors, source categories, tolerances and
  no-source findings; every changed golden row explained and linked to an ADR.
- **Any numeric drift:** before/after comparison, explanation for every changed
  golden row, changelog entry and linked source decision.

Every Release D PR ends with a read-only `al-falaq-reviewer` pass over
`origin/main...HEAD`; actionable findings are fixed before merge. PRs touching
`src/`, `tests/` or `tools/` get the mutation gate only when labelled
`release-readiness`; no coverage floor is lowered and no baseline added.

## 14. Acceptance criteria

1. Release D can be decomposed and implemented with P1/P2/P3 identities
   unmodified; every new core class/schema/profile/model id flips to `shipped`
   in the inventory in the same commit as its code.
2. The generated inventory is namespace-driven, CI-validated and non-vacuous;
   `AlFalaq\Magnetic\*` stays `reserved`/`external` and never fails the core gate
   when the optional package is absent.
3. All additions are opt-in siblings or additive keys: no new warning code,
   status meaning, changed default output, changed legacy result, changed
   `toArray()` key order, method-enum case or metadata-schema `1.1` change; only
   `alfalaq.qibla.outcome` takes the additive `diagnostics` key (`1.0` → `1.1`).
4. A magnetic heading is always identified with its model and epoch; a Moon
   criterion is never an automatic sighting; an observation report is evidence,
   not a generated claim; the four-way distinction is explicit.
5. Model options never appear more precise than their inputs; applicability and
   provenance facts travel with every advanced output; no `Astro/` import leaks
   into userland without a same-commit P0.4 allow-list entry.
6. The report's Release D exit gate is demonstrated by PR 8: model version,
   input assumptions, uncertainty/applicability status and independent
   validation evidence — with honest no-source findings where P0.3 has no
   accepted family.
7. `composer ci` is green with all floors intact (95 coverage, mutation label
   rule, no second tag workflow); inventory, API reference, docs map,
   provenance/applicability/validation pages, changelog and generated page agree.
8. No version bump, tag or GitHub Release is created by the design or planning
   branch; `0.8.0` is proposed only in the final integration PR.

## 15. Out of scope

No implementation, code, changelog edit, generated-inventory flip, workflow,
version bump, tag or release is authorized by this document. P3 adoption work is
complete and is not reopened: `al-falaq/laravel`, `al-falaq/locale` and
`al-falaq/hijri-data-saudi` are not edited in Release D. `AlFalaq\Magnetic\<Model>`
is a separately versioned optional package with its own owner and CI, never a
core runtime dependency. Any genuinely new astronomical capability beyond
P2.1–P2.4 requires a new ADR and an accepted P0.3 validation family before it can
be designed into a later release; it is not smuggled in as a model option, profile
revision or additive key here. P2.5 (caches/batch) and P2.6 (inventory/policy) are
already shipped in earlier releases and are consumed, not redone.
