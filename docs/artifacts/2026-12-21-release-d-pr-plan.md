# Release D — 9-PR delivery plan

**Date:** 2026-12-21
**Status:** Accepted decomposition of the agreed Release D scope. This is a
point-in-time record; do not rewrite it in place. Later verification belongs in
a new artifact or the CHANGELOG.
**Source:**
`docs/artifacts/2026-11-11-project-improvement-report.md`,
"Recommended release roadmap → Release D — Advanced astronomy", workstreams
P2.1–P2.4, decisions 2/4/5/6, and the frozen P1/P2/P3 design specs.
**Governing design:**
`docs/design/2026-12-21-release-d-advanced-astronomy.md`, which freezes the P2.1–
P2.4 capability content, the Release D identifier register (§10), the Definition
of Ready (§12) and the acceptance criteria (§14). It consumes the frozen P1/P2/P3
identities without renegotiating them.
**Companion:** `docs/artifacts/2026-12-14-release-c-pr-plan.md` — the same pattern
for `0.7.0`; all Release C identities are shipped inputs here and adoption work
is complete.
**PR 1 branch:** `design/p2-release-d-specs-and-plans`, split from `main` at
`edcb82f`. The design spec, this artifact and all nine per-PR plans land together
on that branch; no implementation is authorized by them.

## Scope and exit gate

Release D delivers the report's five roadmap bullets:

1. ΔT provider/update policy (P2.1);
2. atmospheric/refraction model options (P2.1);
3. rich Moon geometry and observation-report workflows (P2.2);
4. optional magnetic declination adapter (P2.3);
5. additional independently validated astronomical capabilities (P2.4).

The exit gate from the report is:

> advanced outputs expose model version, input assumptions, uncertainty/applicability status, and independent validation evidence.

P1/P2/P3 deliverables (facade, batch/cache, exports/CLI, adapters, benchmark,
comparison, governance, supply chain) are already shipped and are not reopened.

## Why nine PRs

The roadmap lists five bullets, but each has a Definition of Done that requires
implementation **plus** tests, provenance, documentation, API reference,
migration guidance and a changelog entry to move together:

- **Evidence gates need their own PRs.** Decision 6 and P2 §4/§7 require primary
  sources, dated interpretation, named reviewers and accepted vectors before a
  model id or jurisprudence rule can become a shipped identity. That makes PR 1
  (model inventory) and PR 6 (profile research) ADR-only, docs-only PRs, and PR 8
  (validation closure) a separate ledger PR that proves the report's exit gate —
  folding them into implementation would leave their evidence unauditable.
- **Package boundaries force an external PR.** Decision 2 puts magnetic
  providers in separately versioned packages. PR 5 therefore cannot live in the
  core repo: `AlFalaq\Magnetic\<Model>` is a new `al-falaq/magnetic-declination`
  package with its own version, manifest and CI, while the core ships only the
  port and VOs (PR 4).
- **Identity flips must be same-commit.** Decision 5 requires every new core
  class, schema, profile and model id to flip from `reserved` to `shipped` in
  the generated inventory in the same commit that adds it. That binds each
  implementation PR to its own inventory/docs work and rules out a single
  end-of-release "register everything" commit.
- **Release integration is last.** PR 9 verifies the accumulated inventory and
  documents the shipped `0.8.0` surface; it cannot precede the PRs that flip the
  rows it verifies. The tag is created after PR 9 merges, never on its head.

## The nine PRs, in sequence

