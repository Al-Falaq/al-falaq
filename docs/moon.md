# moon

M3 scope: crescent geometry at local sunset + Yallop/Odeh/MABIMS evaluators.
No weather, optics, horizon, or religious-ruling content: scores only.

## Characterization goldens (regression, not geometric truth)

Unlike Qibla (two float orders of one closed form), no independent
implementation exists: the golden is the committed pipeline recorded live
(~1.4k ephemeris evaluations per call: 721 hourly age samples × Sun+Moon).
Tautology guards: structural identities per row, exact-threshold criterion
checks, and the committed KL/Makkah agreement matrix — see `tools/gen_moonsighting.py`.

- `tests/Goldens/moon_crescent.csv` — 24 cities, crescent evening 2025-02-28
  (Ramadan-eve young crescent; mixed verdicts exercise every branch).
- `tests/Goldens/moon_eclipse.csv` — solar-eclipse new moon 2025-03-29
  (KL + Makkah; invisible everywhere).
- Float lock-in `abs=0.01` (arcminute-level; tighter pins libm noise);
  verdict tuples exact. Agreement matrix: KL Feb-28 `(F,D,false,true)`,
  Makkah Feb-28 `(E,C,true,true)`, both Mar-29 `(F,D,false,false)`.

## Pinned inputs

- Sunset depression `-50/60 deg`; earth equatorial radius `6378.137 km`
  (parallax); moon-age search 30-day window, hourly steps, `0.1`-day floor,
  youngest-minimum + forward-slope guard.
- Odeh: limit `-0.1018w³ + 0.7319w² − 6.3226w + 7.1651`, `V = arcv_topo − limit`,
  width epsilon `1e-6`, Danjon floor `ARCL < 6.4 → D`.
- Yallop: same cubic with `+ 11.8371`, `q = (arcv_geo − limit)/10`,
  zones A–F at `0.216/−0.014/−0.160/−0.232/−0.293`.
- MABIMS 1992: `(alt ≥ 2 and elong ≥ 3) or age_at_moonset ≥ 8 h`;
  Neo-2021: `alt ≥ 3 and elong ≥ 6.4`.
- Ephemeris: Meeus 2nd ed. Ch.47 lunar, Ch.15 transit/hour-angle; Delta-T
  polynomial (quote `used_delta_t_s` with any copied golden).

## Frame discipline (deliberate guards, not bugs)

- Yallop takes **geocentric** ARCV, Odeh takes **topocentric** ARCV, MABIMS
  takes **altitude** (never ARCV-minus-sunset), 1992 takes age **at moonset**.
  Swapping any moves boundary calls by arcminutes.
- Sun altitude is **geocentric**: the pin applies parallax to the moon only,
  so stored `arcvGeo = moonGeo − sunGeo` and derived topo ARCV =
  `moonTopo − sunGeo`. Never parallax-correct the sun.
- Yallop zones A–D count as visible, E/F as invisible (PHP verdict
  convention; the pin returns only the zone letter).
- TT/UTC split is load-bearing: sidereal time on the UTC instant, ephemeris
  on TT (~70 s Delta-T; ~0.3° altitude bias if merged). Never simplify to one
  instant.
- Zero width clamps via `max(width, 1e-6)′`; a negative width is rejected by
  `CrescentGeometry` at construction and on restoration (`__wakeup`), so
  evaluators only see valid bundles.
- `illumination = (1 − cos ARCL)/2`, `width = semi_diameter × (1 − cos ARCL)`
  with `semi_diameter = 0.27245 × parallax × 60′` — geometric proxies.

## Degenerate contract (invariants only, never geometry goldens)

- Polar night with no sunset (Tromsø 2025-01-01): raises
  `AstronomicalException` — no sunset to evaluate at.
- Sunset with circumpolar/no moonset (Tromsø 2025-01-15 `arcl≈160.86`,
  Reykjavik 2025-04-02 `arcl≈61.26`): finite geometry, `lag = null`,
  `age_at_moonset = null`. The null window resolves inside the 1992
  evaluator (altitude/elongation-only fallback) — pass the
  geometry through `evaluateGeometry()` unchanged; no caller-side fallback.
- Eclipse-day ages hit the `0.1`-day floor; pre-conjunction evenings read
  ~29 d (previous lunation) and can spuriously pass the 1992 age branch —
  check `lag_hours` first.
- Sunset `q` understates visibility by design (best-time definition; ARCV
  grows after sunset). Makkah `E/C` on Feb-28 is conservative, not a bug.

## Full-geometry appendix (deep pin, `used_delta_t_s` quoted)

KL 2025-02-28 (`dt = 74.56305038786272 s`, `jd = 2460734.977337402`):
`arcl = 6.173972051753964`, `ageo = 6.088018222865059`,
`atopo = 5.086970505414731`, `salt = -0.8325033650264293`,
`malt = 4.254467140388302`, `daz = 1.0278791375318406`,
`width = 0.09531389154651401`, `illum = 0.002900038687049744`,
`lag = 0.4120943493906335 h`, `age = 0.4166666666666667 d`,
`agem = 0.4338372645579431 d`.

