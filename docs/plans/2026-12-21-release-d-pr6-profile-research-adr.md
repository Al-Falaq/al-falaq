# Release D PR 6 — Profile Research ADR Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Freeze the governance and evidence gate for additional jurisprudence profiles — and, only after source review and an independent domain reviewer, the concrete immutable profile ids — without any code change or silent policy override.

**Architecture:** Documentation-only. A versioned governance decision record lives under `docs/governance/` and is published as a contributor process via `docs/user/` prose; it reuses the P3 §10 eight-field template and its existing validator (`tools/validate_governance_records.php`) without duplicating them. Every candidate is classified by the kind of difference it introduces (Fajr/Isha angle, fixed-minute convention, Asr shadow rule, safety margin, imsak boundary, Ramadan rule, high-latitude policy) and is expressed either as a new `CalculationProfile` revision (`prayer.profile.<namespace>.<name>.v<int>`) or, when a different rule engine is genuinely needed, as a new driven port plus adapter accepted in the same ADR. No new `CalculationMethod` case. The ADR never touches `src/`, warning codes or status meanings; concrete profile ids are frozen here and only here, after evidence is accepted.

**Tech Stack:** Markdown, existing PHP governance-record validator, Starlight docs site, PHPUnit for the non-vacuity check on the validator (existing test file, no new tool).

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 6 row; dependency `6 → 7`).
- Governing design: P2 spec §7 (P2.4 frozen design), §10 (`prayer.profile.<namespace>.<name>.v<int>` and `method_case.new` forbidden), §2 constraint 7 (before/after + ADR + changelog), §12 (profile verification); P3 spec §10 (P3.23 governance record: the eight fields), §14 (P3.23 definition of ready), §2 constraint 7 (policy legitimacy); Release D design spec (`docs/design/2026-12-21-release-d-advanced-astronomy.md`, §8, §10). These in-repo documents are the frozen contract.
- **Repository:** `al-falaq/al-falaq` docs only. No external repository is edited. `al-falaq/locale` and `al-falaq/hijri-data-saudi` are named only as existing owners whose labels/datasets may be cited as sources; no change is made to them.
- **Branch:** `impl/release-d-pr6-profile-research-adr`.
- **In scope:** `docs/governance/profile-decision-record.md` (new), `docs/governance/README.md` (extend), `docs/user/calculation-methods.md` (the single canonical published process summary; no alternative page), `tests/Tools/GovernanceRecordTest.php` (extend existing test only), `docs/README.md` map row for the new record, `CHANGELOG.md` + generated `docs/user/changelog.md`.
- **Out of scope:** any `src/` change; a new `CalculationMethod` case; flipping `profile_id.community` / `profile_id.authority` in the inventory (PR 7 does that when concrete revisions ship); new warning codes or status meanings; unaccepted community rules presented as official profiles; silent overrides of caller adjustments or jurisdictional choices; a version bump or tag.

## Decisions this plan locks

1. Every profile decision record carries exactly the eight P3 §10 fields: immutable identifier, source (access date, version, licence), dated interpretation (translated when needed), geographic + effective-date scope with explicit non-scope, alternatives/dissent, vectors with before/after output comparison, named independent domain reviewer + maintainer, and migration classification + changelog entry + migration note. A record missing a field is research, not a profile.
2. The immutable id grammar is `prayer.profile.<namespace>.<name>.v<int>`; a changed rule, source or validity range gets a **new revision**, never an edit to an existing id. `profile_id.community` and `profile_id.authority` inventory rows flip only in PR 7 when concrete revisions actually ship.
3. Concrete profile ids are written into the ADR **here and only here**, after (a) a primary/authority source with access date/version/licence is accepted and (b) a named independent domain reviewer signs with the maintainer. This planning branch invents no concrete id; the placeholder `prayer.profile.<namespace>.<name>.v<int>` is the only literal until those conditions are met.
4. If no qualified reviewer or adequate source exists, the candidate is published as an **extension recipe / research note** and no id is frozen. `method_case.new` stays reserved/forbidden; a new `CalculationMethod` case is not the shortcut and would be major-only with an ADR.
5. New rules are values in a `CalculationProfile` revision, or a new driven port plus adapter reviewed in the same ADR. No profile silently overrides caller adjustments or jurisdictional choices (P1 §7): caller layers apply on top, and a contradiction test proves it.
6. Every candidate is classified as one of the P2 §7 difference kinds (Fajr/Isha angle, fixed-minute convention, Asr shadow rule, safety margin, imsak boundary, Ramadan rule, high-latitude policy); an indistinguishable-from-preset candidate stays a documented recipe.
7. The governance ADR alone changes no `src/`, warning code, status meaning, golden row or wire shape; `tools/validate_governance_records.php` is reused unchanged, and its non-vacuity is proved by a temporary fixture, not by new production code.

