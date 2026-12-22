# Release D PR 9 — Integration and 0.8.0 Release Preparation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close Release D by verifying the accumulated inventory, documenting the external magnetic package as reserved/external, freezing `0.8.0` (version, curated changelog, generated published page and docs snapshot), and producing final exit-gate evidence — without changing calculation, golden rows, wire shapes or runtime dependencies. **This PR does not tag, does not push a tag and does not create a GitHub Release**; those happen after merge per `RELEASING.md`.

**Architecture:** Core-scope identities were flipped by their own PRs (2–4, 7). The external row for the new `al-falaq/magnetic-declination` package (`AlFalaq\Magnetic\<Model>`) stays `reserved`/`external` by design; this PR documents it and regenerates the artifact with the version bump. Release notes come only from `CHANGELOG.md`; the published changelog, docs snapshot and GitHub Release body are generated per `RELEASING.md`. The tag is created **after** this PR merges, never on its head.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max, PER style, Astro Starlight + `starlight-versions`, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 9 row; gate section; `{3, 5, 7} → 8 → 9`).
- Runbook: `RELEASING.md` — authoritative for §4 version bump, §5 curated notes, §6 docs freeze. §7 (tag/publish) is explicitly **after merge** and out of scope here.
- Governing design: P2 spec §10 (reserved register), §12 (verification), §13 (acceptance), §14 (out of scope); Release D design spec (`docs/design/2026-12-21-release-d-advanced-astronomy.md`, exit gate and `0.8.0` target); improvement report §"Release D — Advanced astronomy" (exit-gate wording).
- **Repositories named by identity (no edits here):** the new `al-falaq/magnetic-declination` 0.1.0 (`AlFalaq\Magnetic\<Model>`), owned by its own maintainers with its own version, source manifest and CI; and the Release C first-party packages (`al-falaq/locale`, `al-falaq/hijri-data-saudi`, `al-falaq/laravel`, `al-falaq/ics-export`, `al-falaq/timetable-export`, `al-falaq/cli`) named only where their existing documentation rows are referenced.
- **Merged PRs to link:** #1 model inventory ADR, #2 models, #3 rich Moon, #4 Qibla diagnostics + magnetic heading, #5 magnetic adapter (external repo), #6 profile research ADR, #7 profile revisions, #8 validation evidence (replace with real numbers when opening).
- **In scope:** inventory verification and regeneration (including any remaining Release D register rows), API-reference external magnetic section, docs status/map sync, `LibraryVersion::CURRENT = '0.8.0'` and its single assertion, dated changelog, published changelog, docs snapshot, final gates and exit-gate evidence, reviewer pass.
- **Out of scope:** tagging/pushing `v0.8.0`, GitHub Release publication, docs-site production publication, edits to external repos, new warning codes/status meanings/enum cases/metadata keys/golden rows/runtime dependencies, changes to calculation or any `toArray()` shape.
- **Critical:** no `git tag`, no `git push --tags`, no `gh release create` anywhere in this PR's tasks or verification. Per `RELEASING.md` §7, a maintainer does those on the merged `main` commit after this PR merges (with the `pre-release.yml` Windows gate between push and publish).

**Branch:** `impl/release-d-pr9-integration`. Open with the `release-readiness` label after the reviewer pass (this PR touches `src/`, `tests/` and `tools/`, so the sharded mutation gate applies to the accumulated Release D `src/` changes).

## Decisions this plan locks

1. Only the P2 core rows flipped in PRs 2–4 and 7 are `shipped`; `AlFalaq\Magnetic\*` and every other external namespace row stay `reserved`/`external`.
2. `alfalaq.qibla.outcome` ships at payload schema `1.1` (additive `diagnostics` key, minor from `1.0`); the common provenance envelope stays `1.1`, and `schema_key.qibla.diagnostics` flips to `shipped`. New Moon/magnetic schemas ship at `1.0`.
3. `0.8.0` is the exact version (the eventual tag points at the merged commit); historical `0.7.0` fixtures/snapshots stay untouched.
4. Release notes are curated from `## [Unreleased]` into `## [0.8.0] - YYYY-MM-DD`, then closed with the exact dated header at merge time; generated pages are never hand-edited.
5. No executable magnetic-declination snippet goes into `docs/integrations.md`; use prose and links in `docs/user/`.
6. No tag, tag push or GitHub Release is created by this PR — `RELEASING.md` §7 runs only after merge.

