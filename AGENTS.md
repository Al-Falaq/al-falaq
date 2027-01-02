# AGENTS.md

## Project Overview

`al-falaq/al-falaq` — offline, zero-dependency (`require: php >=8.2` only),
stateless, framework-agnostic PHP 8.2+ library for Islamic astronomy: prayer
times, Qibla, Sunnah markers, crescent visibility, Hijri conversion.
The shipped code, its golden tests, and the open issues are the contract of record. Status: **M5 landed** — `SharedKernel` value
objects, exception hierarchy, prayer pipeline (`PrayerTimesCalculator`),
monthly timetable (`TimetableService`), next-prayer resolver
(`NextPrayerResolver`), Qibla (spherical + WGS84/Karney), Sunnah markers
(incl. `nightFraction`), crescent visibility evaluators, and Hijri calendars
(tabular, Umm al-Qura, per-country MABIMS + Gregorian bridge) shipped
(calculation-method defaults frozen + milestone amendments; no deferred-context
`LogicException` markers remain in `src/` — the final no-throw sweep was an
M5 gate). **Provenance A1, A2, and A3 landed** — shared calculation-metadata
vocabulary plus opt-in provenance for prayer/timetable
(`calculateWithMetadata()` / `monthlyWithMetadata()`), Qibla
(`calculateWithMetadata()`), Moon (`atSunsetWithMetadata()`,
`evaluateWithMetadata()`, `evaluateGeometryWithMetadata()`), and Hijri
(`convertWithMetadata()`). **Applicability B1, B2, and B3 landed** — the shared
`applicability` envelope key and vocabulary, per-context validity facts built
from the same private traces, and the contributor matrix plus published user
guide; `v0.4.0` is tagged. Patch release `v0.4.1` ships the JAKIM 18°
correction and the C1–C3 validation closure. Frozen constraints for this work:
schema `1.1`
(additive — consumers must ignore unknown keys), no new warning codes or status
meanings, no clock read or I/O inside the domain, and a `php`-only runtime
`require`. P0.3 landed via C1–C3 (validation ledger, one independent Qibla
family, three ADR-backed gaps and the published guide), closing the Release A
validation gap. P0.4 landed via executable strategy/placement/`Astro`-signature
gates with exact documented exceptions. P2.6 landed: a generated public API
inventory with kind-aware reserved-id architecture checks and a published
compatibility/deprecation policy; `composer api-inventory:check` is part of the
canonical gate. With P0.1–P0.4 and P2.6 delivered, **Release A is formally
complete and versioned as `0.5.0`**. Release B is complete and versioned as
`0.6.0`: P1.2 civil-time types, P1.3 calendar manifest/registry, P1.1 core
formatter contract and optional locale package, P1.4 profile registry, and
P1.6 canonical schemas and serializers; the optional official Saudi Hijri
dataset package is integrated by identity only. **Release C is complete and
versioned as `0.7.0`**: the P1.5 root facade, P2.5 batch timetable and
caller-owned cache, P1.7 export/CLI packages and framework adapters, and the
P3 benchmark dashboard, dated comparison, governance records and release-attestation schema and verifier, with package-owned manifests
and signed releases pending their tags. **Release D is complete and versioned
as `0.8.0` (current patch `0.8.2`)**: P2.1 configurable observation/refraction and ΔT models, P2.2 rich
Moon/observation outputs, P2.3 Qibla diagnostics and magnetic heading with the
optional external `al-falaq/magnetic-declination` adapter, and P2.4 ADR-backed
jurisprudence profile revisions all landed; no further P2 work is deferred.
**Magnetism is versioned as `1.0.0` (intentional breaking core release;
PRs 2–5 landed)**: the public `Geomagnetism` context (`GeomagneticModel` port,
request/evaluation value objects, optional typed assessments),
`QiblaResult::magneticHeadingFrom()`, `alfalaq.geomagnetic_evaluation` 1.0 and
`alfalaq.magnetic_heading` 2.0 shipped in PR 2; the shared kernel and
`magnetic-wmm2025` reference provider shipped in PRs 3–4, and PR 5 published
the compatibility matrix and retired the preview. The v1
`ProvidesMagneticDeclination` / `MagneticDeclination` preview and flat heading
1.0 payload are removed, and `AlFalaq\Magnetic\*` stays `reserved`/`external`
forever. Canonical facts:
`docs/applicability.md`; validation contract: `docs/validation.md`;
normative magnetism API copy:
`docs/artifacts/2026-12-28-geomagnetism-api-design-review.md`.
Public surface is `src/{SharedKernel,Prayer,Qibla,Geomagnetism,Moon,Hijri}/`; `src/Astro/`
is `@internal`.

