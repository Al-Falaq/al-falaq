# Release C PR 8 — Discoverability and Governance Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publish a dated, reproducible "why al-falaq" comparison and a versioned governance decision-record template covering source, interpretation, scope, dissent, vectors, reviewers and migration.

**Architecture:** Documentation-only. Contributor pages under `docs/` are canonical; published pages under `docs/user/` summarize and link. The governance template is a checked-in Markdown file with a validation command that rejects a record missing a required field; no code, warning code or status meaning changes.

**Tech Stack:** Markdown, Starlight docs site, PHP CLI validator.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 8 row).
- Governing design: P3 spec §8, §10; report items 21 and 23; decision 4.
- **Repository:** `al-falaq/al-falaq` docs only. No external repo is edited. The comparison cites `al-falaq/laravel`, `al-falaq/locale` and `al-falaq/hijri-data-saudi` by repository where their capabilities are listed; governance records reference those repos' owners.
- **In scope:** `docs/comparison.md`, `docs/user/why-al-falaq.md`, `docs/governance/adr-template.md`, `docs/governance/README.md`, `tools/validate_governance_records.php`, docs-map and site config rows, changelog.
- **Out of scope:** new profiles/datasets, code, warning/status changes, superiority claims, stale competitor numbers.

**Branch:** `impl/release-c-pr8-discoverability-governance`.

## Decisions this plan locks

1. Every comparison row has a source URL, an access date, a version pin and a reproducible basis (published test or primary doc); a row without all four is deleted rather than softened.
2. The comparison states limitations from `docs/applicability.md` and `docs/validation.md`; it never claims universal correctness.
3. A governance record is valid only with all eight fields: identifier, source, interpretation, scope, alternatives/dissent, vectors, reviewers, migration.
4. A record that changes policy meaning needs an independent domain reviewer plus a maintainer; routine code review is not a substitute.
5. Missing evidence means "extension recipe" or "research", never an official core profile.

## File structure

Create:
- `docs/comparison.md`
- `docs/user/why-al-falaq.md`
- `docs/governance/adr-template.md`
- `docs/governance/README.md`
- `tools/validate_governance_records.php`
- `tests/Tools/GovernanceRecordTest.php`

Modify: `docs/README.md`, `docs_site/astro.config.mjs`, `CHANGELOG.md`, `docs/user/changelog.md` (generated).

---

## Task 1: Test-first the governance validator

**Files:** `tests/Tools/GovernanceRecordTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Tools;

use PHPUnit\Framework\TestCase;

final class GovernanceRecordTest extends TestCase
{
    public function testTemplateContainsAllEightRequiredFields(): void
    {
        $template = (string) file_get_contents(__DIR__ . '/../../docs/governance/adr-template.md');

        foreach (['Identifier', 'Source', 'Interpretation', 'Scope', 'Alternatives / dissent', 'Vectors', 'Reviewers', 'Migration'] as $field) {
            self::assertStringContainsString($field, $template);
        }
    }

    public function testValidatorRejectsARecordMissingDissent(): void
    {
        $record = "# Sample decision\n\nIdentifier: prayer.profile.example.namespace.v1\nSource: primary\nInterpretation: dated\nScope: MY, 2026\nVectors: test id\nReviewers: domain + maintainer\nMigration: minor\n";
        $result = shell_exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1');

        self::assertStringContainsString('Alternatives / dissent', (string) $result);
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Tools/GovernanceRecordTest.php --no-coverage
```

Expected: FAIL — template/validator absent.

## Task 2: Implement the template and validator

**Files:** `docs/governance/adr-template.md`, `docs/governance/README.md`, `tools/validate_governance_records.php`

- [ ] **Step 1: Add the template with the eight frozen fields**

````markdown
# Policy decision record

| Field | Value |
|---|---|
| Identifier | `prayer.profile.<namespace>.<name>.v<int>` or `hijri.dataset.<family>.<authority>.v<int>` |
| Source | Primary/authority URL, access date, version, licence |
| Interpretation | Dated written interpretation (and translation, if needed) |
| Scope | Geographic + effective-date scope and explicit non-scope |
| Alternatives / dissent | Legitimate alternatives; disagreement is a policy fact |
| Vectors | Fixture/golden ids, before/after output comparison |
| Reviewers | Independent domain reviewer + maintainer, named with roles |
| Migration | Compatibility class, changelog entry, migration note |

