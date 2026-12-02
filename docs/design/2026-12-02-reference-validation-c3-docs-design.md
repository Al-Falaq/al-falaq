# C3 — Published validation guide and Release A tracking closure

Date: 2026-12-02
Status: approved for implementation
Programme: Workstream C (P0.3 independent reference validation), final leg after C1 and C2

## 1. Context

C1 landed the checked-in ledger (`tests/Goldens/validation-ledger.json`), the
frozen source/tolerance/vector vocabulary and the offline comparison harness.
C2 landed one reviewed independent family (Qibla from GeographicLib's published
geodesic test set), explicit ADR-backed no-source findings for Prayer, Moon and
Hijri, and the contributor contract `docs/validation.md`. The design spec is
`docs/design/2026-12-01-independent-reference-validation.md` (§12 defines C3;
§12's exit gate requires docs build and API-reference gate green, full
CI/mutation/bench green, and the Release A validation gap closed). The C2
handoff (`docs/handoffs/2026-12-01-reference-validation-c2-handoff.md`) states
C3 owns `docs/user/validation.md`, Starlight wiring, migration/citations edits
and Release A closure, and must not reopen the ledger vocabulary or invent
vectors.

Current state: `docs/user/validation.md` does not exist; `docs/README.md:32`
still carries the placeholder "user/validation.md (published in C3)"; the
Starlight sidebar has no Validation entry; `CONTEXT.md:48` and `AGENTS.md:27-28`
still say P0.3 is deferred even though C1/C2 landed.

## 2. Decisions

1. **Docs/tracking only.** "Close the Release A validation gap" means correcting
   the tracking docs to record P0.3 (C1–C3) as landed. No release tag, version
   bump, versioned snapshot, `versions.json` change or new dated release header.
2. **Concise trust-oriented published page.** Summarize what independent
   validation means, name the one accepted family, state the three honest gaps,
   and link to the contributor contract/ledger/ADRs. Do not duplicate the
   contributor matrix, tolerance vocabulary, report format or maintainer
   commands.
3. **Single feature branch with the established flow:** spec → plan →
   subagent-driven implementation with spec/code-quality reviews → final review
   → PR → merge → branch deletion.
4. **No code or numeric change.** `src/`, golden CSVs, the ledger schema, warning
   codes, status meanings and the public API are untouched. P0.4 and P2.6 stay
   deferred as the design requires.

## 3. Components and file responsibilities

### 3.1 New published page — `docs/user/validation.md`

Starlight frontmatter (`title: Independent Validation`, a `description`), then:

- Opening: a computed answer can be checked against the numbers of the Python
  pin, but that only detects drift between two implementations that may share
  the same mistake. Independent validation compares against evidence authored
  outside that lineage.
- **What counts as independent evidence:** briefly name the contributor
  categories (a separately authored implementation, a published timetable,
  an observation report, an authority announcement) and note pin parity never
  counts. Link to the contributor contract with an absolute GitHub URL
  (`https://github.com/Al-Falaq/al-falaq/blob/main/docs/validation.md`), the
  same convention `docs/user/applicability.md` uses for the applicability
  matrix. Relative `../` links into the contributor tree do not resolve in the
  published Starlight build.
- **Accepted family — Qibla:** the GeographicLib *Test set for geodesics*,
  Charles F. F. Karney, Zenodo v1, published 2010-09-12, DOI
  `10.5281/zenodo.32156`, SPDX `CC0-1.0`, SHA-256
  `31d376e8158f7af26277d887d7a1e7726e14d172db5a848a1730dd4886ab6121`.
  Two checked-in inverse vectors compare direction (1e-9 degree) and distance
  (0.001 m) through the same stable geodesic seam the library already uses.
  The source predates and is independent of the pin (derivation runs source →
  pin, never pin → source).
- **Honest gaps — Prayer, Moon, Hijri:** one short paragraph each explaining
  why no adequate source was accepted, linking to
  `docs/artifacts/2026-12-01-reference-evidence-adr.md`. Prayer: accessible
  timetables are licence-restricted or dynamic, method descriptions are not
  dated per-marker tables, deriving values from our own methods would be
  circular. Moon: observation reports are observer/weather/convention
  dependent and none supplied machine-readable geometry with full provenance.
  Hijri: no archived authority month-start table with redistribution decision
  and validity range; one-day disagreements are policy differences, not
  tolerance issues.