## Setup Commands

- `composer install` (platform pinned to PHP 8.2.0 via `config.platform` so
  the lock stays installable on 8.2/8.3/8.4 — never resolve the lock on a
  newer PHP without the pin)
- `composer validate --strict` must pass before commit (lock hash included)

## Development Workflow

- Canonical gate: `composer ci` = `lint + cs + stan + changelog:check + test`
- `composer bench` — performance tripwire harness (`--budget` enforces the loose
  50ms/30000ms tripwires; the printed 2ms/1000ms/16MB PRD budgets are headroom
  references, gated later — see `examples/bench.php`)
- Single-command equivalents: `composer lint`, `composer cs` (`cs-fix` to
  write), `composer stan`, `composer test-unit` (fast, no coverage),
  `composer test` (coverage ratchet gate), `composer arch`
- CI (`.github/workflows/test.yml`, ubuntu-only): lint/cs/stan once on PHP 8.4,
  then test + bench on PHP 8.2/8.3/8.4 × UTC plus one America/New_York leg on
  8.4. `.github/workflows/pre-release.yml` holds the Windows gate (manual
  dispatch + `v*` tags) and, on a tag, creates the GitHub Release after that
  gate passes (CHANGELOG header + docs snapshot validated first) —
  `release.yml` is gone; do not reintroduce a second tag-triggered workflow.
- Actions are pinned to full commit SHAs with a `# vX.Y.Z` comment; Dependabot
  (`.github/dependabot.yml`, github-actions, weekly) refreshes them. Keep the
  comment when bumping by hand — it is what Dependabot tracks.
- Docs-site dependencies are audit-gated in `docs.yml`
  (`npm audit --omit=dev --audit-level=moderate`); Dependabot tracks both
  `github-actions` and the `npm` package in `docs_site/`.
- `composer mutation` — Infection gate (MSI ≥ 85; ~20 min locally). `composer.json`
  sets `config.process-timeout: 0` so the script survives Composer's default
  300 s process timeout. **CI runs mutation only in
  `.github/workflows/mutation.yml`, only on PRs labelled `release-readiness`,
  and only when the PR touches a signal path** (`src/`, `tests/`, `tools/`,
  `infection.json.dist`, `phpunit.xml`, `composer.json`, `composer.lock`).
  Ordinary PRs get a *skipped* mutation check, which satisfies required status
  checks. Do **not** force-run mutation on normal PRs, re-add it to `test.yml`,
  or add a `push` trigger: same-repo branches then ran it twice per push, and
  a single unsharded job was SIGTERM'd (~10 min) on CI runners. To run the gate
  on a PR, add the `release-readiness` label; adding/removing the label triggers
  the workflow (`labeled` / `unlabeled` event types). The workflow shards
  Infection per `src/` context (`Astro`, `Geomagnetism`, `Hijri`, `Moon`,
  `Prayer`, `Qibla`, `SharedKernel`) so each job stays under the runner limit, and a stable
  aggregate `mutation` job fails when change detection or a shard fails.
  Runs are grouped by PR head commit, not by ref, so a later push cannot cancel
  an in-flight shard; only repeated runs of the same commit supersede each
  other. Removing an unrelated label does not clear the gate; only removing
  `release-readiness` does. `pull_request_target`
  is deliberately not used — it would run untrusted PR code with elevated
  permissions. Direct pushes to `main` bypass the gate by design; if that
  becomes routine, add a scheduled `main` run instead.
- `composer changelog` regenerates `docs/user/changelog.md` from `CHANGELOG.md`;
  `composer changelog:check` fails when the published page is stale (also in the
  release gate). Never hand-edit the generated page.
- Release procedure: `RELEASING.md` — version bump, release-note preparation,
  docs freeze, tag and publication. Update it whenever the release gate changes.

## Testing Instructions

- Plain PHPUnit 11, no ecosystem runner. Bootstrap `tests/bootstrap.php`
  fixes UTC; `Sweep/` seeds `mt_srand(1234)` inline per test.