---

## Task 1: Verify the accumulated inventory

**Files:** `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `docs/user/api-reference.md`

- [ ] **Step 1: Check shipped core class/profile/source identities**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
php -r '$d=json_decode(file_get_contents("docs/artifacts/public-api-inventory.json"),true); $want=["ObservationConditions","RefractionModel","DeltaTProvider","DeltaTValue","SkyPosition","ConjunctionEvent","MoonsetDiagnostics","IlluminationSample","MoonSeries","ObservationReport","ConjunctionCalculator","TopocentricPositionCalculator","MoonsetDiagnosticsCalculator","SeriesCalculator","QiblaDiagnostics","MagneticDeclination","MagneticHeading","ProvidesMagneticDeclination","dataset_id.delta_t","solar.horizon-dip","<concrete source ids from PR 1/2>","<concrete profile ids from PR 6/7>"]; foreach($want as $id){ $r=null; foreach($d["reserved_identifiers"] as $x){ if($x["id"]===$id){$r=$x;break;} } if($r===null||$r["scope"]!=="core"||$r["status"]!=="shipped"||($r["shipped_in"]??null)!=="v0.8.0"){fwrite(STDERR,"bad core row: $id\n");exit(1);} echo "$id\t{$r["scope"]}\t{$r["status"]}\t{$r["shipped_in"]}\n"; } foreach(["solar.refraction.<model>","solar.radius.<convention>","moon.delta-t.<model>.v<int>"] as $grammar){ $found=false; foreach($d["reserved_identifiers"] as $x){ if($x["id"]===$grammar){ $found=true; if($x["status"]!=="reserved"){fwrite(STDERR,"grammar row must stay reserved: $grammar\n");exit(1);} } } if(!$found){fwrite(STDERR,"missing grammar row: $grammar\n");exit(1);} }'
```

Expected: every concrete core row is `core`/`shipped`/`v0.8.0` and the three grammar patterns (`solar.refraction.<model>`, `solar.radius.<convention>`, `moon.delta-t.<model>.v<int>`) stay `reserved` (the script fails on any missing or misclassified row). Substitute the concrete source ids from PR 1/2 and profile ids from PR 6/7 for the placeholders; do **not** weaken the assertion.

- [ ] **Step 2: Check shipped schema rows and the qibla payload bump**

Schema ids use their own version as `shipped_in` (they are independent of the Composer version), so assert status + version rather than `v0.8.0`:

```bash
php -r '$d=json_decode(file_get_contents("docs/artifacts/public-api-inventory.json"),true); $want=["alfalaq.moon.sky_position"=>"1.0","alfalaq.moon.conjunction"=>"1.0","alfalaq.moon.moonset_diagnostics"=>"1.0","alfalaq.moon.series"=>"1.0","alfalaq.observation_report"=>"1.0","alfalaq.magnetic_heading"=>"1.0","alfalaq.qibla.outcome"=>"1.1"]; foreach($want as $id=>$v){ $found=false; foreach($d["schemas"] as $x){ if(($x["id"]??null)===$id){ $found=true; if(($x["version"]??null)!==$v || ($x["status"]??null)!=="shipped"){fwrite(STDERR,"bad schema row: $id\n");exit(1);} break; } } if(!$found){fwrite(STDERR,"missing schema row: $id\n");exit(1);} } $diagnostics=false; foreach($d["reserved_identifiers"] as $x){ if($x["id"]==="schema_key.qibla.diagnostics"){ $diagnostics=true; if(($x["status"]??null)!=="shipped"||($x["scope"]??null)!=="core"){fwrite(STDERR,"diagnostics key not shipped\n");exit(1);} } } if(!$diagnostics){fwrite(STDERR,"missing diagnostics key row\n");exit(1);} echo "Release D schema register complete\n";'
```

Expected: `Release D schema register complete`; the common `alfalaq.metadata` envelope stays `1.1` and no other schema version moved.

- [ ] **Step 3: Seed any remaining Release D register rows**

