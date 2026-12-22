# Release D — Model constants, units and validity inventory (ADR)

- **Status:** Accepted, point-in-time record. Do not rewrite in place; later
  changes are a new artifact or a CHANGELOG entry.
- **Date:** 2026-12-21.
- **Scope:** Every solar, atmospheric, ΔT and calendar-model constant, unit and
  validity statement documented in [prayer.md](../prayer.md),
  [moon.md](../moon.md) and [hijri.md](../hijri.md) before P2.1 implementation.
- **Governing design:** [P2 §4 and §10](design/2026-12-04-p2-astronomical-capability-and-compatibility.md)
  and [Release D §5 and §10](design/2026-12-21-release-d-advanced-astronomy.md).
  This ADR is the hard evidence gate for PR 2 (`impl/release-d-pr2-models`);
  no implementation may start before it merges.

## Inventory — prayer.md

| Constant / rule | Value as documented | Unit | Validity / range | Source cited on page |
|---|---|---|---|---|
| Solar model | `solar.mean-meeus` | source id | `1900-01-01..2100-12-31 CE` (`CivilDate` span) | Meeus 2nd ed. Ch.7, Ch.15 p.102, Ch.25 pp.163–165, Ch.28 p.183, pp.24/93/144/147 |
| Dip of horizon (pin-verbatim) | `-50/60 − 0.0293·√h`; PRD `-0.833` is rounded display | degrees (`h` in metres) | Caller elevation from parameters; exact pin `a7baa8b2…` | `MeanSolarCalculator::solarAltitude`, pin `SolarTime.__init__` |
| Refraction model assumption | `refraction_model=standard` | scalar key | `supported` over the `CivilDate` span | [Applicability](../applicability.md) via [prayer.md](../prayer.md) §Applicability |
| Pressure assumption | `1010` | hPa | Documented baseline | [prayer.md](../prayer.md) §Applicability |
| Temperature assumption | `10` | °C | Documented baseline | [prayer.md](../prayer.md) §Applicability |
| Elevation assumption | `elevation_m` from caller parameters | metres | Caller-supplied | [prayer.md](../prayer.md) §Applicability |
| Rounding | `half_up_to_minute_utc` | scalar key | Every marker | [prayer.md](../prayer.md) §Applicability |
| Polar fallback assumption | `polar_fallback_rule` (when a handler ran) | scalar key | Same value as `fallback.rule` | [prayer.md](../prayer.md) §Applicability |
| Seasonal twilight safe caps | `int(round(adj·60))` whole seconds; seventh-of-night `intdiv(nightSec, 7)` at signed latitude `>= 55` | seconds | Every MSC row (method-level safe) | Pin `timedelta(seconds=±int(round(adjustment * 60.0)))`; `_set_fajr`/`_set_isha` |
| Umm al-Qura Ramadan Isha | `maghrib + 120 min` in Ramadan, `+90` otherwise | minutes | Ramadan flag with UQU only; other methods throw `ConfigurationException` | [prayer.md](../prayer.md) §Algorithm appendix |
| Adjustment layers | each layer `[-60, 60]`; sum keeps that invariant | minutes | Sums outside throw `ValidationException` | `PrayerAdjustments::combinedWith`, `Minutes::add`, `Minutes::roundedHalfUp` |
| Makkah polar anchor | `(21.4225241, 39.8261818)` | degrees (lat, lon) | `PolarCircleRule::NEAREST_DAY` / `MAKKAH` handler | Pin `Constants.MAKKAH` |
| High-latitude polar bisection | 60 iterations, then 0.5° backoff | degrees / iterations | `NearestLatitudeHandler` | [prayer.md](../prayer.md) §Algorithm appendix |
| Nearest-day polar scan | `±366d`, nearest-first (`-o, +o`) | days | `NearestDayHandler` | [prayer.md](../prayer.md) §Algorithm appendix |

## Inventory — moon.md

