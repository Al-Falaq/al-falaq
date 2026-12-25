# Release D — Validation evidence and no-source findings ADR

**Date:** 2026-12-25 · **Ledger revision:** `1.0` (schema unchanged; nine new
`documented_gaps` rows) · **Status:** accepted evidence closure for the Release D
exit gate.

This ADR extends the [C2 reference evidence ADR](2026-12-01-reference-evidence-adr.md)
and the [contributor validation contract](../validation.md). It proves the four
exit-gate clauses — model version, input assumptions, uncertainty/applicability
status, and independent validation evidence or an honest ADR-backed no-source
finding — for the advanced outputs shipped by Release D (P2.1–P2.4). No
`src/` code, numeric output, golden row, warning code or status meaning changed.

## Exit-gate fact table

`tests/Goldens/validation/release-d-outputs.json` records two kinds of facts:
`input_assumptions` are verbatim producer-emitted values from `toArray()` /
metadata, re-verified against live producers on every run by
`ReleaseDProducerFactsTest`; `model_version` and `applicability_status` are
curated from shipped metadata `SOURCE_ID` entries / documented no-status
payloads (no `src/` class emits those two as keys, and the plan excludes adding
them). `ReleaseDEvidenceTest` asserts each frozen fact against those checked-in
records for every covered context and every Moon payload; nothing is recomputed
by the gate and no clock is read.

Per-row capture inputs (so each fixture row can be replayed):

| Fixture key | Captured from |
|---|---|
| `p2.1.models`, `p2.2.moon:sky_position`, `p2.2.moon:moonset_diagnostics`, `p2.3.qibla.magnetic`, `p2.4.profiles` | Algiers `(36.75, 3.00)`, `2024-06-15` / `2024-06-15T18:00:00+00:00`, default wiring (p2.1 models use `ObservationConditions::standard()`, p2.4 uses `prayer.profile.authority.craag_algiers.v1`) |
| `p2.2.moon:series` | Algiers `(36.75, 3.00)`, `2024-06-15T18:00:00+00:00`..`20:00:00+00:00` at 60-minute cadence, `SeriesCalculator::default()` |
| `p2.2.moon:conjunction` | `ConjunctionCalculator::default()->search(2024-06-15, 2024-07-15)` (conjunction-containing window; a single-day window would yield `no_conjunction_in_window`, not `none`) |
| `p2.2.moon:observation_report` | `ObservationReport::sample()` — caller-supplied sample (Kuala Lumpur, 2025-03-01, `moon.criterion.odeh`), not an Algiers computation |

| Context / payload | Model version (shipped) | Input assumptions (shipped) | Applicability / uncertainty status | Independent evidence or gap |
|---|---|---|---|---|
| `p2.1.models` | `prayer.high-latitude.middle_of_night`, `prayer.isha.angle`, `prayer.maghrib.interval`, `prayer.method.muslim_world_league@method-defaults-v2`, `solar.mean-meeus@meeus-2ed` | `refraction_model=standard`, `pressure_hpa=1010`, `temperature_c=10`, `elevation_m=0`, `rounding=half_up_to_minute_utc` | `supported`, decision `none` (`1900-01-01..2100-12-31 CE` per `docs/applicability.md`) | `documented_gaps` (no licence-clear digest-verified external series) |
| `p2.2.moon:sky_position` | `moon.delta-t.espenak-2005-2050.v1` | `reference_frame=topocentric`, `time_scale=utc`, `horizon_assumption=none_topocentric`, `null_behavior=none`, `refraction_model=solar.refraction.standard`, `pressure_hpa=1010`, `temperature_c=10` | `none` — geometry-only payload, no status block; ΔT calibrated `2005..2050` | per-payload `documented_gaps` |
| `p2.2.moon:conjunction` | `moon.delta-t.espenak-2005-2050.v1` | `reference_frame=apparent_geocentric`, `time_scale=utc`, `horizon_assumption=none_geocentric`, `null_behavior=none`, `refraction_model=solar.refraction.standard`, `pressure_hpa=1010`, `temperature_c=10` | `none` — geometry-only payload, no status block | per-payload `documented_gaps` |
| `p2.2.moon:moonset_diagnostics` | `moon.delta-t.espenak-2005-2050.v1` | `reference_frame=apparent_geocentric`, `time_scale=utc`, `horizon_assumption=fixed_depression_-0.8333_deg`, `null_behavior=none`, `refraction_model=solar.refraction.standard`, `pressure_hpa=1010`, `temperature_c=10` | `none` — geometry-only payload, no status block | per-payload `documented_gaps` |
| `p2.2.moon:series` | `moon.delta-t.espenak-2005-2050.v1` | `reference_frame=apparent_geocentric`, `time_scale=utc`, `horizon_assumption=none_geocentric`, `null_behavior=none`, `sampling_interval=60_minutes`, `refraction_model=solar.refraction.standard`, `pressure_hpa=1010`, `temperature_c=10` | `none` — geometry-only payload, no status block | per-payload `documented_gaps` |
| `p2.2.moon:observation_report` | `caller.observation.local` | `criterion_id=moon.criterion.odeh`, `reference_frame=caller_supplied`, `time_scale=utc`, `horizon_assumption=caller_supplied`, `null_behavior=none` | `none` — caller-supplied evidence, no visibility verdict or status; an observation report is evidence, never an automatic sighting | per-payload `documented_gaps` |
| `p2.3.qibla.magnetic` | `qibla.spherical@todhunter-haversine` (true-north geodesy); magnetic sibling carries caller `model_id`, `epoch`, `valid_range`, `uncertainty_degrees` | `heading_reference=true_north`, `magnetic_declination_degrees=null` on core metadata; magnetic sibling `heading_reference=magnetic`, `derived_from=qibla_true_north` | `none` — magnetic sibling payload, no status block; `unavailable` never a successful outcome | `documented_gaps` (no accepted geomagnetic release); existing C2 GeographicLib vectors validate true-north geodesy |
| `p2.4.profiles` | `prayer.profile.authority.craag_algiers.v1` | `method=muslim_world_league`, `maghrib_rule=interval`, `maghrib_minutes=3` | `supported`, decision `none` (prayer metadata with profile parameters) | `documented_gaps` (no licence-clear redistributable P0.3 table fixture); PR 6/7 ADR vectors in `tests/Prayer/CalculationProfileRevisionTest.php` |

