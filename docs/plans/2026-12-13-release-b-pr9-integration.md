# Release B PR 9 — Integration and 0.6.0 Release Preparation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (recommended) or superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close Release B by integrating the two external package identities into the core inventory and published docs, freezing `0.6.0` (version constant, curated dated changelog, generated published changelog and docs snapshot), and producing the final verification evidence — without changing any calculation, golden row, wire shape or runtime dependency.

**Architecture:** PRs 7 and 8 shipped in `Al-Falaq/locale` (0.1.0) and `Al-Falaq/hijri-data-saudi` (0.1.0). Their namespaces and `numbering_system.*` stay `reserved` in the core inventory by design; the core integration adds the two new **core-scope** identities they introduce (`hijri.dataset.umm_al_qura.saudi.v1`, `uqu_saudi`) as `shipped` with `shipped_in: "package-0.1.0"`, regenerates the artefact with its generator, and documents every external identity in the API reference and published guides. Release notes come only from `CHANGELOG.md`; the published changelog, docs snapshot and GitHub Release body are all generated from it per `RELEASING.md`. The tag is created **after** this PR merges, never on its head.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, Astro Starlight + `starlight-versions`, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-05-release-b-pr-plan.md` (PR 9 row; gate section; dependency order `1 → {2, 3, 6} → 4 → 5 → {7, 8} → 9`).
- Release runbook: `RELEASING.md` — authoritative for version bump, curated release notes, docs freeze, tag and publication.
- Frozen design: `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §11 (external namespaces stay reserved; core integration owns new core-scope rows), §13–§14.
- External packages (read-only local mirrors):
  - `locale` @ `main`: `AlFalaq\Locale\FallbackLabelFormatter`, `IntlLabelFormatter`, `ValueObjects\NumberingSystem` (`latn`, `arab`, `arabext`), package `0.1.0`, MIT seed labels `en`/`ar`/`fa`, `FormatsLabels` implementation.
  - `hijri-data-saudi` @ `main`: `AlFalaq\Data\Hijri\Saudi\SaudiMonthStartTable`, dataset id `hijri.dataset.umm_al_qura.saudi.v1`, calendar key `uqu_saudi`, KACST/CC BY 4.0, digest `6503427365a108c823d3c024d2e5c7baf68d3ebf1432984b7543365dca58050b`, span 1446-01..1450-12 AH, package `0.1.0`.
- Merged implementation PRs to link in the changelog: #70 (P1.2), #71 (P1.3), #72 (P1.1 core), #76 (P1.4), #79 (P1.6).

**In scope:** 2 new inventory rows + regenerated artefact, API reference external-package section and identity-register rows, contributor/user docs for both packages, status/map sync, `LibraryVersion::CURRENT = '0.6.0'` and its test assertion, dated `## [0.6.0] - 2026-12-13` changelog section with generated published page, `docs_site/versions.json` entry, generated `docs/user/v0.6.0/` snapshot and version JSON, final gates.

**Out of scope:** tagging/pushing `v0.6.0` or publishing a GitHub Release (post-merge work per `RELEASING.md` §7); changes to external package repos; new warning codes/status meanings/enum cases/metadata schema keys/golden rows/runtime dependencies; changes to calculation code or any `toArray()` shape; executing external-package snippets inside `docs/integrations.md` (the wiring test executes every php fence and core dev deps do not include those packages) — use prose and links instead.

**Branch:** `impl/p1-9-release-integration`. Open the PR **with** the `release-readiness` label per `RELEASING.md` §4 (the release contains behavioural `src/` changes from PR 5), but only after the `al-falaq-reviewer` pass requested by the user. This plan is committed first; no implementation before that commit.

## Decisions this plan locks