In `schemaRows()` / `reserved()`, seed any family not flipped by its implementing PR (e.g. a concrete `moon.delta-t.<model>.v<int>` revision accepted by PR 2, additive scalar assumption keys `reference_frame` / `time_scale` / `sampling_interval` / `horizon_assumption` in the existing `alfalaq.metadata` assumptions map — existing `refraction_model` / `pressure_hpa` / `temperature_c` keys reused, not renamed). Keep `method_case.new` reserved; keep the eight warning codes and five statuses frozen; keep `AlFalaq\Magnetic\*` `reserved`/`external` forever in the core inventory. Internal `Astro` refraction/ΔT adapters are `@internal` and are **not** inventory rows; if any becomes a public seam, add a P0.4 allow-list entry in the same commit with a reason. Regenerate, then assert no duplicate ids:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
php -r '$d=json_decode(file_get_contents("docs/artifacts/public-api-inventory.json"),true); $ids=array_column($d["reserved_identifiers"],"id"); if(count($ids)!==count(array_unique($ids))){fwrite(STDERR,"duplicate reserved ids\n");exit(1);} foreach(["AlFalaq\\Magnetic\\*","moon.delta-t.espenak-2005-2050.v1"] as $id){ if(!in_array($id,$ids,true)){fwrite(STDERR,"missing reserved row: $id\n");exit(1);} } echo "Release D register complete\n";'
composer arch
```

Expected: `Release D register complete`; `composer arch` passes with every shipped row documented in `docs/user/api-reference.md`.

- [ ] **Step 4: Document the external magnetic package in the API reference**

In the `## Optional packages (external)` section, add a row: `al-falaq/magnetic-declination` (`AlFalaq\Magnetic\<Model>`, 0.1.0, own maintainers, own source manifest and CI) supplying `ProvidesMagneticDeclination` behind a plain-`new` recipe in that package's docs. State that `AlFalaq\Magnetic\*` stays `reserved`/`external` in the core inventory by design and that the core never discovers, versions or maintains it. Add every shipped Release D identity (models, Moon payloads, Qibla diagnostics/heading, profiles) to the `## Wire contract and identity register` table so `composer arch` sees it. Commit.

- [ ] **Step 5: Commit**

```bash
git add tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(release): integrate Release D identities into inventory and docs"
```

## Task 2: Bump the version to 0.8.0

**Files:** `src/SharedKernel/ValueObjects/LibraryVersion.php`, `tests/SharedKernel/Provenance/SharedVocabularyTest.php`, `docs/user/api-reference.md`, `docs/user/applicability.md`

- [ ] **Step 1: Change the constant and its single assertion**

In `src/SharedKernel/ValueObjects/LibraryVersion.php` replace `public const CURRENT = '0.7.0';` with `public const CURRENT = '0.8.0';`. In `tests/SharedKernel/Provenance/SharedVocabularyTest.php` replace `self::assertSame('0.7.0', LibraryVersion::CURRENT);` with `self::assertSame('0.8.0', LibraryVersion::CURRENT);` — this is the only literal assertion to change; other tests already compare against `LibraryVersion::CURRENT` and must not be edited. In `docs/user/api-reference.md` and `docs/user/applicability.md`, update the current-version text to `0.8.0`. Do not touch `docs/user/v0.7.0/**`.

- [ ] **Step 2: Verify and commit**

```bash
vendor/bin/phpunit tests/SharedKernel/Provenance/SharedVocabularyTest.php --no-coverage
composer lint
git add src/SharedKernel/ValueObjects/LibraryVersion.php tests/SharedKernel/Provenance/SharedVocabularyTest.php docs/user/api-reference.md docs/user/applicability.md
git commit -m "chore(release): bump runtime version to 0.8.0"
```

## Task 3: Freeze the curated 0.8.0 release note

**Files:** `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Promote and curate `## [Unreleased]` into a dated section**

Move the bullets accumulated by PRs 1–8 into a new dated section (do **not** overwrite them with fixed template text — `CHANGELOG.md` is the source of truth and `RELEASING.md` §5 requires curation of what actually landed). Keep `## [Unreleased]` in place for the next cycle and stop before `## [0.7.0]`. Replace `YYYY-MM-DD` with the actual merge date **before** running any changelog or release-notes command; a `TBD` header makes `composer changelog` omit the section and `composer release-notes` fail. Target shape:

