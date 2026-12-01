# Handoff — C2 Independent Reference Families

- **Date:** 2026-12-01.
- **Purpose:** start a fresh session on the C2 leg of P0.3 (independent reference
  validation) without re-deriving the C1 context.
- **Contract of record:** [`docs/design/2026-12-01-independent-reference-validation.md`](../design/2026-12-01-independent-reference-validation.md) —
  especially §§4–8 (vocabulary, ledger, source policy, comparison/reporting),
  §10 (tests), §12 (C1/C2/C3 sequence) and §14 (acceptance mapping).
- **Source programme:** [`docs/artifacts/2026-11-11-project-improvement-report.md`](../artifacts/2026-11-11-project-improvement-report.md),
  P0.3 ("Create a reference-validation program independent of one pinned port")
  and the Release A exit gate.
- **Preceding leg:** C1 —
  [`docs/plans/2026-12-01-reference-validation-c1-ledger.md`](../plans/2026-12-01-reference-validation-c1-ledger.md),
  merged from PR #58 at `1302359`.
- **Delivery evidence:** PR #58 review cycle, including the final fix commit
  `d250795` that applied all valid CodeRabbit findings; no Sourcery review was
  possible (rate limit), but an independent whole-branch review was green.
- **Next plan to write:** `docs/plans/2026-12-01-reference-validation-c2-families.md`
  on a new branch, following the same plan → subagent-driven implementation →
  two-stage review → final review → PR flow used for A/B/C1.

## 1. One-paragraph brief

C1 landed the *shape* of independent validation: a checked-in ledger, frozen
source/tolerance/vector vocabulary, an offline shape and non-vacuity gate, a
categorized comparator/reporter, and a maintainer-only fetch utility. It
deliberately contains **zero sources and zero vectors**, with four honest
ADR-backed gaps — one per public context. C2 must now do the evidence work:
review and record real independent sources, check in reviewed fixtures and
vectors, and replace each gap with either an independent vector family or an
explicit no-source finding. The ledger shape from C1 is frozen; C2 is evidence
work, not vocabulary work. No calculation code, golden CSV, public API,
warning code, status meaning, or version is changed. Do not fabricate a source
or relabel a pin-parity vector as independent.

## 2. State of the repository at handoff

