# Magnetism PR 5 — Compatibility Matrix, Preview Retirement and Deferred Reservation Verification Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close the design spec's release-readiness gates: publish the dated core/kernel/model compatibility matrix, retire the `al-falaq/magnetic-declination` research preview without destroying its immutable tag, and verify that the deferred `magnetic-wmmhr2025` and `magnetic-igrf14` placeholder repositories remain created, reserved and empty.

**Architecture:** Documentation and repository-status work across `al-falaq/al-falaq` and `al-falaq/magnetic-declination`, with read-only verification of the three reserved model repositories. No `src/` change, no new warning code or status meaning, no inventory flip of `AlFalaq\Magnetic\*`, and no model admission or release tag created for the intentionally deferred models. The compatibility matrix is the gate that allows core `1.0.0`, kernel `1.0.0` and `magnetic-wmm2025` to be tagged and published.

**Tech Stack:** Markdown records, Composer metadata (`abandoned`), `gh api` read-only repository checks, `composer ci`, `composer arch`, `composer api-inventory:check`, `composer changelog:check`, `al-falaq-reviewer`.

---

## Sources and scope

- Governing design: [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md) (§5, §6, §7, §8), [accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md) (§3, §6, risk table), [PR 2](2026-12-28-magnetism-pr2-core-contract-and-schemas.md), [PR 3](2026-12-28-magnetism-pr3-shared-kernel.md), [PR 4](2026-12-28-magnetism-pr4-wmm2025-provider.md).
- Dependencies: PR 2, PR 3 and PR 4 have passing CI against commit-pinned CI path-repository combinations; PR 4's admission/publication remains conditional on this matrix. No tag is created by PRs 2–5, so no plan requires an artifact produced by a later step: this matrix is the gate that authorizes publishing stable `1.0.0` tags afterwards (a separate release action outside these PRs). Core `1.0.0` tagging follows `RELEASING.md` (`LibraryVersion::CURRENT`, `docs_site/versions.json`, `pre-release.yml`); `al-falaq/geomagnetic-kernel` and `al-falaq/magnetic-wmm2025` each need their own package release steps/runbooks before their tags are pushed — `RELEASING.md` is the core runbook only. Only after core and kernel tags exist is `magnetic-wmm2025` published and its normal `^1.0.0` install verified without path repositories.
- **Repositories:** `al-falaq/al-falaq` (matrix + integration docs), `al-falaq/magnetic-declination` (preview retirement), and read-only checks of `Al-Falaq/magnetic-wmm2025`, `Al-Falaq/magnetic-wmmhr2025`, `Al-Falaq/magnetic-igrf14`.
- **Branches:** `impl/magnetism-pr5-compatibility-and-retirement` in `al-falaq/al-falaq` and `al-falaq/magnetic-declination`.
- **In scope:** `docs/artifacts/2026-12-28-geomagnetism-compatibility-matrix.md` (new), `docs/README.md` (artifacts map row), `docs/user/compatibility.md`, `docs/user/integration.md`, `docs/user/api-reference.md` (first-party package inventory), `docs/supply-chain.md`, `CHANGELOG.md` + regenerated `docs/user/changelog.md`; in `al-falaq/magnetic-declination`: `composer.json` (`abandoned`), `README.md`, `DESIGN.md`, `src/Magnetic/Example/` synthetic labelling.
- **Out of scope:** implementing or admitting `magnetic-wmmhr2025` or `magnetic-igrf14`; deleting any placeholder repository or immutable tag; core `src/` change; new warning codes, status meanings or schema versions; publishing tags or GitHub Releases inside this PR.

## Decisions this plan locks

1. The dated compatibility matrix is the single checked-in record of tested core `^1.0.0` and kernel `^1.0.0` release-candidate commits (pinned commit SHAs resolved via CI-only path repositories), `magnetic-wmm2025`, and the six production siblings (`laravel`, `cli`, `locale`, `hijri-data-saudi`, `ics-export`, `timetable-export`), plus the retired preview row. It records exact tested commit/version combinations, the declared `^1.0.0` / `^0.9.0` constraint status, the `php >=8.2` floor and the CI legs that produced each row; every row cites an actually executed CI run.
2. `magnetic-wmmhr2025` and `magnetic-igrf14` are listed in the matrix as **reserved / intentionally deferred**: created empty placeholder repositories with no package, coefficients, admission record, vectors or release. Any future admission requires its own eight-field record and sign-off.
3. `al-falaq/magnetic-declination` `v0.1.0` and its commit remain immutable for audit; the package is marked abandoned/delisted from normal discovery, its `ExampleDeclinationProvider` is clearly labelled synthetic, and current docs point readers to `magnetic-wmm2025` instead.

---

## Task 1: Publish the compatibility matrix and verify deferred reservations

**Files:** `docs/artifacts/2026-12-28-geomagnetism-compatibility-matrix.md` (new), `docs/README.md`, `docs/user/compatibility.md`, `docs/user/integration.md`, `docs/user/api-reference.md`, `docs/supply-chain.md`

- [ ] **Step 1: Verify repository states read-only** — confirm the three model placeholder repositories exist under `Al-Falaq` and record exact observed size/emptiness and date, without mutating them:

