# prayer (M1-M5)

## Algorithm appendix (M1 — mirrors shipped code)

Engine transcribed from pin `a7baa8b202790d3bc84c47a610ac763be6c0b7e7`
(`nexusnv/al-falak`): `src/alfalak/astronomy/Astronomical.py`,
`src/alfalak/astronomy/SolarCoordinates.py`, `src/alfalak/astronomy/SolarTime.py`,
`src/alfalak/calculation/Twilight.py`. Meeus *Astronomical Algorithms* 2nd ed.:
Ch.7 (Julian Day), Ch.15 p.102 (approximate/corrected transit, corrected
hour-angle interpolation), Ch.25 pp.163–165 (solar coordinates), Ch.28 p.183
(equation of time), pp.24/93/144/147 (interpolation/altitude/nutation/obliquity).

- **Dip of horizon (pin-verbatim):** solar altitude `-50/60 − 0.0293·√h`
  degrees, `h` in metres (`MeanSolarCalculator::solarAltitude`, pin
  `SolarTime.__init__`). The PRD's `-0.833` is rounded display.
- **MSC seasonal twilight (corrected during M1):**
  `SeasonAdjustedTwilight::seasonalSeconds(dayOfYear, year, latitude)` returns
  `{morning, evening}` in whole SECONDS — `int(round(adj·60))`, pin
  `timedelta(seconds=±int(round(adjustment * 60.0)))`, not whole minutes.
  Seasonal safe caps apply to EVERY MSC row at any latitude (method-level
  safe); the seventh-of-night temp (`intdiv(nightSec, 7)`) replaces the angle
  temp only at signed latitude ≥ 55 (pin `_set_fajr`/`_set_isha` gate on
  `latitude >= 55`). `HighLatitudeRule::SEASONAL_TWILIGHT` mirrors MSC at all
  latitudes (same gating arm in `PrayerTimesCalculator::calculate()`).
- **Umm al-Qura Ramadan:** `isha = maghrib + 120 min` total in Ramadan, `+90`
  otherwise (interval anchored at sunset, which equals maghrib under UQU's
  0-min rule). `isRamadan` with any non-UQU method → `ConfigurationException`,
  raised fail-fast at parameter build time (`create()`/`withRamadan()`),
  never at `calculate()` time.
- **Polar circle (4 handlers):** `NearestLatitudeHandler` — 60-iteration
  bisection toward the equator, then 0.5° backoff; `NearestDayHandler` — ±366d
  scan, nearest-first (`-o, +o`); `MakkahHandler` — pin `Constants.MAKKAH`
  verbatim `(21.4225241, 39.8261818)`, input date kept; `ThrowHandler` (NONE
  rule) — echoes inputs so the re-probe throws `UndefinedScheduleException`
  (`extends AstronomicalException`). `PolarCircleRule::NONE` short-circuits
  before dispatch.
- **Adjustments:** effective offset = method + caller
  (`PrayerAdjustments::combinedWith`), applied via `Minutes::add` BEFORE a
  single half-up rounding (`Minutes::roundedHalfUp`) per marker. Each layer is
  `[-60, 60]` and the summed effective offset keeps that invariant (sums
  outside throw `ValidationException`). `syuruk` is a
  sunrise alias (same instant object; no syuruk slot — sunrise adjustments flow
  through to the syuruk/ishraq/dhuha bases). `imsak` = final fajr −
  `imsakOffsetMinutes` (then the IMSAK slot + rounding); ishraq/dhuha = adjusted
  sunrise + their offsets.
- **NONE method:** `defaultParameters()` throws `ConfigurationException` (no
  defaults); custom configs are built via `CalculationParameters::create()`.
