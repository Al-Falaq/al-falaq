# P3 — Ecosystem Delivery and Adoption — Design Spec

- **Status:** Design complete and ready to freeze. No implementation is authorized
  by this document.
- **Date:** 2026-12-14.
- **Source:** `docs/artifacts/2026-11-11-project-improvement-report.md`, P3
  workstreams 21–24, the Release C roadmap, and decisions 2/3/4/5/6; the
  Release B delivery evidence in
  `docs/artifacts/2026-12-05-release-b-pr-plan.md` and
  `docs/artifacts/2026-12-05-release-b-design-gate-adr.md`.
- **Companions:** [P1 — Global Support and User-Facing Completeness](2026-12-04-p1-global-support-and-interoperability.md)
  and [P2 — Astronomical Capability, Performance and Compatibility](2026-12-04-p2-astronomical-capability-and-compatibility.md).
  This is the third spec in the same series: it **consumes** their frozen
  vocabulary and identifier registers and adds no competing identity.
- **Release target:** Release C (`0.7.0` on the core line). P1.5, P1.7 and P2.5
  are the code units; report items 21–24 are the non-code units that ship inside
  the same release. P2.1–P2.4 remain deferred to Release D.
- **First executable unit:** none. The delivery/commit order is defined by
  `docs/artifacts/2026-12-14-release-c-pr-plan.md` and its per-PR plans in
  `docs/plans/`.

## 1. Purpose

P0 made the kernel auditable, P1 made it globally configurable, and P2 closed
compatibility while designing the remaining capability. P3 is the *adoption*
layer: it turns the shipped kernel into an end-to-end workflow and makes the
surrounding ecosystem trustworthy.

Two different kinds of work meet here:

1. **Delivery units already frozen elsewhere** — the convenience facade
   (P1 §8), exports/CLI/adapters (P1 §10), and batch/caches (P2 §8). Their
   public vocabulary is fixed; this spec restates only the parts that govern
   Release C sequencing and verification, and it does not reopen their
   identities.
2. **New non-code units** — a dated comparison page (item 21), a reproducible
   benchmark dashboard and methodology (item 22), a religious/regional
   governance process (item 23), and supply-chain hardening for data and adapter
   packages (item 24). These have no prior frozen design, so this spec freezes
   their deliverables, formats, owners and evidence rules.

The most important property of this spec is the same as P1 §11: every *new
identifier* is fixed here before code or artifacts exist, so the generated
inventory can classify P3 additions before they exist and no implementer can
silently rename an identity that the compatibility policy has already
classified.

**Existing first-party ecosystem (acknowledged).** Three external
first-party repositories already depend on this core and are in active use:

| Repository | Namespace | Role | Release C relevance |
|---|---|---|---|
| `al-falaq/laravel` | `AlFalaq\Laravel\*` | Configuration/clock/container bridge; v0.1.0 on the `^0.5.0 \|\| ^0.6.0` core range, widened to include `^0.7.0` by PR 6 | Must opt into the P1.5 facade and P2.5 cache port in an additive minor; owns its own DESIGN.md and CI matrix |
| `al-falaq/locale` | `AlFalaq\Locale\*` | Optional formatter + MIT seed labels (`en`/`ar`/`fa`); 0.1.0 | Supplies localized labels to export/CLI output; its community packs are the first governance and supply-chain subjects |
| `al-falaq/hijri-data-saudi` | `AlFalaq\Data\Hijri\Saudi\*` | Official KACST dataset `hijri.dataset.umm_al_qura.saudi.v1`, key `uqu_saudi`; 0.1.0, CC BY 4.0 | The first signed/hashed release manifest and rollback identity under item 24 |

None of these repositories is a core package. Their namespaces stay
`reserved` / `external` in the core inventory by design (P2 §9.3); Release C
plans that touch them name the repository explicitly.

## 2. Frozen constraints

All P1 §2 and P2 §2 constraints carry forward unchanged. In particular:

1. Zero-dependency, offline, stateless core: `require: php` only; no I/O,
   network, file reads, or clock read inside `src/`. Instants and zones are
   caller-supplied.
2. UTC-first astronomy; `CivilDate` stays 1900–2100; `forZone()` is
   representation-only; no zone is inferred from coordinates.
