---
title: Applicability and Decision Kinds
description: What al-falaq's calculation validity ranges, extrapolation states,
  assumptions and decision kinds mean for stored results.
slug: v0.8.2/applicability
---

# Applicability and Decision Kinds

A computed answer can be usable outside the range it was checked for, and a
correct computation can still need a human or an authority before it becomes a
religious decision. The `applicability` block records those facts next to the
rest of a result's [Calculation Metadata](../calculation-metadata/). It is built
from the same calculation that produced the numbers — it is not a second check
and it does not read a clock.

The block is present on every successful metadata result. The compact methods
(`calculate()`, `monthly()`, `atSunset()`, `evaluate()`, `convert()` and their
Qibla equivalent) keep returning only the numbers and are unchanged.

The current release is `0.8.2`. All examples below show `library_version` as
`0.4.1`, an earlier release. Development builds before a final version bump
report a `-dev` suffix instead.

## Reading the block

```json
{
  "schema_version": "1.1",
  "context": "prayer",
  "status": "complete",
  "library_version": "0.4.1",
  "warnings": [],
  "sources": [
    {"id": "solar.mean-meeus", "kind": "algorithm", "version": "meeus-2ed", "digest": null, "range": null}
  ],
  "applicability": {
    "state": "supported",
    "models": [
      {
        "id": "solar.mean-meeus",
        "state": "supported",
        "range": "1900-01-01..2100-12-31 CE",
        "checked_value": null,
        "unit": null,
        "detail": null
      }
    ],
    "assumptions": {
      "refraction_model": "standard",
      "pressure_hpa": 1010,
      "temperature_c": 10,
      "elevation_m": 0,
      "rounding": "half_up_to_minute_utc"
    },
    "decision": "none"
  }
}
```

This is an excerpt of the metadata object; the full envelope is described in
[Calculation Metadata](../calculation-metadata/). The four fields mean:

* **`state`** — the highest state among the models in this block. It describes
  the *calculation's documented validity*, which is separate from the envelope
  `status`: a result can be `complete` or `decision_required` while its
  applicability state is `supported`.
* **`models`** — the named model facts that ran. Each has an `id`, its `state`,
  a human-readable `range`, an optional `checked_value` with its `unit`, and an
  optional `detail` explaining a fact that is not an identifier. Model ids
  reuse the source ids and calendar keys you already see elsewhere in the
  envelope. An empty `models` list means there was no library-calibrated range
  to check, not that the calculation failed.
* **`assumptions`** — the conditions the answer relies on, such as the
  refraction model, pressure, temperature, elevation, rounding, heading
  reference, the date frame, or an offset store. A `null` value means "none was
  supplied"; it is not a missing field.
* **`decision`** — what kind of answer this is: `none`, `observation`, or
  `authority`. It never changes `status`, which is derived only from warnings.

## The three states

* **`supported`** — the requested input is inside the documented range, or it
  is a value you supplied for which the library claims no calibrated range.
  The result is returned normally.
* **`extrapolated`** — a deterministic answer exists beyond the calibrated
  interval, so it is not described as validated. The result is still returned,
  with a warning naming the out-of-range value. This example uses `2050-01-02`,
  past the ΔT (TT−UT1) calibration endpoint:

  ```json
  {
    "schema_version": "1.1",
    "context": "moon",
    "status": "extrapolated",
    "library_version": "0.4.1",
    "warnings": [
      {"code": "delta_t_extrapolated", "message": "The ΔT provider is outside its calibrated range 2005..2050.", "details": {"year": 2050.0027379, "calibrated_from_year": 2005, "calibrated_to_year": 2050}}
    ],
    "sources": [
      {"id": "moon.delta-t.espenak-2005-2050", "kind": "algorithm", "version": null, "digest": null, "range": "2005..2050"}
    ],
    "applicability": {
      "state": "extrapolated",
      "models": [
        {
          "id": "moon.ephemeris.meeus-2ed",
          "state": "supported",
          "range": "1900-01-01..2100-12-31 CE",
          "checked_value": null,
          "unit": null,
          "detail": null
        },
        {
          "id": "moon.conjunction-search.meeus-hourly",
          "state": "supported",
          "range": "1900-01-01..2100-12-31 CE",
          "checked_value": null,
          "unit": null,
          "detail": null
        },
        {
          "id": "moon.delta-t.espenak-2005-2050",
          "state": "extrapolated",
          "range": "2005..2050",
          "checked_value": 2050.0027379,
          "unit": "decimal_year",
          "detail": null
        }
      ],
      "assumptions": {
        "refraction_model": "standard",
        "delta_t_origin": "provider",
        "geometry_source": "calculated"
      },
      "decision": "none"
    }
  }
  ```

  This excerpt shows a geometry result, so its decision is `none`; an
  evaluation of the same date also carries the criterion warning and decision
  `observation`.

  For that same ΔT source, the endpoints `2005.0` and `2050.0` are supported;
  the state changes when the decimal year falls outside the interval — below
  `2005.0` or above `2050.0`.