---

## Task 1: Reuse the governance validator and prove non-vacuity (TDD)

**Files:** `tests/Tools/GovernanceRecordTest.php` (extend only), `docs/governance/profile-decision-record.md` (new)

- [ ] **Step 1: Write a failing test for the profile-id grammar and the eight fields** — extend the existing test class; do not create a new validator or a new test tool:

```php
public function testProfileDecisionRecordCarriesAllEightFields(): void
{
    $record = (string) file_get_contents(__DIR__ . '/../../docs/governance/profile-decision-record.md');

    foreach (['Identifier', 'Source', 'Interpretation', 'Scope', 'Alternatives / dissent', 'Vectors', 'Reviewers', 'Migration'] as $field) {
        self::assertStringContainsString($field, $record);
    }

    self::assertStringContainsString('prayer.profile.<namespace>.<name>.v<int>', $record);
    self::assertStringNotContainsString('CalculationMethod::', $record);
}

public function testValidatorRejectsARecordMissingAReviewer(): void
{
    $record = "# Sample\nIdentifier: prayer.profile.example.ns.v1\nSource: primary\nInterpretation: dated\nScope: MY, 2026\nAlternatives / dissent: none\nVectors: fixture id\nMigration: minor\n";
    $result = shell_exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1');

    self::assertStringContainsString('Reviewers', (string) $result);
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Tools/GovernanceRecordTest.php --no-coverage
```

Expected: FAIL — record absent.

- [ ] **Step 3: Create the record skeleton** with all eight headings present but concrete values marked `PENDING SOURCE` / `PENDING REVIEWER`; leave the id as the frozen placeholder. The validator's presence check then passes while semantic acceptance stays gated by decision 3 in the record itself.

```bash
vendor/bin/phpunit tests/Tools/GovernanceRecordTest.php --no-coverage
composer arch
```

## Task 2: Fill the eight-field worksheet per candidate (docs-only TDD)

**Files:** `docs/governance/profile-decision-record.md`, `docs/governance/README.md`

- [ ] **Step 1: Add the candidate worksheet table** with one row per candidate and one column per frozen field. For each candidate record:
  - **Identifier** — `prayer.profile.<namespace>.<name>.v<int>` placeholder until decision 3 is met; a concrete id only after source + reviewer acceptance, with `v1` as the first revision.
  - **Source** — primary/authority URL, access date, version, licence; no source → research note.
  - **Interpretation** — dated written interpretation, translated when the source is not in a working language.
  - **Scope** — geographic region and effective-date range **plus explicit non-scope**.
  - **Alternatives/dissent** — named legitimate alternatives; disagreement recorded as a policy fact, never a tolerance failure.
  - **Vectors** — fixture/golden ids and a before/after output comparison on representative dates/coordinates using the existing `docs/schemas/alfalaq.profile.valid.json` shape and `tests/Prayer/CalculationProfileTest.php` / `tests/Prayer/ProfileRegistryTest.php` conventions.
  - **Reviewers** — named independent domain reviewer and maintainer with roles; absent → research.
  - **Migration** — compatibility class (additive minor), changelog entry and migration note per P2 §9.2.

- [ ] **Step 2: Classify each candidate** under exactly one P2 §7 difference kind; mark any candidate indistinguishable from an existing 18-case preset as "extension recipe only". State explicitly that no new `CalculationMethod` case is introduced and that caller Fajr/Isha angles and adjustments still win over profile defaults.