| Constant / rule | Value as documented | Unit | Validity / range | Source cited on page |
|---|---|---|---|---|
| Sunset depression | `-50/60` | degrees | All sunset evaluations | [moon.md](../moon.md) §Pinned inputs |
| Earth equatorial radius | `6378.137` | km (parallax) | All topocentric geometry | [moon.md](../moon.md) §Pinned inputs |
| Moon-age search | 30-day window, hourly steps, `0.1`-day floor | days / hours | Youngest-minimum + forward-slope guard | [moon.md](../moon.md) §Pinned inputs |
| Ephemeris | Meeus 2nd ed. Ch.47 lunar, Ch.15 transit/hour-angle | source id `moon.ephemeris.meeus-2ed` | `1900-01-01..2100-12-31 CE` | [moon.md](../moon.md) §Pinned inputs, §Applicability |
| Conjunction search | Meeus hourly | source id `moon.conjunction-search.meeus-hourly` | `1900-01-01..2100-12-31 CE` | [moon.md](../moon.md) §Applicability |
| Delta-T polynomial | Espenak, `moon.delta-t.espenak-2005-2050`, ~70 s | seconds (TT−UT1) | Calibrated `2005..2050`, inclusive at `2050.0`; extrapolated outside | Espenak polynomial; [moon.md](../moon.md) §Applicability |
| TT/UTC split | sidereal time on UTC instant, ephemeris on TT | time scale | ~0.3° altitude bias if merged | [moon.md](../moon.md) §Frame discipline |
| Odeh limit | `-0.1018w³ + 0.7319w² − 6.3226w + 7.1651`, `V = arcv_topo − limit` | degrees | Width epsilon `1e-6`; Danjon floor `ARCL < 6.4 → D` | [moon.md](../moon.md) §Pinned inputs |
| Yallop limit | same cubic with `+ 11.8371`, `q = (arcv_geo − limit)/10` | degrees / zones | Zones A–F at `0.216/−0.014/−0.160/−0.232/−0.293` | [moon.md](../moon.md) §Pinned inputs |
| MABIMS 1992 | `(alt ≥ 2 and elong ≥ 3) or age_at_moonset ≥ 8 h` | degrees / hours | Altitude, elongation, age at moonset | [moon.md](../moon.md) §Pinned inputs |
| Neo-MABIMS 2021 | `alt ≥ 3 and elong ≥ 6.4` | degrees | Altitude at sunset | [moon.md](../moon.md) §Pinned inputs |
| Illumination / width | `(1 − cos ARCL)/2`; `semi_diameter × (1 − cos ARCL)` with `semi_diameter = 0.27245 × parallax × 60′` | fraction / arcminutes | Zero width clamps via `max(width, 1e-6)′`; negative width rejected | [moon.md](../moon.md) §Frame discipline |
| Golden lock-in | `abs=0.01` | arcminute-level | Verdict tuples exact; characterization regression only | [moon.md](../moon.md) §Characterization goldens |

## Inventory — hijri.md

| Constant / rule | Value as documented | Unit | Validity / range | Source cited on page |
|---|---|---|---|---|
| CivilDate span | `1900-01-01..2100-12-31 CE` | Gregorian dates | Every conversion; outside throws `HijriOutOfRangeException` / `ValidationException` | [hijri.md](../hijri.md) §When a date is out of range |
| Tabular Type IIa epoch | `1 Muharram 1 AH` = Julian Date `1948439.5` (`622-07-19` proleptic Gregorian) | Julian Day | Year ≥ 1 for arithmetic; conversion bounded by `CivilDate` | [hijri.md](../hijri.md) §Algorithm appendix |
| Tabular 30-year leap years | remainders `{2, 5, 7, 10, 13, 16, 18, 21, 24, 26, 29}` mod 30 — 11 leaps of 355 days per cycle | days / years | Month lengths: odd 30, even 29, Dhu al-Hijjah 30 in leap years | [hijri.md](../hijri.md) §Algorithm appendix |
| `adjustmentDays` | int `−2…2`, shifts whole conversion | days | Validated integer range | [hijri.md](../hijri.md) §Algorithm appendix |
| Umm al-Qura generated rule | on 29th evening, 29 days iff moonset lag positive and moon age < 15 days at Makkah sunset; else 30 | days / hours | Table span from generated dataset (`uqu` before `2002-03-15` out of range) | `PYTHON_PIN` via `tools/gen_hijri.py`; [hijri.md](../hijri.md) §Algorithm appendix |
| Neo-MABIMS generated rule | crescent altitude ≥ 3° and elongation ≥ 6.4° at each member state's national proxy point | degrees | Generated table span | `PYTHON_PIN` via `tools/gen_hijri.py`; [hijri.md](../hijri.md) §Algorithm appendix |
| Table digest | `sha256("\n".join(starts))` — ASCII LF, no trailing newline | hex digest | Embedded as PHP constant; two generator runs produce no diff | [hijri.md](../hijri.md) §Algorithm appendix |
| Shift magnitude | ±3650 days | days | Beyond throws `ValidationException` without walking the calendar | [hijri.md](../hijri.md) §When a date is out of range |

## Frozen identities

