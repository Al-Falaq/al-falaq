# C3 — Published validation guide and tracking closure — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Publish the user-facing independent-validation guide, wire it into the docs site and contributor map, record the C3 work in the changelog, and correct tracking docs so the Release A validation gap is closed.

**Architecture:** C3 is documentation-only: a concise user page summarises the C2 evidence and honest gaps while the contributor contract remains canonical. Starlight wiring, cross-links, changelog regeneration and status-document corrections complete the closure. No source, test, golden, ledger or release artifact changes.

**Tech Stack:** Markdown docs, Starlight (Astro) site in `docs_site/`, Composer changelog sync, PHPUnit arch gates, PHPStan/CS/lint, Infection and bench gates.

**Spec:** `docs/design/2026-12-02-reference-validation-c3-docs-design.md` (commit `1975c2f`).

---

### Task 1: Published validation page and Starlight wiring

**Files:**
- Create: `docs/user/validation.md`
- Modify: `docs_site/astro.config.mjs:80-90`

- [ ] **Step 1: Create `docs/user/validation.md` with exactly this content**

```markdown
---
title: Independent Validation
description: How al-falaq checks its calculations against evidence outside the pinned implementation, and where the evidence runs out.
---

# Independent Validation

A golden test can tell you that this library still agrees with the Python port
it was derived from. It cannot tell you whether both are wrong in the same way.
Independent validation compares results against evidence authored outside that
lineage — a separately written implementation, a published table, an
observation report, or an authority's announcement. Pin parity is regression
protection, not independent evidence.

## What counts as evidence

Four kinds of source can carry independent evidence: a separately authored
reference implementation, a published timetable with a named edition and zone,
a documented observation report, and an authority announcement of a policy
fact. Each vector must state its source, licence, date, tolerance and how to
interpret it. A `pin_parity` vector never counts, however many rows it has.

## Accepted family: Qibla

The one accepted independent family compares our ellipsoidal Qibla geodesy with
Karney's published *Test set for geodesics* (Zenodo v1, 2010-09-12, DOI
`10.5281/zenodo.32156`, licence `CC0-1.0`). A reviewed subset is checked in with
a verified SHA-256 digest, and two inverse vectors compare direction to
1e-9 degree and distance to 0.001 m through the same geodesic seam the library
already uses. The test set predates the pinned port and the derivation runs
from the published source to the pin, never the other way around.

## Honest gaps

### Prayer

No independent published timetable was accepted. Timetables that were found are
either licence-restricted or dynamically rendered, method descriptions state
angles rather than dated per-marker times, and deriving expected times from our
own methods would be circular.

### Moon

No observation report was accepted. Sighting reports are observer-, weather-
and convention-dependent; the available sources were narrative, restricted, or
lacked the geometry and provenance needed to compare a criterion result.

### Hijri

No published authority month-start table was accepted. Sources were current-
month-only, tertiary summaries without archived month-by-month starts, or
lacked a redistribution decision and validity range. A one-day disagreement
with an authority is a policy difference, not a tolerance to widen.

## Why the gaps stay visible

A no-source finding is reported separately and never counts as a pass. A later
leg may replace a gap only with reviewed evidence — source identity, licence,
version and access date, derivation note and a stable locator — recorded in a
new ledger revision and ADR. Widening a tolerance needs the same treatment.

## Read more

- [Contributor validation contract](https://github.com/Al-Falaq/al-falaq/blob/main/docs/validation.md)
- [Checked-in validation ledger](https://github.com/Al-Falaq/al-falaq/blob/main/tests/Goldens/validation-ledger.json)
- [C2 reference evidence ADR](https://github.com/Al-Falaq/al-falaq/blob/main/docs/artifacts/2026-12-01-reference-evidence-adr.md)
- [C1 validation gaps ADR](https://github.com/Al-Falaq/al-falaq/blob/main/docs/artifacts/2026-12-01-validation-gaps-adr.md)
- [Independent validation design spec](https://github.com/Al-Falaq/al-falaq/blob/main/docs/design/2026-12-01-independent-reference-validation.md)
- [Citations](citations/)
```

- [ ] **Step 2: Add the Starlight sidebar entry**

