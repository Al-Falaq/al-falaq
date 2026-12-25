---
title: Benchmarks
description: A reproducible performance report for al-falaq — what is measured,
  how to read the numbers, and which budgets are actually enforced.
slug: v0.8.1/benchmarks
---

# Benchmarks

`al-falaq` ships a reproducible benchmark report: a checked-in JSON artifact
covering eleven scenarios across prayer times, timetables, Qibla, crescent
visibility and Hijri conversion. It is a snapshot from one machine, meant to
show roughly where time is spent and to catch gross regressions — not a
cross-machine speed ranking or a promise of absolute latency.

## What the report covers

The report records, for each scenario, a median and a 95th-percentile (`p95`)
time in milliseconds, peak memory in bytes, and the number of iterations. The
scenarios include:

* **Prayer times** — one warm single-day calculation, a second location
  (London), and a cold start that launches a fresh PHP process to autoload,
  wire up the calculator and compute one day.
* **Timetables** — one month, a full year of twelve monthly timetables, and the
  same year through the batch service.
* **Qibla** — the fast spherical bearing and the precise WGS84/Karney bearing.
* **Moon** — one crescent visibility evaluation.
* **Hijri** — one conversion with the Umm al-Qura table and one with the tabular
  calendar.

A shared environment block records the UTC generation instant, PHP version, OS
family, machine architecture, timezone leg, library version and shipped calendar
datasets used to produce the artifact. The report is generated with
`composer bench:report` and committed; numbers regenerated on your own machine
will differ.

## Reading the numbers

`median` is the middle elapsed time after sorting the samples; `p95` is the
95th-percentile (nearest-rank) time, which is useful for spotting slow outliers.
`peak_memory_bytes` is the high-water mark observed during the scenario,
and `iterations` is the sample count.

A few honest qualifications matter:

* Scenarios are not perfectly comparable. Some reuse a prebuilt calculator,
  while others construct services inside the measured call.
* With few iterations (three for a cold start, five for the year scenarios),
  `p95` is simply the slowest sample.
* Peak memory is measured relative to what is already allocated, so comparing
  peaks across scenarios in one run is order-dependent.

## Budgets: enforced versus aspirational

Two distinct budget classes are reported, and the difference is deliberate:

* **Enforced tripwires.** `composer bench` fails only if a single-day median
  exceeds 50 ms or a full year exceeds 30,000 ms. These loose limits catch a
  gross regression under widely varying machine load.
* **Aspirational references.** The familiar PRD figures — a single-day median
  under 2 ms, a year under 1,000 ms and peak memory under 16 MB — are printed as
  un-gated references. They depend heavily on hardware and load and are not
  CI gates.

The artifact marks this explicitly with `tripwire_enforced: true` and
`aspirational_enforced: false`.

## Scope

These numbers measure the core `al-falaq/al-falaq` library only. The optional
first-party packages — `al-falaq/laravel`, `al-falaq/locale` and
`al-falaq/hijri-data-saudi` — are benchmarked in their own repositories, not as
part of this report.

## Read more

* [Validation](../validation/) — how correctness is checked against independent evidence
* [Integration](../integration/) — using al-falaq from an application or framework
* [Changelog](../changelog/)
