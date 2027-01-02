---
title: Calculation Metadata
description: Opt-in provenance for prayer, Qibla, Moon, and Hijri results — what
  ran, which inputs were used, and which warnings fired.
slug: v1.0.0/calculation-metadata
---

# Calculation Metadata

`calculate()` and `monthly()` answer *when* to pray. The metadata siblings
answer *how a result was produced*: the inputs you requested, the inputs that
were actually used, the algorithm identities behind it, and any warnings.

Four contexts ship metadata: **prayer** (schedules and monthly timetables),
**Qibla** (direction and distance), **Moon** (sunset geometry and crescent
verdicts), and **Hijri** (Gregorian→Hijri conversion). The compact methods stay
the default and are not deprecated. Use metadata when a result is stored,
audited, shown to an authority, or debugged; skip it on high-volume display
paths that only need the numbers.

The `applicability` block records validity ranges and decision kinds; see
[Applicability](../applicability/) for how to read it. The examples below show it
as `null` to keep the focus on the surrounding keys; a metadata method fills it
in for every successful result.

## One prayer calculation

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$calculator = PrayerTimesCalculator::default();
$parameters = CalculationMethod::SINGAPORE->defaultParameters();

$outcome = $calculator->calculateWithMetadata(
    Coordinates::fromDegrees(3.1390, 101.6869),
    CivilDate::fromYmd(2026, 11, 15),
    $parameters,
);

$schedule = $outcome->result;              // same PrayerSchedule as calculate()
$metadata = $outcome->metadata;            // provenance
$json = json_encode($outcome->toArray(), JSON_THROW_ON_ERROR);
```

The result is identical to `calculate()` with the same arguments — the two
methods share one numeric pipeline. Only the envelope is new.

Here is the shape, with illustrative values for Kuala Lumpur on 2026-11-15
(using the `SINGAPORE` method parameters). Note that `result` carries UTC
instants; 2026-11-14 21:28 UTC is 2026-11-15 05:28 in Kuala Lumpur (UTC+08:00).

```json
{
  "result": {
    "imsak": "2026-11-14T21:28:00+00:00",
    "fajr": "2026-11-14T21:38:00+00:00",
    "sunrise": "2026-11-14T22:58:00+00:00",
    "syuruk": "2026-11-14T22:58:00+00:00",
    "ishraq": "2026-11-14T23:13:00+00:00",
    "dhuha": "2026-11-14T23:26:00+00:00",
    "dhuhr": "2026-11-15T04:59:00+00:00",
    "asr": "2026-11-15T08:21:00+00:00",
    "maghrib": "2026-11-15T10:57:00+00:00",
    "isha": "2026-11-15T12:10:00+00:00"
  },
  "metadata": {
    "schema_version": "1.1",
    "context": "prayer",
    "status": "complete",
    "library_version": "0.4.1",
    "warnings": [],
    "sources": [
      {"id": "prayer.high-latitude.middle_of_night", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "prayer.isha.angle", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "prayer.maghrib.interval", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "prayer.method.singapore", "kind": "algorithm", "version": "method-defaults-v2", "digest": null, "range": null},
      {"id": "solar.mean-meeus", "kind": "algorithm", "version": "meeus-2ed", "digest": null, "range": null}
    ],
    "applicability": null,
    "input": {
      "coordinates": {"latitude": 3.139, "longitude": 101.6869},
      "date": "2026-11-15"
    },
    "effective_input": {
      "coordinates": {"latitude": 3.139, "longitude": 101.6869},
      "date": "2026-11-15"
    },
    "policy": {
      "method": "singapore",
      "madhab": "shafi",
      "high_latitude_rule": "middle_of_night",
      "polar_circle_rule": "nearest_latitude",
      "fajr_angle_degrees": 20.0,
      "isha_rule": {"type": "angle", "angle_degrees": 18.0, "minutes": null},
      "maghrib_rule": {"type": "interval", "angle_degrees": null, "minutes": 0},
      "dhuhr_offset_minutes": 0,
      "imsak_offset_minutes": 10,
      "ishraq_offset_minutes": 15,
      "dhuha_offset_minutes": 28,
      "elevation_m": 0.0,
      "is_ramadan": false,
      "method_adjustments": {
        "imsak": 0, "fajr": 0, "sunrise": 0, "syuruk": 0, "ishraq": 0,
        "dhuha": 0, "dhuhr": 1, "asr": 0, "maghrib": 0, "isha": 0
      },
      "adjustments": {
        "imsak": 0, "fajr": 0, "sunrise": 0, "syuruk": 0, "ishraq": 0,
        "dhuha": 0, "dhuhr": 0, "asr": 0, "maghrib": 0, "isha": 0
      }
    },
    "fallback": {"applied": false, "kind": null, "rule": null},
    "rounding": "half_up_to_minute_utc"
  }
}
```

What each metadata block is for:

| Key | Use it to |
|---|---|
| `schema_version` | decide whether you understand the payload before parsing further |
| `context` | dispatch `prayer`, `qibla`, `moon`, `hijri` envelopes |
| `status` | gate display: `complete` is routine; anything higher needs attention |
| `library_version` | reproduce with the release that produced the result |
| `warnings` | branch application behavior on `code` and `details` |
| `sources` | record the algorithm/data dependency set that ran |
| `applicability` | see the validity ranges, assumptions and decision kind; shown as `null` in the examples here |
| `input` | show what the user asked for |
| `effective_input` | show what was actually computed with |
| `policy` | store the full method + overrides, not just the enum |
| `fallback` | detect that a requested place, date, or both were replaced |
| `rounding` | document that reported instants are minute-rounded UTC |

### Monthly timetables

```php
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;

