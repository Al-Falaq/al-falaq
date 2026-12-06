# Release B — 9-PR delivery plan

**Date:** 2026-12-05
**Status:** Accepted decomposition of the agreed Release B scope. This is a
point-in-time record; do not rewrite it in place. Later verification belongs in
a new artifact or the CHANGELOG.
**Source:**
`docs/artifacts/2026-11-11-project-improvement-report.md`,
"Recommended release roadmap → Release B", workstreams P1.1–P1.4 and P1.6, and
decisions 2–5.
**Governing design:**
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`,
which freezes the vocabulary, package boundaries, schema ids and the §11
identifier register. This plan defines the delivery/commit order; §12 of the
spec defines the design-level dependency order. The narrow spec amendments made
alongside it are recorded in the design-gate ADR — every §11 identity is
unchanged.
**PR 1 branch:** `docs/release-b-pr1-plan-and-adr`, split from `main` at `6c66697`.

## Scope and exit gate

Release B delivers the five roadmap items for global edge support:

1. local civil-date / time-zone context (P1.2);
2. locale/formatting contracts and an optional `intl` adapter (P1.1);
3. JSON schemas and versioned serializers (P1.6);
4. an official/generated calendar data model (P1.3);
5. a profile registry with existing enum compatibility aliases (P1.4).

The exit gate from the report is:

> Representative users can generate localized prayer schedules and Hijri dates
> for DST, RTL, non-Latin numeral, dateline, and half-hour-zone cases without
> custom forks.

The convenience facade (P1.5), ICS/CSV exports, CLI and ecosystem adapters
(P1.7) belong to Release C. Solar/atmospheric models, the ΔT provider seam,
rich Moon outputs and magnetic declination belong to Release D.

## Why five PRs is not enough

The roadmap lists five workstreams, but the report says they are strategic
workstreams, not implementation tickets:

- Each workstream's Definition of Done requires implementation **plus** tests,
  provenance, documentation, API reference, migration guidance and a changelog
  entry to move together.
- Decision 2 puts the formatter and frequently updated authority tables in
  separately versioned packages, so some PRs cannot live in the core repo.
- Decision 4 requires an ADR with evidence, domain review, scope, dissent and
  vectors before any new authority or regional policy becomes a core profile.
- Release A's exit gate forbids silent output changes: the calendar and profile
  PRs must include before/after output comparisons and byte-for-byte alias
  proofs, not just green tests.

## The nine PRs, in sequence

| # | PR | Workstream | Repo | Why it is separate |
|---:|---|---|---|---|
| 1 | Release B design / ADR gate | The design-gate ADR, the 9-PR plan artifact, five readiness briefs and `docs/README.md` map rows | core (docs + inventory regen) | Settles public vocabulary, policy owner, package boundary, data source, compatibility and acceptance fixtures before code, without authorizing implementation. Records the narrow spec amendments and regenerates the inventory with its generator. |
| 2 | Civil-date / time-zone / rollover boundary | P1.2 | core | New `LocalDateContext`, `LocalWallTime`, `DayRollover` and `LocalTimeDisambiguation`; DST gap/fold, dateline, half-/quarter-hour zones, historical offsets and 1900/2100 edges; `forZone()` stays representation-only. |
| 3 | Calendar manifest + generic table adapter | P1.3 (core half) | core | Stable dataset identity, family, span, source/effective date, generator pin, digest, license, cadence and estimate-vs-official status; inert-data validation; UQ/MABIMS identity exposed without renaming `uqu` or changing outputs. |
| 4 | Profile registry + enum compatibility aliases | P1.4 | core | Immutable profiles, construction-time validation, code-defined profiles only, 18 legacy aliases byte-for-byte equal to their enum defaults (`NONE` stays an explicit `CalculationParameters::create()` recipe), serialized values preserved, provenance page. Follows PR 6, which delivers `LocaleId` for `CalculationProfile::language`. |
| 5 | Canonical schemas and serializers | P1.6 | core | Versioned schema ids (including `alfalaq.schema-envelope`), `toArray()` ownership, JSON Schema documents, valid/invalid fixtures, lossless round-trips and a contract test over `docs/integrations.md`; the prayer shape stays unchanged. |
| 6 | Formatter contract + locale-neutral types | P1.1 (core half) | core | BCP 47 subset, script, numbering system, direction and fallback-locale contract; no translated strings in value objects; ISO dates, enum keys, units and machine statuses remain locale-neutral. |
| 7 | Optional formatting package | P1.1 (edge half) | separate package | Licensed seed label pack, deterministic fallback that works without `intl`, plus an `intl` adapter; RTL, Arabic-Indic, Persian, Latin, missing-locale, mixed ISO/localized and zone-crossed-date snapshots. Keeps ICU out of the core's runtime `require`. Exempt from the core same-commit inventory flip: declares its own version/owner in the package manifest; core identity integration happens in a core-repository step. |
| 8 | First official/generated dataset | P1.3 (data half) | data package | A distinct, separately licensed identity with source/license record, digest, span and regeneration command; rollback identity is a P3 supply-chain record, not a PR 8 deliverable; never a rename of the generated tables. Exempt from the core same-commit inventory flip: declares its own version/owner in the package manifest; core identity integration happens in a core-repository step. Each further SEA/regional dataset is its own PR (10, 11, …). |
| 9 | Release B integration and release prep | all five | core (docs + version bump) | Final inventory verification (each core implementation PR flips its own reserved rows in the same commit), external-package identity integration, inventory regeneration with the version bump (the tag points at that commit), contributor and published pages updated, architecture notes synced, migration notes, changelog via `composer changelog`, `LibraryVersion` bump/tag, final `composer ci` evidence and an exit-gate demonstration. |

## Dependency order

`1 → {2, 3, 6} → 4 → 5 → {7, 8} → 9`

- PR 4 consumes `LocaleId` from PR 6 (`CalculationProfile::language: ?LocaleId`),
  so PR 6 precedes PR 4 — otherwise static analysis sees an undefined type.
- PR 5 consumes the local-context, dataset, profile and formatter identities
  fixed by PRs 2, 3, 4 and 6 (the §11 ids were frozen before P2.6 landed, so
  nothing is renamed).
- PR 7 consumes the core contract from PR 6 and the `alfalaq.formatted_labels`
  schema from PR 5.
- PR 8 consumes the manifest/adapter from PR 3 and the
  `alfalaq.hijri.calendar_manifest` schema from PR 5.
- PR 9 must be last so it verifies the final inventory and documents the
  shipped surface.

This is the concrete **delivery order**. Design-spec §12 is the **design-level
dependency order**: it freezes vocabulary, identifiers and contracts and is not
a commit schedule. Release B deliberately lands the core types (PRs 2–4, 6)
before the P1.6 JSON Schema documents (PR 5), because those documents validate
the shipped payload shapes; the §11 identities themselves never change. The
facade (P1.5) and adapters (P1.7) stay in Release C per the spec's release
target, so their later numbering is release scoping, not a dependency inversion.

## Gate applied to each PR

Narrow commands first (`composer lint`, `composer test-unit`, `composer cs`,
`composer stan`, `composer arch`, `composer changelog:check`,
`composer validate --strict`, `composer api-inventory:check`, plus
package-specific checks), then `composer ci` with the 95% coverage ratchet
intact. **Core-repository PRs** that add a reserved class, schema id or identity
also, in the **same commit**: (a) flip their core-scope row(s) from `reserved` to
`shipped` with a `shipped_in` version in `tools/generate_api_inventory.php`,
(b) regenerate `docs/artifacts/public-api-inventory.json` with
`php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json`,
and (c) add the `docs/user/api-reference.md` entry. `composer arch` only asserts
the documented↔discovered and reserved-status rules; it does not add types to
the inventory, and `composer api-inventory:check` only compares the generated
artifact — neither enforces (c) for non-class rows. PR 5 therefore extends
`ArchApiReferenceTest` to require API-reference coverage for every shipped
identity, including non-class rows.

PRs 7 and 8 are delivered from their own package repositories and cannot edit
core files in the same commit. They are exempt: external-scope rows
(`AlFalaq\Locale\*`, `AlFalaq\Data\Hijri\*`, `numbering_system.*`, and any row
whose `scope` is `external`) stay `reserved` in the core inventory by design,
and the core gate never fails because an optional package is absent. Each
package declares its own version, owner and identities in its manifest; a
core-repository integration step (part of PR 9 or a dedicated core PR)
documents those identities in the API reference and adds any new core-scope row.

`first_version` for a newly shipped reserved class is pinned by that row's
`shipped_in` value, set to the release tag name (for example `v0.6.0`). The
generator reads the pin instead of a live tag lookup, so generation is identical
before and after the tag is created and a checkout of the tagged commit passes
`composer api-inventory:check`. Historical classes without a pin keep their
tag-derived first version, which no longer changes once released. PR 9
regenerates the inventory with the version bump, the release tag points at that
commit, and PR 9 verifies the accumulated result; it is not the first place the
inventory is regenerated. PRs touching `src/`,
`tests/` or `tools/` get the mutation gate when labelled `release-readiness`;
CI groups mutation runs by PR head commit, so a later push cannot cancel an
in-flight shard. No coverage floor is lowered and no baseline is added. Any
numeric drift needs a before/after comparison, a golden explanation and a
changelog entry.

## Count variants

- **9 PRs** — baseline above (7 core, 1 formatter package, 1 data package).
- **8 PRs** — if the design ADRs and readiness briefs are tracked as GitHub
  issues instead of PR 1.
- **7 PRs** — if release prep is also folded into the implementation PRs.
- **+1 PR per additional authority dataset** (Southeast Asian, South Asian,
  Turkish, North African or European) beyond the first dataset in PR 8.

The exit gate is only demonstrable after PRs 2, 6 and 7 land. The remaining
PRs are what make the delivery complete rather than merely demo-able.