- **Method-default freeze state (M1):** 17 presets at freeze (18 enum cases
  with NONE; freeze `c151828`, `sha256 3bb6df93…9356`): 10 map to pin
  `MethodsParameters.py` cells, and six are table-confirmed conventions
  (TURKEY/TEHRAN/MOROCCO/KEMENAG/MUIS/BRUNEI — provenance below); JAKIM was
  amended to the official 18° Subuh decision and its golden now comes from the
  public e-Solat API at JAKIM's official zone reference points (issue #59);
  plus UOIF
  (Wave 2) = 18 presets (19 cases with NONE). UOIF is 12/12, drift-gated via
  `tools/gen_self_prayer_goldens.php` and never part of the M1 parity export;
  `dhuhrOffsetMinutes` 0 everywhere
  (the aid column conflated `methodAdjustments.dhuhr`); ishraq 15 / dhuha 28
  (pin ctor defaults; the aid said 0/15 — corrected); KARACHI SHAFI per pin;
  `methodAdjustments` exactly per pin (MWL/EGYPTIAN/KARACHI/NA/SINGAPORE/JAKIM
  `{dhuhr:+1}` — JAKIM retains the pin's +1 Dhuhr adjustment although its Fajr
  angle and golden are no longer pin-derived; DUBAI
  `{sunrise:−3,dhuhr:+3,asr:+3,maghrib:+3}`; MSC
  `{dhuhr:+5,maghrib:+3}`).
  TURKEY/KEMENAG/MUIS/BRUNEI were provisional at freeze, then confirmed against
  official tables (Diyanet temkin; Kemenag ihtiyat; MUIS/KHEU `+1` zohor
  convention — `28ff5ce`); TEHRAN/MOROCCO official-table arbitration was
  inconclusive (no machine-readable 30-day archive at fm6oa.org / UT
  Geophysics as of 2026-10-11 — NO preset change; drift-gated golden CSVs
  now exist via `tools/gen_self_prayer_goldens.php`: Tehran cross-checked
  against `batoulapps/adhan-js@a2c4bda` `Tehran()`, Morocco 19/17 stays a
  labelled Habous convention with fajr 18-vs-19 undecided, Tehran isha 14
  a convention-not-official). UOIF preset landed (Wave 2, issue #7): pure
  12/12, sunset maghrib, zero offsets — no +/-5 min adjustments
  (single-source claim rejected). Cited to the 1994 Dar el-Fatwa text
  (prayertimes.uk mirror) + UOIF president Jaballah 2012 statement
  (Saphirnews) + ECFR Dublin 2004 toleration, with current 12 deg
  communally confirmed (Musulmans de France, Feb 2026 Havre De Savoir
  review) and cross-checked against the praytimes.org France row; the
  14/15 joint-commission compromise (2015) never landed. Drift-gated via
  `tools/gen_self_prayer_goldens.php` (`tests/Goldens/prayer_uoif.csv`;
  pin has no UOIF cell — never claimed as pin parity).
- **Emptied golden cells (Wave-2 verdict: documented no-fit):** a few cells
  ship empty where no integer preset fits both golden rows — Turkey Dec
  maghrib (+1 seasonal dusk-side), Kemenag 13 cells (±1–2 mixed-sign
  sub-minute ephemeris wobble), MUIS June fajr (−1 single-cell rounding),
  Brunei Doha (+24 structural — KHEU publishes values, no citable rule) plus
  Brunei Dec imsak/fajr/maghrib (±1 model noise). Residual tables live on
  issues #8/#10/#23/#11. Cells unpublished by the official tables (Diyanet
  ishraq/dhuha, Kemenag/MUIS/KHEU ishraq, MUIS imsak/dhuha) are
  correctly-empty, not gaps. Every emptied cell in a row with at least one
  expectation is allow-listed with its reason in
  `PrayerGoldensTest::ALLOWED_EMPTY_CELLS`; any other such empty cell fails
  the build (issue #29). The three fully-empty rows (the Tehran polar-day
  row and both MUIS Ramadan rows) are not allow-listed: they are owned
  separately by `testOnlyDocumentedRowsAreEmpty`. The MUIS 2025 rows are
  re-pinned against the published MUIS 2025 timetable (`data.gov.sg` dataset
  `d_e81ea2337599b674c4f645c1af93e0dc`, retrieved 2026-10-22): 2025-01-15
  pins six markers exactly and 2025-09-22 pins one, while both Ramadan dates
  (2025-03-02, 2025-03-20) are fully-empty rows because every marker MUIS
  publishes is a ±1–2 min residual — our output is 1 min early on every
  marker and 2 min early on maghrib. Turkey, Kemenag and Brunei carry
  drift-gate rows for the four grid dates their official tables could not
  cover (no archived Diyanet monthly tables for those months, the Kemenag
  `getShalatbln` endpoint answers HTTP 200 with `{"status":"Illegal key"}`
  and yields no table, the KHEU `mora.gov.bn` host resolves but its HTTPS
  endpoint fails on an expired certificate) — drift gates, never claimed as
  parity.

## Provenance

`calculateWithMetadata()` returns the unchanged schedule plus a
`PrayerCalculationMetadata` envelope; `monthlyWithMetadata()` does the same per
day. The legacy methods are untouched.

A1 source ids for this context:

- `solar.mean-meeus` (`meeus-2ed`) when the built-in solar engine is wired.
  A custom engine emits its own id, or `custom.solar` plus an
  `unidentified_calculation_source` warning;