- **Why the gaps stay visible:** a no-source finding is reported separately and
  never counts as a pass; widening a tolerance or accepting a new source needs
  reviewed evidence and a new/ amended ADR.
- **Where to look next:** links to the contributor contract, the checked-in
  ledger and the two ADRs (gaps and evidence). No commands, no tolerance table.

### 3.2 Site wiring

- `docs_site/astro.config.mjs`: add a sidebar entry `{ label: 'Validation',
  link: '/validation/' }` immediately after the Applicability entry, before
  Qibla Direction. This groups it with the other trust/validity pages.
- `docs/user/migration.md`: add a "See also" bullet linking to the validation
  page. Do not add a version section — C has no release bump.
- `docs/user/citations.md`: add a short "Independent validation sources"
  subsection near the end (before "Lineage") citing the GeographicLib test set
  with DOI, licence and access date 2026-12-01, and noting the three contexts
  have ADR-backed gaps. Do not duplicate the whole evidence ADR.

### 3.3 Contributor map and changelog

- `docs/README.md`: replace the placeholder in the validation row with
  `[user/validation.md](user/validation.md)`; add the C3 plan to the design
  spec row alongside the C1/C2 plan links.
- `CHANGELOG.md`: add an `### Added` entry under `## [Unreleased]` describing
  the published validation guide and the closed P0.3 validation gap, with no
  API/numeric change. Regenerate `docs/user/changelog.md` with
  `composer changelog`; never hand-edit the generated page.

### 3.4 Tracking closure

- `CONTEXT.md`: replace "Still deferred: P0.3 (validation ledger)…" with an
  accurate statement that P0.3 landed via C1–C3 (ledger, one independent Qibla
  family, three ADR-backed gaps, published user guide) and that P0.4 and P2.6
  remain deferred before Release A is formally complete.
- `AGENTS.md`: update the corresponding status sentence so the harness context
  no longer says P0.3 is deferred; keep the rest of the project overview intact.

## 4. Data flow and boundaries

`docs/validation.md` stays the canonical contributor contract for categories,
tolerances, commands and the matrix. The published page is a summary that links
to it and to the ADRs/ledger; if prose differs, the contributor contract wins.
No new source is accepted, no vector is created, no ledger vocabulary reopened,
and no `tests/Goldens/*.csv` re-pinned. The JAKIM e-Solat golden added in the
same release cycle is a drift-gated golden, not independent validation evidence,
and must not be presented as such.

## 5. Error handling and verification

- Broken relative links or a missing sidebar target are caught by the docs
  build: `cd docs_site && npm run build`.
- `composer arch` enforces the API-reference gate and doc-shape rules.
- `composer ci` (lint, cs, stan, changelog:check, test) and `composer
  changelog:check` must pass.
- Exit-gate evidence from the design: `composer mutation` (MSI ≥ 85) and
  `composer bench` must remain green; no floor, baseline or tripwire changes.
- `composer validate --strict` must pass after the changelog edits.

## 6. Acceptance criteria

1. `docs/user/validation.md` exists, is linked from the Starlight sidebar at
   `/validation/`, and contains no commands, tolerance matrix or duplicated
   provenance table.
2. The accepted Qibla family and all three no-source gaps are described with
   correct source identity, DOI, licence, digest and ADR links.
3. `docs/README.md` no longer says the user page is "published in C3"; the C3
   plan is linked; `docs/user/citations.md` and `docs/user/migration.md` link
   the new page/source.
4. `CONTEXT.md`/`AGENTS.md` record P0.3 as landed and P0.4/P2.6 as deferred.
5. `CHANGELOG.md` has a C3 entry and `docs/user/changelog.md` is regenerated.
6. All gates in §5 pass; no `src/`, test, golden, ledger or release artifact
   changed.

## 7. Out of scope

- P0.4 architecture gap audit, P2.6 compatibility/deprecation policy and
  generated API inventory.
- Any release tag, push to a release branch, GitHub Release, `versions.json`
  or versioned `docs/user/v0.*/` snapshot.
- New validation vectors, tolerance changes, source acceptance, ledger schema
  changes, or rewriting the contributor/ADR records.
- CI workflow changes and any P1/P2/P3 work.