$outcomes = TimetableService::default()->monthlyWithMetadata(
    Coordinates::fromDegrees(3.1390, 101.6869),
    2025,
    3,
    $parameters,
);

foreach ($outcomes as $outcome) {
    $day = $outcome->metadata->requestedDate->isoformat();
    $status = $outcome->metadata->common->status->value;
    // store or display per day
}
```

Each entry carries the provenance of its own day, so a polar fallback that
applied on only some days stays visible. `monthly()` is unchanged and keeps
returning schedules.

## Qibla

```php
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$outcome = QiblaCalculator::wgs84()->calculateWithMetadata(
    Coordinates::fromDegrees(3.1390, 101.6869),
);

$result = $outcome->result;      // same QiblaResult as calculate()
$metadata = $outcome->metadata;  // provenance
```

```json
{
  "result": {
    "direction_degrees": 292.44237633878004,
    "distance_km": 6979.153497454788
  },
  "metadata": {
    "schema_version": "1.1",
    "context": "qibla",
    "status": "complete",
    "library_version": "0.7.0",
    "warnings": [],
    "sources": [
      {"id": "qibla.wgs84-karney", "kind": "algorithm", "version": "geographiclib-2.1", "digest": null, "range": null}
    ],
    "applicability": {
      "state": "supported",
      "models": [
        {
          "id": "qibla.wgs84-karney",
          "state": "supported",
          "range": "global",
          "checked_value": null,
          "unit": null,
          "detail": "Near-antipodal diagnostics are reported in the additive diagnostics key."
        }
      ],
      "assumptions": {
        "heading_reference": "true_north",
        "magnetic_declination_degrees": null
      },
      "decision": "none"
    },
    "input": {"coordinates": {"latitude": 3.139, "longitude": 101.6869}},
    "heading_reference": "true_north",
    "magnetic_declination_degrees": null
  },
  "diagnostics": {
    "convergence_degrees": 0.0,
    "near_antipodal": false,
    "bearing_precision_degrees": 1e-9
  }
}
```

Exactly one geodesy source is listed: `qibla.spherical` for `default()` or
`qibla.wgs84-karney` for `wgs84()`. `heading_reference` is always
`true_north`, and `magnetic_declination_degrees` is always `null` until a
sourced magnetic model ships — see [True north is not magnetic
north](#true-north-is-not-magnetic-north). The trailing `diagnostics` key is
additive (`alfalaq.qibla.outcome` 1.1; consumers ignore unknown keys) and
reports a near-antipodal fact, the fixed `0.0` port-level convergence value
(not a measured iterative residual) and the documented `1e-9°` bearing
precision; see [Qibla Direction](../qibla/).

## Crescent geometry

```php
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$moon = CrescentCalculator::default();
$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2025, 2, 28);