Makkah 2025-02-28 (`dt = 74.56 s`, `jd = 2460735.142058`):
`arcl = 8.3858`, `ageo = 8.3559`, `atopo = 7.3583`,
`salt = -0.8324`, `malt = 6.5258`, `daz = 0.7094`,
`width = 0.1759`, `illum = 0.005346`,
`lag = 0.6108 h`, `age = 0.5833 d`, `agem = 0.6088 d`.

KL 2025-03-29 (`dt = 74.61 s`, `jd = 2460763.973662`):
`arcl = 1.1101`, `ageo = -0.1556`, `atopo = -1.1743`,
`salt = -0.8325`, `malt = -2.0068`, `daz = 1.0993`,
`width = 0.0031`, `illum = 0.000094`,
`lag = -0.0226 h`, `age = 0.1000 d`, `agem = 0.1000 d`.

`age` = `moon_age_days`, `agem` = `moon_age_at_moonset_days`.

## Provenance

Three opt-in methods sit beside the legacy path:

- `atSunsetWithMetadata(Coordinates, CivilDate, ?float): CrescentGeometryOutcome`;
- `evaluateWithMetadata(Coordinates, CivilDate, ?float): CrescentEvaluationOutcome`;
- `evaluateGeometryWithMetadata(CrescentGeometry): CrescentEvaluationOutcome`.

They share the same `sunset()` numeric routine as `atSunset()` / `evaluate()`,
so values and exceptions are unchanged. A geometry outcome lists
`solar.mean-meeus`, `moon.ephemeris.meeus-2ed`,
`moon.conjunction-search.meeus-hourly`, and the ΔT source
(`moon.delta-t.espenak-2005-2050`, range `2005..2050`, or `caller.delta-t` for
an override). An evaluation adds the four `moon.criterion.*` ids and emits
`crescent_criterion_is_not_observation` with status `decision_required`: a
criterion verdict is not an observation.

The provider's calibrated range is inclusive at `2050.0`: `2050-01-01` is
complete, `2050-01-02` is extrapolated with `delta_t_extrapolated`. A
no-moonset evening keeps finite geometry, nulls the lag/age window, and adds
`moonset_indeterminate`; caller-supplied geometry reports that warning with
`details.date = null` because the bundle has no date. The metadata object
derives the calibrated years from the source's `range` — `Moon\ValueObjects`
never imports `Astro`.