When a field cannot be filled, the proposal is an extension recipe or research — not an official core profile.
````

- [ ] **Step 2: Add the validator**

```php
<?php

declare(strict_types=1);

// tools/validate_governance_records.php
$required = [
    'Identifier',
    'Source',
    'Interpretation',
    'Scope',
    'Alternatives / dissent',
    'Vectors',
    'Reviewers',
    'Migration',
];

$stdin = $argv[2] ?? '';
$record = base64_decode($stdin, true);

if ($record === false) {
    fwrite(STDERR, "Invalid base64 input.\n");
    exit(1);
}

$missing = array_values(array_filter($required, static fn(string $field): bool => ! str_contains($record, $field)));

if ($missing !== []) {
    fwrite(STDERR, 'Missing governance fields: ' . implode(', ', $missing) . "\n");
    exit(1);
}

echo "governance record OK\n";
```

- [ ] **Step 3: Run and commit**

```bash
vendor/bin/phpunit tests/Tools/GovernanceRecordTest.php --no-coverage
composer lint && composer stan
git add docs/governance tools/validate_governance_records.php tests/Tools/GovernanceRecordTest.php
git commit -m "docs(governance): add decision-record template and validator"
```

## Task 3: Write the comparison page

**Files:** `docs/comparison.md`, `docs/user/why-al-falaq.md`

- [ ] **Step 1: Add the contributor comparison**

Include a dated matrix with these dimensions only: offline vs hosted, deterministic explicit instants vs clock-driven, method/profile extensibility, provenance/auditability, calendar coverage and status, precision and known limitations, licence and runtime dependencies. Every competitor row carries a source URL, access date and version. Add a `## Known limitations` section that names the bounded UQ/MABIMS spans, ΔT calibration `2005..2050` with extrapolation, deterministic seed labels `en`/`ar`/`fa` in `al-falaq/locale`, and no built-in magnetic model. Link, do not duplicate, `docs/applicability.md`, `docs/validation.md`, `docs/provenance.md` and `docs/user/compatibility.md`.

- [ ] **Step 2: Add the published summary** — a short user page with the same dimensions, links to the contributor matrix, and the limitations section; wire it into `docs_site/astro.config.mjs`.

- [ ] **Step 3: Add docs-map rows and changelog**

In the **same commit** that creates `docs/comparison.md`, `docs/user/why-al-falaq.md` and `docs/governance/`, add these rows to `docs/README.md`:

```markdown
| [comparison.md](comparison.md) | dated, sourced "why al-falaq" dimension comparison and known limitations | [user/why-al-falaq.md](user/why-al-falaq.md) |
| [governance/](governance/) | versioned policy decision-record template and reviewer process | — |
```

Do not add a row before its target exists: `ArchDocsTest::testDocsMapLinksResolve` resolves every `.md` link in the map and fails while the target is absent. Add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md`; then `composer changelog`. Commit the pages, the map rows and the changelog together (`git add docs/comparison.md docs/user/why-al-falaq.md docs/governance docs/README.md docs_site/astro.config.mjs CHANGELOG.md docs/user/changelog.md`).

## Task 4: Gates and reviewer pass

```bash
(cd docs_site && npm run build)
composer lint && composer cs && composer stan && composer test-unit && composer arch
composer changelog:check && composer validate --strict
composer ci
```

`composer validate:references` checks golden-source digests, not Markdown links;
use the docs-site build for documentation verification.

Run `al-falaq-reviewer` over `origin/main...HEAD`; fix actionable findings (especially unsupported superiority claims and stale citations).

## Exit checks

- [ ] Every comparison row has source, access date, version and reproducible basis.
- [ ] Limitations are stated and no universal-correctness claim exists.
- [ ] Governance validator rejects an incomplete record; all eight fields are documented.
- [ ] No code/warning/status/golden change; docs map, site config and changelog agree.
- [ ] The three existing first-party repos are named only where their capabilities/owners are referenced.
