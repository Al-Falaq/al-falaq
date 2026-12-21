# Release D PR 8 — Validation Evidence Closure Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close the Release D exit gate by extending the checked-in P0.3 validation ledger with accepted families, vectors and honest no-source findings for the advanced astronomy outputs (P2.1 models, P2.2 Moon payloads, P2.3 Qibla/magnetic heading and P2.4 profiles), proving that each advanced output exposes its model version, input assumptions, uncertainty/applicability status and independent validation evidence — without changing calculation, status meanings or warning codes.

**Architecture:** Evidence-only. The checked-in evidence surface is `tests/Goldens/validation-ledger.json` (schema stays `1.0`) plus verbatim fixtures under `tests/Goldens/validation/`, gated offline by `composer validate:references` and `python3 tools/reference_validation.py check`. New ADR and no-source-findings pages are contributor documents under `docs/artifacts/`, mapped in `docs/README.md`; `docs/validation.md` is the canonical contributor contract and links (never duplicates) the already-published `docs/user/validation.md`. No clock, no network in the gate: `fetch` remains a maintainer-only command. A context with no accepted independent source gets an ADR-backed `documented_gaps` row, never a synthetic or relabelled vector.

**Tech Stack:** JSON ledger, PHPUnit 11, Python 3 standard library validator, Markdown, Astro Starlight (only if a user page is added).

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 8 row; `{3, 5, 7} → 8 → 9` gate).
- Governing design: P2 spec §12 (verification plan), §13 (acceptance criteria), §14 (out of scope); Release D design spec (`docs/design/2026-12-21-release-d-advanced-astronomy.md`, validation exit gate and `0.8.0` target).
- Exit-gate wording: improvement report `docs/artifacts/2026-11-11-project-improvement-report.md` §"Release D — Advanced astronomy" — "advanced outputs expose model version, input assumptions, uncertainty/applicability status, and independent validation evidence."
- P0.3 contract: `docs/validation.md` (ledger path, source categories, tolerance rules, accepted families, no-source findings, offline commands); canonical applicability facts in `docs/applicability.md` (frozen states, ranges, decision kinds — never widened here).
- **Repository:** `al-falaq/al-falaq` only. External sources are cited by stable identity (title, locator, version/date, access date, SPDX licence, verified digest) where one is accepted; no external repository is edited.
- **In scope:** `tests/Goldens/validation-ledger.json`, new fixtures under `tests/Goldens/validation/`, `tests/Goldens/Validation/` tests, `docs/validation.md`, one new ADR/no-source-findings page under `docs/artifacts/`, `docs/README.md` map row(s), `CHANGELOG.md` + generated `docs/user/changelog.md`, and `docs_site/astro.config.mjs` + docs-site build **only if** a published user page is added.
- **Out of scope:** new warning codes or `CalculationStatus` meanings, widening a tolerance without a ledger revision and ADR, relabelling a `pin_parity` vector as independent evidence, changes to `src/`, to any numeric output or golden row, to enum cases, to metadata schema `1.1`, to `toArray()` shapes or to runtime dependencies; running `python3 tools/reference_validation.py fetch` in CI; a version bump, tag or GitHub Release.
- Every new `docs/artifacts/` page gets its `docs/README.md` map row in the **same commit** as the page (`ArchDocsTest::testDocsMapLinksResolve` fails while the target is absent).

**Branch:** `impl/release-d-pr8-validation-evidence`. This is an evidence/documentation PR with no behavioural `src/` change; open it **without** the `release-readiness` label (the label is reserved for PRs with behavioural `src/`, `tests/` or `tools/` code changes — PRs 2, 3, 4, 7 and 9). Mutation is never force-run; the accumulated Release D `src/` changes are gated when labelled PRs land.

## Decisions this plan locks

1. The ledger file is `tests/Goldens/validation-ledger.json` — a checked-in test artifact, not a `docs/` page — and its schema version stays `1.0`. Adding a source or vector is a new ledger revision with an ADR id; `pin_parity` remains regression-only and `ValidationVector::isIndependentEvidence()` is never forced true.
2. An accepted family requires a reviewed primary/authority publication or independent implementation, `independent_of_pin = true` with evidence, a stable id + version/date + access date + SPDX licence, and a SHA-256-verified `fetch` descriptor checked offline. At most a parse of a checked-in fixture; never a network call in CI.
3. Where no adequate source exists, record an ADR-backed `documented_gaps` row (context + reason + ADR path). An honest no-source finding is a pass of the gate, not a failed vector; a zero-vector run still fails.
4. Each new advanced-output vector binds all four exit-gate facts: model version (e.g. `solar.refraction.<model>`, `moon.delta-t.espenak-2005-2050.v1`), input assumptions (observation conditions, reference frame, time scale, sampling interval, horizon assumption), uncertainty/applicability status from `docs/applicability.md` (`supported`/`extrapolated`, decision kind) and the independent source id. Facts are read from the shipped result/metadata — never recomputed and never from the clock.
5. No new status or warning: `policy_difference` and `skipped_with_adr` stay report findings with ADR ids, not serialized statuses. A legitimate disagreement (authority convention, local observation, refraction assumption) is never folded into a tolerance.
6. `docs/` is canonical for the contributor contract; a published `docs/user/validation.md` summary only links to it. If added, the user page is wired into `docs_site/astro.config.mjs` and verified with `npm run build`.