```markdown
## [Unreleased]

## [0.8.0] - YYYY-MM-DD

> **Release D — Advanced astronomy (minor).** Callers can now opt into
> configurable observation/refraction and ΔT models, rich Moon geometry and
> observation-report payloads, Qibla diagnostics and an identified magnetic
> heading, and source-backed jurisprudence profile revisions, with the model
> version, input assumptions, uncertainty/applicability status and independent
> validation evidence exposed on each advanced output. Every addition is
> opt-in: no signature, default output, golden row, warning code, status
> meaning, method-enum case, metadata schema or runtime dependency changed.
> Existing `toArray()` fields are unchanged everywhere; the sole additive
> exception is a `diagnostics` key on `alfalaq.qibla.outcome` (payload minor
> `1.0` → `1.1`, common envelope still `1.1`), which consumers may ignore.
> The magnetic adapter ships in its own package.

### Added

- P2.1 models (PRs #1–#2): `ObservationConditions`, `RefractionModel` and the
  `DeltaTProvider` / `DeltaTValue` seam with opt-in `with*` factories; immutable
  model source ids and a named ΔT revision. Defaults are byte-for-byte
  unchanged; no new warning code or status meaning.
- P2.2 rich Moon outputs (PR #3): `SkyPosition`, `ConjunctionEvent`,
  `MoonsetDiagnostics`, `IlluminationSample` / `MoonSeries` and
  `ObservationReport` with new P1.6 schemas. A criterion is never an automatic
  sighting and an observation report is evidence, not a generated claim.
- P2.3 Qibla uncertainty and magnetic heading (PRs #4–#5): `QiblaDiagnostics`
  as an additive `diagnostics` key, and `MagneticDeclination` /
  `MagneticHeading` with model id, epoch, range and uncertainty. The true-north
  `direction` and `magneticHeading()` signature are unchanged; the optional
  adapter is an external package.
- P2.4 profile revisions (PRs #6–#7): ADR-backed `CalculationProfile` values
  under `prayer.profile.<namespace>.<name>.v<int>`, registered through
  `ProfileRegistry`; no new `CalculationMethod` case and no silent override of
  caller adjustments.
- Validation evidence closure (PR #8): accepted families and honest no-source
  findings in the checked-in ledger, proving model version, input assumptions,
  uncertainty/applicability status and independent evidence for advanced
  outputs.

### Changed

- Documentation and inventory only: the `alfalaq.qibla.outcome` payload gains
  an additive `diagnostics` key (minor bump `1.0` → `1.1`); consumers ignore
  unknown keys. The common provenance envelope stays `1.1`, and the external
  magnetic namespace row stays `reserved`/`external` in the core inventory.
```

- [ ] **Step 2: Regenerate and preview**

```bash
composer changelog && composer changelog:check && composer release-notes -- 0.8.0
```

Expected: published changelog starts with the dated `0.8.0` section; preview ends before `## [0.7.0]`. The date was set in Step 1 before these commands (`RELEASING.md` §5.3); never ship a `TBD` or `YYYY-MM-DD` header.

- [ ] **Step 3: Commit**

```bash
git add CHANGELOG.md docs/user/changelog.md
git commit -m "docs(changelog): freeze 0.8.0 release notes"
```

## Task 4: Publish docs, sync status, freeze snapshot

**Files:** `docs/user/migration.md`, `docs/README.md`, `AGENTS.md`, `CONTEXT.md`, `ARCHITECTURE.md`, `docs_site/versions.json`, generated snapshot

- [ ] **Step 1: Add a migration note** — `docs/user/migration.md`: a new `## 0.8.0` section in the `0.7.0` shape: "Advanced astronomy additions are additive — no migration required." ΔT provider / observation-conditions / rich-Moon / Qibla-diagnostics / magnetic-heading / profile-revision types are opt-in; no signature, result, golden row, warning code, status meaning, metadata schema or existing `toArray()` field changed; the only shape change is the additive `diagnostics` key on `alfalaq.qibla.outcome` (`1.0` → `1.1`) while `result` fields and the common envelope stay byte-identical; consumers ignore unknown payload keys; magnetic declination is a caller-supplied/external-package fact, never a built-in model; a criterion is never a sighting.
- [ ] **Step 2: Sync status files** — state in `AGENTS.md`, `CONTEXT.md` and `ARCHITECTURE.md` that **Release D is complete as `0.8.0`** and that **no further P2 work is deferred** (P2.1–P2.4 landed). Verify the Release D design spec, PR-plan artifact and all nine implementation plans resolve from `docs/README.md` (they landed on the documentation branch; `ArchDocsTest::testDocsMapLinksResolve`). Add the external magnetic package boundary note to `ARCHITECTURE.md` alongside the Release C adapter notes.
- [ ] **Step 3: Freeze the docs snapshot**