- `prayer.method.<enum value>` (`method-defaults-v2`) always;
- `prayer.isha.angle` / `prayer.isha.interval` and `prayer.maghrib.angle` /
  `prayer.maghrib.interval` when the corresponding built-in rule is wired.
  Custom rules emit their own id, or `custom.isha` / `custom.maghrib` plus an
  `unidentified_calculation_source` warning;
- one of `prayer.high-latitude.middle_of_night`,
  `prayer.high-latitude.seventh_of_night`,
  `prayer.high-latitude.twilight_angle`, or
  `prayer.high-latitude.seasonal_twilight`. `HighLatitudeRule::NONE` omits the
  night source, except that `MOON_SIGHTING_COMMITTEE` always takes the
  seasonal branch and lists `prayer.high-latitude.seasonal_twilight`;
- `prayer.polar.nearest_latitude` / `.nearest_day` / `.makkah` only when a
  fallback actually ran (`prayer.polar.none` throws and is never emitted);
- `caller.adjustments` only when the caller adjustment layer is non-empty.

Two warning codes are emitted here: `polar_fallback_applied` (status
`fallback_applied`) and `unidentified_calculation_source` (no status effect).
Status precedence and the full vocabulary live in
[provenance.md](provenance.md); the published guide is
[user/calculation-metadata.md](user/calculation-metadata.md).

## Applicability

The same metadata outcome also publishes a shared `applicability` block. The
solar model `solar.mean-meeus` is `supported` over
`1900-01-01..2100-12-31 CE` (the `CivilDate` span), with assumptions
`refraction_model=standard`, `pressure_hpa=1010`, `temperature_c=10`,
`elevation_m` from the caller's parameters, and
`rounding=half_up_to_minute_utc`. When a polar handler actually ran, the
assumptions gain `polar_fallback_rule` with the applied rule — the same value as
`fallback.rule`; that is the only key that can differ between days of a
timetable. The decision kind is `none`: the schedule is the whole answer.
Ranges, states and the full vocabulary are in the
[applicability matrix](applicability.md).

## Model constants, units and validity

The [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)
owns the immutable source ids and the full transcription; this table mirrors its
prayer entries. No number changes here.

Opt-in non-standard pressure/temperature conditions scale the pinned `-50/60`
horizon depression by `(P/1010) * (283/(273+T))` around the documented
`1010 hPa / 10 °C` (283 K) baseline. That factor is a first-order air-density
scaling, not an independent refraction publication or a new
`solar.refraction.<model>` revision; its numeric authority remains an open
no-source finding in the PR 1 ADR, carried into PR 8's validation ledger.

| Constant / rule | Value as documented | Unit | Validity / range | Source |
|---|---|---|---|---|
| Solar model | `solar.mean-meeus` | source id | `1900-01-01..2100-12-31 CE` | Meeus 2nd ed. Ch.7/15/25/28 |
| Dip of horizon (pin-verbatim) | `-50/60 − 0.0293·√h` (`-0.833` is rounded display) | degrees, `h` in metres | Caller elevation from parameters | `MeanSolarCalculator::solarAltitude`, pin `SolarTime.__init__` |
| Refraction baseline | `refraction_model=standard` → `solar.refraction.standard` | scalar / source id | `supported` over `CivilDate` span | §Applicability; `solar.horizon-dip`, `solar.radius.standard` |
| Pressure / temperature | `1010` / `10` | hPa / °C | Documented baseline | §Applicability |
| Assumptions | `elevation_m`, `rounding=half_up_to_minute_utc`, `polar_fallback_rule` | scalar keys | Caller / handler-dependent | §Applicability |
| Seasonal twilight caps | `int(round(adj·60))`; `intdiv(nightSec, 7)` at signed latitude `>= 55` | seconds | Every MSC row | Pin `timedelta(seconds=±int(round(adjustment * 60.0)))` |
| Umm al-Qura Ramadan Isha | `maghrib + 120 min` in Ramadan, `+90` otherwise | minutes | UQU with `isRamadan` only | §Algorithm appendix |
| Adjustment layers | `[-60, 60]` per layer, sum invariant | minutes | Outside throws `ValidationException` | `PrayerAdjustments::combinedWith` |

## See also

- [Prayer Times](user/prayer-times.md) — the published user guide
- [Calculation Methods](user/calculation-methods.md)
- [High Latitude Rules](user/high-latitude.md)
- [Provenance](provenance.md) — metadata vocabulary and source registry