- [ ] **Step 3: Run the record through the existing validator** (no new tool):

```bash
php tools/validate_governance_records.php --stdin "$(base64 -w0 docs/governance/profile-decision-record.md)"
vendor/bin/phpunit tests/Tools/GovernanceRecordTest.php --no-coverage
composer arch
```

## Task 3: Publish the process and sync docs (docs-only)

**Files:** `docs/user/calculation-methods.md` (canonical, no alternative), `docs/README.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Add a short published process summary** under `docs/user/` linking to — not duplicating — `docs/governance/profile-decision-record.md` and `docs/governance/adr-template.md`, stating that community rules need a source, dated interpretation, scope, dissent, vectors, independent reviewer and migration note, and that a rule without them stays a research note/extension recipe. Reuse canonical facts in `docs/applicability.md`, `docs/validation.md` and `docs/user/compatibility.md` rather than restating them.

- [ ] **Step 2: Add the map row in the same commit as the new page** (a dangling map link fails `ArchDocsTest::testDocsMapLinksResolve`):

```markdown
| [governance/profile-decision-record.md](governance/profile-decision-record.md) | P2.4 jurisprudence profile research record: eight-field governance gate and frozen id grammar | [user/calculation-methods.md](user/calculation-methods.md) |
```

- [ ] **Step 3: Add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md`**, regenerate the published page, then verify:

```bash
composer changelog
composer changelog:check
(cd docs_site && npm run build)
composer arch
```

## Task 4: Gates, commits and reviewer pass

- [ ] **Step 1: Narrow verification**

```bash
vendor/bin/phpunit tests/Tools/GovernanceRecordTest.php --no-coverage
vendor/bin/phpunit --group arch --no-coverage
composer changelog:check
composer validate --strict
```

- [ ] **Step 2: Full gate** — `composer ci` (95% coverage ratchet intact). This PR touches `tests/Tools/` but no `src/` or `tools/`; it changes no behavior and no numeric output.

- [ ] **Step 3: Commit** — keep the record, map row, published summary and changelog together:

```bash
git add docs/governance docs/user/calculation-methods.md docs/README.md CHANGELOG.md docs/user/changelog.md tests/Tools/GovernanceRecordTest.php
git commit -m "docs(profiles): freeze jurisprudence research and governance gate"
```

- [ ] **Step 4: Reviewer pass** — `al-falaq-reviewer` over `origin/main...HEAD`; fix actionable findings, especially an id frozen without a source/reviewer or a candidate that silently overrides caller adjustments.

## Reviewer pass

- [ ] Run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; resolve every actionable finding, then re-run `composer ci`.
- [ ] This is a docs/test-only PR: it does **not** touch `src/`, so do not apply the `release-readiness` label and do not force-run `composer mutation`. The sharded Infection workflow remains label-gated per AGENTS.md.
- [ ] Reviewer checks specifically: all eight fields present per record, any concrete id backed by an accepted source and named independent reviewer, no new `CalculationMethod` case, no silent override of caller adjustments, and no `src/` or inventory-row change.

## Exit checks (fresh-eyes self-review)

- [ ] The eight P3 §10 fields are present and the id grammar `prayer.profile.<namespace>.<name>.v<int>` is frozen; a changed rule/source/range requires a new revision.
- [ ] Concrete ids appear only if a primary source (access date/version/licence) and a named independent domain reviewer were accepted; otherwise the record is explicitly research/extension recipe and no id was invented.
- [ ] Every candidate is classified as one P2 §7 difference kind; no new `CalculationMethod` case, no silent override of caller adjustments or jurisdictional choices.
- [ ] No `src/` change, no warning/status/golden/wire-shape change, and `profile_id.community` / `profile_id.authority` stay `reserved` for PR 7.
- [ ] `docs/README.md` map row landed in the same commit as the new page; the existing validator rejects an incomplete record; docs-site build, `composer arch`, `composer changelog:check` and `composer ci` (95% ratchet) are green; no tag or version bump.
