# "Why al-falaq" comparison (contributor matrix)

> Dated **2026-12-20**. This is a contributor on-ramp, not a published ranking.
> The published summary is [user/why-al-falaq.md](user/why-al-falaq.md).

Governing decision: [P3 ecosystem delivery spec](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md),
report item 21 (comparison). Implementation:
[PR 8 plan](plans/2026-12-14-release-c-pr8-discoverability-governance.md).

The matrix compares the core `al-falaq/al-falaq` library only. The separate
first-party packages `al-falaq/laravel` (framework wiring), `al-falaq/locale`
(seed label packs) and `al-falaq/hijri-data-saudi` (official KACST dataset) have
their own owners and repositories; their capabilities are named below only where
they are relevant. A row without a source URL, access date, version pin and
reproducible basis is omitted rather than softened.

## Dated dimension matrix

| Project | Source URL | Access date | Version pin | Reproducible basis | Offline vs hosted | Deterministic explicit instants vs clock-driven | Method/profile extensibility | Provenance/auditability | Calendar coverage and status | Precision and known limitations | Licence and runtime dependencies |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `al-falaq/al-falaq` | `https://github.com/Al-Falaq/al-falaq` | 2026-12-20 | `0.6.0` shipped; `0.7.0` in development | Checked-in golden vectors, `composer ci`, checked-in [applicability](applicability.md) and [validation](validation.md) ledgers | Offline PHP 8.2+ library; no network or I/O inside the domain | Explicit UTC instants; the clock is never read inside `src/` | Injected strategy and profile registries (`Prayer\Services\ProfileRegistry`, `Hijri\Services\CalendarRegistry`) | Opt-in `...WithMetadata()` results and `applicability` blocks built from the same private compute path | Tabular 1900–2100 CE; Umm al-Qura 1423–1500 AH; MABIMS 1445–1500 AH (MY/ID/SG/BN); official KACST 1446–1450 AH only via optional package | Spherical Qibla to a few tenths of a degree, WGS84/Karney precise; see [Known limitations](#known-limitations) | MIT; `require: php >=8.2` only — zero runtime dependencies |
| `adhan` (batoulapps/adhan-js) | `https://registry.npmjs.org/adhan/latest`; `https://github.com/batoulapps/adhan-js` (README) | 2026-12-20 | `4.4.6` | Documented API/features in that README: Meeus astronomical equations, `new PrayerTimes(coordinates, new Date(), params)`, typed TS declarations, MIT. No accuracy numbers or test results claimed | Offline JavaScript library for Node/browser (npm) | README examples call `new Date()` (the current date); a caller can pass a date instead | README documents a `params` argument to `new PrayerTimes(...)` | Not documented in the cited source | Not documented in the cited source (a prayer-times library) | Uses Meeus astronomical equations; no accuracy figures in the cited source | MIT; Node/browser JavaScript (dependencies not enumerated in the cited source) |
| AlAdhan API | `https://aladhan.com/prayer-times-api` | 2026-12-20 | `v1` REST endpoint (`https://api.aladhan.com/v1/timingsByCity`) | Published hosted endpoint documentation. No pricing, uptime, accuracy or version-history claim is made here | Hosted HTTP REST service, not an offline library | Hosted service; request parameters are supplied by the caller per the docs, with no claim about internal determinism | Documented query parameters on the endpoint | Not documented in the cited source | Not documented in the cited source | No accuracy or uptime figures in the cited source | Hosted service; the caller needs only an HTTP client. Terms/licence are not stated in the cited docs |

The matrix records documented capabilities, not a ranking. No cross-project
accuracy comparison is made: the only accepted independent evidence for
al-falaq is the Qibla family in [validation.md](validation.md), and no published
test supports a superiority claim for any row.

## Known limitations

These are documented facts about the shipped `0.6.0` library, not competitor
claims. For the full validity ranges and decision semantics see
[applicability.md](applicability.md); for where the evidence runs out see
[validation.md](validation.md); for source ids and warning/status semantics see
[provenance.md](provenance.md); and for versioning rules see
[user/compatibility.md](user/compatibility.md).

- **Bounded Hijri spans.** The tabular calendar covers `1900-01-01..2100-12-31
  CE`, Umm al-Qura `1423-01..1500-12 AH`, and MABIMS `1445-01..1500-12 AH` for
  `MY`/`ID`/`SG`/`BN`. Nothing saturates or wraps: an out-of-span date raises
  `HijriOutOfRangeException`. The official KACST `1446-01..1450-12 AH` dataset
  ships only in the optional `al-falaq/hijri-data-saudi` package under its own
  key `uqu_saudi`; it is not the in-core `uqu` table. See
  [user/hijri-converter.md](user/hijri-converter.md).
- **ΔT calibration.** The `moon.delta-t.espenak-2005-2050` provider is calibrated
  over decimal years `2005..2050`. Outside that interval the applicability
  state is `extrapolated` and the `delta_t_extrapolated` warning is raised;
  caller-supplied ΔT has no library-calibrated range. See
  [applicability.md](applicability.md).
- **Deterministic seed labels.** The shipped seed packs in
  `al-falaq/locale` cover `en`, `ar` and `fa`; other languages need a community
  pack, and unsupplied labels fall back to `en` with machine keys unchanged. See
  [user/localization.md](user/localization.md).
- **No built-in magnetic model.** Qibla bearings are from true north and
  `magnetic_declination_degrees` is always `null`. A consumer that wants a
  compass heading supplies its own declination (for example a WMM value with
  its epoch) through `magneticHeading()`. See [user/qibla.md](user/qibla.md).