| # | PR | Workstream | Repo | Why it is separate |
|---:|---|---|---|---|
| 1 | [Model inventory ADR](../plans/2026-12-21-release-d-pr1-model-inventory-adr.md) | P2.1 model inventory ADR | core (docs) | Inventory every model constant/unit/validity in `docs/prayer.md`, `docs/moon.md`, `docs/hijri.md`; ADR freezes concrete refraction/horizon/radius source ids and ΔT revision policy; no `src/`. |
| 2 | [Configurable models](../plans/2026-12-21-release-d-pr2-models.md) | P2.1 implementation | core | `ObservationConditions`, `RefractionModel` + internal Astro adapters, Moon `DeltaTProvider` + `DeltaTValue`, opt-in `with*` factories, identity flips; the PR 1 ADR gates it. |
| 3 | [Rich Moon + observation](../plans/2026-12-21-release-d-pr3-rich-moon.md) | P2.2 | core | `SkyPosition`, `ConjunctionEvent`, `MoonsetDiagnostics`, `IlluminationSample`/`MoonSeries`, `ObservationReport` + four services; five schema flips; four-way distinction; consumes the PR 2 ΔT/atmosphere seam. |
| 4 | [Qibla diagnostics + magnetic heading](../plans/2026-12-21-release-d-pr4-qibla-magnetic-heading.md) | P2.3 core | core | `QiblaDiagnostics` (additive `diagnostics` key bumps `alfalaq.qibla.outcome` `1.0`→`1.1`), `MagneticDeclination` VO, `ProvidesMagneticDeclination` port, `MagneticHeading` + `alfalaq.magnetic_heading`; sign/epoch/out-of-range/pole tests. |
| 5 | [Magnetic declination adapter](../plans/2026-12-21-release-d-pr5-magnetic-adapter.md) | P2.3 optional adapter | new repo `al-falaq/magnetic-declination`, `AlFalaq\Magnetic\<Model>` | Caller-supplied/authoritative declination adapter behind the PR 4 port; own version, source manifest, CI, plain-`new` recipe in core docs; stays reserved/external in the core inventory. |
| 6 | [Profile research ADR](../plans/2026-12-21-release-d-pr6-profile-research-adr.md) | P2.4 research ADR | core (docs/governance) | Governance ADR (source, interpretation, scope, alternatives/dissent, vectors, independent domain reviewer, migration); freezes concrete profile ids using `prayer.profile.<ns>.<name>.v<int>`; no `src/`. |
| 7 | [Profile revisions](../plans/2026-12-21-release-d-pr7-profile-revisions.md) | P2.4 implementation | core | New `CalculationProfile` revisions from the PR 6 ADR; no new `CalculationMethod` case; no silent override of caller adjustments; flip profile rows. |
| 8 | [Validation evidence](../plans/2026-12-21-release-d-pr8-validation-evidence.md) | validation closure | core (docs/ledger) | Extend the P0.3 ledger with accepted families/vectors for advanced outputs and honest no-source findings; model version, assumptions, uncertainty/applicability facts; proves the exit gate. |
| 9 | [Integration and 0.8.0 prep](../plans/2026-12-21-release-d-pr9-integration.md) | integration + 0.8.0 prep | core (docs + version bump) | Final inventory/docs/status/changelog/snapshot prep; `LibraryVersion::CURRENT` `0.8.0`. **No tag, no GitHub Release in this PR.** |

## Dependency order

```
1 → 2 → 3
4 → 5
6 → 7
{3, 5, 7} → 8 → 9
```

- PR 2 implements only the ids and revision policy frozen by PR 1; no model id
  or ΔT table revision is invented in code.
- PR 3 consumes PR 2's ΔT/atmosphere seam, so the five Moon payload schemas and
  four services cannot be characterized before the options exist.
- PR 5 implements the `ProvidesMagneticDeclination` port frozen by PR 4; the
  true-north `direction` answer is never changed by the adapter.
- PR 7 implements only the concrete profile revisions frozen by PR 6's research
  ADR; no id or rule is guessed in the implementation PR.
- PR 8 proves the exit gate for all three accumulated capability chains (PR 3
  Moon, PR 5 magnetic, PR 7 profiles) and therefore follows each of them.
- PR 9 verifies the inventory/docs/version and is last; the `0.8.0` tag is
  created after PR 9 merges, never on its head. PRs 1/6 (docs) and PR 5
  (external) may be drafted in parallel, but the chain above governs merging.

## Named repositories

Only **one new repository** is introduced in Release D:

