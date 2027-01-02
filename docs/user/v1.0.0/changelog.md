---
title: Changelog
description: Release history for al-falaq — what shipped, what changed, what to do.
slug: v1.0.0/changelog
---

# Changelog

All notable changes to this project are documented here, following [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and [Semantic Versioning](https://semver.org/spec/v2.0.0.html). Dates are release dates; the `Unreleased` section tracks the main branch.

Versioned snapshots of the whole documentation site are kept per release — use the version switcher at the top of the page to read the docs as they were for any shipped version.

## \[Unreleased]

## \[1.0.0] - 2027-01-02

> **Geomagnetism becomes a typed evaluation contract — upgrade carefully.** If you used Release D's scalar magnetic heading (`magneticHeadingWith()`, `MagneticDeclination`, the `ProvidesMagneticDeclination` port, or stored flat `alfalaq.magnetic_heading` `1.0` payloads), that seam is gone: evaluate a `GeomagneticEvaluation` through an external `GeomagneticModel` and call `QiblaResult::magneticHeadingFrom()` — see [Migration](https://al-falaq.github.io/al-falaq/migration/) for the exact replacement table. Nothing else changes: prayer, Moon, Hijri and true-north Qibla outputs, goldens, warning codes, status meanings and the `php >=8.2`-only runtime requirement are byte-identical. Two timings matter: the reference provider (`al-falaq/magnetic-wmm2025`, with `al-falaq/geomagnetic-kernel`) publishes after this core tag, and the other first-party packages (the `laravel` bridge, `cli`, `locale`, `hijri-data-saudi`, `ics-export`, `timetable-export`) still declare core `^0.8.0` — keep those on core `0.8.2` until each releases a `1.0.0`-compatible version.

### Added

* Public `Geomagnetism` context ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): a request-based contract — `GeomagneticModel::evaluate(GeomagneticRequest)` with explicit WGS84 coordinates, decimal-year epoch and height in kilometres above the WGS84 ellipsoid (HAE, no implicit default) — returning a `GeomagneticEvaluation` with NED field components (nT), model/coefficient identity and optional typed accuracy/compass assessments (explicit `null` when a model publishes none). Core derives declination `atan2(E, N)`, inclination `atan2(D, H)`, `H` and `F` from the components and validates finiteness only; each external model enforces its own epoch/height range. `QiblaResult::magneticHeadingFrom()` derives the magnetic heading from the preserved true-north bearing. Compatibility: core still ships no model, coefficients, kernel, clock read or I/O; `AlFalaq\Magnetic\*` stays `reserved`/`external` forever, and no prayer, Moon, Hijri or Qibla-geodesy output changed.
* Two versioned geomagnetism schemas ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): `alfalaq.geomagnetic_evaluation` `1.0` (full evaluation evidence, no status keys) and `alfalaq.magnetic_heading` `2.0` (heading with the complete evaluation nested verbatim), with checked-in valid/invalid fixtures and the generated API inventory pinned to `v1.0.0`. Compatibility: schema versions stay independent of the Composer version; the common metadata envelope `alfalaq.metadata` `1.1` is unchanged.
* Geomagnetism release-readiness record ([PR #114](https://github.com/Al-Falaq/al-falaq/pull/114)): a dated internal compatibility matrix cites only actually tested core/kernel/WMM2025 combinations (and records, honestly, the six siblings still on `^0.8.0` plus the deferred `magnetic-wmmhr2025`/`magnetic-igrf14` reservations); the user compatibility, integration and API-reference pages now describe the external model packages and mark the former `al-falaq/magnetic-declination` preview abandoned in favour of `magnetic-wmm2025`. Compatibility: documentation only — no `src/`, schema, warning, status or runtime-requirement change.

### Removed

* Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): `ProvidesMagneticDeclination`, `MagneticDeclination`, `QiblaResult::magneticHeadingWith()` and the flat `alfalaq.magnetic_heading` `1.0` payload are removed, and the `al-falaq/magnetic-declination` `0.1.0` research preview is abandoned/delisted (its immutable tag stays for audit; its example was always synthetic). Breaking recipe: construct a `GeomagneticRequest`, call an external model's `evaluate()`, pass the result to `magneticHeadingFrom()`, and migrate any stored heading `1.0` payloads to `2.0`. Preserved byte-identical: the scalar `QiblaResult::magneticHeading(mixed $declinationEast)`, true-north `direction`/`toArray()`, all prayer/Moon/Hijri/Qibla goldens, warning codes, status meanings and the `php`-only runtime `require`.

### Fixed

* Published user-guide accuracy (PR #109 follow-up, no `src/` change): the integration guide now requires a strategy discriminator or separate cache namespace for non-`defaultFor()` wirings instead of a TTL; prayer, sunnah, timetable and timezone pages correct Umm al-Qura's default Maghrib/Isha description, base-offset vs adjusted-marker validation, the rounded-endpoint clamp, the `PolarCircleRule::NONE` short-circuit, and caller-side FAJR date selection. Compatibility: guidance only; the frozen `v0.8.2` docs snapshot is untouched per `RELEASING.md` §9.

## \[0.8.2] - 2026-12-25

> **Release D — Patch for the `v0.8.1` Windows release gate.** No calculation,
> signature, golden row, warning code, status meaning, schema, public API or
> governance rule changed; the runtime `require` stays `php`-only. The `v0.8.0`
> and `v0.8.1` tags and their docs snapshots remain untouched per `RELEASING.md` §9.

### Fixed

* Windows-only Moon schema fixture comparison ([PR #108](https://github.com/Al-Falaq/al-falaq/pull/108)): `tests/Moon/RichMoonValueObjectsTest.php` now normalises CRLF to LF when comparing a checked-in `valid.json` fixture against generated JSON, so Windows git checkouts pass `composer test` on all five Moon payloads. No calculation, public API or golden row changed.

## \[0.8.1] - 2026-12-25

> **Release D — Patch for the `v0.8.0` Windows release gate.** No calculation,
> signature, golden row, warning code, status meaning, schema, public API or
> governance rule changed; the runtime `require` stays `php`-only. The `v0.8.0`
> tag and its docs snapshot remain untouched per `RELEASING.md` §9.

### Fixed

* Windows-only governance-record validation failure ([PR #106](https://github.com/Al-Falaq/al-falaq/pull/106)): `tools/validate_governance_records.php` now accepts the base64 record on standard input when `--stdin` has no argument, and `tests/Tools/GovernanceRecordTest.php` pipes the shipped record instead of passing a 9.5 KB base64 string through `escapeshellarg()` (which caps arguments at 8192 bytes on Windows). The documented commands use a portable PHP base64 producer. No calculation, public API or governance rule changed.

## \[0.8.0] - 2026-12-25

> **Release D — Advanced astronomy (minor).** Callers can now opt into
> configurable observation/refraction and ΔT models, rich Moon geometry and
> observation-report payloads, Qibla diagnostics and an identified magnetic
> heading, and source-backed jurisprudence profile revisions, with the model
> version, input assumptions, uncertainty/applicability status and independent
> validation evidence exposed on each advanced output. Every addition is
> opt-in: no signature, default output, golden row, warning code, status
> meaning, method-enum case, metadata schema or runtime dependency changed.
> Existing `toArray()` fields are unchanged everywhere; the sole additive
> exception is a `diagnostics` key on `alfalaq.qibla.outcome` (payload minor
> `1.0` → `1.1`, common envelope still `1.1`), which consumers may ignore.
> The magnetic adapter ships in its own package.

### Added

* Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema `1.0` and adds honest ADR-backed `documented_gaps` rows for `p2.1.models`, `p2.2.moon` (one per Moon payload), `p2.3.qibla.magnetic` and `p2.4.profiles`, with no fabricated source or relabelled `pin_parity` vector. `ValidationVector` gains optional `bindings` and `documented_gaps` gains optional `payload`, asserted by `ReleaseDEvidenceTest` against frozen output facts in `tests/Goldens/validation/release-d-outputs.json` (emitted assumptions re-verified against live producers by `ReleaseDProducerFactsTest`, curated model-version/applicability facts derived from shipped metadata); `tools/reference_validation.py` now projects each CSV vector onto its designated source only. GeographicLib remains the only accepted independent family; the evidence and no-source ADR is published at `docs/artifacts/2026-12-21-release-d-validation-evidence-adr.md`. No `src/`, numeric, warning, status, schema or golden change.

* P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): `ProfileRegistry::default()` appends `prayer.profile.authority.craag_algiers.v1` after the 18 legacy aliases, implementing the CRAAG / Algerian Ministry of Religious Affairs and Wakfs 2024 Algiers convention (18° Fajr, 17° Isha, Maghrib 3 min after sunset, Asr shadow factor 1) accepted by the PR 6 governance ADR with domain reviewer Dr. Youcef Belmehdi (independent of al-falaq and origin of the CRAAG parameters, per the `governance/authority-reviewer-amendment-adr.md` clarification; project-side implementation review remains separate). Five 2024 CRAAG table vectors pin all 30 markers within ≤1 min; before/after vs `MUSLIM_WORLD_LEAGUE` is the +3 min Maghrib safety margin. Opt-in only: no new `CalculationMethod` case, legacy default or golden change, silent override of caller adjustments, warning/status/schema change or version bump; `profile_id.authority`, `profile_id.community` and the concrete revision flip to `shipped` in the generated inventory.

* P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): `docs/governance/profile-decision-record.md` freezes the eight-field P3 §10 evidence gate, the seven P2 §7 difference kinds and the `prayer.profile.<namespace>.<name>.v<int>` id grammar, with a published process summary in `docs/user/calculation-methods.md` and a non-vacuity check extending `tests/Tools/GovernanceRecordTest.php`. No concrete profile id is frozen until an accepted primary source and a named independent domain reviewer sign the record; no `src/` change, new `CalculationMethod` case, caller-adjustment override, warning/status/schema/golden change or inventory flip (PR 7 owns concrete revisions).

* P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned `al-falaq/magnetic-declination` `0.1.0` package (`AlFalaq\Magnetic\<Model>`, tag pending core `v0.8.0` and requiring core `^0.8.0`) implements the core `ProvidesMagneticDeclination` port over caller-supplied inert data with a source manifest, canonical SHA-256 digest, admission ADR and its own CI; contributor and user integration guides carry a plain-`new` recipe using explicit coordinates and a decimal-year epoch with `QiblaResult::magneticHeadingWith()`. The core still ships no built-in magnetic model, keeps its `php`-only runtime requirement and reads no clock or network; `AlFalaq\Magnetic\*` stays reserved/external in the generated inventory, no external snippet runs in core dev dependencies, and no warning code, status meaning, schema, golden row or version changed.

* P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): `QiblaDiagnostics` ships as an additive trailing `diagnostics` key on `alfalaq.qibla.outcome` 1.1, derived from the shared `QiblaCalculator::solve()` trace (fixed `0.0` port-level convergence value, near-antipodal fact at `>= 19937.3 km`, and documented `1e-9°` bearing precision). No new warning code or status meaning, no `unavailable` in a successful outcome, and no change to `direction_degrees`/`distance_km` order, `magneticHeading()` signature, golden rows or runtime `require`.

* P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): `MagneticDeclination`, `MagneticHeading` (`alfalaq.magnetic_heading` 1.0) and the short-named driven port `Qibla\Contracts\ProvidesMagneticDeclination` ship with `QiblaResult::magneticHeadingWith(MagneticDeclination): MagneticHeading`, recording the caller's model id, epoch, validity range and uncertainty on a magnetic compass heading derived from the immutable true-north bearing (`heading_reference: 'magnetic'`, `derived_from: 'qibla_true_north'`). The core declares the port but never implements or bundles a geomagnetic model, leaving `AlFalaq\Magnetic\*` to the optional external `al-falaq/magnetic-declination` adapter; no change to `magneticHeading()` signature, `direction_degrees`/`distance_km`, golden rows or runtime `require`, and `AlFalaq\Magnetic\*` stays reserved/external.

* P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): `SkyPosition`, `ConjunctionEvent`, `MoonsetDiagnostics`, `IlluminationSample`/`MoonSeries` and `ObservationReport` join `TopocentricPositionCalculator`, `MoonsetDiagnosticsCalculator`, `SeriesCalculator` and `ConjunctionCalculator` over the P2.1 `DeltaTProvider`/`ObservationConditions` seams, with five shipped 1.0 schemas (`alfalaq.moon.sky_position`, `alfalaq.moon.conjunction`, `alfalaq.moon.moonset_diagnostics`, `alfalaq.moon.series`, `alfalaq.observation_report`). The explicit four-way fingerprint distinguishes `reference_frame`, `time_scale`, `horizon_assumption` and `null_behavior`, documents `no_conjunction_in_window` and `undefined_no_moonset` null behavior, and keeps `alfalaq.observation_report` as caller-supplied sighting evidence with no visibility verdict or authority announcement. No new warning code, status meaning, golden row, `toArray()` key order change to existing payloads, enum case or metadata schema `1.1` change.

* P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
  `ObservationConditions`, `RefractionModel` with internal `Astro` refraction
  adapters, `PrayerTimesCalculator::withObservationConditions()`,
  `Moon\Contracts\DeltaTProvider`, `DeltaTValue`,
  `CrescentCalculator::withDeltaTProvider()` and the frozen model/revision ids
  `solar.horizon-dip`, `solar.refraction.standard`, `solar.radius.standard`,
  `moon.delta-t.espenak-2005-2050.v1` and `dataset_id.delta_t`. All seams are
  additive: no new warning code, status meaning, golden row, `toArray()` key order, enum case or metadata schema `1.1` change; `default()` and all numeric outputs are byte-identical.

### Changed

* Shipped additive `diagnostics` key on `alfalaq.qibla.outcome` (`1.0` → `1.1`, minor): `QiblaCalculationOutcome::toArray()` emits a trailing `diagnostics` key, including `null` for legacy two-argument constructors. Consumers must accept the new key (ignoring unknown keys, including `null`); `result` and `metadata` are unchanged, and the common provenance envelope stays `1.1`. The external `AlFalaq\Magnetic\*` namespace stays `reserved`/`external` in the core inventory by design.

## \[0.7.0] - 2026-12-21

> **Release C — Ecosystem delivery and adoption (minor).** A new PHP
> application can install the core, select a named authority profile, produce a
> localized timetable, export it and attach a machine-readable explanation
> without importing `Astro` internals. Every addition is opt-in: no signature,
> result, golden row, warning code, status meaning, metadata schema, `toArray()`
> shape or runtime dependency changed. See the
> [migration guide](https://al-falaq.github.io/al-falaq/migration/) and the
> [compatibility policy](https://al-falaq.github.io/al-falaq/compatibility/)
> for the versioning rules.

### Added

* P1.5 root facade ([PR #84](https://github.com/Al-Falaq/al-falaq/pull/84)):
  `AlFalaq\AlFalaq\AlFalaq` composes the shipped services with seven workflow
  operations and six opt-in metadata siblings, with explicit `SUNSET` boundary
  inputs and no `FAJR` facade path. It reads no clock, infers no zone and
  selects no authority. No signature, calculation, warning code, status meaning,
  metadata schema, `toArray()` shape or runtime dependency changed.

* P2.5 batch timetable and caller-owned cache ([PR #85](https://github.com/Al-Falaq/al-falaq/pull/85)):
  `CacheKey`, `CalculationCache`, `BatchTimetableService`, `BatchRow` and
  `alfalaq.batch.row` 1.0 delegate per day to the single-day source of truth and
  turn a failed day into a failure fact with no new status; the cache port has
  no core implementation, static/global cache, I/O or clock. No new warning
  code or status meaning, no golden row, no existing `toArray()` change and no
  runtime dependency changed.

* P1.7 export and CLI packages
  ([ics-export #1](https://github.com/Al-Falaq/ics-export/pull/1),
  [timetable-export #1](https://github.com/Al-Falaq/timetable-export/pull/1),
  [cli #1](https://github.com/Al-Falaq/cli/pull/1)): deterministic ICS events
  with stable UIDs, locale-neutral CSV/JSON columns over the P1.6 schemas, and
  a CLI with explicit profile/dataset selection, documented exit codes,
  machine-readable errors and a reproducibility bundle, each on its own version
  stream. No core signature, result, golden row, warning code, status meaning,
  metadata schema or runtime dependency changed.

* P1.7 adapters ([PR #87](https://github.com/Al-Falaq/al-falaq/pull/87),
  [laravel #6](https://github.com/Al-Falaq/laravel/pull/6)): `al-falaq/laravel`
  opts into the root facade and an optional core cache adapter behind its
  unchanged 16 signatures; other frameworks remain named-owner recipes. No
  framework type or `Astro\` import crosses into core `src/`, and no core
  signature changed.

* P3.21–P3.24 ([PR #88](https://github.com/Al-Falaq/al-falaq/pull/88),
  [PR #89](https://github.com/Al-Falaq/al-falaq/pull/89),
  [PR #90](https://github.com/Al-Falaq/al-falaq/pull/90),
  [hijri-data-saudi #2](https://github.com/Al-Falaq/hijri-data-saudi/pull/2),
  [locale #1](https://github.com/Al-Falaq/locale/pull/1)): a reproducible
  benchmark report with eleven scenarios, a dated sourced comparison and
  governance decision records, and an integrity-only release-attestation schema
  and verifier with rollback identities in the package repositories. A digest
  proves integrity, not authenticity; signature verification, audit and SBOM
  stay with the packages. No calculation, dataset id or digest, golden row,
  warning code, status meaning or runtime dependency changed, and
  `MonthStartTableCalendar` stays integrity-only.

### Changed

* Documentation and inventory only: the generated public API inventory now
  records the Release C documentation schema ids and external package namespace
  identities as `reserved`/`external` by design, and the published API
  reference names each optional package and its owner. No calculation, result,
  golden row, wire shape or runtime dependency changed.

## \[0.6.0] - 2026-12-13

> **Release B — Global edge support and interoperability (minor).** Callers can
> now produce localized prayer schedules and Hijri dates across DST gaps/folds,
> half-hour zones, RTL and non-Latin numerals, and explicit authority datasets
> without a fork. Everything is opt-in: existing signatures, results and
> `toArray()` shapes are unchanged, and no migration is required. See the
> [migration guide](https://al-falaq.github.io/al-falaq/migration/) for the
> additive types and the [compatibility policy](https://al-falaq.github.io/al-falaq/compatibility/)
> for the versioning rules.

### Added

* P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in `LocalDateContext`,
  `LocalWallTime`, `DayRollover` and `LocalTimeDisambiguation` in `SharedKernel`.
  A local date carries a caller's zone and rollover policy without coordinates,
  parameters or a clock read; wall-clock resolution round-trips through the zone
  and rejects DST gaps and folds by default, with deterministic `EARLIER`/`LATER`
  UTC choices. No signature, result, golden row, warning code, status meaning,
  metadata schema or runtime dependency changed.

* P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
  `CalendarManifest`, the inert `MonthStartTable` port, the validating
  `MonthStartTableCalendar` adapter and `CalendarRegistry` in `Hijri`. The
  shipped generated tables gain the immutable identities
  `hijri.dataset.umm_al_qura.none.v1` and
  `hijri.dataset.mabims.{my,id,sg,bn}.v1`; `uqu` keeps its key and
  `generated_table` status. No conversion, metadata shape, warning code,
  status meaning, golden row or runtime dependency changed.

* P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): `LocaleId` and
  `FormatsLabels` in `SharedKernel`. `LocaleId` validates and normalises a
  restricted BCP 47 subset with strict parent truncation; rejected tags escape
  control characters and non-ASCII bytes to ASCII before a 64-byte bound, so
  error messages stay valid UTF-8 and cannot forge log lines. `FormatsLabels` is
  a key-based presentation port with six frozen label domains. Formatting remains
  presentation-only, and no calculation, golden row, warning code, status
  meaning, metadata schema, `toArray()` shape or runtime dependency changed.

* P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
  `CalculationProfile` and keyed `ProfileRegistry` in `Prayer`. The
  default registry resolves exactly 18 legacy aliases
  (`prayer.profile.legacy.<enum value>`) whose parameters are
  byte-for-byte the `CalculationMethod` defaults; `NONE` has no alias and
  stays an explicit `CalculationParameters::create()` recipe.
  Caller-defined profiles are code-defined only, with versioned ids and
  required authority/source/version metadata. No signature, enum value,
  golden row, warning code, status meaning, metadata schema, `toArray()`
  shape or runtime dependency changed.

* P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): `SchemaId`,
  `SerializesToSchema` and `SchemaSerializer` in `SharedKernel`. `toArray()`
  stays the only payload serializer; `SchemaSerializer` adds an opt-in wrapper
  (`envelope`, `envelope_version`, `schema`, `schema_version`, optional
  wrapper-level `display`, `data`) and never redefines a payload key. Every
  §9 schema id ships at `1.0`, the wrapper at `1.0`, and nested metadata stays
  `1.1`; JSON Schema documents with valid/invalid fixtures are checked in under
  `docs/schemas/`. No signature, warning code, status meaning, enum case,
  golden row, `toArray()` shape or runtime dependency changed.

* Optional packages and external identities (Release B, [locale package commit](https://github.com/Al-Falaq/locale/commit/c9e84d21d184645c4e477856d4501e8e386f55e5) and [Saudi data package commit](https://github.com/Al-Falaq/hijri-data-saudi/commit/03f4cc4f6c323b29c53059d9a87803648198fa9d)): `al-falaq/locale`
  0.1.0 supplies deterministic `FormatsLabels` formatters and MIT seed labels
  for `en`/`ar`/`fa`, and `al-falaq/hijri-data-saudi` 0.1.0 supplies the official
  KACST Umm al-Qura table `hijri.dataset.umm_al_qura.saudi.v1` under CC BY 4.0
  with key `uqu_saudi`. Both are selected explicitly; the generated `uqu`
  table, calculation results, golden rows, warning codes, status meanings,
  metadata schema and runtime `require` are unchanged.

### Changed

* P1.3 PR review follow-up: dataset ids match the provenance family as an
  explicit prefix so dotted authorities are preserved, revisions beyond
  `PHP_INT_MAX` are rejected, `CalendarRegistry::keys()` preserves registration
  order independently of lazy resolution and exports numeric aliases as
  strings, and the `MonthStartTable` contract states the whole-year layout the
  adapter enforces.
* P1.3 review closure: `CalendarRegistry::default()` now resolves shipped
  datasets lazily, so one request parses one table; `with()` rejects blank keys
  and dataset ids bound to another identity. `MonthStartTableCalendar` exposes
  `manifest()` / `authority()`, names the dataset id in range errors, and
  validates whole Hijri years with a month-1/day-1 anchor. `CalendarManifest`
  rejects the tabular family, and month-start parsing plus range-checked
  indexing are shared with the legacy lookup trait. Additive only: no
  conversion, metadata shape, golden row or runtime dependency changed.

## \[0.5.0] - 2026-12-05

> **Release A — Trust foundation, complete.** All six roadmap items are
> delivered: calculation metadata and warnings, applicability and status,
> independent reference validation, a generated public API inventory,
> executable architecture conventions, and a published compatibility policy.
> Alongside the user-guide documentation, this release carries the architecture
> and compatibility gates landed earlier in the cycle and bumps the runtime
> version constant to `0.5.0`. No calculation, golden, warning code, status
> meaning, schema version or runtime dependency changed.

### Added

* Astronomy fundamentals and beginner on-ramps
  ([issue #63](https://github.com/Al-Falaq/al-falaq/issues/63)): a glossary
  of the Moon, Hijri, time-scale and geodesy terms in Al Falaq's own terms,
  with API cross-links, a per-criterion input/score table, worked examples and
  source pointers. No calculation, criterion, calendar table, golden, warning
  code or metadata schema changed.
* Formal Release A closure: all six trust-foundation items are recorded as
  delivered and the release is versioned as `0.5.0`.
* Executable architecture conventions (P0.4): architecture gap table and new
  gates for strategy finality, service/port placement, and internal `Astro`
  types leaking into public signatures. Existing documented wiring seams are
  named in exact allow-lists with reasons; every new rule has a scanner
  regression probe, non-vacuity floor and allow-list rot check. No calculation,
  golden, schema, warning, status or public API changed.
* Public API inventory and compatibility policy (P2.6): a generated, CI-checked
  inventory of public classes, versioned schema ids and reserved identifiers
  seeded from the frozen P1/P2 registers; a kind-aware `ArchApiReferenceTest`
  rule with non-vacuous probes; and a published compatibility/deprecation
  policy with forward declarations for reserved ids. No calculation, golden,
  warning code, status meaning, schema version, public API or runtime
  dependency changed.

## \[0.4.1] - 2026-12-04

> **Behavior change — JAKIM Subuh is about eight minutes later.** The `JAKIM`
> preset now uses the official 18° Fajr angle decided at the 116th MKI
> Muzakarah (20–21 November 2019) and applied nationwide from Ramadan 2020,
> replacing the obsolete 20°. Isha stays at 18°; only Fajr/Subuh (and the
> times derived from it) move. If you publish Malaysian schedules from stored
> results, or need to reproduce the old convention, read this note before
> upgrading — you can keep 20° explicitly with
> `CalculationMethod::JAKIM->defaultParameters()->withFajrAngle(20.0)`. The
> JAKIM golden is no longer a Python parity vector: it is an official e-Solat
> timetable record at JAKIM's published zone reference points, drift-gated to
> ±5 minutes. All presets now report
> `CalculationMethod::SOURCE_VERSION = 'method-defaults-v2'` in metadata.
>
> With thanks to [@azuriru3 (Azril Rahman)](https://github.com/Al-Falaq/al-falaq/issues/59),
> who reported [issue #59](https://github.com/Al-Falaq/al-falaq/issues/59) with
> the KL date evidence and 13-zone averages, identified the official zone
> reference points, and reviewed the merged golden.

### Added

* Independent reference-validation foundation (C1): a checked-in validation
  ledger with source categories, per-field tolerances, offline shape and
  non-vacuity gates, and a categorized comparison harness. No calculation
  result, golden vector or public API changed.
* Independent reference validation evidence (C2): an independent WGS84 Qibla
  family from GeographicLib's published geodesic test set (Karney 2010/2013,
  DOI `10.5281/zenodo.32156`, SPDX `CC0-1.0`, verified SHA-256), checked in with
  per-field tolerances and compared through the categorized harness; explicit
  ADR-backed no-source findings for Prayer, Moon and Hijri; and per-vector
  unit/tolerance columns on the real-vector report. No calculation result,
  golden vector, warning code, status meaning or public API changed.
* Independent reference validation closure (C3): a published user guide summarising the accepted Qibla family and the ADR-backed no-source findings for Prayer, Moon and Hijri, wired into the docs site, citations and contributor map. This closes the P0.3 validation gap; no calculation result, golden vector, ledger schema or public API changed.

### Changed

* JAKIM now uses the official 18° Subuh angle adopted at the 116th MKI Muzakarah (20–21 November 2019) instead of the obsolete 20°, moving Subuh about eight minutes later ([Mufti WP, Al-Kafi #1638](https://muftiwp.gov.my/ms/artikel/al-kafi-li-al-fatawi/4271-al-kafi-1638-pasca-perubahan-waktu-subuh-adakah-waktu-syuruk-dan-imsak-berubah)). Its golden is generated from JAKIM's public e-Solat timetable at the official zone reference points and is drift-gated to ±5 minutes rather than pin-parity. The preset contract version is now `method-defaults-v2`.

## \[0.4.0] - 2026-11-30

### Added

* Shared applicability vocabulary in `SharedKernel`: `ApplicabilityState`,
  `DecisionKind`, `ModelApplicability`, and `Applicability`. Applicability is a
  separate fact from the warning-derived status and never overrides it.
* The calculation-metadata envelope moves to schema `1.1` with one additive
  `applicability` key (null until a context service supplies facts). Existing
  results, signatures, warning codes, status meanings and numeric outputs are
  unchanged.
* Per-context applicability facts: prayer publishes the solar model span and
  applied polar-fallback rule; Qibla publishes its geodesy model and true-north
  assumptions; Moon publishes ephemeris/conjunction and ΔT facts with the
  extrapolation state tied to its warning; Hijri publishes calendar
  coverage, frame and offset assumptions with an authority decision. Compact
  paths, results, warning codes and status meanings are unchanged.
* Applicability matrix and published guide (`docs/applicability.md`,
  `docs/user/applicability.md`), an executable integration recipe, and a
  schema-`1.1` migration note. Consumers must ignore unknown keys.

## \[0.3.0] - 2026-11-28

### Added

* Opt-in calculation metadata: `PrayerTimesCalculator::calculateWithMetadata()`
  and `TimetableService::monthlyWithMetadata()` return the unchanged result
  plus a provenance envelope (schema `1.0`) with requested/effective inputs,
  the full policy snapshot, stable warning codes, and a stable source
  registry. Legacy methods, return types, numeric outputs, and exception
  behavior are unchanged.
* Shared provenance vocabulary in `SharedKernel`: `CalculationMetadata`,
  `CalculationSource`, `CalculationWarning`, `LibraryVersion`, the
  `CalculationContext`/`CalculationStatus`/`WarningCode`/`SourceKind` enums,
  and the `IdentifiesCalculationSource` driven capability.
* Built-in source identity (`SOURCE_ID`, plus `meeus-2ed` on the solar engine)
  on `MeanSolarCalculator` and the twelve prayer strategies;
  `CalculationMethod::SOURCE_VERSION = 'method-defaults-v1'` pins the preset
  defaults independently of the package version.
* `CalculationParameters::toArray()` and `PrayerAdjustments::toArray()` for
  reproducible policy snapshots; `NightResolver` reports its selected mode
  beside Fajr and Isha.
* `docs/provenance.md` (contributor registry and semantics) and
  `docs/user/calculation-metadata.md` (published guide), plus an executable
  `calculateWithMetadata()` recipe in `docs/integrations.md`.
* Opt-in Qibla metadata: `QiblaCalculator::calculateWithMetadata()` returns
  `QiblaCalculationOutcome` with `QiblaCalculationMetadata`. It reports exactly
  one geodesy source, `heading_reference: true_north`, and a null
  `magnetic_declination_degrees` until a sourced magnetic model ships.
* Opt-in Moon metadata: `CrescentCalculator::atSunsetWithMetadata()`,
  `evaluateWithMetadata()`, and `evaluateGeometryWithMetadata()` return
  `CrescentGeometryOutcome` / `CrescentEvaluationOutcome` with
  `MoonCalculationMetadata`, covering ΔT origin and calibration, no-moonset,
  and the criterion-versus-observation warnings.
* Wire serializers `QiblaResult::toArray()`, `CrescentGeometry::toArray()`, and
  `CrescentVerdict::toArray()` for stable JSON payloads.
* Built-in Qibla/Moon source identities: `qibla.spherical`,
  `qibla.wgs84-karney`, `moon.ephemeris.meeus-2ed`,
  `moon.conjunction-search.meeus-hourly`,
  `moon.delta-t.espenak-2005-2050`, and the four `moon.criterion.*` ids;
  a caller ΔT override is reported as the synthetic `caller.delta-t` source.
  `SharedKernel\Traits\ResolvesCalculationSources` centralizes identification
  of wired components.
* Documentation for Qibla/Moon metadata in `docs/provenance.md`,
  `docs/user/calculation-metadata.md`, the Qibla/Moon appendices, and
  executable `docs/integrations.md` recipes.
* Opt-in Hijri metadata: `GregorianToHijriConverter::convertWithMetadata()`
  returns `HijriCalculationOutcome` with `HijriCalculationMetadata`, covering
  the calendar key/family/coverage, MABIMS country authority, covered span,
  table digest, offset source, date frame, and maghrib-only fallback. The
  compact `convert()` path is unchanged and is not deprecated.
* `CalendarProvenance`, `DescribesCalendar`, and the `HijriDateFrame` /
  `CalendarFamily` / `CalendarCoverage` enums.
* Built-in calendar identities on `TabularCalendar`, `UmmAlQuraCalendar`, and
  `MabimsCalendar`, with generated-table warnings and per-country MABIMS
  digests.
* `HijriDate::toArray()`.
* Generated/arithmetic/official coverage semantics and the
  `sunset_frame_maghrib_fallback`, `generated_calendar_table`, and
  `tabular_calendar_estimate` warnings.
* Documentation for Hijri metadata in `docs/provenance.md`, the published
  metadata guide, the Hijri appendices, and the executable
  `docs/integrations.md` recipe.

## \[0.2.0] - 2026-11-15

### Added

* `MabimsCalendar::country()` exposes the bound member state so a per-country
  `OffsetStore` can distinguish MY/ID/SG/BN; `name()` remains the generic
  `'mabims'` pin key. `CivilDate::MIN_YEAR`/`MAX_YEAR` centralize the
  1900–2100 window, and `HijriDataException` reports malformed generated
  month-start data instead of silently normalizing an impossible day.
* `tests/ArchShapeTest.php` now enforces the remaining `AGENTS.md`
  conventions: `Contracts/` interfaces-only, the exact `*Interface` suffix
  set, one named class per file, `readonly` value objects (property-free
  static holders aside), private trait helpers, and `default()` factories
  for public-context services (the two documented exceptions aside;
  `Astro/Services/` is internal).
* `docs/integrations.md` now has runnable recipes for Timetable, Sunnah,
  Crescent visibility, and Hijri conversion. `tests/Wiring/` extracts and
  executes every fenced PHP block, so the recipes cannot drift.
* `docs/README.md` now defines the contributor-vs-published documentation
  scope and maps every `docs/*.md` page to its user-facing counterpart;
  `tests/ArchDocsTest` gates the map and the docs paths cited by error
  messages.
* `docs/user/changelog.md` is generated from `CHANGELOG.md` by
  `tools/sync_changelog.php`; `composer changelog:check` runs in CI and the
  release gate, so the published changelog can no longer drift.
* Direct unit tests cover `Minutes::add()`, `Angle::toRadians()`,
  `Coordinates::__toString()`, and `CivilDate::compareTo()`.

### Changed

* `HijriCalendar::shift()` now validates the starting date even when the
  shift is zero, so an impossible date (e.g. day 30 of a 29-day month) can no
  longer pass through or skip a day; the contract also documents the
  ±3650-day magnitude cap. `TabularCalendar::toGregorian()` now rejects dates
  outside the Gregorian 1900–2100 window with a truthful
  `HijriOutOfRangeException` instead of a misleading range label or a raw
  `TypeError` for huge years.
* `Moon\ValueObjects\CrescentGeometry` now rejects a negative `widthArcmin` at
  construction, making the value object the single owner of the width
  invariant; the four criterion evaluators no longer repeat unreachable
  finiteness/width guards. Restored instances are revalidated in
  `__wakeup()`, so a serialized payload from before the guard cannot bypass
  the constructor and reach the evaluators. `CrescentCalculator::atSunset()`
  validates `deltaTOverride` before the sunset search, so an invalid override
  always raises `ValidationException` instead of losing to a polar-night
  `AstronomicalException`.
* `QiblaResult` drops a dead Makkah-self exemption branch (the distance-zero
  pair never admitted an out-of-range bearing), and
  `Wgs84KarneyCalculator` relies on `KarneyInverse`'s documented finite-result
  invariant instead of duplicating that guard.
* `GregorianToHijriConverter` now takes the `maghribAt()` fallback for every
  astronomical "schedule undefined" case (`AstronomicalException`), not only
  `UndefinedScheduleException`; validation errors still surface.
* `NightResolver` no longer computes high-latitude fallback portions on the
  seasonal path (MSC / `SEASONAL_TWILIGHT`), where they were discarded.
* **Breaking (0.2.0):** the prayer pipeline now rejects
  `HighLatitudeRule::TWILIGHT_ANGLE` with an interval-based Isha rule before
  the seasonal split, so `PrayerTimesCalculator::default()` / `defaultFor()`
  raise `ConfigurationException` from `calculate()` instead of silently
  skipping the check on the MSC / `SEASONAL_TWILIGHT` path. Use an
  angle-based Isha or a compatible high-latitude rule.
* `CalculationParameters` withers share one private `copyWith()` construction
  site, so a future field cannot be dropped by a missed wither.
* `NextPrayerResolver` and `TimetableService` expose `default()` factories.
* Prayer engine: the solar triplet no longer recomputes the declination from
  the Julian Day — it reuses the apparent longitude and obliquity it already
  holds. `declinationFrom()` is now the single owner of the formula. Output
  is unchanged (all 5,133 golden rows stay green); the redundant work was
  measured at 19.8% of a solar triplet's trig cost.
* Bench harness: the printed contract and the enforced contract now agree.
  The tripwires are printed as the contract (single-day 50 ms, year 30,000 ms,
  unchanged) and the PRD figures are printed on their own line as
  hardware- and load-dependent references that are explicitly not gated.
* Golden coverage: Turkey, Kemenag, MUIS and Brunei move from 2 golden rows
  to the 6-date grid. MUIS gains four official rows from the published MUIS
  2025 timetable; Turkey, Kemenag and Brunei gain drift-gate rows for the
  dates their official tables could not cover.
* The Kaaba coordinates get a single owner (`SharedKernel\ValueObjects\Kaaba`);
  the public `GeodesyCalculator` constants now reference it, so the Prayer
  polar fallback and the Qibla geodesy cannot drift apart.
* `docs/user/api-reference.md` now names the whole public surface, and a new
  arch gate (`tests/ArchApiReferenceTest.php`) fails the build when a public
  class is added without a reference entry.
* Docs-site dependencies are audit-gated (`npm audit --omit=dev --audit-level=moderate`) and tracked by Dependabot; `undici` and
  `postcss-selector-parser` were refreshed to clear the current advisories.
* `docs/migration.md` is scoped as the M1-M5 architecture record; the live
  0.2.0 upgrade guide remains `docs/user/migration.md`.
* `PrayerTimesCalculator::calculate()` documents the Asr clamp order: the
  Maghrib clamp is the final authority, so `asr <= maghrib` always holds and
  `dhuhr <= asr` holds whenever `dhuhr <= maghrib` (the empty-adjustment
  ordering sweeps assert that for the supported grid). High-latitude caller
  offsets can invert the anchors, in which case the Maghrib clamp wins by
  design.
* The `composer ci` gate now includes `changelog:check`; `AGENTS.md` records
  the docs scope and the npm audit gate.

### Removed

* **Breaking (0.2.0):** `SharedKernel\Contracts\ClockView` — it shipped in
  `v0.1.1`, but the library never used it. Host apps that implemented the
  optional clock port should remove that implementation and migrate type
  hints to a host-owned or PSR clock interface. Keep the adapter only if host
  code still calls `now()` or uses it to supply `$nowUtc`; the library still
  takes `$nowUtc` explicitly, and the `psr/clock` suggestion is unchanged.
  This break requires a minor version (`0.2.0`), not a patch.
* `Astro\ValueObjects\SolarPosition` and `MeanSolarCalculator::position()` —
  the only caller was `position()`'s own test, and the class is `@internal`.

### Fixed

* The moon-age regression tests now exercise the real 2025-03-29 conjunction:
  the conjunction-at-sunset floor and the previous-lunation branch are pinned
  to recorded values, replacing tests that claimed those branches while
  querying an unrelated Julian day. Reflection-only constructor/private-method
  tests for the moon-age search and the WGS84 strategy were removed; the same
  behavior is covered through the public API.
* The sunset frame no longer fails when the backward probe has no previous
  day to ask about: at `1900-01-01` the probe is skipped, and when the
  previous UTC day's schedule is undefined (e.g. polar night) while the
  current day's maghrib is defined, the current UTC day is used.
* The public-API reference is checked in both directions: a documented class
  that no longer exists fails the build.
* The bench harness printed a budget it did not meet and enforced a gate 25x
  looser than that budget. The printed contract and the enforced contract now
  agree.
* `composer mutation` could not run locally: Composer's default 300-second
  process timeout killed the Infection run partway through (about 1,680 of
  2,377 mutants). `composer.json` now sets `config.process-timeout: 0`,
  matching the `COMPOSER_PROCESS_TIMEOUT=0` that CI already exports.
* Inline source FQCNs and deleted-code blank-line runs were removed; new arch
  gates reject both patterns so they cannot regrow.
* `MeanSolarCalculator::afternoonAngle()` maps an exactly-cancelled Asr
  cotangent denominator (`shadowLength === -tan(|lat - dec|)`, the pin's
  `ZeroDivisionError` point, reachable for custom shadow factors past
  \~2.3 at high latitudes) to the unreachable `NAN` sentinel instead of
  letting PHP 8 raise a `DivisionByZeroError` that escapes the library
  exception contract. Negative cotangents keep flowing through verbatim.
* `Astro\ValueObjects\SolarTime` accepts any zero-offset zone: an
  `@`-epoch instant or a `+00:00` zone is UTC but reports the zone name
  `+00:00`, which the old `getTimezone()->getName() !== 'UTC'` check
  falsely rejected. The check now tests `getOffset() !== 0`; non-UTC
  offsets still reject with the same message. Accepted instants are
  normalized to named UTC, so a zone such as `Europe/London` (offset 0 in
  winter) cannot cross its DST transition inside interval math. The same
  zero-offset rule now governs `Minutes::roundedHalfUp()`, `PrayerSchedule`,
  and `NextPrayerResolver`; `Minutes` normalizes accepted instants to named
  UTC, so explicitly-wired engines returning `@`-epoch or `+00:00` values
  flow through `calculate()`.
* `Astro\Services\GeodesyEngine::inverse()` now validates its four float
  inputs at the engine boundary (finite latitudes within \[-90, 90] and
  longitudes within \[-180, 180]), matching `KarneyInverse::inverse`, so a
  direct call can no longer turn out-of-range coordinates into silent
  finite garbage. Wired callers already passed validated `Coordinates`,
  so no public-path output changes.
* A `MaghribRule` or `IshaRule` that reports neither an angle nor an
  interval now raises `ConfigurationException` at the pipeline boundary.
  It previously raised `AstronomicalException`, which the Hijri sunset
  bridge could mistake for an undefined schedule and retry. The Umm al-Qura
  Ramadan interval override now validates the rule's own accessors first,
  so an invalid custom `IshaRule` cannot be masked by the 120-minute
  override. `docs/user/errors.md` now lists this source.
* `SunnahCalculator` no longer duplicates `SunnahTimes`' degenerate-night
  guard; the value object stays the single owner, and the sign-aware
  seconds modifier keeps the intermediate arithmetic well-formed so the
  value object's constructor reports the invalid night.
* Unreachable `DateTimeImmutable::modify()`/`getTimezone()` failure guards
  were removed from `Minutes`, `CivilDate`, `SunnahTimes`,
  `SunnahCalculator`, and `NightResolver`: every modifier is generated and
  valid, so the legacy `false` branch cannot run.
* Reflection-only constructor/private-method coverage tests
  (`ValueObjectPrivateConstructorTest`, `NightResolverPrivateTest`,
  `PrayerTimesCalculatorPrivateTest`, and two `SharedKernelTest` cases)
  were removed; the claimed pcov limitation was false, and the same
  behavior is covered through public APIs.
* `maghribAt()` docs now separate an undefined solar day
  (`UndefinedScheduleException`: sunrise, transit, or sunset missing) from an
  unreachable angle-based maghrib (`AstronomicalException`), with a
  regression test pinning Tehran's 4.5° maghrib at 64°N where the sun sets
  but never reaches the angle. `docs/hijri.md` now qualifies the polar-day
  `UndefinedScheduleException` to rules that leave the day undefined and
  documents the `NEAREST_DAY` 2100-12-31 edge.
* Method-count docs now agree with the enum: 18 presets plus `NONE` = 19
  cases. The M1 freeze shipped 17 presets plus `NONE` (11 pin cells and six
  table-confirmed conventions); UOIF is the Wave-2 18th preset, never part
  of pin parity.
* The generated changelog page no longer starts with an HTML comment:
  `starlight-versions` re-parses every page as MDX when freezing a release,
  and `remark-mdx` rejects `<!-- -->`, so `npm run build` failed before the
  0.2.0 docs snapshot could be generated. The page stays generated and
  CI-checked; only the invisible marker is gone.

## \[0.1.1] - 2026-10-14

No library change since 0.1.0 (`src/`, `tests/`, Composer manifest untouched).

### Added

* Docs branding from the repository artwork (#39): header logo light/dark
  128px pair (dark colour-negated, alpha preserved) plus a stable 96px PNG
  favicon, generated by `docs_site/scripts/build-logo.mjs`
  (`npm run build:logo`); root `al-falaq-logo.png` is `export-ignore`d from
  Composer archives and triggers the docs workflow on change.

### Fixed

* Docs Starlight edit links and last-updated dates for symlinked sources
  (#37): route middleware rebuilds both from the real `docs/user/` path;
  synthetic routes get no edit link; misleading `editLink.baseUrl` removed.
* Docs 404 page no longer shows a version selector pointing at nonexistent
  version-specific 404 URLs (#38: `exclude: ['404.md']`).

### Changed

* CI github-actions group bump (#36): `actions/checkout` 5.1.0 → 7.0.1,
  `actions/setup-node` 4.4.0 → 7.1.0, `actions/upload-pages-artifact`
  3.0.1 → 5.0.0, `actions/deploy-pages` 4.0.5 → 5.0.1 (full-SHA pins kept).

## \[0.1.0] - 2026-10-14

### Added

* Versioned user documentation (Astro Starlight, GitHub Pages): `docs/user/`
  concept-first guides (prayer, methods, madhab, high-latitude, polar,
  timetable, Qibla, Sunnah, moon, Hijri, timezones, framework integration,
  errors, API reference, migration, changelog, citations) snapshotted per
  release under `docs/user/vX.Y.Z/`, built via `docs_site/` with the
  `starlight-versions` switcher.

* UOIF 12/12 preset (Wave 2, issue #7): `CalculationMethod::UOIF` with
  fajr 12°, isha `AngleIsha(12°)`, sunset maghrib, zero offsets and no
  method adjustments (the single-source ±5 min claim rejected). Cited to
  the 1994 Dar el-Fatwa text + Jaballah 2012 statement + ECFR Dublin 2004
  toleration, communally confirmed current (Musulmans de France, Feb 2026)
  and cross-checked against the praytimes.org France row; the 14/15
  compromise never landed. Drift-gated golden
  (`tests/Goldens/prayer_uoif.csv` via `tools/gen_self_prayer_goldens.php`;
  pin has no UOIF cell — never claimed as pin parity).

* Sunnah maghrib anchor + Tehran/Morocco provenance verdict: `SunnahTimes`
  gains the 5th `maghrib` anchor (append-last; stale 4-arg calls fail with
  `ArgumentCountError`) with dual degenerate guards (`fajr <= lastThird` +
  `fajr <= maghrib`) and a working zone-agnostic `nightFraction()`
  (UTC-normalize, same `round(nightSeconds * f)` + `Minutes::roundedHalfUp`
  arithmetic as `SunnahCalculator`, convert back so `forZone()` commutes;
  thirds-equality, invalid-fraction, and commutativity pins in
  `SunnahCalculatorTest`). Tehran/Morocco arbitration per the §3 decision
  rule was inconclusive — no machine-readable 30-day official archive at
  `https://www.fm6oa.org/en/prayer-times/` (Habous Rabat dailies) or UT
  Geophysics (convention documented at `https://praytimes.org/docs/methods`;
  both accessed 2026-10-11) — so NO preset change: Tehran 17.7/14/maghrib-4.5
  cross-checked exactly against `batoulapps/adhan-js@a2c4bda` `Tehran()`
  (`src/CalculationMethod.ts`) and re-pinned as a drift gate (not an oracle);
  Morocco 19/17 stays a labelled Habous convention (fajr 18-vs-19 undecided;
  no `batoulapps/adhan-*` preset exists — verified adhan-js@a2c4bda and
  adhan-java) and Tehran isha 14° is flagged convention, not official.
  `self:` source tags retired; both CSVs regenerated byte-stable on times.
  `docs/sunnah.md`, `docs/prayer.md`, design docs synced to code.

* M0 skeleton: composer manifest, SharedKernel value objects, domain stubs per the §8 tree, Pest 3 + ArchTest, CI matrix, examples, tools placeholders.

* M1 prayer parity: presets frozen (18 methods, dual-entered from pin
  `a7baa8b202790d3bc84c47a610ac763be6c0b7e7`, freeze `c151828`
  checksummed `sha256 3bb6df93…9356`); Meeus Ch.15/25 engine
  (`MeanSolarCalculator`: transit/hour-angle interpolation, solar coordinates,
  EoT); full pipeline (`PrayerTimesCalculator` + polar/high-latitude/Ramadan
  branches) + `TimetableService` + `NextPrayerResolver`; goldens 100%
  minute-equality (15 files: 11 pin + turkey/kemenag/muis/brunei official-table
  vectors; tehran/morocco pending, no obtainable tables). Known gaps: UOIF
  preset added in 0.1.0; pin-only cell — never claimed as pin parity;
  provisional residual cells emptied per file with
  reasons (`adee976`: turkey Dec maghrib +1 seasonal wobble; kemenag 13 cells
  ±1 ephemeris gap vs Kemenag tables; muis June fajr single-cell rounding
  noise; brunei dhuha — no published KHEU Doha definition — + Dec ±1 noise);
  abs-vs-signed seventh-gate resolved to signed `latitude >= 55` (`47facea`).
  `docs/prayer.md` algorithm appendix synced to code.

* M2 qibla WGS84 ellipsoid: `Wgs84KarneyCalculator` (previously a
  `LogicException` stub) now solves the Qibla on WGS84 via a vendored
  GeographicLib 2.1 Karney (2013) inverse — `KarneyInverse` engine
  (`src/Astro/Services/KarneyInverse.php`, `@internal`, MIT/X11 © Charles
  Karney, pin `a7baa8b`), azimuth unwound from `(-180, 180]` into `[0, 360)`
  with the `>= 360 → 0.0` re-clamp, Makkah-self clamped to `0.0`/`0.0`.
  `QiblaCalculator::wgs84()` is usable; `default()` stays spherical.
  The spherical engine (`GeodesyEngine::inverse`) gained the same
  `>= 360 → 0.0` re-clamp: a bearing a few ulps below zero (a point
  micrometres east of Makkah's meridian, e.g. `39.82618180000001`)
  previously unwound to exactly `360.0` (ulp(360) ≈ 5.7e-14), which
  `QiblaResult` rejects with `ValidationException`; pinned by
  `testSphericalTinyNegativeAzimuthDoesNotWindTo360`.

* M2 qibla goldens: `tests/Goldens/qibla_wgs84.csv` (23 cities, 6-dp
  bearings / 3-dp distances, gates ≤ 1e-6° / ≤ 1e-3 km) +
  `tools/gen_qibla_wgs84.py` regenerator; near-antipodal convergence
  (`(-20.4, -139.2)` → `31.740215702°` / `19862471.480885 m`) and the
  degenerate invariants pinned in `tests/Astro/KarneyInverseTest.php` /
  `tests/Qibla/QiblaCalculatorTest.php`. Algorithm appendix synced to
  the landed iteration caps (`_MAXIT1 = 20`, `_MAXIT2 = 83`, `_TOL0 = 2^-52`
  ladder) — the Vincenty fallback clause is retired, none remains;
  `docs/qibla.md` gained the WGS84 section with the measured
  spherical-vs-ellipsoidal divergence (max |Δdirection| `0.252273°` at
  Auckland NZ).

* **M4 Hijri calendars**: `TabularCalendar`, `UmmAlQuraCalendar` and
  `MabimsCalendar` implement the widened 5-method `HijriCalendar` contract
  (`fromGregorian`, `toGregorian`, `monthLength`, `shift`, `name`).

* `GregorianToHijriConverter` is implemented: own-zone or UTC civil-date frames,
  optional sunset rollover against the observer's maghrib, and `OffsetStore`
  corrections applied as a single Hijri shift.

* `MabimsCountry` (`MY`/`ID`/`SG`/`BN`) as a pure table key.

* Pin-generated, digest-pinned month-start tables in `src/Hijri/Data/`, with
  `tools/gen_hijri.py` for reproducible regeneration.

### Changed

* `HijriCalendar::fromGregorian()` now takes `CivilDate` only.
* Prayer wiring goes through the new `SolarDayEngine` port:
  `PrayerTimesCalculator::__construct` takes the day engine first
  (`default()`/`defaultFor()` supply `MeanSolarCalculator`; implement the
  port for test doubles). `MeanSolarCalculator` is the stable default
  adapter for explicit wiring. The shipped calculator still accepts
  `Coordinates|array` via contravariance; the interface keeps `Coordinates`
  so existing implementations keep loading.
* `HighLatitudeCorrection::portions()` takes only the angles adapters read
  (`float, ?float`); place/date dropped (breaking for custom implementations).
* `PrayerTimesCalculatorInterface` gains `maghribAt()`; the Hijri converter
  hints the interface (breaking for custom implementations, which must add
  the method).
* Moon age search extracted to the `ConjunctionSearch` port
  (`EphemerisConjunctionSearch` adapter; breaking for direct
  `CrescentCalculator` constructions, which take it as a new argument).
* Ramadan consistency fails fast: `create()` and `withRamadan()` reject
  `isRamadan` outside Umm al-Qura (previously thrown at `calculate()` time).
* Wiring tests execute the documented snippets (calculate/resolve/shapes),
  not just wiring existence.
* Harness closure: degenerate Qibla rows owned once (`golden_cities`);
  tool inventory single-sourced (ARCHITECTURE owns it); Rector removed
  (configured-never-run, and its sets fight the doc gate); PHPStan scope
  stays `src`/`tests` by explicit decision (strict max finds only working
  idioms in maintainer scripts).
* Night temps extracted to the internal `NightResolver` step (single owner
  for seasonal / NONE-raw / portions fajr+isha logic; composed from the
  injected strategies, no new port).
* Day-engine port drops the unused `SolarModel` subdivision (folded in).
  The `hourAngle` / `hourAngleFloat` pair stays deliberately: floored UTC
  instants for Prayer minute parity vs raw fractional hours for sub-second
  Julian-day math (unifying behind either precision breaks the other side's
  gate — verified against the KL 1e-6 deg deep pin).
* Prayer rule validation lives behind the rule interfaces: `IshaRule` and
  `MaghribRule` gain `validate()` (angle finite in \[0, 30] or valid interval),
  and `CalculationParameters` no longer branches on shipped concretes — custom
  third-party rules are honored through the interface (breaking for custom
  implementations, which must add the one method).
* Coverage floor raised 80 → 85.
* Coverage floor raised 85 → 95.
* Infection MSI≥85% + covered-MSI≥85% gated in CI (`composer mutation`; `KarneyInverse` core file-excluded — survivors behavior-identical at the 1e-9°/1e-6m pins in `KarneyInverseTest`).
* Harness truth fixes: removed dead `Comparator::floatsEqual()` (plus its two
  tolerance constants) — the live golden story is minute equality; the coverage
  gate prints a machine-readable `status=no-driver` marker on driverless runs
  and parses the `Lines:` summary defensively; bench documented as loose
  50ms/30000ms tripwires with the PRD 2ms/1000ms/16MB budgets as headroom.
* Crescent null-window ownership: `Mabims1992Evaluator` owns the full rule plus
  the no-moonset alt/elongation fallback; the orchestrator
  delegates unconditionally, retiring its inline duplication.
* Qibla normalization: `QiblaCalculator` requires its geodesy (no nullable +
  throw); Kaaba facts move to the `GeodesyCalculator` seam; `Angle` owns the
  unwind (incl. the 360.0 ulp guard) and one shared self-clamp serves both
  adapters (breaking: `new QiblaCalculator()` without an argument).
* Harness structure: arch god-test split by concern (`ArchShape/Docs/Layering`
  * shared `ArchSupport`, same 14 tests); one `GoldenLoader` serves all four
    golden suites (Qibla/Moon/Hijri/Prayer `checkFile` included); city grids
    shared via `tools/golden_cities.py` (Qibla regens proven byte-identical);
    `composer goldens` lists/delegates generator targets.

### Removed

* `HijriDate::plusDays()` — use `HijriCalendar::shift()`.
* Prayer `AsrRule` seam (`AsrRule`, `ShafiAsr`, `HanafiAsr`) — the closed
  `Madhab` enum already carries `shadowLength()` (1.0 Shafi, 2.0 Hanafi),
  which the pipeline now reads directly.
* Astro `LunarPosition` value object — test-only bundle never constructed in
  `src/` (engines return shape-arrays; the live contract is
  `CrescentGeometry`).

### Fixed

* A forward `shift()` that lands exactly on a table's sentinel month now raises
  `HijriOutOfRangeException` instead of returning an unsupported date.
* `SunnahTimes::nightFraction()` now returns a strictly interior instant
  (`maghrib < result < fajr`); previously the minute-rounded output could land
  exactly on an anchor (maghrib or fajr) on short nights. Regression test in
  `tests/Prayer/SunnahCalculatorTest.php`.

## How versioning works here

* **Payload contracts are versioned.** `PrayerSchedule::all()` keys and order, `QiblaResult` shape, `CrescentGeometry` fields, and `HijriDate` shape do not change without a minor bump.
* **Documentation is snapshotted per release.** When a version tag ships, the current user docs are frozen under `docs/user/vX.Y.Z/` with a `docs_site/src/content/versions/vX.Y.Z.json` sidebar snapshot, and `docs_site/versions.json` gains the entry. The `Latest` docs always track `main`.
* **Goldens move with code.** Every numeric behaviour is pinned against golden vectors; intentional divergence updates docs and goldens together, with provenance cited.

## See also

* [Migration](../migration/) — upgrade instructions per change
* [Citations](../citations/) — sources behind the numbers
