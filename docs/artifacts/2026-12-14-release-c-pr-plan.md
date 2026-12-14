# Release C — 10-PR delivery plan

**Date:** 2026-12-14
**Status:** Accepted decomposition of the agreed Release C scope. This is a
point-in-time record; do not rewrite it in place. Later verification belongs in
a new artifact or the CHANGELOG.
**Source:**
`docs/artifacts/2026-11-11-project-improvement-report.md`,
"Recommended release roadmap → Release C", workstreams P3.21–P3.24, decisions
2–6, and the P1/P2 design specs.
**Governing design:**
`docs/design/2026-12-14-p3-ecosystem-delivery-and-adoption.md`, which freezes
the P3 deliverables, the report item 21–24 formats, the new P3 identifier
register (§12) and the Definition of Ready (§14). It consumes the frozen P1
(§8 facade, §10 exports) and P2 (§8 batch/cache) vocabularies without
renegotiating them.
**Companion:** `docs/artifacts/2026-12-05-release-b-pr-plan.md` — the same
pattern for `0.6.0`; all Release B identities are shipped inputs here.
**PR 1 branch:** `design/p3-release-c-specs-and-plans`, split from `main` at
`0314bf1`. The spec, this artifact and all ten plans land together on that
branch; no implementation is authorized by them.

## Scope and exit gate

Release C delivers the report's five roadmap items plus the four P3
non-code workstreams:

1. stable convenience facade (P1.5);
2. batch APIs and caller-owned caches (P2.5);
3. ICS and CSV/JSON export packages (P1.7);
4. CLI package and framework-neutral adapters (P1.7);
5. reproducible benchmark dashboard and published comparison methodology
   (P3.22);
6. dated "why al-falaq" comparison (P3.21);
7. governance decision-record process (P3.23);
8. supply-chain hardening for data and adapter packages (P3.24).

The exit gate from the report is:

> A new PHP application can install the core, select a named authority profile,
> produce a localized timetable, export it, and attach a machine-readable
> explanation without importing `Astro` internals.

Solar/atmospheric models, ΔT provider revisions, rich Moon outputs, magnetic
declination and additional jurisprudence profiles stay in Release D.

## Why ten PRs

The roadmap lists five code bullets, but each has a Definition of Done that
requires implementation **plus** tests, provenance, documentation, API
reference, migration guidance and a changelog entry to move together:

- Decision 2 puts exports, the CLI and adapters in separately versioned
  packages, so those PRs cannot live in the core repo.
- Decision 3 forbids new warning codes or status meanings, so the facade and
  batch PRs must prove they reuse the frozen vocabulary rather than invent a
  "failed" status.
- Decision 4 requires evidence and domain review before a new religious or
  regional policy becomes a profile; Release C adopts existing profiles only.
- Decision 5 requires immutable identities and a same-commit inventory flip
  for every new core class or schema, plus independent version streams in
  optional packages.
- Report items 21–24 are explicit non-code deliverables with different owners
  (DevEx, docs, domain reviewers, package maintainers); folding them into
  release prep would leave their evidence unauditable.

## The ten PRs, in sequence

| # | PR | Workstream | Repo | Why it is separate |
|---:|---|---|---|---|
| 1 | Core convenience facade | P1.5 | core | `AlFalaq\AlFalaq\AlFalaq` with the P1 §8 operations and metadata siblings; display context stays wrapper-only; `SUNSET` needs explicit coordinates/parameters and `FAJR` is not a facade operation; facade/service equality and no-default-authority tests. |
| 2 | Batch timetable + caller-owned cache | P2.5 | core | `CacheKey`, `CalculationCache`, `BatchTimetableService`, `BatchRow` + `alfalaq.batch.row`; per-day delegate to the single-day source of truth, per-row partial failure with no new status, full key-record snapshot and instant-aware Moon keys. |
| 3 | ICS export package | P1.7 | new repo `al-falaq/ics-export` | Stable UIDs from coordinates + local date + `Prayer` value + profile/dataset id (never a schema id), caller-only `VTIMEZONE`, labels from `al-falaq/locale`, undefined prayer skipped, updates preserve UIDs. |
| 4 | Tabular CSV/JSON export package | P1.7 | new repo `al-falaq/timetable-export` | Columns are P1.6 schema fields with units, status, provenance and schema id; locale-neutral dates/enums/statuses; `null` facts serialize as `null`. |
| 5 | CLI package | P1.7 | new repo `al-falaq/cli` | Documented exit codes, deterministic replay from a saved input/profile/dataset/library/schema bundle, machine-readable errors first, no hidden zone/profile default. |
| 6 | Ecosystem adapters | P1.7, P2.5 | `al-falaq/laravel` (existing) + docs recipes | Bridge adopts the core facade and may add a core `CalculationCache` adapter in an additive minor with all 16 frozen bridge signatures intact; Symfony/WordPress/PSR-15 remain named-owner recipes. |
| 7 | Reproducible benchmark dashboard | P3.22 | core (tools + docs) | Cold/warm, month/year, multi-location, Moon, Qibla spherical vs WGS84, Hijri lookup vs tabular, memory, median/p95 and environment metadata; loose tripwires kept separate from aspirational budgets. |
| 8 | Discoverability + governance | P3.21, P3.23 | core (docs) | Dated, sourced "why al-falaq" comparison with honest limitations; versioned governance ADR template with source, interpretation, scope, dissent, vectors, reviewers and migration. |
| 9 | Supply-chain hardening | P3.24 | core (schema/verifier) + `al-falaq/hijri-data-saudi`, `al-falaq/locale`, `al-falaq/laravel` | Signed/hashed release manifests, schema/range/digest verification, inert-data guarantee, rollback identity, SBOM/audit ownership; core stays integrity-only. |
| 10 | Release C integration and 0.7.0 prep | all | core (docs + version bump) | Final inventory verification (core rows flipped by their own PRs), external-package identity documentation, regenerated artifact with version bump, contributor/published pages, migration note, changelog via `composer changelog`, `LibraryVersion::CURRENT` bump, docs snapshot, final gates and exit-gate demonstration. |