3. No change to any existing signature, return type, exception, golden row,
   warning code, status meaning, `toArray()` key order, `LibraryVersion`,
   metadata schema `1.1`, validation ledger `1.0`, or method-enum case. All
   additions are opt-in siblings or additive keys behind a new serialization
   path.
4. No new warning codes or status meanings; `unavailable` remains a rejected-
   input documentation state, never a successful outcome. A P3 condition is
   surfaced with an existing code, an applicability fact, a typed exception, or
   an additive schema key.
5. Three version namespaces stay separate: wrapper `envelope_version = 1.0`,
   per-payload `schema_version` (start `1.0`; additive key = minor bump,
   removal/rename/unit/meaning = major with ADR), and shipped common provenance
   `1.1`. Compatibility identities (package, schema, profile, dataset, model)
   version independently of Composer.
6. Package boundary (report decision 2): CLI, ICS/CSV export, framework
   adapters, ICU/CLDR data, downloaded authority tables and magnetic providers
   live in separately versioned packages. Core keeps contracts and plain-`new`
   recipes; it never requires an adapter.
7. Policy legitimacy (report decision 4): a new authority, calendar or regional
   profile needs primary evidence, a dated interpretation, independent domain
   review and a maintainer ADR. Without that it stays an extension recipe or
   research note.
8. Identifier immutability (report decision 5): ids are namespaced, versioned
   and immutable; a changed rule/source/range gets a new revision, with SHA-256
   digests and source manifests for generated data.
9. `Astro/` remains `@internal`, with the unchanged `SolarDayEngine` /
   `MeanSolarCalculator` wiring exception. Userland never imports `Astro/`.
10. Governance of tests: no coverage floor lowered, no baseline added; new
    rules need non-vacuous probes; numeric changes need before/after evidence,
    a golden explanation and a changelog entry.
11. **Adapters stay adapters.** `al-falaq/laravel` (and any future bridge)
    supplies configuration, clock and container wiring only. No astronomy, no
    wrapper DTOs, no re-derivation of policy, no framework types in core `src/`.
12. **Data packages stay inert.** Validated, immutable arrays only; no
    executable code from the data author, no autoload side effects, no I/O in
    core adapters. A digest is an integrity check, not authenticity.

## 3. Package boundary and namespace reservations

P1 §3 remains authoritative. This table adds the concrete P3 owners and the
three existing repositories.

| Unit | Package / namespace | Contains | Must not contain |
|---|---|---|---|
| Core kernel | `al-falaq/al-falaq`, `AlFalaq\AlFalaq\*` | Contracts, value objects, facade, schema serializer, batch service, cache port, orchestration | intl/CLDR data, tzdb, authority downloads, framework types, I/O |
| Locale adapter (exists) | `al-falaq/locale`, `AlFalaq\Locale\*` | `FormatsLabels` implementations, MIT seed labels, community label packs | Calculation logic, changes to `HijriMonth::label()` |
| Saudi dataset (exists) | `al-falaq/hijri-data-saudi`, `AlFalaq\Data\Hijri\Saudi\*` | Inert month-start table, manifest, digest, generator, NOTICE | Executable data-author code, network, autoload side effects |
| Laravel bridge (exists) | `al-falaq/laravel`, `AlFalaq\Laravel\*` | Config reader, clock seam, container bindings, facades, opt-in version-keyed cache | Astronomy, policy, framework types in core, a second calculation layer |
| ICS export (new) | `al-falaq/ics-export`, `AlFalaq\Export\Ics\*` | Writer over `alfalaq.prayer.timetable` + `alfalaq.formatted_labels` | New astronomy, invented prayer rows, schema drift |
| Tabular export (new) | `al-falaq/timetable-export`, `AlFalaq\Export\Tabular\*` | CSV/JSON writers over P1.6 schemas | Locale-mangled dates or enum keys, new status values |
| CLI (new) | `al-falaq/cli`, `AlFalaq\Cli\*` | Input bundle parsing, reproducible diagnostics, machine-readable errors | Domain clock reads, hidden profile/zone defaults |
| Other bridges (recipes) | `al-falaq/symfony`, `al-falaq/wordpress`, `al-falaq/psr15`; `AlFalaq\Symfony\*`, `AlFalaq\WordPress\*`, `AlFalaq\Psr15\*` | Config/clock wiring, smoke test, named owner | Framework types in core, a framework as a core dependency |