---

## Task 1: Test-first the evidence-coverage gate

**Files:** `tests/Goldens/Validation/ReleaseDEvidenceTest.php` (new, or extend the existing `IndependentReferenceTest`)

- [ ] **Step 1: Write the failing test**

Assert that every P2 context (`p2.1.models`, `p2.2.moon`, `p2.3.qibla.magnetic`, `p2.4.profiles`) has either at least one non-parity vector with an `independent_of_pin` source **or** a `documented_gaps` row with an existing ADR path; that each new vector carries the four exit-gate bindings; and that `count(vectors) > 0` and `schema_version === '1.0'`. Sketch:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use PHPUnit\Framework\TestCase;

final class ReleaseDEvidenceTest extends TestCase
{
    public function testEveryAdvancedContextHasAVectorOrADocumentedGap(): void
    {
        $ledger = json_decode((string) file_get_contents(__DIR__ . '/../validation-ledger.json'), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('1.0', $ledger['schema_version']);
        self::assertNotSame([], $ledger['vectors']);

        foreach (['p2.1.models', 'p2.2.moon', 'p2.3.qibla.magnetic', 'p2.4.profiles'] as $context) {
            $hasVector = false;
            foreach ($ledger['vectors'] as $vector) {
                if ($vector['context'] === $context && $vector['category'] !== 'pin_parity') {
                    $hasVector = true;
                }
            }
            $hasGap = false;
            foreach ($ledger['documented_gaps'] as $gap) {
                if ($gap['context'] === $context && is_file(__DIR__ . '/../../../' . $gap['adr'])) {
                    $hasGap = true;
                }
            }
            self::assertTrue($hasVector || $hasGap, "no evidence or gap for $context");
        }
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Goldens/Validation/ReleaseDEvidenceTest.php --no-coverage
```

Expected: FAIL — the ledger has no P2 contexts yet.

## Task 2: Extend the checked-in ledger and fixtures

**Files:** `tests/Goldens/validation-ledger.json`, `tests/Goldens/validation/*.csv`

- [ ] **Step 1: Add only accepted families**

Work stream by stream; for each, add a `source` row only if the PR 1 model-inventory ADR / PR 6 profile ADR / independent reviewer accepted a qualifying source. Candidate accepted families (use them **only** with a reviewed, licence-clear, digest-verified source; otherwise take the no-source path in Step 2):

| Stream | Candidate family | Fields / interpretation |
|---|---|---|
| P2.1 models | A published ΔT series or refraction/horizon/radius reference with a named revision | `delta_t_seconds` (`raw`, seconds) or correction degrees; assumptions from `ObservationConditions`; applicability `2005..2050` / `extrapolated` per `docs/applicability.md` |
| P2.2 Moon | An independently authored ephemeris/sky-position series | altitude, ARCV, ARCL, age, lag (`degree`/`day`); geometry-only outcome has decision `none`, never an `observed` boolean |
| P2.3 Qibla / magnetic heading | An authoritative geomagnetic model with stated epoch and uncertainty (e.g. a named WMM release) | `declination_degrees` (`degree`), `magnetic_heading_degrees`; `reference_frame`/`epoch` in assumptions; never overwrite true-north `direction` |
| P2.4 profiles | A jurisdiction's published timetable with named edition, zone and effective date for a PR 6 revision | per-marker wall-clock minutes at the source's stated zone; a one-day/one-marker policy difference uses `policy_difference_adr`, not a widened tolerance |

Copy fixture rows **verbatim** from the source into `tests/Goldens/validation/*.csv`, keep `expected_unit` per vector (never infer it from the field name), keep the frozen tolerance vocabulary (`minute`, `degree`, `arcminute`, `day`, `raw`; `abs_le`/`rel_le`/`abs_or_rel`), and never widen a bound to force a pass.

- [ ] **Step 2: Record honest no-source findings**

For every stream above without an accepted source, add a `documented_gaps` row: `{"context": "<stream>", "reason": "…", "adr": "docs/artifacts/2026-12-21-release-d-validation-evidence-adr.md"}`. Keep the existing C2 Qibla family and the C2 Prayer/Moon/Hijri gaps untouched; do not relabel any pin-parity vector.

- [ ] **Step 3: Gate offline**

```bash
composer validate:references
python3 tools/reference_validation.py check
vendor/bin/phpunit tests/Goldens/Validation/ReleaseDEvidenceTest.php --no-coverage
```

Expected: all green; the report prints deterministic `pass` / `fail` / `policy_difference` / `skipped_with_adr` counts with vector id, category, expected/actual and explanation — no timestamps or host details. **Never run `python3 tools/reference_validation.py fetch`** in CI.

## Task 3: ADR page, contributor contract and docs map

**Files:** `docs/artifacts/2026-12-21-release-d-validation-evidence-adr.md` (new), `docs/validation.md`, `docs/README.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated); conditionally `docs/user/validation.md`, `docs_site/astro.config.mjs`

- [ ] **Step 1: Write the ADR/no-source-findings page**

Under `docs/artifacts/`, record for each stream: source identity (or explicit no-source reason), interpretation, geographic/effective scope, alternatives and dissent, vector ids and fixture paths, the independent reviewer, and the migration/ledger-revision note. The four exit-gate facts are a table column set: model version, input assumptions, uncertainty/applicability status, independent evidence (or the ADR-backed gap). State plainly that an observation report is evidence, never an automatic sighting, and that an applicability status is read from shipped metadata, not recomputed.

- [ ] **Step 2: Update the contributor contract and map**

In `docs/validation.md`, extend "Accepted families" and "No-source findings" with the new rows, reaffirm the ledger path `tests/Goldens/validation-ledger.json` and the two offline commands, and cross-link `docs/applicability.md` without widening any range. Add the artifact row to `docs/README.md` **in the same commit** as the page. Add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md` and run `composer changelog`.

- [ ] **Step 3: User page only if added** — if a published user summary page is added or materially extended, wire it into `docs_site/astro.config.mjs`, keep `docs/user/validation.md` as a link-only summary of the contributor contract, and run `(cd docs_site && npm run build)`. No new user page ⇒ skip this step and the build.

- [ ] **Step 4: Commit**

```bash
git add tests/Goldens/validation-ledger.json tests/Goldens/validation tests/Goldens/Validation
git commit -m "test(validation): extend P0.3 ledger with Release D families and gaps"
git add docs/artifacts/2026-12-21-release-d-validation-evidence-adr.md docs/validation.md docs/README.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs(validation): record Release D evidence ADR and no-source findings"
# only when a user page was added:
git add docs/user/validation.md docs_site/astro.config.mjs
git commit -m "docs(validation): publish Release D evidence summary"
```

## Verification

Narrow first:

```bash
composer validate:references
python3 tools/reference_validation.py check
vendor/bin/phpunit tests/Goldens/Validation --no-coverage
composer arch && composer api-inventory:check && composer changelog:check && composer validate --strict
(cd docs_site && npm run build)   # only if a user page was added
```

Full gate (95% coverage ratchet; no golden or numeric change):

```bash
composer ci
```

## Commit messages

- `test(validation): extend P0.3 ledger with Release D families and gaps`
- `docs(validation): record Release D evidence ADR and no-source findings`
- `docs(validation): publish Release D evidence summary` (only if a user page is added)

## Reviewer pass

Run `al-falaq-reviewer` over `origin/main...HEAD`; fix findings — especially a fabricated "independent" source, a missing licence/access date/digest, a relabelled parity vector, a widened tolerance without an ADR, or a claimed sighting/authority fact. The only `tests/` touch is the JSON ledger and fixtures (evidence, not behaviour), so open without `release-readiness`; do not force-run mutation or add it to `test.yml`. No tag, GitHub Release or production docs-site publication in this PR.

## Exit checks (fresh-eyes self-review)

- [ ] `tests/Goldens/validation-ledger.json` stays schema `1.0`; `composer validate:references` and `python3 tools/reference_validation.py check` are green and run fully offline.
- [ ] Every P2 context has an accepted independent vector or an ADR-backed `documented_gaps` row; no synthetic vector and no relabelled `pin_parity`.
- [ ] Each new vector binds model version, input assumptions, uncertainty/applicability status and independent source id; facts come from shipped metadata, never recomputed or clock-derived.
- [ ] Fixtures are verbatim source data with stable ids, versions/dates, access dates, SPDX licences and verified digests; no tolerance was widened without a ledger revision + ADR.
- [ ] No new warning code or status meaning; `policy_difference` / `skipped_with_adr` remain report findings; applicability ranges from `docs/applicability.md` are unchanged.
- [ ] New `docs/artifacts/` page(s) and their `docs/README.md` map rows landed in the same commit; docs-site build ran if a user page was added.
- [ ] No `src/`, golden, enum, metadata, `toArray()` or runtime-dependency change; no version bump, tag or publication performed.