- Layout mirrors `src/` as contexts land (M1: `SharedKernel`, `Sweep`,
  `Wiring`, `Prayer`, `Astro`, `Goldens`); `tests/Goldens/` holds pinned-Python parity vectors +
  `GoldenLoader.php` (load), `GoldenAsserts.php` (assert), `Comparator.php`
  (minute equality); arch groups (`tests/Arch{Shape,Docs,Layering,ApiReference}Test.php`,
  shared `tests/ArchSupport.php`) enforce layering, shape and
  public-API-reference rules (`#[Group('arch')]`).
- Coverage floor is a ratchet (`tools/coverage_gate.php --min=N`): M0
  baseline 20, raised per milestone, 95 at M5. Never lower the floor; raise
  it when a context lands. Without pcov/xdebug the gate passes on green
  tests with a notice (CI always provides pcov).
- Every numeric golden vector must cite Meeus page+ed. or Takwim URL+date +
  `PYTHON_PIN` (see `CONTRIBUTING.md`).

## Code Style

- `declare(strict_types=1)` everywhere; PER style via php-cs-fixer
  (`.php-cs-fixer.php`, `@PER` — a strict superset of PSR-12); PHPStan max +
  strict-rules clean.
- Inline docs are a hard gate (`tests/ArchDocsTest.php`, `#[Group('arch')]`):
  every class-like and public/protected method in `src/` needs a docblock
  summary; every parameter needs `@param $name`; every declared non-void
  return needs `@return`. Engine-provided enum methods (`cases/from/tryFrom`)
  and `tests/` are exempt. Docblock types must resolve (PHPStan validates
  them) — use FQCN where the file has no import.