$outcome = $moon->atSunsetWithMetadata($coordinates, $date);
$geometry = $outcome->result;      // same CrescentGeometry as atSunset()
$metadata = $outcome->metadata;
```

```json
{
  "result": {
    "sun_altitude_degrees": -0.8325033650264293,
    "moon_altitude_degrees": 4.254467140388303,
    "elongation_degrees": 6.173972051753963,
    "moon_age_hours": 10,
    "lag_minutes": 24.72566096343835,
    "delta_azimuth_degrees": 1.0278791375318974,
    "illuminated_fraction": 0.002900038687049744,
    "arcv_geocentric_degrees": 6.08801822286506,
    "width_arcminutes": 0.09531389154651397,
    "age_at_moonset_hours": 10.412094349390639
  },
  "metadata": {
    "schema_version": "1.1",
    "context": "moon",
    "status": "complete",
    "library_version": "0.4.1",
    "warnings": [],
    "sources": [
      {"id": "moon.conjunction-search.meeus-hourly", "kind": "algorithm", "version": "meeus-hourly", "digest": null, "range": null},
      {"id": "moon.delta-t.espenak-2005-2050", "kind": "algorithm", "version": null, "digest": null, "range": "2005..2050"},
      {"id": "moon.ephemeris.meeus-2ed", "kind": "algorithm", "version": "meeus-2ed", "digest": null, "range": null},
      {"id": "solar.mean-meeus", "kind": "algorithm", "version": "meeus-2ed", "digest": null, "range": null}
    ],
    "applicability": null,
    "input": {
      "coordinates": {"latitude": 3.139, "longitude": 101.6869},
      "date": "2025-02-28"
    },
    "delta_t": {
      "seconds": 74.56305038786272,
      "origin": "provider",
      "calibrated_from_year": 2005,
      "calibrated_to_year": 2050
    },
    "geometry_source": "calculated",
    "criteria": []
  }
}
```

The geometry outcome lists the solar engine, ephemeris, conjunction search,
and ΔT source. `criteria` stays empty because no criterion ran.

## Crescent evaluation

```php
$outcome = $moon->evaluateWithMetadata($coordinates, $date);

$geometry = $outcome->result;
$verdicts = $outcome->verdicts;    // same four CrescentVerdict objects as evaluate()
$metadata = $outcome->metadata;