## Per-stream source review and no-source decision

- **P2.1 models** — Candidate families: published refraction/horizon/radius
  references and a dated ΔT series. No licence-clear, digest-verified external
  series with a checked-in fixture was accepted. `ObservationConditions`,
  `RefractionModel`, `DeltaTProvider` and their frozen source ids/revisions
  (`solar.horizon-dip`, `solar.refraction.standard`, `solar.radius.standard`,
  `moon.delta-t.espenak-2005-2050.v1`) are recorded in
  `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md` and pinned in
  `release-d-outputs.json`. No synthetic vector was created.
- **P2.2 Moon** — Candidate family: an independently authored lunar ephemeris or
  crescent-observation report set. No licence-clear, provenance-complete,
  machine-readable comparison fixture was accepted for any of the five payloads
  (`sky_position`, `conjunction`, `moonset_diagnostics`, `series`,
  `observation_report`), so each payload has its own `documented_gaps` row with
  a `payload` field. Geometry payloads emit no status block by design;
  `ObservationReport` carries caller-supplied sighting evidence and never a
  visibility verdict or authority claim.
- **P2.3 Qibla / magnetic heading** — The C2 GeographicLib family
  (`geographiclib-geodtest-2010`, CC0-1.0, SHA-256 verified) remains the only
  accepted P0.3 independent family, validating true-north ellipsoidal geodesy
  through vectors `qibla.geodtest.direction` and `qibla.geodtest.distance`.
  No authoritative geomagnetic model release with a stated epoch, uncertainty
  and digest-verified declination fixture was accepted; the optional
  `al-falaq/magnetic-declination` package ships only a research placeholder by
  its model-admission ADR, with no coefficients.
- **P2.4 profiles** — The CRAAG / Algerian Ministry 2024 Algiers tables were
  accepted under the PR 6 governance ADR (domain reviewer Dr. Youcef Belmehdi,
  independent of al-falaq) and compared in
  `tests/Prayer/CalculationProfileRevisionTest.php` on five dates (30 markers
  within ≤1 min, 22 exact, +3 min Maghrib before/after vs MWL). Because the
  official state publication states no open-data licence, its rows are **not**
  vendored as a P0.3 source fixture; the P0.3 ledger therefore records an
  honest `documented_gaps` row rather than relabelling those ADR vectors as an
  accepted independent family.

## Alternatives, dissent and migration

- **Alternatives / dissent:** deriving expected Release D values from our own
  implementation was rejected as circular; relabelling `pin_parity` or ADR
  comparison vectors as independent P0.3 evidence was rejected; widening a
  tolerance to force a pass is forbidden without a new ledger revision and ADR.
  A legitimate disagreement between authority conventions remains a policy
  fact, never a tolerance failure.
- **Independent reviewer:** C2 independent reference validation (GeographicLib
  family) is unchanged. The Release D no-source findings were reviewed by the
  Al-Falaq core team as part of PR 8; no new external source was claimed as
  independently validated.
- **Migration:** additive ledger-only revision (`schema_version` stays `1.0`);
  nine `documented_gaps` rows added (stream-level + five Moon payload rows),
  existing two Qibla vectors and three C2 gaps untouched. `ValidationVector`
  gains optional `bindings` and `ValidationLedger` preserves `bindings` and
  gap `payload`; `tools/reference_validation.py` projects each CSV vector onto
  its designated source only. No warning code, status meaning, schema version,
  `toArray()` shape, golden row or runtime dependency changed.

## Offline verification

```bash
composer validate:references
python3 tools/reference_validation.py check
vendor/bin/phpunit tests/Goldens/Validation --no-coverage
composer ci
```

`python3 tools/reference_validation.py fetch` stays a maintainer-only command
and is never run in CI. The shipped-facts fixture
`tests/Goldens/validation/release-d-outputs.json` is captured from the shipped
`toArray()` / metadata outputs for the fixed inputs above; its values are
re-verified by `ReleaseDEvidenceTest` against the frozen expectations in that
test, and any change to shipped output facts requires a new ledger revision and
this ADR.