In `docs_site/astro.config.mjs`, insert this entry between the "Applicability" block (ends with `link: '/applicability/'` at lines 83-86) and the "Qibla Direction" block (lines 87-90):

```js
        {
          label: 'Validation',
          link: '/validation/',
        },
```

- [ ] **Step 3: Verify the docs build resolves the new page**

Run: `cd docs_site && npm run build`
Expected: build completes with no broken-link error for `/validation/`. If the
build reports a missing page or broken link, fix the sidebar path or frontmatter
before continuing.

- [ ] **Step 4: Commit**

```bash
git add docs/user/validation.md docs_site/astro.config.mjs
git commit -m "docs: publish the independent validation guide"
```

---

### Task 2: Contributor map, citations and migration cross-links

**Files:**
- Modify: `docs/README.md:32,44`
- Modify: `docs/user/citations.md:60-66` (before `## Lineage`)
- Modify: `docs/user/migration.md:128-132`

- [ ] **Step 1: Replace the C3 placeholder in the contributor map**

In `docs/README.md`, replace line 32:

```
| [validation.md](validation.md) | independent reference-validation ledger, source categories and tolerances | user/validation.md (published in C3) |
```

with:

```
| [validation.md](validation.md) | independent reference-validation ledger, source categories and tolerances | [user/validation.md](user/validation.md) |
```

- [ ] **Step 2: Link the C3 plan in the design-spec row**

In the `2026-12-01-independent-reference-validation.md` row of `docs/README.md`
(line 44), replace the closing `... (independent families and honest no-source
findings, landed). |` with:

```
... (independent families and honest no-source findings, landed) and [C3 plan](plans/2026-12-02-reference-validation-c3-docs.md) (published guide and closure). |
```

Keep the rest of that row intact.

- [ ] **Step 3: Add the validation source to the published citations page**

In `docs/user/citations.md`, insert this section immediately before `## Lineage`:

```markdown
## Independent validation sources

- **GeographicLib *Test set for geodesics*, Charles F. F. Karney (Zenodo v1,
  2010-09-12, DOI `10.5281/zenodo.32156`, SPDX `CC0-1.0`, accessed 2026-12-01).**
  The independently authored Qibla comparison set behind our published
  validation guide. A reviewed subset is checked in with a verified SHA-256
  digest; Prayer, Moon and Hijri have [ADR-backed no-source findings](https://github.com/Al-Falaq/al-falaq/blob/main/docs/artifacts/2026-12-01-reference-evidence-adr.md)
  rather than fabricated vectors. See [Independent Validation](validation/).
```

- [ ] **Step 4: Add a See also link in the migration page**

In `docs/user/migration.md`, append this bullet after the existing "Framework
Integration" bullet under `## See also`:

```markdown
- [Independent Validation](validation/) — what is checked against evidence outside the pinned implementation
```

Do not add a version section.

- [ ] **Step 5: Rebuild the docs site**

Run: `cd docs_site && npm run build`
Expected: successful build with no broken links.

- [ ] **Step 6: Commit**

```bash
git add docs/README.md docs/user/citations.md docs/user/migration.md
git commit -m "docs: map and cross-link the published validation guide"
```

---

### Task 3: Changelog entry and tracking closure

**Files:**
- Modify: `CHANGELOG.md:8-23` (under `## [Unreleased]`, `### Added`)
- Regenerate: `docs/user/changelog.md`
- Modify: `CONTEXT.md:47-51`, `AGENTS.md:24-28`

- [ ] **Step 1: Add the changelog entry**

In `CHANGELOG.md`, append this bullet at the end of the `### Added` block under
`## [Unreleased]` (after the C2 bullet, before `### Changed`):

```markdown
- Independent reference validation closure (C3): a published user guide summarising the accepted Qibla family and the ADR-backed no-source findings for Prayer, Moon and Hijri, wired into the docs site, citations and contributor map. This closes the P0.3 validation gap; no calculation result, golden vector, ledger schema or public API changed.
```

- [ ] **Step 2: Regenerate the published changelog**

Run: `composer changelog && composer changelog:check`
Expected: `docs/user/changelog.md` updated; check exits 0. Never hand-edit the
generated page.

- [ ] **Step 3: Correct CONTEXT.md tracking wording**