// Re-score geometry you already hold; provenance covers the criteria only.
$reused = $moon->evaluateGeometryWithMetadata($geometry);
```

```json
{
  "result": {
    "geometry": {
      "sun_altitude_degrees": -0.8325033650264293,
      "moon_altitude_degrees": 4.254467140388303,
      "elongation_degrees": 6.173972051753963,
      "moon_age_hours": 10,
      "lag_minutes": 24.72566096343835,
      "delta_azimuth_degrees": 1.0278791375318974,
      "illuminated_fraction": 0.002900038687049744,
      "arcv_geocentric_degrees": 6.08801822286506,
      "width_arcminutes": 0.09531389154651397,
      "age_at_moonset_hours": 10.412094349390639
    },
    "verdicts": {
      "yallop": {"criterion": "yallop", "visible": false, "score": -0.5153011137332267, "zone": "F"},
      "odeh": {"criterion": "odeh", "visible": false, "score": -1.4820588547825952, "zone": "D"},
      "mabims1992": {"criterion": "mabims1992", "visible": true, "score": 6.173972051753963, "zone": "visible"},
      "neomabims2021": {"criterion": "neomabims2021", "visible": false, "score": 6.173972051753963, "zone": "not-visible"}
    }
  },
  "metadata": {
    "schema_version": "1.1",
    "context": "moon",
    "status": "decision_required",
    "library_version": "0.4.1",
    "warnings": [
      {"code": "crescent_criterion_is_not_observation", "message": "Crescent criteria are computed verdicts, not observations.", "details": {"criteria": "yallop,odeh,mabims1992,neomabims2021"}}
    ],
    "sources": [
      {"id": "moon.conjunction-search.meeus-hourly", "kind": "algorithm", "version": "meeus-hourly", "digest": null, "range": null},
      {"id": "moon.criterion.mabims-1992", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "moon.criterion.neo-mabims-2021", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "moon.criterion.odeh", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "moon.criterion.yallop", "kind": "algorithm", "version": null, "digest": null, "range": null},
      {"id": "moon.delta-t.espenak-2005-2050", "kind": "algorithm", "version": null, "digest": null, "range": "2005..2050"},
      {"id": "moon.ephemeris.meeus-2ed", "kind": "algorithm", "version": "meeus-2ed", "digest": null, "range": null},
      {"id": "solar.mean-meeus", "kind": "algorithm", "version": "meeus-2ed", "digest": null, "range": null}
    ],
    "applicability": null,
    "input": {
      "coordinates": {"latitude": 3.139, "longitude": 101.6869},
      "date": "2025-02-28"
    },
    "delta_t": {
      "seconds": 74.56305038786272,
      "origin": "provider",
      "calibrated_from_year": 2005,
      "calibrated_to_year": 2050
    },
    "geometry_source": "calculated",
    "criteria": ["yallop", "odeh", "mabims1992", "neomabims2021"]
  }
}
```

An evaluation adds the four criterion sources and always emits
`crescent_criterion_is_not_observation`, so its status is at least
`decision_required`. The verdict order is fixed and independent of the order
the criteria ran in.

The caller-supplied variant reports no invented provenance: the geometry
bundle carries no coordinates, date, or ΔT, so `input` fields are null,
`delta_t` is null, `geometry_source` is `caller_supplied`, and only the four
criterion sources are listed.

```json
{
  "input": {"coordinates": null, "date": null},
  "delta_t": null,
  "geometry_source": "caller_supplied",
  "sources": [
    {"id": "moon.criterion.mabims-1992", "kind": "algorithm", "version": null, "digest": null, "range": null},
    {"id": "moon.criterion.neo-mabims-2021", "kind": "algorithm", "version": null, "digest": null, "range": null},
    {"id": "moon.criterion.odeh", "kind": "algorithm", "version": null, "digest": null, "range": null},
    {"id": "moon.criterion.yallop", "kind": "algorithm", "version": null, "digest": null, "range": null}
  ],
  "applicability": null
}
```

## ΔT and no-moonset

The Moon pipeline needs TT−UT1 (ΔT). By default it uses the calibrated
Espenak 2005–2050 polynomial and reports `delta_t.origin = "provider"` with
the calibrated bounds. A non-null override reports `origin = "override"`,
lists `caller.delta-t`, and leaves the calibrated years null.

The provider's decimal year is the same value used for the range check:
`2050-01-01` is exactly `2050.0` and stays complete, while `2050-01-02` is
past the calibrated endpoint and derives `extrapolated` with a
`delta_t_extrapolated` warning. An override suppresses that warning because
no provider was consulted.

When the moon does not set on the requested civil date, the geometry is still
finite but `lag_minutes` and `age_at_moonset_hours` are null. Metadata derives
`indeterminate` and adds `moonset_indeterminate` with
`details = {"date": "2025-01-15", "reason": "no_moonset_on_civil_date"}`.
Caller-supplied geometry has no date, so that detail serializes as `null` —
the warning still fires because the null window is in the bundle.

## Hijri

```php
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$outcome = GregorianToHijriConverter::default()->convertWithMetadata(
    new DateTimeImmutable('2026-11-14 20:00:00', new DateTimeZone('Asia/Kuala_Lumpur')),
    new MabimsCalendar(MabimsCountry::MY),
    Coordinates::fromDegrees(3.1390, 101.6869),
    CalculationMethod::SINGAPORE->defaultParameters(),
    changeAtSunset: true,
);