## Dependency order

```
1 → 2 → {3, 4, 5} → 6 → {7, 8, 9} → 10
```

- PR 6 adopts the facade from PR 1 and the cache port from PR 2; it cannot
  freeze its parity suite before those delegates exist.
- PRs 3 and 4 consume the P1.6 schemas (shipped in `0.6.0`) and labels from the
  already-shipped `al-falaq/locale`; they do not depend on PR 1 or 2.
- PR 5 consumes the same schemas and the reproducibility bundle definition; it
  does not depend on PR 3 or 4.
- PR 7 measures the delivered paths and therefore follows PRs 1–5; its
  methodology artifact can be drafted in parallel.
- PRs 8 and 9 are documentation/package-governance work and may proceed in
  parallel once the P3 spec is frozen; PR 9's manifest template references the
  governance fields from PR 8 but needs no code from it.
- PR 10 is last so it verifies the accumulated inventory and documents the
  shipped surface. The tag is created **after** PR 10 merges, never on its head.

## Existing first-party repositories (mandatory naming rule)

Three external first-party repositories already depend on this core and are
named by repository in any plan where work spills into them:

| Repository | Plan(s) that touch it | Nature of the spill |
|---|---|---|
| `al-falaq/laravel` | PR 6, PR 9 | PR 6: opt into the core facade and (optionally) the core `CalculationCache` port in an additive minor, keeping all 16 bridge signatures, its clock/config seam and its version-keyed cache contract. PR 9: dependency audit, SBOM and verification that no cache key is weakened. |
| `al-falaq/locale` | PR 3, PR 4, PR 9 | PR 3/4: label source for ICS event names and tabular/CLI presentation output, with key-unchanged fallback. PR 9: source/license/owner attestation for community packs. |
| `al-falaq/hijri-data-saudi` | PR 9, PR 10 | PR 9: signed/hashed release manifest and rollback identity for `hijri.dataset.umm_al_qura.saudi.v1` / `uqu_saudi`. PR 10: documentation of its external identities and CC BY 4.0 attribution. |

Core plans never edit those repositories, and those repositories never edit
core `src/`. Their namespaces and `numbering_system.*` rows stay
`reserved`/`external` in the core inventory; a missing optional package never
fails the core gate. Each repo runs its own CI and owns its own release tag.

## Gate applied to each PR

Narrow commands first (`composer lint`, `composer test-unit`, `composer cs`,
`composer stan`, `composer arch`, `composer api-inventory:check`,
`composer changelog:check`, `composer validate --strict`, plus
package-specific checks and the docs-site build for documentation slices), then
`composer ci` with the 95% coverage ratchet intact. `composer
validate:references` is a golden-source digest check, not a docs gate; keep it
only where a golden source is touched.

A `docs/README.md` map row must land in the **same commit** as the page it
links: `composer arch`'s `ArchDocsTest::testDocsMapLinksResolve` resolves every
map link and fails on a dangling target. The documentation branch therefore
contains no rows for pages that PRs 7–9 have not yet created.

**Core-repository PRs** that add a reserved class or schema id also, in the
**same commit**: (a) flip their core-scope row(s) from `reserved` to `shipped`
with a `shipped_in: "v0.7.0"` pin in `tools/generate_api_inventory.php`,
(b) regenerate `docs/artifacts/public-api-inventory.json` with
`php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json`,
and (c) add the `docs/user/api-reference.md` entry. `composer arch` only
asserts documented↔discovered and reserved-status rules; PR 1 extends
`ArchApiReferenceTest` so every shipped non-class identity is documented too.
External-scope PRs are exempt from (a)–(c); they declare their own identities,
version and owner in their package manifest, and PR 10 adds documentation-only
API-reference rows without flipping their status.

`first_version` for a newly shipped class is pinned by `shipped_in`, not read
from a live tag, so generation is identical before and after tagging and the
tagged commit passes `composer api-inventory:check`. PR 10 regenerates the
inventory with `LibraryVersion::CURRENT = '0.7.0'` and the tag points at that
merged commit. PRs touching `src/`, `tests/` or `tools/` get the mutation gate
when labelled `release-readiness`; CI groups runs by PR head commit. No
coverage floor is lowered and no baseline is added. Any numeric drift needs a
before/after comparison, golden explanation and changelog entry.

Every PR ends with a read-only `al-falaq-reviewer` pass over
`origin/main...HEAD`; actionable findings are fixed before merge.

## Count variants

- **10 PRs** — baseline above (4 core, 3 new packages, 1 existing-bridge
  adoption, 2 docs/governance/supply-chain, 1 integration; PR 9 partially core).
- **9 PRs** — if PR 8's comparison and governance artifacts are tracked as
  GitHub issues instead of a PR.
- **8 PRs** — if PR 4's tabular export ships inside the CLI package as a
  writer, while keeping the two namespaces distinct.
- **+1 PR per additional bridge** with a named owner (Symfony, WordPress,
  PSR-15) that graduates from recipe to package.

The exit gate is demonstrable after PRs 1, 3 (or 4) and 6 land. The remaining
PRs make the delivery complete rather than merely demo-able.