In `docs_site/versions.json`, append `{ "slug": "v0.8.0", "label": "v0.8.0" }` to `versions`. Then:

```bash
(cd docs_site && npm run build)
git add docs/user/migration.md docs/README.md AGENTS.md CONTEXT.md ARCHITECTURE.md docs_site/versions.json docs/user/v0.8.0 docs_site/src/content/versions/v0.8.0.json
git commit -m "docs(release): sync status and freeze v0.8.0 docs snapshot"
```

If a partial snapshot exists from a failed run, delete `docs/user/v0.8.0/` and `docs_site/src/content/versions/v0.8.0.json` before rebuilding. Never hand-edit generated pages.

## Verification

Narrow gates:

```bash
composer lint && composer cs && composer stan && composer test-unit && composer arch
composer api-inventory:check && composer changelog:check && composer validate --strict
composer validate:references && python3 tools/reference_validation.py check
composer release-notes -- 0.8.0
```

Full gate and tripwires (95% coverage ratchet; no golden change; benchmark inside tripwires):

```bash
composer ci && composer bench
```

## Commit messages

- `feat(release): integrate Release D identities into inventory and docs`
- `chore(release): bump runtime version to 0.8.0`
- `docs(changelog): freeze 0.8.0 release notes`
- `docs(release): sync status and freeze v0.8.0 docs snapshot`

## Reviewer pass

Run `al-falaq-reviewer` over `origin/main...HEAD`; fix findings; push and open with `release-readiness` — this PR touches `src/`, `tests/` and `tools/`, so the sharded mutation gate applies to the accumulated Release D `src/` changes. Mutation is never force-run locally and never added to `test.yml`.

Record the exit-gate demonstration in the PR body: an advanced output exposes its **model version** (`solar.refraction.<model>`, `moon.delta-t.espenak-2005-2050.v1`), **input assumptions** (observation conditions, reference frame, time scale, sampling interval, horizon assumption), **uncertainty/applicability status** (`supported`/`extrapolated`, decision kinds per `docs/applicability.md`) and **independent validation evidence** (accepted ledger family or ADR-backed no-source finding) — with no `Astro/` import, no clock read and no network I/O.

**Explicitly do not:** run `git tag`, `git push --tags` or `gh release create`; create a GitHub Release; publish the docs site to production. After this PR merges, a maintainer follows `RELEASING.md` §7: tag the resulting `main` commit (never the PR head), push `v0.8.0` for the Windows gate, then publish the Release. No tag, GitHub Release or docs-site publication happens in this PR.

## Exit checks (fresh-eyes self-review)

- [ ] Only P2 core rows are `shipped` (`v0.8.0`); all external rows, including `AlFalaq\Magnetic\*`, remain `reserved`/`external`.
- [ ] All shipped identities documented; `composer arch` and `composer api-inventory:check` green; `alfalaq.qibla.outcome` ships at `1.1` with the common envelope still `1.1`.
- [ ] `LibraryVersion::CURRENT = '0.8.0'` with its single assertion updated; historical snapshots untouched.
- [ ] Dated changelog section with headline, PR links, `Added` then `Changed` and compatibility tails; published page regenerated; preview exact; no `TBD` header shipped.
- [ ] Migration note added; status files say "Release D complete as 0.8.0; no further P2 work deferred"; docs map rows resolve.
- [ ] Docs snapshot generated, not hand-written; `docs_site/versions.json` has `v0.8.0`.
- [ ] Frozen constraints intact: no calculation/golden/warning/status/enum/metadata/`toArray()`/runtime-dependency change; exit-gate evidence recorded.
- [ ] **No tag was created or pushed and no GitHub Release was created** — those are post-merge steps in `RELEASING.md` §7.