$hijri = $outcome->result;       // same HijriDate as convert()
$metadata = $outcome->metadata;  // provenance
```

The instant is `12:00Z` on 14 November, after the Kuala Lumpur maghrib, so the
UTC date rolls forward to 15 November before the calendar lookup. The result
is identical to `convert()` with the same arguments — both share one numeric
trace. `convert()` is the compact, non-deprecated path: it does not read
calendar provenance or emit warnings.

```json
{
  "result": {"year": 1448, "month": 6, "day": 5, "iso": "1448-06-05"},
  "metadata": {
    "schema_version": "1.1",
    "context": "hijri",
    "status": "complete",
    "library_version": "0.4.1",
    "warnings": [
      {"code": "generated_calendar_table", "message": "This calendar is a generated table, not an official authority dataset.", "details": {"calendar": "mabims", "range": "1445-01..1500-12 AH"}}
    ],
    "sources": [
      {"id": "hijri.maghrib-probe", "kind": "algorithm", "version": null, "digest": null, "range": null}
    ],
    "applicability": null,
    "input": {
      "instant": "2026-11-14T12:00:00+00:00",
      "zone": "Asia/Kuala_Lumpur",
      "frame": "sunset_rollover",
      "coordinates": {"latitude": 3.139, "longitude": 101.6869},
      "parameters": {
        "method": "singapore",
        "madhab": "shafi",
        "high_latitude_rule": "middle_of_night",
        "polar_circle_rule": "nearest_latitude",
        "fajr_angle_degrees": 20,
        "isha_rule": {"type": "angle", "angle_degrees": 18, "minutes": null},
        "maghrib_rule": {"type": "interval", "angle_degrees": null, "minutes": 0},
        "dhuhr_offset_minutes": 0,
        "imsak_offset_minutes": 10,
        "ishraq_offset_minutes": 15,
        "dhuha_offset_minutes": 28,
        "elevation_m": 0,
        "is_ramadan": false,
        "method_adjustments": {
          "imsak": 0, "fajr": 0, "sunrise": 0, "syuruk": 0, "ishraq": 0,
          "dhuha": 0, "dhuhr": 1, "asr": 0, "maghrib": 0, "isha": 0
        },
        "adjustments": {
          "imsak": 0, "fajr": 0, "sunrise": 0, "syuruk": 0, "ishraq": 0,
          "dhuha": 0, "dhuhr": 0, "asr": 0, "maghrib": 0, "isha": 0
        }
      }
    },
    "effective": {"gregorian_date": "2026-11-15"},
    "calendar": {
      "key": "mabims",
      "family": "mabims",
      "coverage": "generated_table",
      "authority": "MY",
      "range": "1445-01..1500-12 AH",
      "digest": "4b3e2a9a62ea1683616219b4373e988364dddb4f710bd6793369c2e3a5bd70fc",
      "source": "tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7",
      "license": "MIT"
    },
    "offsets": {"days": null, "applied": false},
    "fallback": {"applied": false, "kind": null}
  }
}
```

| Key | Use it to |
|---|---|
| `input` | show the requested instant and zone, the frame, and the observer/policy the frame consulted |
| `effective` | show the Gregorian date actually converted after the sunset roll |
| `calendar` | identify the calendar key/family/coverage, MABIMS authority, covered span, digest, generator pin, and license |
| `offsets` | tell "no store" (`null`) from a store's answer, including a real zero |
| `fallback` | detect that the sunset probe used maghrib alone |

### Civil-date frame

Without `changeAtSunset`, the caller's own zone decides the civil date. The
converter does not consult coordinates or parameters, so the metadata reports
them as `null` and lists no `hijri.maghrib-probe` source:

```php
$civil = GregorianToHijriConverter::default()->convertWithMetadata(
    new DateTimeImmutable('2026-11-14 20:00:00', new DateTimeZone('Asia/Kuala_Lumpur')),
    new MabimsCalendar(MabimsCountry::MY),
);
```

The parts that differ from the sunset payload:

```json
{
  "result": {"year": 1448, "month": 6, "day": 4, "iso": "1448-06-04"},
  "metadata": {
    "sources": [],
    "applicability": null,
    "input": {
      "instant": "2026-11-14T12:00:00+00:00",
      "zone": "Asia/Kuala_Lumpur",
      "frame": "civil_date",
      "coordinates": null,
      "parameters": null
    },
    "effective": {"gregorian_date": "2026-11-14"},
    "calendar": {
      "key": "mabims",
      "family": "mabims",
      "coverage": "generated_table",
      "authority": "MY",
      "range": "1445-01..1500-12 AH",
      "digest": "4b3e2a9a62ea1683616219b4373e988364dddb4f710bd6793369c2e3a5bd70fc",
      "source": "tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7",
      "license": "MIT"
    },
    "offsets": {"days": null, "applied": false},
    "fallback": {"applied": false, "kind": null}
  }
}
```

### Offset stores

A supplied `OffsetStore` is asked once with the converted date. Its answer is
recorded in `offsets`, and `hijri.offset.caller` is added to `sources`
regardless of the answer:

| Store answer | `offsets` | `hijri.offset.caller` |
|---|---|---|
| no store | `{"days": null, "applied": false}` | absent |
| returns `0` | `{"days": 0, "applied": true}` | present |
| returns `2` | `{"days": 2, "applied": true}` | present |

`applied` means "a store answered", not "the date moved". A zero-day answer
still serializes `applied: true`; a two-day answer shifts the result from
`1448-06-05` to `1448-06-07`. The library ships no correction table, so the
source id names the caller's store, not a dataset.

### Maghrib-only fallback

When the full prayer schedule is undefined but maghrib itself is defined, the
sunset frame resolves maghrib alone. The fallback is visible even when the
resolved date is unchanged:

```php
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;