Every optional package declares the core version range it supports, its own
SemVer, its data/source owner, its maintenance owner and its audit cadence. An
abandoned adapter is worse than a documented recipe. `al-falaq/laravel` has an
explicit owner (al-falaq core team) recorded in its own DESIGN.md; the same
standard applies to every P3 package.

## 4. Identities consumed from P1 and P2

P3 does not renegotiate these. They are listed so every plan can point at the
frozen source rather than inventing a parallel name.

| Consumed identity | Frozen in | Used by |
|---|---|---|
| Facade `AlFalaq\AlFalaq\AlFalaq` and its seven operations plus six opt-in metadata siblings | P1 §8, §11 | PR 1; adopted by `al-falaq/laravel` |
| `LocalDateContext`, `DayRollover`, `LocalWallTime`, `LocalTimeDisambiguation` | P1 §5 | Facade `display` input, export/CLI zone rendering |
| `alfalaq.prayer.schedule`, `alfalaq.prayer.timetable`, `alfalaq.formatted_labels`, `alfalaq.prayer.outcome`, `alfalaq.hijri.outcome` | P1 §9 | Export/CLI/bridge wire contracts |
| Schema wrapper `alfalaq.schema-envelope` (`1.0`) and `display` block | P1 §9 | CLI/export reproducibility bundle |
| ICS UID rule: coordinates + local date + `Prayer` value + profile/dataset id; **never** a schema id or schema version; a changed profile/dataset revision legitimately gets a new UID | P1 §10 | ICS export |
| `CacheKey`, `CalculationCache`, `BatchTimetableService`, `BatchRow`, `alfalaq.batch.row` | P2 §8, §10 | Batch/cache PR; adopted as a port by `al-falaq/laravel` |
| Full cache-key record: coordinates, elevation, date, model/engine id, ΔT inputs, calendar/profile/dataset ids, canonical snapshot of **every** result-affecting `CalculationParameters` field, display policy that affects a result, schema ids; plus the full UTC sampling instant and interval for instant-dependent Moon results | P2 §8 | Cache implementation and bridge caching |
| `prayer.profile.<namespace>.<name>.v<int>`, `hijri.dataset.<family>.<authority-or-none>.v<int>` | P1 §6–§7 | Named-profile exit-gate journey; supply-chain manifests |
| Warning codes (eight), `CalculationStatus` meanings (five) | Release A | All outputs; never redefined |

## 5. P1.5 convenience facade — delivery rules

The facade is already frozen; this section states only what Release C must
prove. `AlFalaq\AlFalaq\AlFalaq` is `final`, has `default()` and `with(...)`
factories, no global container, no clock read, and no inferred zone/profile/authority.
It delegates to existing services and returns the same value objects.

- Operations: `prayerTimes()`, `monthlyPrayerTimes()`, `nextPrayer()`,
  `qibla()`, `crescentVisibility()`, `hijriDate()`, `convertHijri()`, plus the
  six `WithMetadata` siblings named in P1 §8.
- `SUNSET` rollover requires explicit `?Coordinates` and
  `?CalculationParameters`; a missing pair throws `ValidationException`.
  `FAJR` is not a facade operation in Release C. P1 §5/§8 freeze
  `GregorianToHijriConverter::convertAtFajr()` as a future additive entry point,
  but that method is **not shipped in 0.7.0**; the facade rejects `FAJR` without
  naming a callable API that does not yet exist.
- The optional `?LocalDateContext` on `prayerTimes()` is a display input: it
  populates the wrapper-level `display` block (`zone`, `local_date`,
  `rollover`) and never the frozen `PrayerCalculationMetadata::toArray()`.
- String calendar keys resolve through `CalendarRegistry`; unknown keys throw.
- Advanced operations (custom strategies, model configuration, caches) stay on
  the underlying services; the facade is not a god class.
- Tests assert facade/service output equality for representative inputs,
  rejection of an ambiguous request without an explicit profile/parameters,
  and that no facade file imports `Astro/`.