* **`unavailable`** (the code's `UNAVAILABLE`) — the input was rejected because
  no computation is defined for it: a civil date outside the supported span, a
  Hijri table lookup outside its coverage, or an undefined polar schedule. You
  get a typed exception and **no result**. Because no outcome is produced, no
  serialized block ever contains `unavailable`; the state exists to document
  why the call failed.

## What each context reports

* **Prayer and timetable.** The solar model covers
  `1900-01-01..2100-12-31 CE`. Assumptions are standard refraction, 1010 hPa,
  10 °C, your elevation, and half-up rounding to the UTC minute. When a polar
  fallback runs, the rule the handler reported appears in the assumptions —
  or the configured policy rule when a custom handler omits it — and can differ
  from one timetable day to another. The decision is `none`:
  the numeric answer is the whole answer.
* **Qibla.** The geodesy model covers the globe. Bearings are relative to true
  north, with `magnetic_declination_degrees` set to `null` because the library
  ships no magnetic model — apply your own if you show a compass bearing.
  Near-antipodal points are not specially diagnosed. The decision is `none`.
* **Moon.** The ephemeris and conjunction search cover
  `1900-01-01..2100-12-31 CE`. The built-in ΔT polynomial covers `2005..2050`
  and reports `extrapolated` past that span; a ΔT you supply is `supported`
  because the library claims no calibrated range for a caller's value.
  Assumptions record standard refraction, where ΔT came from, and whether the
  geometry was calculated or supplied by you. Geometry you supply has no
  library range to check, so its `models` list is empty even though its state
  is `supported`. Geometry-only results have decision `none`; evaluations have
  decision `observation`.
* **Hijri.** The tabular calendar covers `1900-01-01..2100-12-31 CE`, Umm al-Qura
  covers `1423-01..1500-12 AH`, and MABIMS covers `1445-01..1500-12 AH` for
  Malaysia, Indonesia, Singapore and Brunei. A custom calendar reports the
  range its own provenance publishes, or `not published` if it gives none.
  Assumptions record the date frame, whether an offset store was supplied, and
  the calendar's coverage. Every conversion has decision `authority`.

## When an authority can legitimately differ

1. A Moon criterion returns `visible`, but the local authority announces that
   the month has not begun. The criterion is a decision aid (`observation`),
   not a sighting or an announcement. The result is still usable as a forecast.
2. A computed Hijri table yields a date one day earlier than the announced
   month start. The table is a calculated estimate (`authority`), and the
   announcement is the authority fact it defers to. Both are legitimate.

Neither decision kind changes `status`. A Moon evaluation is `decision_required`
because its criterion warning says the verdict is not an observation;
`authority` alone leaves a Hijri conversion `complete` because a generated
table is a usable result. Other warnings can still raise status — a maghrib-only
sunset rollover reports `fallback_applied`.

## Storing and replaying

Keep the result, the full metadata (including `applicability`), and the
**requested** inputs together — not only the effective ones, so a fallback can
run again. Replay with the same `library_version` and the same injected
components. The wire shape and the full recipe are in
[Calculation Metadata](../calculation-metadata/#storing-a-result-for-reproduction).

## Schema compatibility

`schema_version` is `1.1`; the applicability block is an added key, so a parser
that ignores unknown keys can read both `1.0` and `1.1` payloads. Do not reject
a payload because it contains `applicability`, and do not
treat an absent block in an older stored result as a failed calculation.
Removing or renaming a key, changing a unit, or changing a key's meaning would
require a major schema bump.

## Learn more

* [Calculation Metadata](../calculation-metadata/) — the full wire shape, warning
  codes and reproduction recipe.
* [Applicability matrix](https://github.com/Al-Falaq/al-falaq/blob/main/docs/applicability.md)
  — contributor-only internals: exact model ids, assumptions, coherence rules
  and deferred facts.