| Item | Value |
|---|---|
| Branch / remote | `main` pushed to `origin/main` at `1302359` (merge of PR #58) |
| Release | annotated tag `v0.4.0` exists; GitHub Release published; Windows gate green |
| Published docs | `https://al-falaq.github.io/al-falaq/` with `v0.4.0` in the switcher |
| `LibraryVersion::CURRENT` | `'0.4.0'` (exact release value) |
| `CalculationMetadata::SCHEMA_VERSION` | `'1.1'` |
| Tests | 1051 tests / 52,045 assertions at the C1 merge |
| Architecture | 32 tests / 498 assertions |
| Coverage | 99.0% vs 95% floor |
| Mutation | MSI 93% vs 85 gate (fresh run on C1) |
| Benchmark | 1.418 ms single-day / 511 ms year vs 50 ms / 30,000 ms tripwires |
| Docs build | 120 pages |
| Validation ledger | schema `1.0`, `sources: []`, `vectors: []`, four documented gaps |
| Working tree | clean at handoff; this handoff is the only new artifact |

## 3. Read in this order

1. `docs/design/2026-12-01-independent-reference-validation.md` — §§4.1–4.5
   (frozen vocabulary), §5 (ledger schema), §6 (source policy), §7 (reporting),
   §10 (tests), §12 (C2 exit gate).
2. `docs/plans/2026-12-01-reference-validation-c1-ledger.md` — especially
   §Task 2 (ledger loader and helpers), §Task 3 (comparator/reporter signatures),
   §After C1 ("the C2 boundary"), and the note that C2 must bind
   vector→tolerance→unit and extend the reporter.
3. `docs/artifacts/2026-12-01-validation-gaps-adr.md` — the four gaps C2 must
   replace with evidence or explicit no-source findings.
4. `tests/Goldens/validation-ledger.json` — the initial ledger; do not bump its
   schema version.
5. `tests/Goldens/Validation/` — all eleven support classes/tests. Treat the
   constructors, enum values and comparator signature as frozen.
6. `tools/reference_validation.py` and `tools/validate_references.php` — the
   maintainer/CI boundary and fetch descriptor contract.
7. `docs/validation.md` — contributor page C1 added; C2 extends it with the
   accepted source records and vector families.
8. `AGENTS.md` and `docs/README.md` — non-negotiable conventions and page map.

## 4. Decisions already frozen (do not re-litigate)

- **Ledger schema stays `1.0`.** No new key, rename, or version bump in C2.
  Missing top-level collections default to empty lists, but explicit `null`
  collections are rejected; empty arrays are valid for the C1 ledger and for
  any source/vector additions.
- **Five reference categories are fixed:**
  `pin_parity`, `reference_implementation`, `published_timetable`,
  `observation_report`, `authority_announcement`. Only the last four can
  satisfy the independent-family requirement; `PIN_PARITY` never does, even
  when `independent_of_pin` is true.
- **`independent_of_pin` is a reviewed fact**, defaulting to distrust. A source
  derived from the pinned Python implementation must be `false`; a true value
  needs evidence and an ADR/source record.
- **Source ids and vector ids use** `[a-z0-9][a-z0-9._-]*`. A changed source,
  edition or scope gets a new id, not a silent rewrite.
- **Tolerances are per output field** and require the bound selected by the
  rule: `abs_le` needs `absolute`, `rel_le` needs `relative`, `abs_or_rel`
  accepts either. `NAN`/`INF` bounds are rejected; a `NAN` live value becomes an
  `INF`/`INF` failing finding in the comparator.
- **`policy_difference` and `skipped_with_adr` findings require a non-blank
  ADR id.** A policy difference is reported separately, never as a pass.
- **The comparator takes caller-supplied `vectorId`, `outputField`,
  `ReferenceCategory`, `expected`, `actual`, `Tolerance`** in that exact order.
  It must not fabricate provenance. The finding shape is the frozen §4.5 order
  (`vectorId, status, firstFailingField, absoluteError, relativeError,
  expected, actual, category, adr, explanation`).
- **CI is offline.** Only `python3 tools/reference_validation.py fetch` may
  access the network, and only for source rows with a validated descriptor:
  https `url`, 64-hex `sha256`, `output` under `tests/Goldens/validation/`
  (never `*.csv`, no traversal/symlink escape), and ISO `licence_checked_on`.
  Digest is verified before any write.
- **No fabricated vectors.** If no adequate independent source exists for a
  context, keep/replace the gap with an ADR-backed explicit no-source finding
  and say so in the report; never manufacture a synthetic "independent" vector.

## 5. Work sequence (recommended C2 slices)

### C2.1 — Evidence policy fixtures and source records (first commit)

- Create reviewed `SourceIdentity` records for accepted sources only, with
  title, locator, version/date, access date, SPDX licence (or explicit
  redistribution restriction), and `independent_of_pin`.
- Add each accepted source's `fetch` descriptor only when the material is
  legally checkable; the descriptor must satisfy the frozen `fetch_descriptor()`
  rules. Fetch with the maintainer command, never by hand into `tests/Goldens/*.csv`.
- Add checked-in fixtures under `tests/Goldens/validation/` (CSV or JSON), with
  digest/source metadata recorded in the ledger.
- **Exit gate:** `composer validate:references` and `python3 … check` green;
  no network in CI; every new source row passes the shape gate.

### C2.2 — One independent vector family per context

- Prayer: at least one published timetable family (source, place, date, zone,
  per-marker tolerance and interpretation). Existing `tests/Goldens/*.csv`
  parity rows stay untouched and remain `pin_parity`.
- Qibla: audit `tests/Astro/KarneyInverseTest.php` first; if its reference is
  independently documented, record it as `reference_implementation`. Otherwise
  find a documented Karney/GeographicLib reference case. Keep near-antipodal
  points as reference points, not navigation claims.
- Moon: observed and/or negative crescent reports with provenance; compare
  geometry fields and criterion categories, never an "observed" boolean.
- Hijri: published authority month-start table or announcement with explicit
  range/licence; classify one-day disagreements as `policy_difference` with
  an ADR rather than widening tolerance.
- Replace the four `documented_gaps` entries as evidence arrives. If a context
  honestly has no source, keep an ADR-backed gap with a clearer reason.
- **Exit gate:** at least one independent family or ADR-backed no-source gap
  per context; non-vacuity floors green; zero pin-parity vectors counted as
  independent.

### C2.3 — Reporting wiring and final gates

- Bind vector→tolerance→unit when wiring real vectors. The C1 plan explicitly
  deferred §7's `unit` and `tolerance` report columns to C2; extend
  `ValidationReporter`/finding handling minimally and update tests/docs.
- Address the three C1 review minors if still open: validate present `fetch`
  descriptors inside `check()` (offline), send an explicit `User-Agent` in
  `fetch()`, and reject `output == FIXTURES` in `fetch_descriptor()`.
- Update `docs/validation.md` with accepted families, tolerances and the
  report format; add ADRs for policy differences; regenerate the changelog.
- **Exit gate:** full `ci`, `arch`, `mutation`, `bench`, docs build; categorized
  report green with per-field errors; no gate weakened.

C3 remains separate: create `docs/user/validation.md`, wire Starlight, update
migration/citations, and close the Release A validation gap. Do not do C3 in C2.

## 6. Commands

Narrow first:

```bash
composer validate:references
python3 tools/reference_validation.py check
vendor/bin/phpunit --no-coverage --filter 'Validation|Ledger|Vocabulary|Harness'
vendor/bin/phpunit --no-coverage --group arch
```

Full gates:

```bash
composer validate --strict
composer lint
composer cs
composer stan
composer test-unit
composer test
composer arch
composer changelog:check
composer ci
composer mutation
composer bench
cd docs_site && npm run build
```

Maintainer-only (never in CI):

```bash
python3 tools/reference_validation.py fetch
```

## 7. Definition of done

- At least one independent reference family per public context, or an ADR-backed
  explicit no-source finding where no adequate source exists.
- Every source row has evidence, licence, version/date, access date, and a
  reviewed `independent_of_pin` value; every vector has category, tolerance,
  unit, interpretation, fixture path and source id.
- Existing 25 golden CSVs are byte-identical; no `src/` change; no numeric,
  warning, status, schema, version or public API change.
- `composer validate:references`, Python `check`, `ci`, `arch`, `mutation`
  (MSI ≥ 85), `bench`, `changelog:check` and docs build are green with no
  lowered floor, baseline, or tripwire change.
- Contributor docs and ADRs are consistent; C3 user page and any release work
  remain untouched.

## 8. Do not touch in this leg

- `src/`, `tests/Goldens/*.csv`, `CalculationMetadata`/schema/version, warning
  codes, status meanings, numeric goldens, exception conditions, compact paths.
- `docs/user/validation.md`, `docs/user/migration.md`, `docs_site/astro.config.mjs`,
  release snapshots, `CHANGELOG.md` dated header, `docs_site/versions.json`.
- Any tag, push to a release branch, GitHub Release, or CI workflow change.
- P0.4 architecture gap audit, P2.6 compatibility policy/generated API inventory,
  and all P1/P2/P3 work.

## 9. Quick orientation and gotchas

- The working style established in A/B/C1: write the design/plan first on a new
  branch, commit it, then implement task-by-task with a fresh implementer
  subagent, spec review, code-quality review, fix loops until green, then a
  final whole-branch review, PR, and PR-comment triage.
- The C1 plan README row still says "planned" after C1 landed; update that
  tracking wording when convenient (C2 or C3), but do not treat it as a
  contract defect.
- `Applicability`/`ModelApplicability` and the schema `1.1` envelope are already
  shipped; C2 does not extend them.
- The comparator rejects `NAN` in findings by design; a `NAN` live value is
  converted to `INF` errors and a `fail` finding. Do not remove that safeguard.
- `docs/validation.md` is contributor-facing; the published user page belongs
  to C3. Do not duplicate matrix/provenance detail in both trees.
- Sourcery could not review PR #58 (rate limit); CodeRabbit's five actionable
  comments and one nitpick were all fixed in `d250795`. No comment replies were
  needed because no actionable comment was skipped.