$fallback = GregorianToHijriConverter::default()->convertWithMetadata(
    new DateTimeImmutable('2025-11-27T08:00:00+00:00'),
    new TabularCalendar(),
    Coordinates::fromDegrees(69.6496, 18.9553),
    CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters()
        ->withPolarCircleRule(PolarCircleRule::NONE),
    changeAtSunset: true,
);
```

```json
{
  "result": {"year": 1447, "month": 6, "day": 6, "iso": "1447-06-06"},
  "metadata": {
    "status": "fallback_applied",
    "warnings": [
      {"code": "sunset_frame_maghrib_fallback", "message": "The full prayer schedule was undefined while resolving the sunset roll; maghrib alone was used. The date is the effective Gregorian date.", "details": {"date": "2025-11-27", "reason": "full_schedule_undefined"}},
      {"code": "tabular_calendar_estimate", "message": "This calendar uses an arithmetic month rule, not an observed month length.", "details": {"offset_days": 0}}
    ],
    "sources": [
      {"id": "hijri.maghrib-probe", "kind": "algorithm", "version": null, "digest": null, "range": null}
    ],
    "applicability": null,
    "effective": {"gregorian_date": "2025-11-27"},
    "calendar": {
      "key": "tabular",
      "family": "tabular",
      "coverage": "arithmetic_rule",
      "authority": null,
      "range": "1900-01-01..2100-12-31 CE",
      "digest": null,
      "source": null,
      "license": null
    },
    "offsets": {"days": null, "applied": false},
    "fallback": {"applied": true, "kind": "maghrib_only"}
  }
}
```

At `2025-11-27T20:00:00+00:00` the same frame rolls to `2025-11-28`, and the
warning's `date` becomes `2025-11-28`. That detail is always the effective
Gregorian date, not necessarily the day whose individual probe fell back: the
flag aggregates the forward and backward probes, so a backward-probe fallback
is reported against the effective (current UTC) day.

### MABIMS authority

`MabimsCalendar::name()` is the generic `mabims` for every member state, so
`calendar.key` does not distinguish Malaysia from Indonesia, Singapore, or
Brunei. Key per-country corrections and comparisons by `calendar.authority`
(`MY`, `ID`, `SG`, `BN`), never by `calendar.key`. The registry's
`MonthStartTableCalendar` keeps that generic `name()` too: identify its dataset
by `manifest()->datasetId` or `authority()`; range errors name the dataset id.

### Generated and official tables

The Umm al-Qura and MABIMS calendars ship generated month-start tables; the
tabular calendar is arithmetic. Coverage drives the warning, not the class
name: `generated_table` emits `generated_calendar_table` (with the calendar
key and range), `arithmetic_rule` emits `tabular_calendar_estimate` (with
`offset_days`), and `official_table` emits no coverage warning (a sunset
maghrib-only fallback still emits `sunset_frame_maghrib_fallback`, which is not
a coverage warning). The `offset_days` detail is the `OffsetStore` answer,
also reported in `offsets.days`; it is 0 when no store answered and does not
include `TabularCalendar`'s constructor `adjustmentDays`, an internal arithmetic
nudge with no separate metadata field in A3. A calendar may claim
`official_table` only when it ships its own authority, source, license, range,
and digest; no shipped calendar does. Treat a converted Hijri date as a
computed estimate, not an official decree.

A custom calendar without `DescribesCalendar` is reported in `calendar` with
its `name()` and null family/coverage, adds
`unidentified_calculation_source` with `source_id: "custom.calendar"`, and
adds no source entry. A `DescribesCalendar` calendar supplies the `calendar`
block through `calendarProvenance()`; its `key` should match `name()`.

## Storing a result for reproduction

Store the request and the outcome together:

1. `input` (requested coordinates and date), not `effective_input`;
2. `policy` (the full snapshot, including both adjustment layers and the
   elevation);
3. the whole `result`;
4. `library_version` alongside the payload — schema `1.1` stays compatible with
   results written under `1.0`, but the astronomic engine and preset defaults
   can still change across releases;
5. `sources` as the audit record, along with optional `status` and `warnings`.
   `sources` is required for replay: an empty caller adjustment layer and an
   explicitly populated zero layer have the same `policy` values but different
   `sources`, and only the stored list can tell them apart.

To replay, reconstruct `CalculationParameters` from `policy` through
`create()` and its withers. The rule blocks (`isha_rule`, `maghrib_rule`) carry
both keys and set the unused one to null; pick the non-null one. Keep
`PrayerAdjustments::toArray()` in mind: it lists all ten prayers with zeros for
unset entries. Applying every entry with `with()` makes an originally empty
caller layer non-empty, which adds `caller.adjustments` to `sources`. Leave the
layer empty when the stored `sources` does not list `caller.adjustments`; when
it does, apply the recorded values. Then call `calculateWithMetadata()` again
with the stored `input` and compare. Feeding back `effective_input` would hide
the fallback instead of reproducing it.

The payload also does not record injected components. Replay with the same
calculator factory or inject the same engines and strategies with the same
configuration; a different custom implementation can change the times or the
reported source identities even when `input`, `policy`, and `library_version`
match. `fallback.rule` names the rule the wired handler reported, while
`policy.polar_circle_rule` is the configuration you passed. A custom handler
may omit `rule`; the calculator then records the configured
`policy.polar_circle_rule`, which can differ from the fallback it actually
applied, so `fallback.rule` does not always identify the fallback that ran.
`default()` always wires nearest-latitude; use `defaultFor($parameters)` when
the two should agree.

## Handling warnings at your boundary

The compact methods expose no warnings and keep their exception behavior. A
caller that wants to react opts in and branches on `code`:

```php
$outcome = $calculator->calculateWithMetadata($coordinates, $date, $parameters);
$status = $outcome->metadata->common->status->value;