- `src/{Context}/{Role}/`, one class per file, PSR-4 `AlFalaq\AlFalaq\`.
- `Contracts/`: interfaces only — driving ports (service API,
  `*Interface` suffix) and driven ports (strategy SPIs, short names).
  Never add an `Interface` suffix outside service contracts; never strip one.
- `Services/`: `final`, explicit ctor injection, `default()` factory, single
  command method. Factory exceptions: `NightResolver` is an internal step
  wired by `PrayerTimesCalculator::default()` (no standalone factory), and
  `SunnahCalculator` needs the day's schedules, so it is built through
  `fromCalculator()`. Single-command exceptions: `Hijri\Services\CalendarRegistry`
  and `Prayer\Services\ProfileRegistry` are immutable keyed registries whose
  `with()`/`get()`/`keys()` are queries over an injected map rather than a
  single command; both do have `default()` factories. `Astro/Services/` is
  internal engine wiring and is exempt from the factory convention (the stable
  `MeanSolarCalculator` adapter is constructed with `new`). `Strategies/`:
  `final`, one `Contracts/` interface each. `ValueObjects/`: `final readonly`,
  validated
  ctor, UTC math only (the stateless static holders `Kaaba` and `Minutes`
  stay plain `final`; documented exception: the civil-time edge types
  `LocalDateContext` and `LocalWallTime` carry a caller zone to interpret
  caller-local wall clocks and never feed astronomy). `Traits/` (named
  `Traits/`, not `Concerns/`):
  stateless, `private` helpers (the two Hijri calendar traits contribute
  public `HijriCalendar` methods by design).
  `Exceptions/`: `*Exception` suffix, extend `AlFalaqException`; `*Error`
  names forbidden.
- Pure domain: SPL + `\DateTimeImmutable` only (mutable `DateTime` and
  `DateTimeInterface` unions banned by ArchShapeTest); no I/O, no network
  (`curl_`, `exec`, `shell_exec`, http URLs banned); no `Util/` namespace;
  userland must not import `Astro/` (stable exception: the `SolarDayEngine`
  port + `MeanSolarCalculator` adapter for explicit Prayer wiring — see
  `docs/integrations.md`). Clock never read inside domain —
  pass `$nowUtc` explicitly.
- No framework types in `src/` (`Illuminate/*`, framework adapters live
  outside this repo; wiring recipes go in `docs/integrations.md` as
  plain-`new` snippets, smoke-tested by `tests/Wiring/`).

## Build and Deployment

- No build step; `type: library`, MIT. `composer.json` runtime must stay
  `php`-only (CI asserts zero locked runtime packages).
- `autoload.exclude-from-classmap: tests/, examples/`.

## Pull Request Guidelines

- `composer ci` green on all matrix legs before merge; include test evidence.
- Update `docs/prayer.md` + goldens when behavior intentionally
  diverges (code wins, doc follows). Keep `ARCHITECTURE.md`,
  `docs/integrations.md`, `AGENTS.md`, `CONTEXT.md` in sync with structure.

## Additional Notes

- Golden generators: full inventory + contracts in `ARCHITECTURE.md`
  (`composer goldens` lists them); `tools/golden_cities.py` shares the
  Qibla/Moon city grids.
- Gotcha: same short names in `Contracts/` + `Services/` namespaces cannot
  share one file's imports (PHP fatal) — that is why service contracts keep
  the `Interface` suffix. Do not "simplify" it away.
- Provenance rule: `SOURCE_ID` constants are the built-in registry; a wired
  component without `IdentifiesCalculationSource` is reported as
  `custom.<component>` plus an `unidentified_calculation_source` warning —
  never guess an id from a class name. Metadata is built at orchestration
  boundaries, never inside `Astro/`; `calculate()` and
  `calculateWithMetadata()` must keep sharing one `run()` (Qibla: `solve()`;
  Moon: `sunset()`).
- Gotcha: `Moon\ValueObjects` and `Moon\Contracts` must not import `Astro`.
  The ΔT provider's identity and calibrated range cross the boundary through
  `CalculationSource` (`moon.delta-t.espenak-2005-2050`, range `2005..2050`);
  `MoonCalculationMetadata` parses that range instead of importing the
  provider.
- Gotcha: `convert()` must stay provenance-free; only `convertWithMetadata()`
  reads `DescribesCalendar`. Both share one private `trace()`, and a calendar
  whose `calendarProvenance()` throws must still convert through the compact
  path.
- Gotcha: a custom Hijri calendar is reported in the `calendar` block, not in
  `sources`; the `unidentified_calculation_source` warning carries
  `custom.calendar`. Coverage warnings are driven by `CalendarProvenance`'s
  `coverage`, not class names. `Hijri\ValueObjects` may import
  `Prayer\ValueObjects` but must not import `Astro` or `Moon`.
- Applicability rule: the `applicability` block is built at orchestration
  boundaries from the same private `run()` / `solve()` / `sunset()` / `trace()`
  as the result — never inside `Astro/`, never by recomputing astronomy or
  reading the clock. `status` stays warning-derived and no new warning code is
  added; `unavailable` is a rejected-input documentation state, never a
  successful outcome. Facts: `docs/applicability.md`.
- Magnetism rule: `GeomagneticEvaluation`'s constructor — not the shared
  `CalculationSource` factories — enforces the nested-source JSON-safety guard
  (blank or malformed UTF-8 `version`/`range`) and requires a non-null
  `coefficientSource` `digest` and `range`; the same UTF-8 guard applies to
  `DeclinationAccuracy` and `CompassZoneAssessment` sources. Derived NED
  quantities come from one private `hypot()`/`atan2()` method, with degenerate
  `H = 0` or non-finite derived values raising `ValidationException`. The
  preserved scalar `QiblaResult::magneticHeading(mixed $declinationEast): float`
  and `magneticHeadingFrom()` stay on one arithmetic path. Normative rules:
  `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` §3.4.
- Gotcha: `composer update` without `config.platform.php=8.2.0` resolves
  8.4-only deps and breaks the 8.2/8.3 CI legs.
- `docs/` is contributor-facing (algorithm appendices, internals,
  error-message targets); `docs/user/` is the published user guide. Keep
  `docs/README.md` current; new top-level `docs/*.md` pages must be added to
  its map.

<!-- entire-agent:begin -->
Read .entire/agent-guide.md for this repository's workflow, source inspection, and verification guidance.
@.entire/agent-guide.md
<!-- entire-agent:end -->
<!-- entire-brain-remember:begin -->
When you verify a new decision, failure cause, or constraint, check the earlier Brain results.
Save each new lesson and its reason after the final commit and before you push.
If you do not commit, save new lessons before your final answer.
Skip known facts, routine checks, temporary failures, and inconclusive measurements.
Use entire brain remember "<lesson and reason>" --path project.development.lesson --json
Choose a specific three-part path when possible, for example constraints.testing.fixtures.
<!-- entire-brain-remember:end -->