In `CONTEXT.md`, replace lines 47-51:

```
runtime dependency. `0.4.0` is prepared as the release that completes
Release A — no tag or push yet. Still deferred: P0.3 (validation ledger), P1.1
locale, P1.2 civil-time/DST, P1.3 official datasets, P1.6 JSON Schema, and
P2.x configurable models, observation reports, magnetic model and caches.
See `docs/applicability.md` (canonical facts) and `docs/plans/` for detail.
```

with:

```
runtime dependency. `v0.4.0` is tagged and completes the applicability half of
Release A. P0.3 (independent reference validation) landed via C1–C3: the
checked-in ledger, one independent Qibla family and ADR-backed no-source
findings for Prayer, Moon and Hijri, plus the published validation guide; the
Release A validation gap is closed. Still deferred: P0.4 (architecture gap
audit), P2.6 (compatibility/deprecation policy and generated API inventory),
P1.1 locale, P1.2 civil-time/DST, P1.3 official datasets, P1.6 JSON Schema, and
P2.x configurable models, observation reports, magnetic model and caches.
See `docs/applicability.md` (canonical facts), `docs/validation.md`
(contributor validation contract) and `docs/plans/` for detail.
```

- [ ] **Step 4: Correct AGENTS.md tracking wording**

In `AGENTS.md`, replace lines 24-28:

```
guide; `0.4.0` is prepared as the release that completes Release A (awaiting
tag). Frozen constraints for this work: schema `1.1` (additive — consumers
must ignore unknown keys), no new warning codes or status meanings, no clock
read or I/O inside the domain, and a `php`-only runtime `require`. P0.3 and the
P1/P2 programmes remain deferred. Canonical facts: `docs/applicability.md`.
```

with:

```
guide; `v0.4.0` is tagged. Frozen constraints for this work: schema `1.1`
(additive — consumers must ignore unknown keys), no new warning codes or status
meanings, no clock read or I/O inside the domain, and a `php`-only runtime
`require`. P0.3 landed via C1–C3 (validation ledger, one independent Qibla
family, three ADR-backed gaps and the published guide), closing the Release A
validation gap. P0.4, P2.6 and the P1/P2 programmes remain deferred. Canonical
facts: `docs/applicability.md`; validation contract: `docs/validation.md`.
```

- [ ] **Step 5: Commit**

```bash
git add CHANGELOG.md docs/user/changelog.md CONTEXT.md AGENTS.md
git commit -m "docs: record C3 validation closure in changelog and tracking"
```

---

### Task 4: Full exit-gate verification

**Files:** none (verification only)

- [ ] **Step 1: Docs and code gates**

Run: `composer validate --strict && composer ci && composer arch`
Expected: all pass; `changelog:check` in sync; arch API-reference gate green.

- [ ] **Step 2: Docs site build**

Run: `cd docs_site && npm run build`
Expected: successful build; no broken `/validation/` link.

- [ ] **Step 3: Longer gates from the design exit gate**

Run: `composer mutation`
Expected: MSI ≥ 85, no lowered floor.
Run: `composer bench`
Expected: tripwires green, no threshold changes.

- [ ] **Step 4: Scope audit**

Run:
```bash
git diff --stat 1975c2f..HEAD
git status --short
```
Expected: only the files listed in Tasks 1–3 changed since the spec commit; no
`src/`, test, golden, ledger, `docs_site/versions.json`, versioned docs or
release artifact in the diff; working tree clean.

---

## Self-review checklist (completed)

- Spec §2 decisions → Tasks 1–3; §3.1 page → Task 1 Step 1; §3.2 site wiring →
  Tasks 1–2; §3.3 map/changelog → Tasks 2–3; §3.4 tracking → Task 3 Steps 3–4;
  §5 gates → Task 4; §6 criteria → Task 4 Step 4 plus Task 1/2 verification.
- No placeholders: every content-bearing step includes the complete Markdown or
  exact replacement text; every verification step has a command and expected
  output.
- Consistency: `/validation/` sidebar link matches `docs/user/validation.md`;
  absolute GitHub links match the convention in `docs/user/applicability.md`;
  `composer changelog` is the only writer of `docs/user/changelog.md`.
