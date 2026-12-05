# P2.6 Public API Inventory and Compatibility Policy — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: use `superpowers:subagent-driven-development` or `superpowers:executing-plans` to implement task-by-task. Steps use `- [ ]` syntax for tracking.

**Goal:** ship the Release A compatibility artefact — a generated, CI-validated
public API inventory and a published compatibility/deprecation policy — seeded
from the frozen design registers while P1 and the rest of P2 are still designs.
No PHP API, numeric output, warning code, status meaning or schema version
changes. This plan covers **P2.6 only**; no P1 or P2.1–P2.5 implementation is
authorized here.

**Status:** execution plan for branch `impl/p2-6-compatibility-inventory`. The
P1 and P2 design specs are frozen by PR #66, merged to `main` at `6243b77` on
2026-12-04. No P2.6 implementation code has been written on this branch yet.

**Architecture:** one generator owns the inventory; it discovers public classes
by scanning the `AlFalaq\AlFalaq\*` namespaces and seeds `reserved_identifiers`
from the amended P1 §11 and P2 §10 registers. The readable API reference page
stays hand-authored and is checked for completeness against the inventory. A
third `ArchApiReferenceTest` rule enforces the reserved→shipped transition, and
a published policy page declares forward classifications for all reserved ids.

**Specs:**
- `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md` §9/§10
  (this workstream's decisions and reserved register).
- `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §11
  (the P1 register that must be seeded verbatim).

**Baseline (verified 2026-12-04 on merged `main` at `6243b77`, the base of
`impl/p2-6-compatibility-inventory`):**
`composer test-unit` 1084 tests / 52667 assertions; `composer arch` 41 tests /
560 assertions; `CalculationMetadata::SCHEMA_VERSION = '1.1'`;
`LibraryVersion::CURRENT = '0.4.1'`; `ArchApiReferenceTest` floors are 80 (do
not raise them); `composer.json` `ci` runs lint/cs/stan/changelog:check/test
and `.github/workflows/test.yml` runs those commands individually in the PHP
8.4 quality job. `CalculationParameters` already ships `private copyWith()` with
14 delegating `with*()` methods plus `HasWithersGuard` / `ValidatesFinite`: no
wither refactor is in scope.

---

### Task 1: Inventory generator and committed artefact

**Files:** create `tools/generate_api_inventory.php` and
`docs/artifacts/public-api-inventory.json`.

- [ ] **Step 1: Define the artefact shape**

Top-level keys: `schema_version: "1.0"`, `classes`, `schemas`,
`reserved_identifiers`. Every list is sorted by its identifier so the output is
deterministic. No timestamp, host name, clock read or random value.
`classes` entries carry `classification: stable|deprecated|removed`; their
`methods` are objects, not bare names, with `name`, `classification`,
`deprecated_since`, `migration_note`, `removal_target` and `adr` (null when not
applicable). `reserved_identifiers` rows carry those classification fields plus
`status`, `kind`, `scope`, and for additive cases `minor: true` and
`unknown_key_tolerance: true`. These are the exact fields the migration
fixtures compare with the published policy; a test that compared unsupported
fields would be vacuous. This is a class inventory only — the P0.4 deferral of
a serializable-type `toArray()` schema inventory still belongs to P1.6
(reconciled in P2 §9.1).

- [ ] **Step 2: Discover classes by namespace, not by a class list**

Scan `src/` with reflection over `AlFalaq\AlFalaq\*` (reuse the `srcClasses()`
style already in `tests/ArchSupport.php`). For each class-like emit `fqcn`,
`role` (derived from the namespace segment: `Contracts`, `Services`,
`Strategies`, `ValueObjects`, `Enums`, `Exceptions`, `Traits`, or `facade`),
`namespace`, and the public method/property names. `first_version` comes from
`CHANGELOG.md` plus git tags, **never** from `LibraryVersion`. Do not hard-code
the current class count and do not raise the arch floors of 80.

- [ ] **Step 3: Seed the reserved identifiers from the two specs**

Copy every row of P1 §11 and P2 §10 into `reserved_identifiers` with fields
`id`, `kind`, `status`, `scope: core|external`, `owner_spec`, `first_version`,
`notes`. Seed `status` from the register, **not uniformly `reserved`**:
`uqu`, `alfalaq.metadata`, `warning_codes.frozen`, `calculation_status.frozen`
and the 18 legacy profile aliases (`NONE` has no defaults and no alias) are
`shipped` on day one; every other row is `reserved` and flips in the commit
that implements it. External-package namespaces (`AlFalaq\Locale\*`, `AlFalaq\Data\Hijri\*`,
`AlFalaq\Export\*`, `AlFalaq\Cli\*`, `AlFalaq\Bridge\*`,
`AlFalaq\Magnetic\*`) are `scope: external` and never discovered from core
`src/`, so a missing optional package cannot fail a core gate. The `notes` on
already-shipped rows record their frozen compatibility promise; do not
downgrade them to `reserved` to simplify the generator.

- [ ] **Step 4: Emit the schema list**

Seed `schemas` from P1 §9: `alfalaq.metadata` `1.1`, the eleven P1 payload ids at
`1.0`, plus the P2 reserved ids in P2 §10. Record `envelope_version = 1.0`
separately and never as a payload `schema_version`. The `display` wrapper block
is wrapper-level, not a payload key.

- [ ] **Step 5: Implement check mode and verify no `src/` change**

`php tools/generate_api_inventory.php --out <path>` writes the artefact;
`php tools/generate_api_inventory.php --check` regenerates in memory and exits
non-zero on drift. Then:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
php tools/generate_api_inventory.php --check
git diff --name-only | grep '^src/' && exit 1 || true
```

Expected: check exits 0; no `src/` file changed.

---

### Task 2: Third arch rule and non-vacuity probes

**Files:** modify `tests/ArchApiReferenceTest.php`.

- [ ] **Step 1: Add kind-aware reserved transition checks**

The `srcClasses()` presence test applies **only to rows with `kind: class`**:
absent → `reserved`; present → documented in `docs/user/api-reference.md` and
`shipped`. Non-class rows never appear in `srcClasses()` and must not be forced
to stay `reserved`; each kind gets its own transition check against its
authoritative register — `schema_id` against P1 §9 and P2 §10
(`alfalaq.metadata` is `shipped` from day one), `calendar_key` against P1 §6/§11
(`uqu` is `shipped`, never renamed to imply official status), `profile_id`
against P1 §7, `dataset_id` against P1 §6, `enum_value` against P1 §5,
`warning_code` against the frozen P0 vocabulary, and `namespace` by scope.
External-scope rows are skipped by scope, not by name guessing. Keep the two
existing bidirectional checks and both floors of 80 untouched.

- [ ] **Step 2: Add probes with injected discovery**

A class declared in the test file is outside the `src/` scan, so a probe must be
visible to the discovery path: make the discovery helper accept an optional
injected list of discovered FQCNs (or an explicit scan root) and pass the
synthetic FQCN into it. Probe 1 injects a present-but-undocumented class and
asserts detection; probe 2 injects an absent class with a `shipped` row and
asserts failure; probe 3 injects a non-class `schema_id` row to prove the
kind-aware check does not treat it as a class. Every new rule is non-vacuous.

- [ ] **Step 3: Verify**

```bash
composer arch
```

Expected: green; the two 80 floors unchanged; the three checks all non-vacuous.

---

### Task 3: Published compatibility policy

**Files:** create `docs/user/compatibility.md`, modify
`docs_site/astro.config.mjs`, modify `docs/README.md`.

- [ ] **Step 1: Write the page**

Frontmatter `title`/`description` in the style of the other `docs/user/` pages.
Sections: SemVer scope (documented classes, signatures, enum cases, exception
guarantees, documented calculation semantics); public vs `@internal`
namespaces; enum and value-object evolution; additive/deprecated/breaking
classification; deprecation for **at least one minor release** with a migration
note; schema/profile/dataset/model-revision identities independent of the
Composer version; SHA-256 digests and source manifests for generated data;
preset default changes; corrected-golden announcements linked to changelog and
ADR; PHP support 8.2/8.3/8.4 with the platform pin; `Astro/` never promoted
without a major release and an ADR.

- [ ] **Step 2: Add forward declarations**

State verbatim: future classes in the reserved namespaces, new schema ids,
profile/dataset revisions, facade methods and the P1 local-context/locale types
are **additive minor** changes; consumers must ignore unknown keys; renaming or
removing a reserved identity is **major** and requires an ADR. Link to both
design specs as the authoritative registers.

- [ ] **Step 3: Wire and map the page**

Add the page to the sidebar in `docs_site/astro.config.mjs`; add a Page map row
in `docs/README.md` with the P2 design spec §9 as its contributor counterpart.
Do not hand-edit generated content.

---

### Task 4: Gate wiring

**Files:** modify `composer.json`, `.github/workflows/test.yml`.

- [ ] **Step 1: Add the Composer script**

Add `"api-inventory:check": "php tools/generate_api_inventory.php --check"` to
`scripts`, and add `@api-inventory:check` to the `ci` script array so the local
canonical gate matches. Keep every other script and the platform pin unchanged.

- [ ] **Step 2: Wire CI**

In `.github/workflows/test.yml`, add
`- run: composer api-inventory:check` to the PHP 8.4 `static` quality job beside
`composer changelog:check`. CI runs individual commands rather than `composer
ci`, so this line is what actually enforces the artefact. Because the generator
derives `first_version` from `CHANGELOG.md` **and git tags**, a default shallow
checkout sees no tags and could emit different data from a full local clone. Add
to that job's checkout step:

```yaml
      - uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1
        with:
          fetch-depth: 0
          fetch-tags: true
```

Keep the pinned action SHA and its `# v7.0.1` comment unchanged. Do not add a
second tag-triggered workflow.

- [ ] **Step 3: Verify**

```bash
composer validate --strict
composer api-inventory:check
```

Expected: valid manifest, check exits 0.

---

### Task 5: Migration fixtures and no-behaviour-change proof

**Files:** create fixtures under `tests/Fixtures/compatibility/` and a test
`tests/ApiInventory/CompatibilityPolicyTest.php`.

- [ ] **Step 1: Add three data-driven migration cases**

`additive`: a reserved P1 profile/schema-id row with `minor: true`,
`unknown_key_tolerance: true` and `status: reserved`, flipping to `shipped` in
its implementation commit. `deprecated`: a **method entry** (Task 1 Step 1
records methods as objects) with `classification: deprecated`,
`deprecated_since`, a `migration_note` and a major `removal_target`.
`breaking`: a **reserved row** with `classification: removed`, an `adr` link and
a major bump. The test reads exactly those recorded fields and compares them
with the published policy page; it never asserts against fields the inventory
does not record. These are policy-contract fixtures, not fake PHP classes.

- [ ] **Step 2: Assert no behaviour change**

```bash
git diff --quiet -- src tests/Goldens
composer test-unit
```

Expected: no diff in `src/` or goldens and all tests green. Counts **increase**
by the methods added in Task 2 (`ArchApiReferenceTest`) and Task 5
(`CompatibilityPolicyTest`); record the post-change counts from the actual run
in the handoff rather than asserting the pre-change baseline. The baseline
counts above are the "before" measurement, not the required "after" value.

---

### Task 6: Documentation, changelog and tracking

**Files:** modify `CHANGELOG.md`, generated `docs/user/changelog.md`,
`docs/README.md`, `AGENTS.md`, `CONTEXT.md`.

- [ ] **Step 1: Link the plan**

In the `docs/README.md` Design specs table, add the P2.6 plan link to the P2
spec row. Leave both spec status lines unchanged — freezing is a maintainer
decision.

- [ ] **Step 2: Changelog entry**

Under `## [Unreleased]` → `### Added`, state: generated public API inventory
with reserved identifiers from the P1/P2 design registers; published
compatibility/deprecation policy; arch gate for reserved→shipped transitions.
Explicitly state that no calculation, golden, warning code, status meaning,
schema version or public API changed. Then regenerate:

```bash
composer changelog && composer changelog:check
```

- [ ] **Step 3: Tracking docs**

In `AGENTS.md` and `CONTEXT.md`, mark P2.6 landed and Release A's inventory/compat
gate closed; keep the remaining P1 and P2 programmes deferred. Do not claim a
new release, tag or version bump; do not reintroduce a second tag-triggered
workflow.

---

### Task 7: Final gates and commit

- [ ] **Step 1: Narrow, then full gates**

```bash
composer api-inventory:check
composer arch
composer changelog:check
composer validate --strict
composer ci
git diff --check
```

Expected: all green; floors intact; no `src/`, golden, warning, status or schema
change. Do not force-run mutation on a normal PR (AGENTS.md restricts it to
`release-readiness` PRs touching signal paths).

- [ ] **Step 2: Commit**

Commit the generator, artefact, arch test, policy page, CI wiring, fixtures,
docs map and changelog together. The reserved rows seeded from P1 §11 and P2
§10 must be present in the committed artefact before any P1 class exists.

---

## Acceptance criteria

1. The committed inventory seeds every P1 §11 and P2 §10 row with the status
   its register assigns — `uqu`, `alfalaq.metadata`, `warning_codes.frozen`,
   `calculation_status.frozen` and the 18 legacy aliases (`NONE` has no default
   and no alias) `shipped` from day one, all others `reserved` — with the
   correct `kind`,
   `scope` and classification fields; external namespaces never fail a core gate.
2. `composer api-inventory:check` is wired into both `composer ci` and the CI
   quality job, and detects a stale artefact with a non-zero exit.
3. The API reference page remains readable and hand-authored; the generator is
   namespace-driven and the 80 floors are unchanged.
4. The published policy declares P1 additions additive-minor and reserved-id
   renames major, with deprecation of at least one minor release plus a
   migration note.
5. No `src/` behavior, golden, warning code, status meaning, schema version or
   `LibraryVersion` changes; no wither refactor is performed.
6. P2.6 is complete without any P1 implementation; later P1/P2 workstreams flip
   their reserved rows to `shipped` in the same commit that adds their classes.