```bash
for r in magnetic-wmm2025 magnetic-wmmhr2025 magnetic-igrf14; do
  gh api repos/Al-Falaq/$r --jq '[.full_name, (.size|tostring), .default_branch] | @tsv'
done
```

Expect all three to resolve; `magnetic-wmmhr2025` and `magnetic-igrf14` must still have size `0` (empty placeholders). If either has content, stop: that is an out-of-scope admission that must be reverted or separately governed.

- [ ] **Step 2: Write the internal matrix record** — two clearly separated sections: (a) **tested compatibility evidence**: commit-pinned combinations (core, kernel, WMM2025, six siblings, PHP legs) with exact commit SHAs and CI runs for every tested row, including the `^1.0.0` / `^0.9.0` constraint status verified by those runs; never attribute a CI run or commit SHA to an untested combination; (b) **reserved-repository observations**: the dated `gh api` output from Step 1 for `magnetic-wmmhr2025` and `magnetic-igrf14` (size, URL, observation date), explicitly labelled as reservation evidence, not tested compatibility. State explicitly that tagging follows the tested evidence: core `1.0.0` via `RELEASING.md`, and kernel / `magnetic-wmm2025` via their own package release runbooks. Keep shared compatibility facts (PHP floor, deferred-repository status, retired preview pointer) only in the published `docs/user/compatibility.md` (Step 3) and link the internal matrix **to** that page; add the new page to the Artifacts table in `docs/README.md` in the same commit.
- [ ] **Step 3: Update current user and supply-chain docs** — put the user-facing compatibility facts (supported core/kernel/WMM2025 ranges, PHP floor, retired preview pointer, deferred reserved placeholders) directly in `docs/user/compatibility.md` alongside the `Geomagnetism` public API context, so **no published `docs/user/` page links to the new internal compatibility matrix `docs/artifacts/2026-12-28-geomagnetism-compatibility-matrix.md`** (existing published links to other artefacts such as `docs/artifacts/public-api-inventory.json` are unchanged); replace the retired preview row in `docs/user/integration.md` **and the published first-party package inventory row in `docs/user/api-reference.md`** with `magnetic-wmm2025` plus the deferred reservation rows; point `docs/supply-chain.md` at the matrix and package ownership. Update `CHANGELOG.md` and regenerate `docs/user/changelog.md`.

```bash
composer changelog
composer changelog:check
composer arch
```

## Task 2: Retire the research preview (`al-falaq/magnetic-declination`)

**Files (in `al-falaq/magnetic-declination`):** `composer.json`, `README.md`, `DESIGN.md`, `src/Magnetic/Example/ExampleDeclinationProvider.php` (docblock only)

- [ ] **Step 1: Mark abandoned and delisted** — set `"abandoned": "al-falaq/magnetic-wmm2025"` in `composer.json` (Composer's `abandoned` field accepts either a boolean or a package name/URL, never both; the string form carries the replacement pointer); update `README.md` and package description with prominent abandoned/research-only status; label `ExampleDeclinationProvider` synthetic in its docblock and README; link current docs to `magnetic-wmm2025`. Do **not** delete `v0.1.0`, its commit, or any other immutable tag.
- [ ] **Step 2: Verify package metadata and gates**

```bash
composer validate --strict
git tag -l
```

Expect `v0.1.0` still present and `composer validate --strict` clean.

## Task 3: Gates, commits and reviewer pass

- [ ] **Step 1: Core gates**

```bash
composer validate --strict
composer ci
composer arch
composer api-inventory:check
composer changelog:check
```

Confirm `AlFalaq\Magnetic\*` is still `reserved`/`external` and core `require` is `php`-only.

- [ ] **Step 2: Commit in each repository before the reviewer pass** — `al-falaq-reviewer` checks `origin/main...HEAD`, so commit both repositories first.

```bash
git add docs/artifacts/2026-12-28-geomagnetism-compatibility-matrix.md docs/README.md docs/user/compatibility.md docs/user/integration.md docs/user/api-reference.md docs/supply-chain.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs(magnetism): publish compatibility matrix and deferred reservations"
```

- [ ] **Step 3: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD` in `al-falaq/al-falaq` and `al-falaq/magnetic-declination`; commit fixes for actionable findings, then re-run the reviewer against the updated range and both gates.

## Exit checks (fresh-eyes self-review)

- [ ] The compatibility matrix records only actually tested combinations and clearly marks `magnetic-wmmhr2025` / `magnetic-igrf14` as reserved and intentionally deferred.
- [ ] All three placeholder repositories still resolve; the two deferred ones remain empty with no admission record, package, vectors or release.
- [ ] `al-falaq/magnetic-declination` is marked abandoned/research-only, synthetic example labelled, `v0.1.0` tag preserved, docs point to `magnetic-wmm2025`.
- [ ] Core `require` stays `php`-only, `AlFalaq\Magnetic\*` stays `reserved`/`external`, no new warning code or status meaning, no model tag or GitHub Release created in this PR.
- [ ] Core gates pass: `composer validate --strict`, `composer ci`, `composer arch`, `composer api-inventory:check`, `composer changelog:check`.
- [ ] Preview-package gates pass in `al-falaq/magnetic-declination`: `composer validate --strict`, `composer ci`, `composer manifest:verify`, and `git tag -l` still lists `v0.1.0` (its scripts do not define `arch`, `api-inventory:check` or `changelog:check`).