if ($status === 'fallback_applied') {
    // A requested input was replaced: show the effective date and place.
    foreach ($outcome->metadata->common->warnings as $warning) {
        if ($warning->code->value === 'polar_fallback_applied') {
            $effectiveCoordinates = $outcome->metadata->effectiveCoordinates;
            $effectiveDate = $outcome->metadata->effectiveDate;
        }
    }
}
```

Rules of thumb:

* branch on `code` and `details`, never on `message` (prose is not stable);
* a warning does not invalidate the result — `fallback_applied`,
  `extrapolated`, and `indeterminate` still carry usable values;
* Moon warnings to expect: `delta_t_extrapolated` (provider outside
  2005–2050), `moonset_indeterminate` (null lag/age), and
  `crescent_criterion_is_not_observation` (every evaluation);
* Hijri warnings to expect: `generated_calendar_table` (UQ/MABIMS generated
  table), `tabular_calendar_estimate` (arithmetic calendar), and
  `sunset_frame_maghrib_fallback` (sunset probe used maghrib alone, which
  derives `fallback_applied`); `official_table` emits no coverage warning, though
  a sunset maghrib-only fallback still emits `sunset_frame_maghrib_fallback`;
* `decision_required` (Moon evaluation) means the calculation cannot make the
  decision for you;
* an `unidentified_calculation_source` warning means a custom wired component
  has no declared identity; its source is reported as `custom.<component>`.
  For a custom Hijri calendar the component is `calendar`, but the calendar
  is reported in the `calendar` block and adds no source entry;
* promote codes to exceptions at your own boundary if your product requires
  it; the library does not install a global warning mode.

Status order, lowest to highest:
`complete`, `extrapolated`, `fallback_applied`, `indeterminate`,
`decision_required`. The highest warning rank wins; the full warning list is
kept.

## True north is not magnetic north

The Qibla direction is reported relative to **true north**. A magnetic compass
reads magnetic north, which differs by the local magnetic declination. The
library does not ship a magnetic model. If your application shows a compass
bearing, apply a declination from a source appropriate to the user's location
and date, and state that you did so; do not silently relabel the true-north
bearing as a compass bearing. The Qibla metadata path reports
`heading_reference: true_north` and always serializes
`magnetic_declination_degrees: null`, making the absence of a model explicit.
For evaluation-based magnetic headings, see [Qibla Direction](../qibla/#magnetic-headings-from-an-evaluation)
and the [API Reference](../api-reference/#geomagnetism--ned-field-evaluations-and-provenance)
for `GeomagneticModel`, `GeomagneticRequest`, `GeomagneticEvaluation`,
`MagneticHeading` (`alfalaq.magnetic_heading` 2.0 with nested
`alfalaq.geomagnetic_evaluation` 1.0 evidence) and the removed v1
`MagneticDeclination` / `ProvidesMagneticDeclination` seam.

## Moon criteria are not observations

The crescent evaluators implement published criteria (Yallop, Odeh, MABIMS
1992, Neo-MABIMS 2021). A verdict is the output of a criterion, not an
observation and not a religious authority's announcement. Moon evaluation
metadata marks results with `crescent_criterion_is_not_observation` and
`decision_required` so a consuming application cannot present a criterion as a
sighting. Local authority announcements remain the deciding input for
practice.

## Schema compatibility

* `schema_version` is `1.1` and is independent of the package version.
* Adding a context or a field is a minor schema change: ignore unknown keys
  instead of rejecting the payload.
* Removing or renaming a key, changing a unit, or changing a key's meaning
  requires a major schema bump.
* `library_version` records the release, not the schema. Reproduce with the
  same release when exact times matter.
* Warning codes are stable within schema major version 1; human messages are
  not.

## What metadata does not include

No wall-clock timestamp, host name, random id, or timezone conversion. The
library never reads a clock. Metadata depends only on the inputs, the policy,
the library version, and the calculator wiring, so storing it twice with the
same inputs, policy, release, and injected components produces the same bytes.
