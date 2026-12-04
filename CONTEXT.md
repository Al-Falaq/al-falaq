# CONTEXT.md

## What this is

`al-falaq/al-falaq` — a port of Python `nexusnv/al-falak` (Islamic-astronomy
library: prayer times, Qibla, Sunnah night markers, crescent visibility,
Hijri conversion) to idiomatic PHP 8.2+, rebuilt architecturally (bounded
contexts + strategy polymorphism) instead of transliterated. Offline,
zero-runtime-dependency, stateless, framework-agnostic; targets plain PHP,
WordPress, and shared hosting as first-class consumers.

## Why it exists

One offline library any PHP app can drop in — no extensions beyond `date`,
no network, no framework — with behavioral parity to the pinned Python
implementation, proven by golden vectors.

## Current status (M5 landed; provenance A1 + A2 + A3; applicability B1 + B2 + B3)

Landed: composer scaffold, `SharedKernel` value objects (`Coordinates`,
`CivilDate`, `Angle`, `Minutes`, `JulianDay`), exception hierarchy, prayer pipeline
(`PrayerTimesCalculator`, `TimetableService`, `NextPrayerResolver`), method-default
freeze + milestone amendments, Qibla (spherical + WGS84/Karney), Sunnah markers
(incl. `nightFraction`), crescent visibility evaluators, Hijri calendars
(tabular, Umm al-Qura, per-country MABIMS + Gregorian bridge), parity goldens
(`tests/Goldens/`, 25 CSVs), arch groups (shape/docs/layering rules), coverage-ratchet gate
(floor 85 → 95 at M5), CI matrix. No throwing stubs remain in `src/`. Outcome:
M5 hardening complete (95% coverage, MSI≥85% scoped gate, examples refreshed); the release-ready PR from that milestone is now tagged as `v0.4.0`. Post-M5 architecture rounds deepened the seams (day-engine port, rule validation, single-owners) — see CHANGELOG Unreleased.

Provenance A1, A2, and A3 (P0.1 slices) landed: the shared `SharedKernel`
metadata vocabulary (`CalculationMetadata`, `CalculationSource`,
`CalculationWarning`, `IdentifiesCalculationSource`,
status/warning/source enums, `LibraryVersion`) plus the opt-in prayer/timetable
path (`calculateWithMetadata()`, `monthlyWithMetadata()`, schema `1.0`), Qibla
metadata (`QiblaCalculator::calculateWithMetadata()`), and Moon metadata
(`atSunsetWithMetadata()`, `evaluateWithMetadata()`,
`evaluateGeometryWithMetadata()`), and Hijri metadata
(`GregorianToHijriConverter::convertWithMetadata()`, `CalendarProvenance`,
`DescribesCalendar`, and the Hijri metadata value objects). Compact methods
and numeric outputs are unchanged.

Applicability B1, B2 and B3 landed at a higher level: the seventh envelope key
(`applicability`, schema `1.1`) with its shared vocabulary, per-context
validity facts built at orchestration boundaries from those same private
traces, and the contributor matrix plus published guide. Status stays
warning-derived; no new warning code, status meaning, clock read, I/O or
runtime dependency. `v0.4.0` is tagged and completes the applicability half of
Release A. P0.3 (independent reference validation) landed via C1–C3: the
checked-in ledger, one independent Qibla family and ADR-backed no-source
findings for Prayer, Moon and Hijri, plus the published validation guide; the
Release A validation gap is closed. The JAKIM correction and the validation
closure ship in patch release `v0.4.1`. P0.4 (executable architecture gap
audit) landed. Still deferred: P2.6 (compatibility/deprecation policy and
generated API inventory),
P1.1 locale, P1.2 civil-time/DST, P1.3 official datasets, P1.6 JSON Schema, and
P2.x configurable models, observation reports, magnetic model and caches.
See `docs/applicability.md` (canonical facts), `docs/validation.md`
(contributor validation contract) and `docs/plans/` for detail.

## Stack & tooling

- Runtime: PHP >=8.2, no dependencies. Dev: PHPUnit 11, PHPStan max +
  strict-rules (over `src`/`tests`), php-cs-fixer (`@PER`), Infection
  (gated in CI from M5; MSI≥85 scoped gate). Coverage via pcov.
- Commands: `composer ci` (lint+cs+stan+test), `test-unit`, `arch`
  (`phpunit --group arch`), `bench --budget`.

## Repo map

- `src/{SharedKernel,Prayer,Qibla,Moon,Hijri}/` — public surface
  (`Contracts/` driving+driven ports, `Enums/`, `ValueObjects/`,
  `Services/`, `Strategies/`, `Traits/`, `Exceptions/`); `src/Astro/`
  `@internal` engine.
- `tests/` — `SharedKernel/`, `Sweep/`, `Wiring/`, `Goldens/`,
  arch groups (`Arch{Shape,Docs,Layering,ApiReference}Test.php` + `ArchSupport.php`),
  `bootstrap.php`. `examples/` — runnable snippets +
  `bench.php`. `tools/` — full inventory in `ARCHITECTURE.md`
  (`composer goldens` lists the generator contracts).
- Docs: `ARCHITECTURE.md` (layering), `docs/README.md` (contributor/user
  scope map), `docs/provenance.md` (metadata vocabulary and source registry),
  `docs/` contributor guides + `integrations.md` (plain-`new`
  wiring), `docs/user/` published user guide, `AGENTS.md`,
  `UQ_PROVENANCE.md` (M4).

## Conventions that must not regress

- `*Interface` suffix on service contracts (PHP import-collision rule —
  see `AGENTS.md` gotchas); short names elsewhere.
- `Traits/`, never `Concerns/`; no `Util/`; no `*Error` names.
- `DateTimeImmutable` only; UTC math, `forZone()` at display edge; clock
  passed explicitly, never read in domain.
- Constructor injection with `default()` factories; no containers,
  providers, or framework types in `src/`.
- Coverage floor only moves up; lock stays PHP-8.2-installable via
  `config.platform`.
- Docblocks on all public API (class + method + `@param`/`@return`) —
  ArchDocsTest fails without them; engine enum methods exempt.