| Repository | Namespace | Plan(s) that touch it | Nature of the spill |
|---|---|---|---|
| `al-falaq/magnetic-declination` (new) | `AlFalaq\Magnetic\<Model>` | PR 5 | New optional, separately versioned declination adapter behind the core `ProvidesMagneticDeclination` port; own source manifest, digest, CI, version stream and named owner; plain-`new` recipe documented in core. |

No edits to `al-falaq/laravel`, `al-falaq/locale` or `al-falaq/hijri-data-saudi`
occur in Release D — their P3 adoption/hardening was completed in `0.7.0`. Core
plans never edit the external repository, and it never edits core `src/`. Its
namespace stays `reserved`/`external` in the core inventory; an absent optional
package never fails the core gate. The repo runs its own CI and owns its own tag.
Internal refraction/ΔT adapters remain `@internal` inside core `Astro/`.

## Gate applied to each PR

Narrow commands first (`composer lint`, `composer test-unit`, `composer cs`,
`composer stan`, `composer arch`, `composer api-inventory:check`,
`composer changelog:check`, `composer validate --strict`, plus package-specific
checks and the docs-site build for documentation slices), then `composer ci`
with the 95% coverage ratchet intact. `composer validate:references` remains a
golden-source digest check, not a docs gate; keep it only where a golden source
is touched.

A `docs/README.md` map row must land in the **same commit** as the page it links:
`composer arch`'s `ArchDocsTest::testDocsMapLinksResolve` resolves every map link
and fails on a dangling target. The design/planning branch therefore contains no
rows for pages that implementation PRs have not yet created; the parent adds the
design-spec, artifact and per-PR-plan rows alongside those files.

**Core-repository PRs** that add a reserved class or schema id also, in the
**same commit**: (a) flip their core-scope row(s) from `reserved` to `shipped`
with a `shipped_in: "v0.8.0"` pin in `tools/generate_api_inventory.php`,
(b) regenerate `docs/artifacts/public-api-inventory.json` with
`php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json`,
and (c) add the `docs/user/api-reference.md` entry. `first_version` is pinned by
`shipped_in`, not read from a live tag, so generation is identical before and
after tagging. This applies to the §10.1 flips (models, ΔT, Moon/Qibla schemas,
`schema_key.qibla.diagnostics` via `SHIPPED_SCHEMA_VERSIONS`, profile ids) and
the §10.2 seeds (new Moon/Qibla VOs/services/port, additive assumption keys).
PR 9 regenerates the inventory with `LibraryVersion::CURRENT = '0.8.0'`; the tag
points at that merged commit.

**External-scope PRs** (PR 5) are exempt from (a)–(c); they declare their own
identities, version and owner in their package manifest, and their namespace row
stays `reserved`/`external` forever in the core inventory. Docs/ADR PRs (1, 6, 8)
change no `src/` and perform no inventory flip.

PRs touching `src/`, `tests/` or `tools/` get the mutation gate only when labelled
`release-readiness`; CI groups runs by PR head commit. No coverage floor is
lowered and no baseline is added. Any numeric drift needs a before/after
comparison, golden explanation and changelog entry. Every PR ends with a read-only
`al-falaq-reviewer` pass over `origin/main...HEAD`; actionable findings are fixed
before merge.

## Count variants

- **9 PRs** — baseline above (2 docs/ADR, 4 core implementation, 1 external
  adapter, 1 validation ledger, 1 integration; PR 5 is the only external repo).
- **7 PRs** — if ADR PRs 1 and 6 are folded into their implementation PRs 2 and 7.
- **8 PRs** — if the magnetic adapter ships only as a documented plain-`new`
  recipe (drop PR 5), keeping `AlFalaq\Magnetic\*` reserved/external.
- **+1 PR per additional magnetic model package** with a named owner and an
  accepted source (each its own repository and version stream).

The exit gate is demonstrable after PRs 3, 5 and 7 land and PR 8 records the
evidence; PR 9 makes the delivery complete rather than merely evidenced.
