# Release B design gate (PR 1)

**Date:** 2026-12-05
**Status:** Accepted for Release B planning. It authorizes no implementation
code, no new warning code, no changed status meaning and no change to an
existing result.
**Governing design:**
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`
(frozen vocabulary, package boundaries, §9 schema ids, §11 identifier register,
§13 Definition of Ready).
**Sequencing:** `docs/artifacts/2026-12-05-release-b-pr-plan.md`.
**Source:** `docs/artifacts/2026-11-11-project-improvement-report.md`,
decisions 2–5 and the Release B roadmap.

## Context

The P1 design spec froze *what* the new vocabulary is, and P2.6 seeded the
public API inventory from its §11 register while the symbols are still absent
from `src/`. Before any Release B code is written, each workstream still needs
its Definition of Ready settled: policy owner, package boundary, evidence
source, compatibility approach and acceptance fixtures. Without that gate, the
calendar and profile work could acquire silent authority claims, the formatter
could pull ICU into the core, and the schema work could drift from the frozen
identifiers. This ADR records the five readiness decisions; it does not reopen
the design spec.

## 1. Civil-time and rollover policy (P1.2, PR 2)

**Context.** `PrayerSchedule` already stores UTC and `forZone()` only renders a
zone; `GregorianToHijriConverter` already supports a caller-zone civil date and
an explicit sunset frame. DST gaps/folds and day rollover are implicit.

**Decision.** The core gains `LocalDateContext` (zone + local date +
`DayRollover`) and `LocalWallTime` with `LocalTimeDisambiguation`. A zone is
accepted as an IANA name or `DateTimeZone` at the edge, never inferred from
coordinates, and the system clock is never read. `LocalDateContext` carries no
coordinates and no `CalculationParameters`. `DayRollover::MIDNIGHT` preserves
today's behavior; `SUNSET` is the existing Maghrib-probe frame; `FAJR` is opt-in
and needs explicit schedules at the orchestration boundary. Disambiguation
defaults to `REJECT` for both a spring gap and a fall fold; `EARLIER`/`LATER`
select a deterministic round-tripped UTC instant. `CivilDate` stays 1900–2100.

**Consequences.** Pure value objects and enums only; no tzdb data, no I/O and
no recomputation by `forZone()`. Fixtures must cover New York spring/fall DST,
Lord Howe, Kathmandu, UTC+14/UTC−12, a historical offset change and the
representable edges. Owner: Domain/API team.

## 2. Locale and formatting source, license and boundary (P1.1, PRs 6–7)

**Context.** `HijriMonth::label()` (`en`/`ar`) stays frozen; the report requires
a translation source and license to be chosen before promising labels, and
Decision 2 keeps ICU out of the core.

**Decision.** The core owns only `LocaleId`, `FormatsLabels` and the
presentation-only wire rule. The deterministic seed labels for `en`, `ar` and
`fa` are authored in the optional `al-falaq/locale` package (`AlFalaq\Locale\*`)
under that package's MIT license. No CLDR/ICU data and no third-party
translation catalogue is copied into the core or the seed pack in Release B.
Urdu, Malay, Indonesian, Turkish, Bengali and other scripts are
community-pack-only, each with a declared MIT-compatible license and a named
maintenance owner. `intl` is opt-in through `IntlLabelFormatter`; the fallback
formatter works without it. Unknown label keys return the key unchanged rather
than a fabricated translation. ISO dates, enum keys, units and machine statuses
stay locale-neutral on the wire.

**Consequences.** Formatting cannot change a numeric or policy answer. The seed
pack is deliberately partial and says so in its documentation; community packs
can widen coverage without a core release. Owners: maintainers for the seed
pack, community reviewers for additional locales.

## 3. Schema ownership and versioning (P1.6, PR 5)

**Context.** Prayer output has a stable array shape; other public outputs have
no schema id, JSON Schema directory or cross-language contract test. The P1
spec §9 already reserves every schema id and version.

**Decision.** `toArray()` remains the canonical *payload* serializer.
`SchemaSerializer` adds an opt-in wrapper (`envelope`, `envelope_version`,
`schema`, `schema_version`, `data`, optional `display`) and nothing else; a
second serializer must never redefine payload keys. Three version namespaces
stay independent: wrapper `1.0`, payload schema versions from §9, and the
shipped `CalculationMetadata::SCHEMA_VERSION = '1.1'` nested metadata envelope.
Adding a payload key is a minor schema bump; removal, rename, unit or meaning
change is major and needs an ADR. JSON Schema documents go under
`docs/schemas/` with a `docs/README.md` map row.

**Consequences.** Existing `toArray()` shapes and the prayer schema stay
byte-for-byte unchanged; no `DateTimeImmutable`, PHP enum object, internal
class name or exception message reaches the wire. Valid/invalid fixtures,
round-trip tests where lossless and a contract test executing the examples in
`docs/integrations.md` are mandatory. Owner: Domain/API team.

## 4. Calendar identity and generated-vs-official status (P1.3, PRs 3 and 8)

**Context.** `CalendarProvenance` already reports per-result identity, and the
UQ/MABIMS tables are generated data with embedded digests. There is no dataset
manifest or generic inert table adapter, and no official dataset.

**Decision.** `CalendarManifest` is a data-package descriptor, not a
replacement for per-result `CalendarProvenance`. Dataset ids follow
`hijri.dataset.<family>.<authority-or-none>.v<int>`; a changed source, range or
rule requires a new revision. The shipped identities stay
`hijri.dataset.umm_al_qura.none.v1` and `hijri.dataset.mabims.<my|id|sg|bn>.v1`,
and the calendar key `uqu` stays `uqu` with `generated_table` status — never
renamed to imply official status. `MonthStartTable` carries inert `readonly`
arrays only; the adapter validates strictly increasing contiguous starts,
29/30-day lengths, no duplicates, non-empty range and digest consistency, and
performs no I/O. The digest is an integrity check against data supplied by the
same package, **not** proof of authenticity; signing and release verification
belong to the P3 supply-chain workstream. An official Saudi dataset (or any
other authority) must be a separately named, separately licensed dataset
selected explicitly by the caller, with source, effective date, range, digest
and rollback identity reviewed before code. No authority has been selected in
PR 1.

**Consequences.** No silent fallback from generated `uqu` to an official table
and no silent extrapolation of an authority table. Forward/reverse range,
sunset-frame, offset-precedence and one-day-disagreement tests are mandatory; a
disagreement is a policy fact, not a tolerance failure. Owners: Calendar/data
team plus an authority reviewer per dataset.

## 5. Profile aliases and immutable policy IDs (P1.4, PR 4)

**Context.** `CalculationMethod` has 19 frozen cases and `defaultParameters()`
builds validated parameters. A registry must not turn those enum values into
mutable configuration.

**Decision.** `CalculationProfile` holds identity and metadata only; policy
values live in `CalculationParameters`, which continues to own validation.
`ProfileRegistry::default()` registers exactly the 19 legacy aliases
`prayer.profile.legacy.<enum value>`; each alias's `parameters->toArray()` must
equal the corresponding `CalculationMethod` case byte-for-byte. New profile ids
follow `prayer.profile.<namespace>.<name>.v<int>` and are immutable: a changed
rule gets a new revision. Profiles are code-defined only in Release B; no
remote loading, and data-defined profiles need a separate ADR. A profile
supplies the method layer only — caller adjustments still win through
`PrayerAdjustments::combinedWith()`. No profile silently selects an authority
or overrides a caller's jurisdiction.

**Consequences.** Additive classes only, with no change to enum cases,
serialized values, golden rows or exception behavior. Each new religious or
regional profile needs a primary source, a dated interpretation, scope,
dissent, domain review, a provenance page and a compatibility entry; a profile
indistinguishable from an existing preset stays an extension recipe. Owners:
Domain/API team plus a domain reviewer per profile.

## Cross-cutting consequences

- PR 1 changes no `src/` file, no generated inventory, no golden, no warning
  code, no status meaning and no published page. It adds this ADR, the 9-PR
  plan artifact, five readiness briefs under `docs/plans/` and `docs/README.md`
  map rows only.
- Each implementation PR repeats the narrow-then-full gate from the plan
  artifact and carries its own docs, API reference, migration note and
  changelog entry.
- No implementation is authorized by this ADR. The existing frozen P1 design
  spec remains the authority for any later identity change.

## Explicitly not decided here

No new authority dataset has been chosen; no new religious or regional profile
has been accepted; no facade or export package is in scope; no model horizon is
widened; no new warning code or status meaning is introduced.