1. **Only two new core-scope rows.** `hijri.dataset.umm_al_qura.saudi.v1` (`dataset_id`, `shipped`, first version `v1`, `shipped_in: package-0.1.0`) and `uqu_saudi` (`calendar_key`, `shipped`, first version/shipped_in `package-0.1.0`). The external namespace rows (`AlFalaq\Locale\*`, `AlFalaq\Data\Hijri\*`) and `numbering_system.*` stay `reserved` — the core gate must not fail when an optional package is absent. `alfalaq.metadata` and all PR 5 rows stay untouched.
2. **External identities are documented, not core-discovered.** `ArchApiReferenceTest` only scans `src/`, so the external class names are documented in a separate API-reference section; the two new shipped core rows must appear in the identity register because the PR 5 arch gate requires documentation for every shipped non-class row.
3. **`0.6.0` is the release version.** `LibraryVersion::CURRENT = '0.6.0'` (exact, not `-dev`) because the tag will point at the merged commit. Update the one test asserting the current version and the published API-reference/applicability pages. Historical `0.5.0` fixtures and snapshots stay untouched.
4. **Curated release note, dated 2026-12-13.** Promote the `## [Unreleased]` bullets into `## [0.6.0] - 2026-12-13`, add a headline and PR links, keep `Added` then `Changed`, then regenerate `docs/user/changelog.md` with `composer changelog`. `composer release-notes -- 0.6.0` must print the exact section.
5. **Docs snapshot is generated, never hand-written.** Add `v0.6.0` to `docs_site/versions.json`, run `npm run build`, and commit the generated `docs/user/v0.6.0/` tree plus `docs_site/src/content/versions/v0.6.0.json`.
6. **No executable external-package snippets in `docs/integrations.md`.** Publish wiring examples in `docs/user/localization.md` and `docs/user/hijri-converter.md` (not executed by `CalculatorWiringTest`) and link to the package READMEs.

## File structure

Modify:

- `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated)
- `docs/user/api-reference.md`, `docs/user/localization.md`, `docs/user/hijri-converter.md`, `docs/user/applicability.md`, `docs/user/migration.md`
- `src/SharedKernel/ValueObjects/LibraryVersion.php`, `tests/SharedKernel/Provenance/SharedVocabularyTest.php`
- `CHANGELOG.md`, `docs/user/changelog.md` (generated)
- `docs_site/versions.json`, generated `docs/user/v0.6.0/**`, `docs_site/src/content/versions/v0.6.0.json`
- `AGENTS.md`, `CONTEXT.md`, `ARCHITECTURE.md`, `docs/README.md`

Create:

- `docs/plans/2026-12-13-release-b-pr9-integration.md` (this plan)

No `src/` calculation file, golden, fixture, schema document or external repo changes.

---

## Task 1: Integrate the external identities into the inventory and API reference

**Files:** `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `docs/user/api-reference.md`

- [ ] **Step 1: Add the two core-scope rows to the generator**

In `tools/generate_api_inventory.php`, inside `reserved()`, immediately after the five shipped generated-table dataset ids loop (which ends just before `foreach (['profile_id.community', 'profile_id.authority'] ...)`), insert:

```php
        $add(
            'hijri.dataset.umm_al_qura.saudi.v1',
            'dataset_id',
            'shipped',
            'core',
            'P1 §6 / PR 8',
            'v1',
            'Official KACST Umm al-Qura dataset shipped by al-falaq/hijri-data-saudi 0.1.0 (CC BY 4.0).',
            false,
            false,
            'package-0.1.0',
        );
```

Immediately after the `$add('uqu', ...)` line (line 503 before edits), insert:

```php
        $add('uqu_saudi', 'calendar_key', 'shipped', 'core', 'P1 §6 / PR 8', 'package-0.1.0', 'Official KACST dataset key from al-falaq/hijri-data-saudi; never a rename of uqu.', false, false, 'package-0.1.0');
```

Do **not** flip the `AlFalaq\Locale\*` / `AlFalaq\Data\Hijri\*` namespace rows or `numbering_system.*` — they remain `reserved` with `scope: external`.

- [ ] **Step 2: Regenerate and verify the inventory**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
php -r '$d=json_decode(file_get_contents("docs/artifacts/public-api-inventory.json"),true); foreach($d["reserved_identifiers"] as $r){ if(in_array($r["id"],["hijri.dataset.umm_al_qura.saudi.v1","uqu_saudi","AlFalaq\\Locale\\*","AlFalaq\\Data\\Hijri\\*","numbering_system.latn"],true)){ echo $r["id"]."\t".$r["scope"]."\t".$r["status"]."\t".($r["shipped_in"]??"null")."\n"; }}'
```

Expected: the two new rows are `core` / `shipped` / `package-0.1.0`; the three external samples remain `external` / `reserved` / `null`.

- [ ] **Step 3: Document external classes and keys in the API reference**

Insert this section in `docs/user/api-reference.md` immediately before `## Wire contract and identity register`:

```markdown
## Optional packages (external)

These types ship in separate Composer packages on the `0.6.0` core contract
line. They are deliberately absent from core `src/` and from the core
discovery gate; the core inventory keeps their namespace rows `reserved`, and
each package owns its own version, license and maintenance. Formatting never
changes a numeric answer, an ISO date, an enum key, a unit or a machine status;
the official dataset is selected explicitly and never replaces the generated
`uqu` table.

| Package | Public identity | Notes |
| --- | --- | --- |
| `al-falaq/locale` 0.1.0 (MIT) | `AlFalaq\Locale\FallbackLabelFormatter` | Deterministic `FormatsLabels` implementation; `en`/`ar`/`fa` project-authored seed labels, documented fallback chain, no `intl` requirement |
| `al-falaq/locale` 0.1.0 (MIT) | `AlFalaq\Locale\IntlLabelFormatter` | Opt-in ICU adapter for numbers only, with pinned `-u-nu-` digit systems |
| `al-falaq/locale` 0.1.0 (MIT) | `AlFalaq\Locale\ValueObjects\NumberingSystem` | `latn`, `arab`, `arabext`; package-owned enum, overridable per formatter |
| `al-falaq/hijri-data-saudi` 0.1.0 (CC BY 4.0) | `AlFalaq\Data\Hijri\Saudi\SaudiMonthStartTable` | `MonthStartTable` over official KACST 1446–1450 AH starts; register `uqu_saudi` explicitly through `CalendarRegistry::with()` |
```

- [ ] **Step 4: Add the two new identities to the identity register table**

In the `## Wire contract and identity register` table in `docs/user/api-reference.md`, insert one row after the `hijri.dataset.umm_al_qura.none.v1` row:

```markdown
| dataset_id | `hijri.dataset.umm_al_qura.saudi.v1` | official KACST dataset (external package) |
```

and one row immediately before the `uqu` row:

```markdown
| calendar_key | `uqu_saudi` | official KACST dataset key (external package) |
```

- [ ] **Step 5: Verify the arch gate at this commit**

```bash
composer arch
```

Expected: green. Every one of the now 81 shipped identities is documented; the two new core rows are covered by the PR 5 non-class documentation gate. Commit this slice:

```bash
git add tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(release): integrate external package identities"
```

## Task 2: Bump the runtime version to 0.6.0

**Files:** `src/SharedKernel/ValueObjects/LibraryVersion.php`, `tests/SharedKernel/Provenance/SharedVocabularyTest.php`, `docs/user/api-reference.md`, `docs/user/applicability.md`

- [ ] **Step 1: Change the version constant and its assertion**

In `src/SharedKernel/ValueObjects/LibraryVersion.php` replace `public const CURRENT = '0.5.0';` with `public const CURRENT = '0.6.0';`.

In `tests/SharedKernel/Provenance/SharedVocabularyTest.php` replace `self::assertSame('0.5.0', LibraryVersion::CURRENT);` with `self::assertSame('0.6.0', LibraryVersion::CURRENT);`.

- [ ] **Step 2: Sync published pages**

In `docs/user/api-reference.md` replace `` `CURRENT = '0.5.0'` `` with `` `CURRENT = '0.6.0'` ``.

In `docs/user/applicability.md` replace `The current release is `0.5.0`.` with `The current release is `0.6.0`.`.

Do not touch `docs/user/v0.5.0/**` (frozen historical snapshot), compatibility fixtures, schema fixtures or plan files.

- [ ] **Step 3: Verify and commit**

```bash
vendor/bin/phpunit tests/SharedKernel/Provenance/SharedVocabularyTest.php
composer lint
git add src/SharedKernel/ValueObjects/LibraryVersion.php tests/SharedKernel/Provenance/SharedVocabularyTest.php docs/user/api-reference.md docs/user/applicability.md
git commit -m "chore(release): bump runtime version to 0.6.0"
```

## Task 3: Freeze the curated 0.6.0 release note

**Files:** `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Convert the Unreleased section into a dated 0.6.0 section**

Replace the opening `## [Unreleased]` block in `CHANGELOG.md` (from that heading through the end of the `### Changed` list, stopping at `## [0.5.0] - 2026-12-05`) with exactly:

```markdown
## [Unreleased]

## [0.6.0] - 2026-12-13

> **Release B — Global edge support and interoperability (minor).** Callers can
> now produce localized prayer schedules and Hijri dates across DST gaps/folds,
> half-hour zones, RTL and non-Latin numerals, and explicit authority datasets
> without a fork. Everything is opt-in: existing signatures, results and
> `toArray()` shapes are unchanged, and no migration is required. See the
> [migration guide](docs/user/migration.md) for the additive types and the
> [compatibility policy](docs/user/compatibility.md) for the versioning rules.

### Added

- P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in `LocalDateContext`,
  `LocalWallTime`, `DayRollover` and `LocalTimeDisambiguation` in `SharedKernel`.
  A local date carries a caller's zone and rollover policy without coordinates,
  parameters or a clock read; wall-clock resolution round-trips through the zone
  and rejects DST gaps and folds by default, with deterministic `EARLIER`/`LATER`
  UTC choices. No signature, result, golden row, warning code, status meaning,
  metadata schema or runtime dependency changed.

- P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
  `CalendarManifest`, the inert `MonthStartTable` port, the validating
  `MonthStartTableCalendar` adapter and `CalendarRegistry` in `Hijri`. The
  shipped generated tables gain the immutable identities
  `hijri.dataset.umm_al_qura.none.v1` and
  `hijri.dataset.mabims.{my,id,sg,bn}.v1`; `uqu` keeps its key and
  `generated_table` status. No conversion, metadata shape, warning code,
  status meaning, golden row or runtime dependency changed.

- P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): `LocaleId` and
  `FormatsLabels` in `SharedKernel`. `LocaleId` validates and normalises a
  restricted BCP 47 subset with strict parent truncation; rejected tags escape
  control characters and non-ASCII bytes to ASCII before a 64-byte bound, so
  error messages stay valid UTF-8 and cannot forge log lines. `FormatsLabels` is
  a key-based presentation port with six frozen label domains. Formatting remains
  presentation-only, and no calculation, golden row, warning code, status
  meaning, metadata schema, `toArray()` shape or runtime dependency changed.

- P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
  `CalculationProfile` and keyed `ProfileRegistry` in `Prayer`. The
  default registry resolves exactly 18 legacy aliases
  (`prayer.profile.legacy.<enum value>`) whose parameters are
  byte-for-byte the `CalculationMethod` defaults; `NONE` has no alias and
  stays an explicit `CalculationParameters::create()` recipe.
  Caller-defined profiles are code-defined only, with versioned ids and
  required authority/source/version metadata. No signature, enum value,
  golden row, warning code, status meaning, metadata schema, `toArray()`
  shape or runtime dependency changed.

- P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): `SchemaId`,
  `SerializesToSchema` and `SchemaSerializer` in `SharedKernel`. `toArray()`
  stays the only payload serializer; `SchemaSerializer` adds an opt-in wrapper
  (`envelope`, `envelope_version`, `schema`, `schema_version`, optional
  wrapper-level `display`, `data`) and never redefines a payload key. Every
  §9 schema id ships at `1.0`, the wrapper at `1.0`, and nested metadata stays
  `1.1`; JSON Schema documents with valid/invalid fixtures are checked in under
  `docs/schemas/`. No signature, warning code, status meaning, enum case,
  golden row, `toArray()` shape or runtime dependency changed.

- Optional packages and external identities (Release B, PRs 7–8): `al-falaq/locale`
  0.1.0 supplies deterministic `FormatsLabels` formatters and MIT seed labels
  for `en`/`ar`/`fa`, and `al-falaq/hijri-data-saudi` 0.1.0 supplies the official
  KACST Umm al-Qura table `hijri.dataset.umm_al_qura.saudi.v1` under CC BY 4.0
  with key `uqu_saudi`. Both are selected explicitly; the generated `uqu`
  table, calculation results, golden rows, warning codes, status meanings,
  metadata schema and runtime `require` are unchanged.

### Changed

- P1.3 PR review follow-up: dataset ids match the provenance family as an
  explicit prefix so dotted authorities are preserved, revisions beyond
  `PHP_INT_MAX` are rejected, `CalendarRegistry::keys()` preserves registration
  order independently of lazy resolution and exports numeric aliases as
  strings, and the `MonthStartTable` contract states the whole-year layout the
  adapter enforces.
- P1.3 review closure: `CalendarRegistry::default()` now resolves shipped
  datasets lazily, so one request parses one table; `with()` rejects blank keys
  and dataset ids bound to another identity. `MonthStartTableCalendar` exposes
  `manifest()` / `authority()`, names the dataset id in range errors, and
  validates whole Hijri years with a month-1/day-1 anchor. `CalendarManifest`
  rejects the tabular family, and month-start parsing plus range-checked
  indexing are shared with the legacy lookup trait. Additive only: no
  conversion, metadata shape, golden row or runtime dependency changed.
```

- [ ] **Step 2: Regenerate and preview the release note**

```bash
composer changelog
composer changelog:check
composer release-notes -- 0.6.0
```

Expected: `docs/user/changelog.md` starts with the dated `## [0.6.0] - 2026-12-13` section and its headline; `release-notes` prints that section only, ending before `## [0.5.0] - 2026-12-05`.

- [ ] **Step 3: Commit the changelog slice**

```bash
git add CHANGELOG.md docs/user/changelog.md
git commit -m "docs(changelog): freeze 0.6.0 release notes"
```

## Task 4: Publish the optional-package guides and sync status/map

**Files:** `docs/user/localization.md`, `docs/user/hijri-converter.md`, `docs/user/migration.md`, `docs/README.md`, `ARCHITECTURE.md`, `CONTEXT.md`, `AGENTS.md`

- [ ] **Step 1: Add the optional formatter guide section**

Insert this section in `docs/user/localization.md` before its final `## See also` heading (or append it if no such heading exists):

```markdown
## Optional formatter package

The core owns the `LocaleId` and `FormatsLabels` contracts but ships no
translated strings and requires no `intl`. The optional
[al-falaq/locale](https://github.com/Al-Falaq/locale) package (0.1.0, MIT)
supplies `FallbackLabelFormatter` for `en`, `ar` and `fa` with deterministic
Arabic-Indic / Extended Arabic-Indic / Latin digits, the documented
`ar-EG → ar → en` fallback chain, and an opt-in `IntlLabelFormatter` that uses
ICU for numbers only with the digit system pinned. Unknown keys return the key
unchanged. Formatting never changes an ISO date, enum key, unit, machine status
or calculation result. Other locales belong to separately reviewed community
packs.
```

- [ ] **Step 2: Add the official Saudi dataset guide section**

Insert this section in `docs/user/hijri-converter.md` before its final `## See also` heading (or append it if no such heading exists) (four-backtick fence because it contains a php fence):

````markdown
## Official Saudi dataset (optional package)

The core's generated `uqu` table stays a generated table. The optional
[al-falaq/hijri-data-saudi](https://github.com/Al-Falaq/hijri-data-saudi)
package (0.1.0, CC BY 4.0, KACST source with DOI-pinned snapshot) supplies
`hijri.dataset.umm_al_qura.saudi.v1` under the explicit key `uqu_saudi`, covering
1446-01..1450-12 AH. Register it yourself; there is no silent fallback and
dates outside the span raise `HijriOutOfRangeException`:

```php
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\Data\Hijri\Saudi\SaudiMonthStartTable;

$id = 'hijri.dataset.umm_al_qura.saudi.v1';
$registry = CalendarRegistry::default()
    ->with($id, new MonthStartTableCalendar(new SaudiMonthStartTable()));
$calendar = $registry->get($id);
```

A one-day difference from the generated MABIMS Malaysia table on 1 Ramadan is
an authority policy fact, not a tolerance failure. Attribution is required by
CC BY 4.0; see the package `NOTICE`.
````

- [ ] **Step 3: Add a migration note for the release boundary**

In `docs/user/migration.md`, inside the `## 0.6.0 (Release B, in progress)` section, replace its heading with `## 0.6.0` and append this subsection before `## 0.4.1`:

```markdown
### Release B packages are optional

The `0.6.0` upgrade needs no code change: every new type is opt-in and no
existing signature, result, golden row, warning code, status meaning, metadata
schema or `toArray()` shape changed. The formatter and official Saudi dataset
live in separately versioned packages; see [Localization](localization/) and
[Hijri Converter](hijri-converter/#official-saudi-dataset-optional-package).
```

- [ ] **Step 4: Sync status, architecture and docs map**

In `AGENTS.md`, replace the sentence beginning `With P0.1–P0.4 and P2.6 delivered, **Release A is formally` through `contract: `docs/validation.md`.` with:

```markdown
With P0.1–P0.4 and P2.6 delivered, **Release A is formally
complete and versioned as `0.5.0`**. Release B is complete and versioned as
`0.6.0`: P1.2 civil-time types, P1.3 calendar manifest/registry, P1.1 core
formatter contract and optional locale package, P1.4 profile registry, and
P1.6 canonical schemas and serializers; the optional official Saudi Hijri
dataset package is integrated by identity only. The remaining P2 programme
stays deferred. Canonical facts: `docs/applicability.md`; validation
contract: `docs/validation.md`.
```

In `CONTEXT.md`, replace the block beginning `All six Release A roadmap items` through `P2.x configurable models, observation reports, magnetic model and caches.` with:

```markdown
All six Release A roadmap items (metadata and warnings, applicability and
status, independent validation, generated API inventory, architecture gates,
compatibility policy) are delivered, so **Release A is formally complete and
versioned as `0.5.0`**. Release B is complete and versioned as `0.6.0`:
civil-time types, calendar manifest/registry, locale contract and formatter
package, profile registry, canonical schemas and serializers, and the optional
official Saudi Hijri dataset package. Still deferred:
P2.x configurable models, observation reports, magnetic model and caches.
```

In `ARCHITECTURE.md`, append this sentence after the `Astro/` public-surface note at the end of the file:

```markdown
Optional packages (`AlFalaq\Locale\*` in `al-falaq/locale` and
`AlFalaq\Data\Hijri\Saudi\*` in `al-falaq/hijri-data-saudi`) are outside core
`src/`: their namespace rows stay `reserved` in the core inventory, and PR 9
integrates only their core-scope dataset id and calendar key identities.
```

In `docs/README.md`, replace the sentence `The remaining P1 workstreams are pending.` in the P1 design-spec row with:

```text
Release B is complete as `0.6.0`; integration is recorded in
[PR 9 plan](plans/2026-12-13-release-b-pr9-integration.md).
```

- [ ] **Step 5: Verify and commit**

```bash
composer arch
composer validate:references
git add docs/user/localization.md docs/user/hijri-converter.md docs/user/migration.md docs/README.md ARCHITECTURE.md CONTEXT.md AGENTS.md
git commit -m "docs(release): publish optional packages and sync status"
```

## Task 5: Freeze the docs snapshot

**Files:** `docs_site/versions.json`, generated snapshot and version JSON

- [ ] **Step 1: Add the version entry**

In `docs_site/versions.json`, append `{ "slug": "v0.6.0", "label": "v0.6.0" }` to the `versions` array so it reads:

```json
{
  "versions": [{ "slug": "v0.1.0", "label": "v0.1.0" }, { "slug": "v0.1.1", "label": "v0.1.1" }, { "slug": "v0.2.0", "label": "v0.2.0" }, { "slug": "v0.3.0", "label": "v0.3.0" }, { "slug": "v0.4.0", "label": "v0.4.0" }, { "slug": "v0.4.1", "label": "v0.4.1" }, { "slug": "v0.5.0", "label": "v0.5.0" }, { "slug": "v0.6.0", "label": "v0.6.0" }],
  "latest": {
    "slug": "latest",
    "label": "Latest",
    "source_ref": "main"
  }
}
```

- [ ] **Step 2: Generate the snapshot**

```bash
(cd docs_site && npm run build)
```

Expected: `docs/user/v0.6.0/` is created with `slug: v0.6.0/...` frontmatter and `docs_site/src/content/versions/v0.6.0.json` is written. If a partial snapshot exists from a failed earlier run, delete `docs/user/v0.6.0/` and the version JSON before rebuilding (the plugin skips existing slugs). Never hand-edit generated snapshot pages.

- [ ] **Step 3: Commit generated artifacts**

```bash
git add docs_site/versions.json docs/user/v0.6.0 docs_site/src/content/versions/v0.6.0.json
git commit -m "docs(release): freeze v0.6.0 docs snapshot"
```

## Task 6: Final gates and exit-gate evidence

- [ ] **Step 1: Run the narrow gates**

```bash
composer lint
composer cs
composer stan
composer test-unit
composer arch
composer api-inventory:check
composer changelog:check
composer validate --strict
composer validate:references
composer release-notes -- 0.6.0
```

Expected: all green; `release-notes` prints exactly the dated section. No golden changes and no coverage-floor change.

- [ ] **Step 2: Run the full gate and benchmark tripwires**

```bash
composer ci
composer bench
```

Expected: `composer ci` green with the 95% coverage ratchet intact; `composer bench` within the 50 ms / 30,000 ms tripwires.

- [ ] **Step 3: Record the exit-gate demonstration in the PR body**

State how the exit gate is met: caller-zone/DST and half-hour-zone civil contexts (P1.2), explicit dataset selection with the official Saudi key (P1.3 + PR 8), locale-neutral schema + optional RTL/Arabic-Indic formatter (P1.1 + P1.6 + PR 7), immutable named profiles (P1.4). No calculation changed.

- [ ] **Step 4: Reviewer pass before pushing**

Run the `al-falaq-reviewer` subagent over `origin/main...HEAD` (read-only) and fix any actionable findings before pushing. Only then push the branch and open the PR with the `release-readiness` label (RELEASING.md §4) — no tag, no GitHub Release, no docs-site publication in this PR.

## Exit checks (fresh-eyes self-review)

- [ ] External namespaces (`AlFalaq\Locale\*`, `AlFalaq\Data\Hijri\*`) and `numbering_system.*` remain `reserved`/`external`; only the Saudi dataset id and `uqu_saudi` are added, as `core`/`shipped` at `package-0.1.0`.
- [ ] All 81 shipped identities are documented; `composer arch` green.
- [ ] `LibraryVersion::CURRENT = '0.6.0'` with its single assertion updated; historical snapshots/fixtures untouched.
- [ ] `CHANGELOG.md` has the exact `## [0.6.0] - 2026-12-13` header, a headline, PR links, `Added` then `Changed`, and compatibility tails; published changelog regenerated; release-notes preview exact.
- [ ] `docs_site/versions.json` has `v0.6.0`; generated snapshot and version JSON committed; no hand-written snapshot page.
- [ ] Optional-package docs are prose/linked (no executable external snippets); status, architecture and docs map synced.
- [ ] Frozen constraints: no calculation/golden/warning/status/enum/metadata-schema/`toArray()`/runtime-dependency change; no tag or publication performed.