**Bridges consume, never redefine.** `al-falaq/laravel` may opt into the root
facade in an *additive minor* of that package: its `AlFalaqService`,
`AlFalaqManager`, facades and parity suite delegate to the core facade where
that reduces glue, but all 16 already-frozen bridge signatures (DESIGN §11.1)
stay source-compatible, and the bridge's own clock/config seam remains the only
clock read. No bridge requirement may force a core facade signature change.

## 6. P1.7 exports, CLI and adapters — delivery rules

| Unit | Frozen decision and Release C proof |
|---|---|
| ICS export (`al-falaq/ics-export`) | Event names come from `alfalaq.formatted_labels` supplied by `al-falaq/locale` (or a caller formatter); UIDs derive from the P1 §10 stable event identity only; `VTIMEZONE` bodies supplied by the caller (never synthesized from one event's offset, which is wrong for DST zones); alarms optional; an undefined prayer is skipped with a per-row failure and never fabricated; updates preserve UIDs; a changed profile/dataset revision produces a genuinely new UID. |
| Tabular export (`al-falaq/timetable-export`) | CSV/JSON columns are the P1.6 schema fields with units, status, provenance and schema id; ISO dates, enum values and machine statuses stay locale-neutral; `null` facts serialize as `null`. |
| CLI (`al-falaq/cli`) | Documented exit codes (success, validation failure, calculation failure, reproducibility-bundle failure); deterministic output for a saved input bundle; machine-readable errors first; complete input/profile/dataset/library/schema bundle plus `result` and full `metadata` for reproduction; human output is secondary; no domain clock read and no hidden profile/zone default. |
| Bridges | Supported framework versions, clock/config wiring only, smoke test or executable snippet, named maintenance owner. `al-falaq/laravel` is the first bridge; Symfony/WordPress/PSR-15 start as documented recipes and become packages only with an owner. |

The reproducibility bundle is the same record a bug report must carry. No
package writes it into core `src/` or adds a core runtime dependency. The CLI
and exporters consume the P1.6 wrapper but never redefine a payload key.
`al-falaq/locale` is named as the label source for ICS event names and CLI
human output; a missing formatter falls back to the machine key unchanged, not
to an invented translation.

## 7. P2.5 caches and batch — delivery rules

Core provides no static or global cache. `CalculationCache::get(CacheKey): mixed`
/ `put(CacheKey, mixed): void` is caller-owned. The key record is the full P2 §8
snapshot — "all adjustments" alone is insufficient, and a profile id does not
replace the snapshot because caller layers still apply. An instant-dependent
result whose sampling instant is absent from the key must not be cached.

`BatchTimetableService` delegates **per day** to
`PrayerTimesCalculator::calculateWithMetadata()` — not to
`TimetableService::monthlyWithMetadata()` — so one failed day neither loses
earlier rows nor blocks later days. Global validation happens before the loop;
`monthlyWithMetadata()` behavior is unchanged. Per-day
`UndefinedScheduleException` and `AstronomicalException` are caught around each
day's call. A no-result `BatchRow` carries `date`, requested location,
`outcome: null` and a failure fact with the exception identity; coordinates,
date and active polar rule come from the batch's own inputs, not exception
members. A failure row carries no `CalculationStatus`, no applicability block
and no new status. Tests cover hit equivalence, collision resistance,
immutability, concurrent-read assumptions, ordering, bounded memory and
per-row partial failure.

**`al-falaq/laravel` adoption.** The bridge's existing opt-in, version-keyed
monthly cache (DESIGN §15) is validated against the core `CacheKey` record: it
must keep `LibraryVersion::CURRENT`, `CalculationMethod::SOURCE_VERSION`, the
package version, complete `CalculationParameters::toArray()`, coordinates,
year/month and the custom-calculator discriminator. The bridge may add an
optional adapter implementing the core `CalculationCache` port in a minor
release, but it must not weaken its key, cache provenance outcomes as raw core
artifacts, or change its documented "custom calculator without discriminator
bypasses cache" contract.

## 8. P3.21 — Discoverability and comparison

The published "why al-falaq" page compares **dimensions, not marketing claims**.
It is contributor-authored under `docs/` and published under `docs/user/`, with
a `docs/README.md` map row added in the **same commit** as the page (a dangling
map link fails `composer arch`). Frozen rules:

- Date the page and every competitor observation; pin a version, access date
  and source for each comparison row. Re-verify at least annually and on any
  core release that changes the compared dimension.
- Compare only reproducible dimensions: offline vs hosted, deterministic
  explicit instants vs clock-driven APIs, method/profile extensibility,
  provenance/auditability, calendar coverage and status, precision and known
  limitations, license and runtime dependencies.
- Include a feature matrix only when each cell has a reproducible test or a
  cited primary source. No superiority claim without a published test; no
  stale competitor numbers presented as current.
- State known limitations plainly (bounded Hijri table spans, ΔT calibrated
  2005–2050 with extrapolation beyond, `en`/`ar`/`fa` deterministic seed labels,
  no built-in magnetic model). A comparison that hides a limitation is rejected.
- Reuse canonical facts: `docs/applicability.md`, `docs/validation.md`,
  `docs/provenance.md`, `docs/user/compatibility.md`; do not duplicate them.

## 9. P3.22 — Reproducible benchmark dashboard

`examples/bench.php` and its tooling grow a published, reproducible report.
Frozen rules:

- Distinct measured paths: cold process startup; warm single-day calculation;
  month/year throughput (including `BatchTimetableService`); multi-location;
  Moon; Qibla spherical vs WGS84; Hijri table lookup vs tabular conversion.
- Report median **and** p95, peak memory, PHP version, CPU/OS summary, timezone
  leg and dataset/identity versions. The report is generated by a checked-in
  command and committed as an artifact; hand-edited numbers are forbidden.
- Keep the two budget classes separate: the loose CI tripwires (50 ms single
  day / 30,000 ms year) remain enforced by `composer bench` (the script already
  passes `--budget`); the
  aspirational product budgets (2 ms / 1,000 ms / 16 MB) stay headroom
  references and are never silently promoted to CI gates.
- Benchmarks must not change a numeric result, read a live clock inside the
  domain, add a runtime dependency, or call an external service. Optional
  packages are benchmarked in their own repos, not through core dev deps.
- A benchmark change that touches `src/`, `tests/` or `tools/` gets the mutation
  gate under the `release-readiness` label, per AGENTS.md.

## 10. P3.23 — Governance for religious and regional decisions

A lightweight, versioned decision-record template lives in `docs/` and is
published as a contributor process. It applies when a decision changes policy
meaning: a new profile, authority calendar, twilight rule, Ramadan rule, or
crescent policy. Routine implementation details stay ordinary code review.

Every record carries:

| Field | Requirement |
|---|---|
| Identifier | Immutable, namespaced id (`prayer.profile.<ns>.<name>.v<int>` or `hijri.dataset.<family>.<authority>.v<int>`); a changed rule/source/range gets a new revision |
| Source | Primary or authority-published evidence with access date, version and license |
| Interpretation | Dated written interpretation; translated when the source is not in the project's working languages |
| Scope | Geographic and effective-date scope; explicit non-scope |
| Alternatives / dissent | Named legitimate alternatives; a disagreement is a policy fact, never a tolerance failure |
| Vectors | Test vectors or fixture ids that pin the rule; before/after output comparison for any change |
| Reviewers | Independent domain reviewer plus maintainer; named, with roles |
| Migration | Compatibility classification, changelog entry and migration note under P2 §9.2 |

When no qualified reviewer or adequate source exists, the proposal is published
as an extension recipe or marked research — never as an official core profile.
Governance evidence travels with the code in the same commit; a governance ADR
alone never changes `src/`, a warning code or a status meaning.

## 11. P3.24 — Supply-chain hardening for data extensions

The core adapter's digest check (P1 §6) proves only that an array matches the
digest supplied by the same package. Authenticity, release verification and
rollback identity belong here, in the packages.

| Control | Frozen rule |
|---|---|
| Release manifest | Machine-readable, versioned, checked in beside the data. Fields: `dataset_id`, `revision`, `algorithm/source id`, source URL + access date + snapshot id, license, effective date, covered span, generator command + pin, SHA-256 digest of canonical values, previous revision (rollback identity), signed/attested release reference. |
| Verification | CI verifies manifest schema, digest, monotonic/contiguous month starts, 29/30-day lengths, no duplicate dates, declared span, and that no executable code or autoload side effect ships with the data. A failed check blocks the package release. |
| Trust boundary | Core `MonthStartTableCalendar` stays integrity-only; it never reads a signature, a network or a file. Authenticity is established in package tooling/CI, at install time by the package manager, or by the caller — never inside core `src/`. |
| Inert-data guarantee | Data packages ship `final readonly` arrays and descriptors only. No PHP from the data author executes; no I/O in core adapters. |
| Rollback identity | Every revision names its predecessor. Revocation/rollback is a new named revision, never a silent edit; the old revision stays resolvable for reproducible historical results. |
| SBOM and audits | Each optional package publishes an SBOM or equivalent dependency manifest with its release and runs a dependency audit in its own CI (`composer audit` / `npm audit` where applicable). Ownership: the package's named maintainer. |
| Named repositories | First subjects: `al-falaq/hijri-data-saudi` (signed manifest + rollback identity for `hijri.dataset.umm_al_qura.saudi.v1`), `al-falaq/locale` (community-pack source/license/owner attestation), `al-falaq/laravel` (dependency audit, SBOM, and no weakening of its cache key). Core ships the reusable manifest schema, verifier command and documentation only. |

Supply-chain work changes no calculation, golden row, warning code, status
meaning or wire shape. A new signed revision gets a new dataset/profile id; it
never rewrites an existing one.

## 12. P3 reserved identifier register

Seeded into `docs/artifacts/public-api-inventory.json` by the integration PR.
Already-frozen identities from §4 are **not** re-registered; this table lists
only new P3 ids.

| Identifier family | Grammar / value | First version | Owner | Treatment |
|---|---|---|---|---|
| `AlFalaq\Export\Ics\*`, `AlFalaq\Export\Tabular\*`, `AlFalaq\Cli\*` namespaces | Reserved optional packages | package `0.1.0` | §6 | Reserved, external scope; no core SemVer impact |
| `AlFalaq\Laravel\*`, `AlFalaq\Symfony\*`, `AlFalaq\WordPress\*`, `AlFalaq\Psr15\*` namespaces | Reserved/occupied optional bridges | package `0.1.0` | §3, §5–§7 | External scope; `AlFalaq\Laravel\*` documented in the API reference but never core-discovered |
| `alfalaq.benchmark.report` | schema id, documentation artifact | `1.0` | §9 | External/documentation artifact; independent of Composer version |
| `alfalaq.benchmark.run` | schema id, per-run artifact | `1.0` | §9 | Additive; never a payload key in an outcome envelope |
| `alfalaq.release.attestation` | schema id, package release manifest | `1.0` | §11 | External scope; immutable per revision |
| `hijri.release-manifest.<authority>.v<int>` | manifest identity | `v1` | §11 | Immutable; changed source/range → new revision; rollback names predecessor |
| Warning codes / statuses | eight codes, five meanings | frozen | §2 | No change; an ADR required to amend |

Core-scope classes that ship in P3 (`AlFalaq\AlFalaq\AlFalaq`, `CacheKey`,
`CalculationCache`, `BatchTimetableService`, `BatchRow`) are already reserved in
P1 §11 / P2 §10 and flip to `shipped` in the same commit that adds them. External
rows stay `reserved` forever in the core inventory by design; each package
enforces its own identities in its own tests.

## 13. Cross-workstream dependency order

Design-level order (not the commit order, which the PR plan defines):

```
P1 §8 facade + P2 §8 batch/cache (already frozen)
    → P1.7 exports/CLI consume P1.6 schemas + locale labels
    → P1.7 adapters adopt facade and cache identities
    → P3.22 benchmark methodology measures the delivered paths
    → P3.21 comparison + P3.23 governance publish evidence and policy
    → P3.24 supply-chain hardens the named packages
    → Release C integration verifies inventory/docs/version
```

`al-falaq/laravel` can opt into the facade before the export packages land; it
must not change its frozen signatures when it does. `al-falaq/locale` and
`al-falaq/hijri-data-saudi` are hardened in place without waiting for core
code. No P3 unit changes an existing numeric output.

## 14. Definition of ready

| Unit | Policy owner | Evidence gate | Acceptance fixture gate |
|---|---|---|---|
| P1.5 | Domain/API team | Named user journey; no default authority | Facade/service equality; ambiguous-request rejection; no `Astro/` import |
| P1.7 exports | Release/DevEx team | UID/zone/undefined-prayer rules agreed (P1 §10) | ICS UID stability, `VTIMEZONE`, skip-on-undefined, CSV/JSON schema fixtures |
| P1.7 CLI | Release/DevEx team | Exit codes and bundle record agreed | Deterministic replay from a saved bundle; machine errors |
| P1.7 adapters | Bridge owner per package | Supported versions and owner stated | Smoke test/parity suite; no framework type in core |
| P2.5 | Domain/API team + bridge owner | Full key record agreed (P2 §8) | Hit equivalence, collision resistance, per-row failure, bridge cache parity |
| P3.21 | Maintainers + docs reviewer | Dated, sourced comparison rows | Source/license citations; limitations section; stale-date check |
| P3.22 | Release/DevEx team | Environment and budget classes documented | Generated artifact with median/p95; tripwire check separate |
| P3.23 | Domain reviewers + maintainers | Source, scope, dissent and reviewer roles available | ADR template filled per decision; no-core-change assertion |
| P3.24 | Package maintainers | Manifest schema, signature and rollback policy agreed | Verify/digest/range/inert-data checks; SBOM/audit in package CI |

## 15. Verification plan

Narrow first, then the applicable gate. Mandatory for every core slice:
`composer lint`, `composer cs`, `composer stan`, `composer arch`,
`composer test-unit`, `composer api-inventory:check`,
`composer changelog:check`, `composer validate --strict`; full `composer ci`
(95% coverage ratchet) before merge. Per unit:

- Facade: facade/service equality, explicit-boundary rejection, no god class.
- Exports/CLI: schema fixtures, UID stability, reproducibility-bundle replay,
  no executable external snippets in `docs/integrations.md` (core dev deps do
  not include optional packages).
- Adapters: each package's own CI matrix; parity against direct core calls;
  static check forbidding `Astro\` imports.
- Batch/cache: per-day delegate proof, partial-failure rows, collision
  resistance, immutability, cold/warm benchmarks vs the pre-change baseline.
- P3.21–P3.24: artifact generation commands are deterministic; every cited
  source is dated; governance records have named reviewers; release manifests
  verify in CI. A docs-only slice runs the docs-site build; `composer
  validate:references` is a golden-source digest check and applies only when a
  golden source is touched, not as a documentation gate.
- Any numeric drift: before/after comparison, explanation for every changed
  golden row, changelog entry and linked ADR/source decision.

Every Release C PR ends with a read-only `al-falaq-reviewer` pass over
`origin/main...HEAD`; actionable findings are fixed before the reviewer pass is
recorded.

## 16. Acceptance criteria

1. A new PHP application can install the core, select a named authority
   profile, produce a localized timetable, export it, and attach a
   machine-readable explanation without importing `Astro/` internals — the
   report's Release C exit gate, demonstrated end to end.
2. `al-falaq/laravel`, `al-falaq/locale` and `al-falaq/hijri-data-saudi` are
   named by repository in every plan where work spills into them; their own
   public signatures, licenses and version streams stay under their owners.
3. The facade and batch/cache identities flip to `shipped` in the core
   inventory in the same commit as their code; external namespace rows stay
   `reserved`/`external` and never fail the core gate when a package is absent.
4. No new warning code, status meaning, changed default output, changed legacy
   result, core runtime dependency, clock/I/O in `src/`, or golden-row change.
5. The comparison page and benchmark report are dated, reproducible and honest
   about limitations; governance decisions carry source, scope, dissent,
   reviewers and vectors; release manifests verify and support rollback.
6. `composer ci` is green with all floors intact; inventory, API reference,
   docs map, changelog and generated published changelog agree.
7. The three version namespaces remain unmixed; the compatibility policy page
   classifies every P3 addition before it ships.

## 17. Out of scope

No implementation, code, changelog edit or release tag is authorized here.
P2.1–P2.4 (ΔT provider, atmospheric/refraction models, rich Moon outputs,
magnetic declination) and additional jurisprudence profiles remain Release D
work. New framework bridges beyond `al-falaq/laravel` are recipes until an
owner is named. This spec does not change any P1/P2 identity, warning code,
status meaning or shipped `toArray()` shape, and it performs no release or tag
action.