See [Calculation Metadata](user/calculation-metadata.md#crescent-geometry) for
the published payloads.

## Applicability

The metadata methods publish a shared `applicability` block. The ephemeris
(`moon.ephemeris.meeus-2ed`) and conjunction search
(`moon.conjunction-search.meeus-hourly`) are `supported` over
`1900-01-01..2100-12-31 CE`. The ΔT provider
(`moon.delta-t.espenak-2005-2050`) is calibrated for `2005..2050`: supported
inside it, extrapolated outside it. The upper bound is inclusive —
`2050-01-01` is supported while `2050-01-02` is extrapolated, with the
extrapolation state and warning derived from the same decimal year. A caller
override is reported as `caller.delta-t` with no calibrated range. The decision
kind is `observation` for evaluations (a criterion verdict is not a sighting)
and `none` for geometry-only outcomes. Caller-supplied geometry through
`evaluateGeometryWithMetadata()` has no calculated model facts, so its `models`
list is empty. See the [applicability matrix](applicability.md) for the full
ranges and assumptions.

## Model constants, units and validity

The [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)
owns the immutable source ids and the full transcription; this table mirrors its
moon entries. No number changes here.

| Constant / rule | Value as documented | Unit | Validity / range | Source |
|---|---|---|---|---|
| Sunset depression | `-50/60`; horizon-dip id `solar.horizon-dip` | degrees | All sunset evaluations | §Pinned inputs |
| Earth equatorial radius | `6378.137` | km (parallax) | All topocentric geometry | §Pinned inputs |
| Moon-age search | 30-day window, hourly steps, `0.1`-day floor | days / hours | Youngest-minimum + forward-slope guard | §Pinned inputs |
| Ephemeris / conjunction | `moon.ephemeris.meeus-2ed`, `moon.conjunction-search.meeus-hourly` | source ids | `1900-01-01..2100-12-31 CE` | Meeus 2nd ed. Ch.47, Ch.15; §Applicability |
| Delta-T polynomial | `moon.delta-t.espenak-2005-2050`, revision `moon.delta-t.espenak-2005-2050.v1`, ~70 s | seconds (TT−UT1) | Calibrated `2005..2050` inclusive at `2050.0`; extrapolated outside | Espenak polynomial; §Applicability |
| TT/UTC split | sidereal time on UTC, ephemeris on TT | time scale | ~0.3° altitude bias if merged | §Frame discipline |
| Odeh / Yallop limits | cubic with `+ 7.1651` / `+ 11.8371`; zones at `0.216/−0.014/−0.160/−0.232/−0.293` | degrees / zones | Width epsilon `1e-6`; Danjon floor `ARCL < 6.4 → D` | §Pinned inputs |
| MABIMS 1992 / Neo-2021 | `(alt ≥ 2 and elong ≥ 3) or age_at_moonset ≥ 8 h` / `alt ≥ 3 and elong ≥ 6.4` | degrees / hours | Altitude, elongation, age at moonset or sunset | §Pinned inputs |
| Illumination / width | `(1 − cos ARCL)/2`; `semi_diameter = 0.27245 × parallax × 60′` | fraction / arcminutes | Zero width clamps to `1e-6′` | §Frame discipline |

## Rich Moon payload fingerprints (P2.2)

The six P2.2 payload value objects publish explicit scalar fingerprints from
`toArray()` so a consumer can tell what frame, time scale, cadence and
assumptions produced a value without guessing:

| Payload | reference_frame | time_scale | sampling_interval | horizon/atmosphere assumptions | null behavior |
|---|---|---|---|---|---|
| `SkyPosition` (`alfalaq.moon.sky_position`) | `topocentric` | `utc` | — | `none_topocentric`; carries `refraction_model`, `pressure_hpa`, `temperature_c`, `delta_t_seconds` (conditions metadata only) | `none` |
| `ConjunctionEvent` (`alfalaq.moon.conjunction`) | `apparent_geocentric` | `utc` | — | `none_geocentric`; carries `refraction_model`, `pressure_hpa`, `temperature_c` | `none` or `no_conjunction_in_window` (both `conjunction_utc` and `minimum_separation_deg` null) |
| `MoonsetDiagnostics` (`alfalaq.moon.moonset_diagnostics`) | `apparent_geocentric` | `utc` | — | `fixed_depression_-0.8333_deg`; carries `refraction_model`, `pressure_hpa`, `temperature_c`, `delta_t_seconds` (conditions metadata only) | `none` or `undefined_no_moonset` (`moonset_utc` null) |
| `IlluminationSample` (`alfalaq.moon.series`) | `apparent_geocentric` | `utc` | — | `none_geocentric`; carries `refraction_model`, `pressure_hpa`, `temperature_c` | `none` |
| `MoonSeries` (`alfalaq.moon.series`) | `apparent_geocentric` | `utc` | `<N>_minutes` and `sampling_interval_minutes` | `none_geocentric`; carries `refraction_model`, `pressure_hpa`, `temperature_c` | `none` |
| `ObservationReport` (`alfalaq.observation_report`) | `caller_supplied` | `utc` | — | `caller_supplied` | `none` |

The first string in the `horizon/atmosphere assumptions` column is the emitted
`horizon_assumption` scalar; the `carries ...` list names the other scalar keys
in that payload's `toArray()` (`ObservationConditions` verbatim, plus
`delta_t_seconds` where the ephemeris correction is applied). `—` means the
payload has no sampling interval.

The four-way distinction is load-bearing: **geometry ≠ visibility category ≠
local observation ≠ authority announcement**. `CrescentGeometry` /
`CrescentVerdict`, `DecisionKind::OBSERVATION`, and
`crescent_criterion_is_not_observation` remain the sole visibility-category
vocabulary; there is no universal `visible: true|false` on these payloads and
no new warning code or `CalculationStatus` meaning.

- `ObservationReport` is caller evidence (`source`, `observed_at_utc`,
  `location`, `criterion_id`, optional `note`) and never upgrades a criterion
  into an authority announcement. It carries no `status`, `decision`,
  `visible`, or `authority_announcement` key.
- `time_scale: utc` describes emitted instants only. TT/ΔT ephemeris input is
  carried by `delta_t_seconds` on `SkyPosition` and `MoonsetDiagnostics` alone;
  the other geometry payloads do not emit that key.
- The four services — `TopocentricPositionCalculator`,
  `MoonsetDiagnosticsCalculator`, `SeriesCalculator`, and
  `ConjunctionCalculator` — carry `ObservationConditions` verbatim as caller
  assumption metadata on their payloads, and emit no metadata, warning, or
  status block. `TopocentricPositionCalculator`, `SeriesCalculator`, and
  `ConjunctionCalculator` produce unrefracted geometric outputs.
  `MoonsetDiagnosticsCalculator` uses the fixed `-50/60°` depression
  (`solar.horizon-dip` pin) in its moonset search, so caller
  `pressure_hpa`, `temperature_c`, and `refraction_model` are metadata only
  and do not numerically alter moonset. Their default-wired ΔT envelope is
  `2005-01-01..2050-01-01 CE` (callers needing later years inject a
  `DeltaTProvider`), so an injected `DeltaTValue`'s `extrapolated` state is not
  surfaced on these payloads.

See the [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)
for the frozen model constants, [provenance.md](provenance.md) for the
metadata vocabulary and envelope rules, and
[user/moon-sighting.md](user/moon-sighting.md) for the published user guide.

## See also

- [Moon Sighting](user/moon-sighting.md) — the published user guide
