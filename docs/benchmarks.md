# Reproducible benchmarks (contributor contract)

Release C PR 7 adds a deterministic benchmark report over the shipped public
services. `php tools/generate_benchmark_report.php` (composer alias
`composer bench:report`) runs eleven named scenarios and writes the checked-in
artifact `docs/artifacts/benchmark-report.json` (`report_version` `1.0`). The
generator reads environment data once at the process edge; nothing inside
`src/` reads a clock or performs I/O. No calculation, golden row, warning code,
status meaning, schema or runtime dependency changed — the runtime `require`
stays `php`-only.

Governing decision: [P3 ecosystem delivery spec](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md),
report item 22 (reproducible benchmarks). Implementation:
[PR 7 plan](plans/2026-12-14-release-c-pr7-benchmark-dashboard.md). Published
user summary: [user/benchmarks.md](user/benchmarks.md).

## Scope: core library only

The report measures `al-falaq/al-falaq` only. `al-falaq/laravel`,
`al-falaq/locale` and `al-falaq/hijri-data-saudi` are **not** benchmarked here:
each of these existing first-party packages is benchmarked in its own
repository. None is added as a core dev dependency, and the report does not
measure framework adapters, locale packs or the official Saudi Hijri dataset.

## Scenario definitions

Prayer/timetable scenarios use coordinates `3.1390, 101.6869` (Kuala Lumpur)
with JAKIM parameters on 2026-12-14; `multi_location` uses London
(`51.5074, -0.1278`). Qibla and moon scenarios use coordinates only (the moon
scenario also uses the date); both Hijri scenarios convert `2026-12-14 12:00:00
UTC` with a calendar. Every scenario row records `median_ms`, `p95_ms`,
`peak_memory_bytes` and `iterations`.

| Scenario | What it measures | Iterations |
|---|---|---|
| `cold_start` | A fresh PHP subprocess: autoload, wire `PrayerTimesCalculator::default()` and compute one day. Reported from three subprocess runs. | 3 |
| `warm_single_day` | One `PrayerTimesCalculator::calculate()` against a prebuilt calculator (the warm path). | 25 |
| `monthly` | One `TimetableService::monthly()` for December 2026. | 10 |
| `yearly` | Twelve monthly timetables through one `TimetableService`, one per month of 2026. | 5 |
| `batch_yearly` | The same twelve months through `BatchTimetableService::monthly()`; the batch service is constructed per sample. | 5 |
| `multi_location` | One warm single-day calculation at London coordinates, constructed from fresh `Coordinates`. | 25 |
| `moon` | One `CrescentCalculator::default()->evaluate()`; the calculator is constructed inside the measured call. | 25 |
| `qibla_spherical` | One `QiblaCalculator::default()->calculate()` (fast spherical/Todhunter bearing to Makkah); the calculator is constructed inside the measured call. | 25 |
| `qibla_wgs84` | The same bearing through `QiblaCalculator::wgs84()` (WGS84/Karney geodesy), constructed inside the measured call. | 25 |
| `hijri_table` | `GregorianToHijriConverter::default()->convert()` with the Umm al-Qura table calendar (`uqu`); converter and calendar are constructed inside the measured call. | 25 |
| `hijri_tabular` | The same conversion with the tabular calendar (`tabular`). | 25 |

## How the numbers are computed

Each sample calls `memory_reset_peak_usage()`, takes an `hrtime(true)` bracket
around the scenario, and records the elapsed milliseconds. Samples are sorted
ascending, then:

- `median_ms` = the sorted element at index `floor(n / 2)` — the true middle
  value for odd `n`, the upper-middle value for even `n`.
- `p95_ms` = the sorted element at index `ceil(n × 0.95) − 1` (nearest-rank
  percentile), i.e. the 24th of 25 samples at `n = 25`.
- Both timings are rounded to three decimals. `peak_memory_bytes` is the running
  maximum of `memory_get_peak_usage(true)` over the scenario's samples; the
  `cold_start` peak is taken from its median subprocess run.

`iterations` (`n`) is recorded per scenario so every sample count is visible in
the artifact.

## Environment block

The shared `environment` object describes the machine that produced the
artifact; it is recorded once at the process edge, not per scenario.

