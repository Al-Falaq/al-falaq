# Magnetism PR 1 — API Design Review and Contract Freeze Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Settle and freeze the exact public type names, constructor invariants, evaluation and heading schema shapes, and `CalculationSource` identity rules required by ADR v2 §6 before any implementation begins, and record the named domain reviewer's sign-off on the six ADR §6 review items.

**Architecture:** Documentation-only PR in `al-falaq/al-falaq`. It converts the accepted design spec (`docs/design/2026-12-28-geomagnetism-contract-and-model-placement.md`, §3–§4) into the concrete signatures and JSON property shapes that PR 2 implements. It changes no `src/`, schema, inventory row, warning code or status meaning. The accepted ADR (`governance.adr.magnetic-model-placement-and-extension.v2`) and the design spec remain authoritative on policy; this record freezes the API detail the ADR explicitly delegated to the API design review.

**Tech Stack:** Markdown records, `composer arch`, `al-falaq-reviewer`.

---

## Sources and scope

- Governing design: [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md) (§3, §4, §7 gate 1–2, §8, §9) and [accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md) (§1, §6, Migration, Reviewers).
- Delivery sequence: PR 1 → PR 2 (core contract) → PR 3 (kernel) → PR 4 (WMM2025 provider) → PR 5 (compatibility matrix and preview retirement).
- **Repository:** `al-falaq/al-falaq` only.
- **Branch:** `impl/magnetism-pr1-api-design-review`.
- **In scope:** `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` (new), `docs/README.md` (artifacts map row).
- **Out of scope:** any `src/`, `tests/`, `tools/`, `docs/schemas/`, inventory, `CHANGELOG.md`, version bump or tag; reviewing or inventing model-specific accuracy formulas or compass-zone thresholds (those belong to PR 4's admission record); implementing any provider.

## Decisions this plan locks

1. The review record is signed off for the ADR §6 six review items — units, NED signs, geodetic conversion, height datum, epoch semantics and the review rule for every model-specific accuracy statement — by the accepted ADR's named domain reviewer **Civil Aviation Authority of Malaysia (CAAM) & Airlines** and al-falaq reviewer **Azahari Zaman (azaharizaman@gmail.com), Core Maintainer**, with `al-falaq-reviewer` at this PR.
2. **Single normative API contract:** the record produced by Task 1 (`docs/artifacts/2026-12-28-geomagnetism-api-design-review.md`) is the one normative copy of the frozen public type names and signatures, constructor invariants, exact nested JSON payload shapes, and `CalculationSource` identity rules for PRs 2–5. This plan and the design spec do **not** duplicate those exact tables or key lists; they link to that record.
3. The normative contract preserves the scalar `magneticHeading(mixed $declinationEast)` signature, true-north `QiblaResult::direction` and `toArray()`, and removes the superseded v1 port/VO/method; core height validation stays finiteness-only.
4. No new warning code, status meaning, `unavailable` outcome or `applicability_status` key; `evaluator_source.version` may be `null` with the immutable model revision identifying the evaluator revision in that case.
5. Any later correction to the frozen API is made in the Task 1 record first, then propagated to PR 2's implementation and schemas in the same commit.

---

## Task 1: Write the API design review record

**Files:** `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` (new), `docs/README.md`

- [ ] **Step 1: Write the single normative record** — include (a) status (`accepted as the PR 2 implementation gate`, dated 2026-12-28) and links to ADR v2 and the design spec; (b) the six ADR §6 review items with explicit sign-off by CAAM & Airlines and Azahari Zaman, noting that model-specific accuracy/zone statements are signed off per admission record (PR 4); (c) the complete frozen public type table (names, signatures, constructor arguments and invariants) for the `Geomagnetism` context and Qibla integration, settling the public names and invariants from ADR v2 §1 and design spec §3 intent and listing preserved and removed v1 symbols; (d) `CalculationSource` identity rules, including the `null` evaluator-version identity rule, and the explicit rule that `GeomagneticEvaluation`'s constructor (not the shared `CalculationSource` factories) rejects blank or malformed UTF-8 `version`/`range` on nested `evaluatorSource`/`coefficientSource` so `toArray()` is always JSON-safe while valid strings serialize verbatim; (e) both exact JSON payload shapes with every nested key name and type enumerated, settling the shapes required by ADR v2 §6 and design spec §4 intent; (f) an explicit statement that no model-specific formulas or thresholds are frozen here. This record is the sole normative API copy for PRs 2–5.
- [ ] **Step 2: Add the docs map row** — add `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` to the Artifacts table in `docs/README.md` in the same commit (required by the docs-map editing rule in `docs/README.md`: "New contributor note: add it under `docs/` and add a row to this map").
- [ ] **Step 3: Verify links and gates**

```bash
composer arch
composer changelog:check
```

## Task 2: Gates, commit and reviewer pass

- [ ] **Step 1: Check every review item and named sign-off individually** (this artifact is an API design review record, not an eight-field ADR, so `tools/validate_governance_records.php` does not apply; an OR-pattern `rg` would pass with only one item present):

```bash
for term in 'units' 'NED signs' 'geodetic conversion' 'height datum' 'epoch semantics' 'accuracy statements' \
            'Civil Aviation Authority of Malaysia (CAAM) & Airlines' 'Azahari Zaman'; do
  rg -qF "$term" docs/artifacts/2026-12-28-geomagnetism-api-design-review.md || { echo "MISSING: $term"; exit 1; }
done
```

- [ ] **Step 2: Commit before the reviewer pass** — `al-falaq-reviewer` reviews `origin/main...HEAD`, which excludes uncommitted work; follow the reviewer with a commit for any fixes.

```bash
git add docs/artifacts/2026-12-28-geomagnetism-api-design-review.md docs/README.md
git commit -m "docs(design): freeze geomagnetism API design and reviewer sign-off"
```

- [ ] **Step 3: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; commit fixes for actionable findings, then re-run the reviewer against the updated range and re-run `composer arch`.

## Exit checks (fresh-eyes self-review)

- [ ] All six ADR §6 review items are explicitly signed off by the named domain reviewer (organization) and al-falaq reviewer (person).
- [ ] Every frozen name, constructor invariant, `CalculationSource` rule and JSON shape matches design spec §3–§4 and ADR v2 without contradiction.
- [ ] No model-specific formulas, thresholds or official vectors are invented or frozen.
- [ ] `composer arch` and `composer changelog:check` pass; no `src/`, schema, inventory or version change; no tag or GitHub Release.