- Grammar: `solar.refraction.<model>`, `solar.horizon-dip`,
  `solar.radius.<convention>`, `moon.delta-t.<model>.v<int>`. Grammar patterns
  stay `reserved` in the generated inventory; only concrete ids ship.
- Concrete baseline ids: `solar.refraction.standard` (existing
  `refraction_model=standard`), `solar.horizon-dip` (existing
  `-50/60 − 0.0293·√h` dip), `solar.radius.standard`, and ΔT revision
  `moon.delta-t.espenak-2005-2050.v1` for source
  `moon.delta-t.espenak-2005-2050` with range `2005..2050`.
- Dataset identity `dataset_id.delta_t`; a changed source, rule or range gets a
  new immutable revision id, never an edit to an existing id.
- Existing assumption vocabulary reused unchanged: `refraction_model`,
  `pressure_hpa`, `temperature_c`, `elevation_m`, `rounding`,
  `polar_fallback_rule`. New keys are additive scalar entries; envelope schema
  `1.1` does not move.
- No new warning code or `CalculationStatus` meaning. Extrapolation stays
  `ModelApplicability::extrapolated` with existing `delta_t_extrapolated`;
  `unavailable` remains a rejected-input documentation state only.

## Assumption vocabulary

`ObservationConditions::standard()` reproduces the documented baseline exactly:
`pressureHpa = 1010`, `temperatureC = 10`, `horizonDipDeg` derived from the
pin-verbatim horizon dip, `refractionModelId = 'solar.refraction.standard'`,
and `solarRadiusArcmin` tied to the standard radius convention. Every field is
validated finite and within the ranges inventoried above. Model options never
appear more precise than their input data: `default()` and every shipped numeric
output stay byte-for-byte identical.

## Open gaps / no-source findings

| Gap | Why it is recorded as a gap |
|---|---|
| Solar radius in arcmin (`solar.radius.standard`) | No numerical arcminute value or primary source is stated in `docs/prayer.md`, `docs/moon.md` or `docs/hijri.md`. PR 8 will resolve the numeric claim from an accepted source or record a no-source finding; PR 2 must not invent a value. |
| `horizon_dip_deg` as a standalone assumption key | The horizon-dip term is documented inside the `-50/60 − 0.0293·√h` formula, not as a separate scalar key; any exposed key is additive to the `1.1` assumptions map. |
| `solarRadiusArcmin` field value on `ObservationConditions` | Same as the solar-radius gap above; the field exists in the P2 §4 shape, but its baseline numeric value is not sourced by the three pages. |
| Refraction model alternatives beyond `standard` | No alternative refraction publication or validated coefficient set is documented; PR 2 ships only `solar.refraction.standard` plus optional adapters admitted by a later source-backed ADR. |
| Independent reference families for P2.1 model constants | The P0.3 ledger accepts only the GeographicLib Qibla family; Prayer, Moon and Hijri have C2 no-source findings. PR 8 records honest gaps rather than synthetic vectors. |

## Consequences for PR 2

1. PR 2 may begin only after this ADR merges. It implements exactly the frozen
   concrete ids and the `ObservationConditions`, `RefractionModel`,
   `Moon\Contracts\DeltaTProvider` and `Moon\ValueObjects\DeltaTValue` shapes
   from P2 §4.
2. `ObservationConditions::standard()` reproduces `1010 hPa / 10 °C`, the
   pin-verbatim dip and `solar.refraction.standard`; no default numeric output
   changes.
3. The Espenak polynomial keeps `moon.delta-t.espenak-2005-2050.v1` over
   `2005..2050` with inclusive `2050.0`, extrapolation via the existing
   `extrapolated` state, and a typed exception outside the defined computational
   range. The direct `?float $deltaTOverride` remains for deterministic tests.
4. Inventory flips use `shipped_in: "v0.8.0"` for the four classes,
   `dataset_id.delta_t`, `solar.horizon-dip`, the concrete baseline source ids
   and the ΔT revision id. Grammar rows stay `reserved`.
5. Every documented gap above is carried into PR 8's evidence ledger; PR 2 does
   not fill a numeric gap by guessing.

## Alternatives rejected

- **Inventing numeric solar-radius or alternative refraction constants from
  memory.** Rejected: P2 §2 forbids options more precise than their inputs and
  requires source-backed revisions.
- **Replacing the Espenak polynomial with an unsourced ΔT table.** Rejected:
  a changed source or range requires a new revision id, source manifest,
  SHA-256 digest and stated intervals.
- **Mixing the TT/UTC split or changing the pin-verbatim horizon dip.** Rejected:
  both are load-bearing (~0.3° altitude bias if merged) and would change shipped
  numeric outputs and golden rows.
