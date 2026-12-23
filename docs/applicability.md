# Applicability matrix

This page is the canonical contributor reference for the validity ranges,
calibration spans, assumptions and decision kinds that B1/B2 already emit. It
records shipped facts only: it does not widen a range, add a warning code or
invent a model claim. The frozen vocabulary is defined in
[design/2026-11-28-applicability-uncertainty-status.md](design/2026-11-28-applicability-uncertainty-status.md)
(§§6.2, 6.5, 6.6, 12.1); the complete A1–A3 warning table lives in
[provenance.md](provenance.md#warning-codes), and the user-facing explanation is
[user/applicability.md](user/applicability.md).

## States

| State | Meaning | What produces it | Outcome |
|---|---|---|---|
| `supported` | Inside the documented and validated range, or a caller-supplied fact with no calibrated range of its own. | An in-range civil date, `global` Qibla coordinates, a provider ΔT decimal year inside `2005..2050`, or a caller ΔT override. | Result returned; no extrapolation warning or status raised by applicability. |
| `extrapolated` | A deterministic computation exists outside the calibrated interval; the result is not described as validated. | Provider ΔT decimal year outside `2005..2050`. | Result returned with the `delta_t_extrapolated` warning; status is `extrapolated` only when no higher-ranked warning (criterion or no-moonset) is present. |
| `unavailable` | No defined computation exists for the input. | A rejected input: an out-of-range `CivilDate`, an out-of-range Hijri table lookup, or an undefined polar schedule (`PolarCircleRule::NONE`). | Typed exception (`ValidationException`, `HijriOutOfRangeException`, `UndefinedScheduleException`); no outcome and no applicability block. |

`unavailable` is a **documentation state** for rejected inputs. The service
throws before it builds metadata, so **no successful outcome contains
`unavailable`** and no serialized block ever carries it.

## Per-context matrix

Assumptions and decision are facts of the whole applicability block; they are
shown per context (later rows use "as above"). Each block is built from the
same run and the same provenance read as the rest of that outcome's metadata —
no second calculation, no clock read, and no context recomputes astronomy.

### Prayer and timetable

| Model id | State | range/span | Assumptions | Decision |
|---|---|---|---|---|
| `solar.mean-meeus` | `supported` | `1900-01-01..2100-12-31 CE` (from `CivilDate::MIN_YEAR`/`MAX_YEAR`) | `refraction_model=standard`; `pressure_hpa=1010`; `temperature_c=10`; `elevation_m` (caller); `rounding=half_up_to_minute_utc`; optional `polar_fallback_rule` (the rule actually applied, present only when a polar handler ran) | `none` |

A timetable carries the same block for every day; only `polar_fallback_rule`
can differ between days. The applied rule is also recorded in `fallback.rule`
and in the `polar_fallback_applied` warning's requested/effective pair.

### Qibla

| Model id | State | range/span | Assumptions | Decision |
|---|---|---|---|---|
| `qibla.spherical` or `qibla.wgs84-karney` (the injected geodesy's registered source id) | `supported` | `global`; detail: "Near-antipodal diagnostics are reported in the additive diagnostics key." | `heading_reference=true_north`; `magnetic_declination_degrees=null` | `none` |

No magnetic model is claimed: the declination is always `null`, and a consumer
that displays a compass bearing applies its own model. A custom geodesy without
`IdentifiesCalculationSource` is reported as `custom.geodesy` with the
unidentified-source warning; this is not a separate applicability state.

### Moon

| Model id | State | range/span | Assumptions | Decision |
|---|---|---|---|---|
| `moon.ephemeris.meeus-2ed` | `supported` | `1900-01-01..2100-12-31 CE` | `refraction_model=standard`; `delta_t_origin=provider\|override\|null`; `geometry_source=calculated\|caller_supplied` | `observation` for evaluations; `none` for geometry-only outcomes |
| `moon.conjunction-search.meeus-hourly` | `supported` | `1900-01-01..2100-12-31 CE` | as above | as above |
| `moon.delta-t.espenak-2005-2050` | `supported` inside the interval; `extrapolated` outside it | `2005..2050`; `checked_value` is the provider's decimal year with `unit=decimal_year` | as above | as above |
| `caller.delta-t` | `supported` | `caller_supplied`; detail: "Caller-supplied ΔT has no library-calibrated range." | as above | as above |

Caller-supplied geometry (`evaluateGeometryWithMetadata()`) supplies **no
calculated model facts**: its block has `state=supported`, an empty `models`
list, `delta_t_origin=null` and `geometry_source=caller_supplied`. There is no
calibrated span to check in that path.

### Hijri

| Model id | State | range/span | Assumptions | Decision |
|---|---|---|---|---|
| `tabular` | `supported` | `1900-01-01..2100-12-31 CE` | `frame=civil_date\|sunset_rollover`; `offset_store=null\|caller`; `coverage` from `CalendarProvenance` | `authority` |
| `uqu` | `supported` | `1423-01..1500-12 AH` | as above | `authority` |
| `mabims` | `supported` | `1445-01..1500-12 AH`; authority `MY`/`ID`/`SG`/`BN` | as above | `authority` |
| a grammar-safe custom key | `supported` | that calendar's published `CalendarProvenance::range`, or `not published` when blank or whitespace-only (including `null`) | as above | `authority` |

The model `detail` names the family and, when present, the authority
(`<family> / <authority>`). The full provenance stays in the metadata's
`calendar` block, never as a `CalculationSource`. A custom key that does not
match the stable id grammar (`\A[a-z0-9][a-z0-9._-]*\z`) contributes **no model
fact** and the block has an empty `models` list; its `calendar` block is kept
verbatim. A blank or whitespace-only (including `null`) range is not invented
either: the model reports `not published` and the `calendar` block stays
verbatim. Neither case introduces a new exception or changes the derived status.

## Decision kinds

| Kind | Meaning | Where it appears |
|---|---|---|
| `none` | The numeric answer is the whole answer. | Prayer, Qibla, and Moon geometry-only outcomes. |
| `observation` | A criterion score is a decision aid; a local sighting or an authority announcement is needed before calling it a sighting. | Moon evaluation outcomes. |
| `authority` | A computed calendar date is an estimate; an authority announcement can legitimately differ. | Hijri conversions. |

Two legitimate-policy examples:

1. A Moon criterion returns `visible` while the local authority announces that
   the month has not begun. The criterion is `observation`, not a sighting; the
   already-frozen `crescent_criterion_is_not_observation` warning explains why.
2. A computed Hijri table yields a date one day earlier than the announced
   month start. Both are legitimate: the table is `authority`, and the
   announcement is the authority fact it defers to.

**Neither decision kind changes `status`.** Status remains derived only from
warnings: a Moon evaluation is `decision_required` because of its criterion
warning, while `authority` alone leaves a Hijri conversion `complete` because
a generated table is a usable result, not a failure. Other warnings can still
raise status — a maghrib-only sunset rollover reports `fallback_applied`.

## Coherence rules

- An `extrapolated` applicability state must be accompanied by the
  `delta_t_extrapolated` warning on the same outcome. Both come from the **same
  decimal year** checked against `2005..2050` in `CrescentCalculator`; neither
  is derived from warnings after the fact.
- `2005-01-01` (`2005.0`) and `2050-01-01` (`2050.0`) are `supported` — the
  upper bound is inclusive.
- `2050-01-02` is past the calibrated endpoint and is `extrapolated`.
- `UNAVAILABLE` belongs to rejected inputs only. No successful outcome contains
  it, and a rejected call serializes no applicability block at all.

## Reproducibility recipe

Store the outcome's `result` and full `metadata` (including the `applicability`
block) together with the **requested** inputs and the wiring that produced
them — not the effective inputs, so a fallback can run again. Feed those
requested inputs back through the same metadata method with the same
`library_version` and the same injected components, then compare the result and
metadata. The wire shape for every block is defined in
[user/calculation-metadata.md](user/calculation-metadata.md#storing-a-result-for-reproduction).
The snippet below is schematic, not the literal persisted payload.

```php
$record = [
    'result' => $outcome->result->toArray(),
    'metadata' => $outcome->metadata->toArray(), // includes applicability
    'requested_input' => [
        'coordinates' => [3.1390, 101.6869],
        'date' => '2025-03-01',
        'method' => 'singapore',
    ],
];
```

The contributor-level reproduction caveats (policy snapshots, source ids,
geodesy/ΔT/calendar wiring) are in
[provenance.md#reproducibility-recipe](provenance.md#reproducibility-recipe).

## Deferred facts

These are **deferred, not solved**; the matrix does not claim them:

- Magnetic declination provider — P2.3 (external package); near-antipodal diagnostics ship in the additive diagnostics key.
- Configurable refraction/pressure/temperature (atmospheric) models — P2.1.
- Official calendar datasets and calendar manifest/adapter — P1.3.
- Locale formatting, civil-time context and DST gap/fold policy — P1.1/P1.2.
- JSON Schema documents and cross-language contract tests — P1.6.

## Related

- Frozen design decision record:
  [design/2026-11-28-applicability-uncertainty-status.md](design/2026-11-28-applicability-uncertainty-status.md).
- Published user guide: [user/applicability.md](user/applicability.md).
- Warning codes, source registry and reproducer caveats, not repeated here:
  [provenance.md](provenance.md).
