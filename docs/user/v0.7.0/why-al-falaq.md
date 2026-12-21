---
title: Why al-falaq
description: A dated, sourced comparison of al-falaq with other prayer-time
  options, and the limitations it states about its own calculations.
slug: v0.7.0/why-al-falaq
---

# Why al-falaq

This page is a short, dated snapshot (**2026-12-20**) of where al-falaq sits
against other prayer-time options on seven practical dimensions. It records
documented capabilities, not a ranking: no cross-project accuracy test backs a
superiority claim here, and the sources and version pins are shown so you can
check each cell yourself.

## Dimension comparison

| Project | Source / version / date | Offline vs hosted | Deterministic explicit instants vs clock-driven | Method/profile extensibility | Provenance/auditability | Calendar coverage and status | Precision and known limitations | Licence and runtime dependencies |
|---|---|---|---|---|---|---|---|---|
| al-falaq | `https://github.com/Al-Falaq/al-falaq` · `0.6.0` shipped (`0.7.0` in development) · accessed 2026-12-20 · basis: checked-in golden vectors and the `composer ci` gate, with published [Applicability](../applicability/) and [Independent Validation](../validation/) pages | Offline PHP 8.2+ library; no network or I/O inside the calculation code | Explicit UTC instants; the clock is never read inside the library | Injectable strategies and profile/calendar registries | Opt-in calculation metadata and applicability blocks built from the same calculation that produced the numbers | Tabular 1900–2100 CE; Umm al-Qura 1423–1500 AH; MABIMS 1445–1500 AH (MY/ID/SG/BN); official KACST 1446–1450 AH only via an optional package | Spherical Qibla to a few tenths of a degree, WGS84/Karney precise; see [Limitations](#limitations) | MIT; PHP >= 8.2 only, with zero runtime dependencies |
| adhan (batoulapps/adhan-js) | `https://registry.npmjs.org/adhan/latest` and `https://github.com/batoulapps/adhan-js` (README) · `4.4.6` · accessed 2026-12-20 · basis: the README's documented API and features (Meeus equations, `new PrayerTimes(coordinates, new Date(), params)`, typed TS declarations, MIT); no accuracy figures claimed | Offline JavaScript library for Node and the browser (npm) | README examples call `new Date()` (the current date); a caller can pass a date instead | README documents a `params` argument to `new PrayerTimes(...)` | Not documented in the cited source | Not documented in the cited source (a prayer-times library) | Uses Meeus astronomical equations; no accuracy figures in the cited source | MIT; Node/browser JavaScript (dependencies not enumerated in the cited source) |
| AlAdhan API | `https://aladhan.com/prayer-times-api` · `v1` REST endpoint (`https://api.aladhan.com/v1/timingsByCity`) · accessed 2026-12-20 · basis: the published hosted endpoint documentation; no pricing, uptime, accuracy or version-history claim | Hosted HTTP REST service, not an offline library | Request parameters are supplied by the caller per the docs; no claim about internal determinism | Documented query parameters on the endpoint | Not documented in the cited source | Not documented in the cited source | No accuracy or uptime figures in the cited source | Hosted service; the caller needs only an HTTP client. Terms/licence are not stated in the cited docs |

For al-falaq's own evidence and versioning rules, see
[Independent Validation](../validation/), [Applicability](../applicability/),
[Calculation Metadata](../calculation-metadata/) and
[Compatibility and Deprecation Policy](../compatibility/).

## Limitations

al-falaq states its own limits rather than claiming universal correctness:

* **Bounded Hijri spans.** The tabular calendar covers `1900-01-01..2100-12-31
  CE`, Umm al-Qura `1423–1500 AH`, and MABIMS `1445–1500 AH` for MY/ID/SG/BN.
  Dates outside a table's span raise an error rather than wrapping. The official
  KACST `1446–1450 AH` dataset is a separate optional package, not the in-core
  Umm al-Qura table. See the [Hijri Converter](../hijri-converter/).
* **ΔT calibration.** The built-in ΔT provider is calibrated for decimal years
  `2005..2050`; outside that window results are marked extrapolated with a
  warning, and caller-supplied ΔT has no library-calibrated range. See
  [Applicability](../applicability/).
* **Seed labels.** The shipped deterministic label packs cover `en`, `ar` and
  `fa`; other languages need a community pack, and unsupplied labels fall back
  to `en` with machine keys unchanged. See [Localization](../localization/).
* **No built-in magnetic model.** Qibla bearings are from true north and carry
  no magnetic declination; to display a compass heading you supply your own
  declination value. See [Qibla Direction](../qibla/).
