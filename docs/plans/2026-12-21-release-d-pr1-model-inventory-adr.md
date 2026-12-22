# Release D PR 1 — Model Inventory ADR Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Freeze the Release D model-inventory ADR and transcribe every solar, atmospheric and ΔT model constant, unit and validity statement into the existing contributor pages, fixing the concrete model source ids and the ΔT revision id that PR 2 must implement — with no `src/` change and no numeric change.

**Architecture:** A docs-only ADR records the inventory and the immutable identities; the three existing contributor pages gain a short "Model constants, units and validity" section that mirrors the ADR, so code and docs share one vocabulary. The ADR is the hard gate for PR 2: no implementation may start before it merges. No generated inventory, CHANGELOG entry, workflow, tag or `src/` file is touched here.

**Tech Stack:** Markdown only. The executable spec is `composer arch` (`ArchDocsTest::testDocsMapLinksResolve`) plus the full `composer ci` gate; no new test file is added.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 1 row; gate section; dependency `1 → 2 → 3`).
- Governing design: `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md` §4 (P2.1 frozen design), §10 (reserved identifier register), §11–§13 (sequencing, verification, acceptance); companion design record `docs/design/2026-12-21-release-d-advanced-astronomy.md`.
- **Repositories:** `al-falaq/al-falaq` only (docs). Named by identity but **not** edited here: `al-falaq/magnetic-declination` (PR 5), `al-falaq/laravel`, `al-falaq/locale`, `al-falaq/hijri-data-saudi`.
- **In scope:** one ADR at the exact path `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md`; an inventory section in each of `docs/prayer.md`, `docs/moon.md`, `docs/hijri.md`; the `docs/README.md` artifacts row for the ADR; cross-links from the ADR to those three pages.
- **Out of scope:** `src/`, `tests/`, `tools/`, `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `docs/user/api-reference.md`, `CHANGELOG.md`, `docs/user/changelog.md`, workflows, tags, any numeric or behavioral change.

**Branch:** `impl/release-d-pr1-model-inventory-adr`.

## Decisions this plan locks

1. The ADR page path is exactly `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md`. It is a point-in-time artifact: it is never rewritten in place; later changes are new artifacts or a CHANGELOG entry.
2. The id grammars are frozen as documented in P2 §10/§4: refraction models are `solar.refraction.<model>`, horizon dip is the single id `solar.horizon-dip`, solar-radius conventions are `solar.radius.<convention>`. The baseline values that reproduce today's defaults are frozen as `solar.refraction.standard` (the existing `refraction_model=standard` assumption), `solar.horizon-dip` and `solar.radius.standard`. Any further concrete id must be added by an ADR amendment, never invented in an implementation PR.
3. The ΔT revision id is exactly `moon.delta-t.espenak-2005-2050.v1` for the existing polynomial source `moon.delta-t.espenak-2005-2050` with computational range `2005..2050`. A different table or range gets a new `moon.delta-t.<model>.v<int>` id; it is not silently substituted.
4. No number changes in this PR. Constants are transcribed from the three pages verbatim; where a page is silent or the sources disagree, the ADR records an explicit "documented gap / no source" row rather than supplying a value.
5. Assumption vocabulary is reused, not renamed: `refraction_model`, `pressure_hpa`, `temperature_c`, `horizon_dip_deg`, `solar_radius_arcmin` are the existing scalar keys. New keys are additive-only and are introduced by PR 2/PR 3; envelope schema `1.1` does not move.
6. No new warning code or `CalculationStatus` meaning. Extrapolation stays `ModelApplicability::extrapolated`; no-result stays a typed exception; `unavailable` remains a rejected-input documentation state only.
7. PR 2 cannot start until this ADR is merged; its inventory flips must use exactly the ids frozen here with `shipped_in: "v0.8.0"`.
8. The `docs/README.md` artifacts row for the ADR lands in the **same commit** as the ADR page, because `ArchDocsTest::testDocsMapLinksResolve` resolves every map target and fails on a dangling link.

---

## Task 1: Inventory the constants read-only

**Files:** none created; working notes only.

- [ ] **Step 1: Extract every constant, unit and validity statement**

```bash
grep -nE 'refraction|pressure|temperature|horizon|dip|radius|delta|ΔT|TT|UTC|2005|2050|valid|range|arcmin|degree|hPa|obliquity|epoch' docs/prayer.md docs/moon.md docs/hijri.md
```

Record, per page, a table with columns `constant | value as documented | unit | validity / range | source cited on page`. Cover at minimum: solar position model and its epoch, the standard refraction correction and its `1010 hPa / 10 °C` assumptions, horizon dip, solar radius in arcmin, the Espenak ΔT polynomial and its `2005..2050` span (TT−UT1, seconds), Hijri tabular cycle constants, Umm al-Qura table span, MABIMS criteria thresholds. Do not compute, correct or round anything.

- [ ] **Step 2: Mark the gaps** — for each constant missing from a page or lacking a source citation, add a row `no source / documented gap` in the ADR. These rows are what PR 8 (validation evidence) later fills; do not invent an authority here.

## Task 2: Write the ADR (docs-map row as the executable spec)

**Files:** create `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md`; modify `docs/README.md`.

- [ ] **Step 1: Add the map row first and prove it fails**

Append to the Artifacts table in `docs/README.md`:

```
| [2026-12-21-release-d-model-inventory-adr.md](artifacts/2026-12-21-release-d-model-inventory-adr.md) | Release D ADR: model constants/units/validity inventory and frozen refraction, horizon-dip, radius and ΔT-revision ids; gates PR 2 |
```

```bash
composer arch
```

Expected: FAIL — `ArchDocsTest::testDocsMapLinksResolve` reports the missing target. This is the documentation analogue of a red test.

- [ ] **Step 2: Write the ADR page** with these fixed headings: `Status` (accepted, point-in-time), `Scope`, `Inventory — prayer.md`, `Inventory — moon.md`, `Inventory — hijri.md`, `Frozen identities`, `Assumption vocabulary`, `Open gaps / no-source findings`, `Consequences for PR 2`, `Alternatives rejected`. The `Frozen identities` section states, verbatim, `solar.refraction.<model>`, `solar.horizon-dip`, `solar.radius.<convention>`, `solar.refraction.standard`, `solar.radius.standard`, `moon.delta-t.espenak-2005-2050.v1`, `dataset_id.delta_t`, and the reuse of `moon.delta-t.espenak-2005-2050` with range `2005..2050`. Link back to the three contributor pages and to P2 §4/§10.

- [ ] **Step 3: Prove green and commit the page with its row**

```bash
composer arch
git add docs/artifacts/2026-12-21-release-d-model-inventory-adr.md docs/README.md
git commit -m "docs(artifacts): freeze Release D model-inventory ADR"
```

Expected: `composer arch` green; page and map row are in the same commit.

## Task 3: Transcribe the inventory into the three contributor pages

**Files:** modify `docs/prayer.md`, `docs/moon.md`, `docs/hijri.md`.

- [ ] **Step 1: Add one "Model constants, units and validity" section to each page** — a compact table sourced from Task 1, with a sentence pointing to the ADR as the owner of the ids. Prayer page: solar/refraction/horizon/radius inputs and their units. Moon page: ΔT source, range, time scales (UTC instants vs TT ephemeris), criterion thresholds and their units. Hijri page: tabular cycle, table spans, MABIMS thresholds. Add no new number and no new warning/status vocabulary.
- [ ] **Step 2: Cross-check that the three tables match the ADR tables exactly**

```bash
grep -c 'solar.refraction\|solar.horizon-dip\|solar.radius\|moon.delta-t.espenak-2005-2050.v1' docs/artifacts/2026-12-21-release-d-model-inventory-adr.md docs/prayer.md docs/moon.md docs/hijri.md
composer arch
```

- [ ] **Step 3: Commit the documentation**

```bash
git add docs/prayer.md docs/moon.md docs/hijri.md
git commit -m "docs(prayer,moon,hijri): inventory model constants, units and validity"
```

## Task 4: Verify and hand off the gate

- [ ] **Step 1: Narrow gates, then the full gate**

```bash
composer arch
composer validate --strict
composer ci
```

`composer ci` keeps the 95% coverage ratchet intact; no coverage floor is lowered and no baseline is added.

- [ ] **Step 2: Record the gate in the ADR's `Consequences for PR 2` section only if a finding requires it** (do not rewrite the frozen ids), amend the same commit if still open, and run `al-falaq-reviewer` over `origin/main...HEAD`.

## Verification (final)

```bash
composer arch
composer validate --strict
composer ci
```

Expected: green; docs map resolves; no `src/`, generated inventory, CHANGELOG or numeric change in `git diff origin/main...HEAD`.

## Commit messages

- `docs(artifacts): freeze Release D model-inventory ADR`
- `docs(prayer,moon,hijri): inventory model constants, units and validity`

## Reviewer pass

Run the read-only `al-falaq-reviewer` over `origin/main...HEAD` and fix actionable findings before merge. This PR touches only `docs/`, so **do not** apply the `release-readiness` label and **do not** run the mutation gate; mutation remains label-gated in `.github/workflows/mutation.yml`. No `al-falaq-reviewer` finding may silently change a frozen id — an id change requires a new ADR.

## Exit checks (fresh-eyes self-review)

- [ ] ADR exists at the exact frozen path and its `docs/README.md` row landed in the same commit.
- [ ] Every model constant, unit and validity statement in `docs/prayer.md`, `docs/moon.md` and `docs/hijri.md` is inventoried; gaps are recorded as gaps, not filled with invented values.
- [ ] `solar.refraction.<model>`, `solar.horizon-dip`, `solar.radius.<convention>`, `solar.refraction.standard`, `solar.radius.standard` and `moon.delta-t.espenak-2005-2050.v1` are stated verbatim; the ΔT range is `2005..2050`.
- [ ] No `src/`, tests, generator, generated inventory, api-reference, CHANGELOG, workflow or tag change; no numeric change.
- [ ] No new warning code or status meaning; `1.1` envelope and assumption keys unchanged.
- [ ] PR 2 is explicitly gated on this ADR; `composer arch` and `composer ci` are green.