| Field | Source | Meaning |
|---|---|---|
| `generated_at` | `gmdate(DATE_ATOM)` | UTC generation instant, captured at the process edge; it is regenerated together with the artifact on every `composer bench:report` run and is not a portable performance fingerprint. |
| `php` | `PHP_VERSION` | Exact PHP version that generated the report. |
| `os` | `PHP_OS_FAMILY` | OS family (for example `Linux`). |
| `cpu` | `php_uname('m')` | Machine architecture only (for example `x86_64`) — not a CPU model or speed. |
| `timezone_leg` | `date_default_timezone_get()` | The process's default timezone at generation time; the CI matrix runs UTC legs plus one `America/New_York` leg. |
| `library_version` | `LibraryVersion::CURRENT` | Core library identity version, not a scenario or package version. |
| `datasets` | `CalendarRegistry::default()->keys()` | Shipped calendar ids; the generated tables carry their `vN` revision ids (for example `hijri.dataset.umm_al_qura.none.v1`). |

## The two budget classes

The artifact's `budget_classes` block is `{"tripwire_enforced": true,
"aspirational_enforced": false}`. The distinction is deliberate:

- **Enforced tripwires.** `composer bench` (`php examples/bench.php --budget`)
  is the only enforced performance gate: it fails when the single-day median
  exceeds **50 ms** or the full year exceeds **30,000 ms**. These are loose on
  purpose — they catch a gross regression across widely varying machine load,
  not a speed target.
- **Aspirational references.** The printed PRD figures — single-day p50 below
  **2 ms**, a year below **1,000 ms**, peak below **16 MB** — are hardware- and
  load-dependent headroom references. They are printed as `NOT gated` and are
  never promoted to a gate here; promoting them would make CI flaky.

The enforced tripwire is a separate harness, `examples/bench.php`, with its own
fixture (Muslim World League parameters, 2025-01-15, a 21-run single-day median
and one year run); it does not gate the committed report's KL/JAKIM scenario
values.

## Generation and freshness

```bash
composer bench:report          # same as: php tools/generate_benchmark_report.php
```

The numbers are machine-dependent, so the rule is to regenerate with
`composer bench:report` and commit the resulting artifact; hand-edited numbers
fail review. `tests/Tools/BenchmarkReportTest.php` checks the artifact's
**shape only** — all eleven scenarios, their four fields, `report_version`
`1.0`, and the two budget-class booleans. There is no machine-independent
freshness or `--check` mode: a stale but well-shaped artifact would not fail
CI. Regeneration is a maintainer action, not a CI step.

## Limitations and honest caveats

1. **Warm-up asymmetry.** `warm_single_day` and `multi_location` reuse a
   prebuilt `PrayerTimesCalculator`, while `moon`, `qibla_spherical`,
   `qibla_wgs84` and both Hijri scenarios construct their services and/or
   values inside the measured call. Cross-scenario medians are therefore not
   apples-to-apples; they describe whole-call cost on each path, not a like-for-
   like benchmark of one operation.
2. **Peak memory is a running max, not a zero baseline.**
   `memory_reset_peak_usage()` resets the peak to the *current* usage, not to
   zero. Per-sample peaks are aggregated with a running `max()`, so they
   reflect each scenario's high-water mark above the existing allocation;
   cross-scenario peak comparisons remain order-dependent.
3. **Low-iteration p95 degenerates.** With `ceil(n × 0.95) − 1`, p95 is simply
   the maximum sample for `yearly` and `batch_yearly` (`n = 5`) and for
   `cold_start` (`n = 3`). The artifact records `iterations` so this is
   disclosed rather than hidden.
4. **Environment fields are narrow by design.** `cpu` is machine architecture
   only, not a CPU model or speed; `datasets` lists shipped calendar ids
   carrying their `vN` revisions; `library_version` is the core library
   identity version. None of these is a portable performance fingerprint.
5. **No freshness gate.** There is no machine-independent `--check` mode: the
   rule is regenerate with `composer bench:report` and commit the artifact; the
   test checks shape only, and a stale but well-shaped artifact would not fail
   CI.
6. **Package boundaries.** The three existing first-party repos
   (`al-falaq/laravel`, `al-falaq/locale`, `al-falaq/hijri-data-saudi`) are
   benchmarked in their own repos, not here.

`composer validate:references` is a golden-source digest check, not a docs or
benchmark link check; it is not the gate for this page.
