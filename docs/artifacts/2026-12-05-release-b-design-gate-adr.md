# Release B design gate (PR 1)

**Date:** 2026-12-05
**Status:** Accepted for Release B planning. It authorizes no implementation
code, no new warning code, no changed status meaning and no change to an
existing result. It records the narrow amendments to the frozen design spec
listed in "Gate amendments to the frozen design spec" below; those are the only
spec changes this PR makes.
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
identifiers. This ADR records the five readiness decisions and the narrow
amendments to the frozen spec that the gate required; it does not authorize
implementation.

## 1. Civil-time and rollover policy (P1.2, PR 2)

**Context.** `PrayerSchedule` already stores UTC and `forZone()` only renders a
zone; `GregorianToHijriConverter` already supports a caller-zone civil date and
an explicit sunset frame. DST gaps/folds and day rollover are implicit.

**Decision.** The core gains `LocalDateContext` (zone + local date +
`DayRollover`) and `LocalWallTime` with `LocalTimeDisambiguation`. A zone is
accepted as an IANA name or `DateTimeZone` at the edge, never inferred from
coordinates, and the system clock is never read. `LocalDateContext` carries no
coordinates and no `CalculationParameters`. `DayRollover::MIDNIGHT` preserves
today's behavior; `SUNSET` is the existing Maghrib-probe frame and requires
explicit coordinates and parameters; `FAJR` is opt-in through the additive
`GregorianToHijriConverter::convertAtFajr(\DateTimeImmutable, HijriCalendar,
PrayerSchedule, PrayerSchedule, ?OffsetStore): HijriDate`, whose two schedules
supply the Fajr instants — the facade supports `MIDNIGHT` and `SUNSET` only and
throws rather than selecting a Fajr boundary. Disambiguation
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
under that package's MIT license — this is the design spec's "deterministic
core pack" (the default pack shipped with that optional package), not data in
`src/`. No CLDR/ICU data and no third-party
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
second serializer must never redefine payload keys. The wrapper id
`alfalaq.schema-envelope` (`1.0`) is a registered §9 schema id; when a
`LocalDateContext` was supplied the `display` block emits all three keys —
`zone`, `local_date` and `rollover`. Three version namespaces stay independent:
wrapper `1.0`, payload schema versions from §9 (every payload is `1.0`), and the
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
rule requires a new revision. The identities assigned to the shipped generated
tables — introduced as manifest data by PR 3, not by changing the converters —
are `hijri.dataset.umm_al_qura.none.v1` and
`hijri.dataset.mabims.<my|id|sg|bn>.v1`; the MABIMS segment is the lowercase
country code (`strtolower($country->value)`, e.g. `MY` → `my`). The calendar key
`uqu` stays `uqu` with `generated_table` status — never renamed to imply
official status. `MonthStartTable` implementations supply inert `readonly`
arrays through `key()`, `manifest()` and `starts(): list<CivilDate>`; the
adapter validates strictly increasing starts, contiguous Hijri months 1–12,
29/30-day lengths, no duplicates, non-empty range, non-empty version/revision
and digest consistency, and performs no I/O. The digest is an integrity check
against data supplied by the same package, **not** proof of authenticity;
signing, release verification and rollback identity belong to the P3
supply-chain workstream. An official Saudi dataset (or any other authority)
must be a separately named, separately licensed dataset selected explicitly by
the caller, with source, effective date, range and digest reviewed before code;
PR 8 records its source/license review and regeneration command, not P3's
rollback identity. No authority has been selected in PR 1.

**Consequences.** No silent fallback from generated `uqu` to an official table
and no silent extrapolation of an authority table. Forward/reverse range,
sunset-frame, offset-precedence and one-day-disagreement tests are mandatory; a
disagreement is a policy fact, not a tolerance failure. Owners: Calendar/data
team plus an authority reviewer per dataset.

## 5. Profile aliases and immutable policy IDs (P1.4, PR 4)

**Context.** `CalculationMethod` has 19 frozen cases; `defaultParameters()`
builds validated parameters for 18 of them (`NONE` has no defaults). A registry
must not turn those enum values into mutable configuration.

**Decision.** `CalculationProfile` holds identity and metadata only; policy
values live in `CalculationParameters`, which continues to own validation.
`ProfileRegistry::default()` registers exactly 18 legacy aliases
`prayer.profile.legacy.<enum value>` — one per case with defaults; `NONE` has no
alias and remains an explicit `CalculationParameters::create()` recipe. Each
alias's `parameters->toArray()` must equal the corresponding
`CalculationMethod::<case>->defaultParameters()->toArray()` byte-for-byte. A
non-legacy profile with missing authority metadata is rejected with
`ConfigurationException`/`ValidationException`. New profile ids
follow `prayer.profile.<namespace>.<name>.v<int>` and are immutable: a changed
rule gets a new revision. Profiles are code-defined only in Release B; no
remote loading, and data-defined profiles need a separate ADR. A profile
supplies the method layer only; `PrayerAdjustments::combinedWith()` sums the
method and caller offsets per prayer (+5 plus +3 yields +8, not an override),
within the `[-60, 60]` bound. No profile silently selects an authority or
overrides a caller's jurisdiction.

**Consequences.** Additive classes only, with no change to enum cases,
serialized values, golden rows or exception behavior. Each new religious or
regional profile needs a primary source, a dated interpretation, scope,
dissent, domain review, a provenance page and a compatibility entry; a profile
indistinguishable from an existing preset stays an extension recipe. Owners:
Domain/API team plus a domain reviewer per profile.

## Gate amendments to the frozen design spec

The readiness gate found six places where the frozen spec was unexecutable or
internally inconsistent. They are recorded here and applied to the spec in this
PR. The changes are exactly those listed below; no other frozen identity is
touched, and the `NONE` alias is removed because it never had a default set.

- **§5/§8/§11/§15.7 — FAJR rollover** has the named, registered entry point
  `GregorianToHijriConverter::convertAtFajr()` taking explicit today/tomorrow
  `PrayerSchedule`s; the facade supports `MIDNIGHT`/`SUNSET`. The frozen facade
  signature cannot receive a Fajr boundary.
- **§7/§11/§13 — legacy aliases are 18, not 19.** `CalculationMethod::NONE`
  throws from `defaultParameters()`, so no alias can equal it; inventing a
  canonical set would be new policy. `NONE` stays an explicit-create recipe.
- **§9 — `alfalaq.schema-envelope` (`1.0`)** is registered so the §9 fixture
  covers the wrapper id; `display` emits `zone`, `local_date` and `rollover`
  together when a `LocalDateContext` was supplied.
- **§11 — eleven further core types** (`FormatsLabels`, `SchemaId`,
  `SerializesToSchema`, `SchemaSerializer`, `CalculationProfile`,
  `ProfileRegistry`, `CalendarManifest`, `MonthStartTable`,
  `MonthStartTableCalendar`, `CalendarRegistry`, `DayRollover`) join the register
  so P2.6 classifies them; the generator and its artifact are updated together.
- **§12 — design dependency vs delivery order.** §12 is the design-level freeze
  order; the PR plan defines the delivery order (core types before the P1.6
  documents that describe them).
- **§6/§15.1 — dataset identity wording.** Dataset ids are introduced by PR 3,
  the MABIMS segment is lowercased, and §15.1 records shipped-vs-reserved
  statuses correctly.
- **Executed plans stay historical.** `docs/plans/2026-12-04-p2-6-compatibility-inventory.md`
  is not edited: its 19-alias wording and original seed list record what P2.6
  executed. The 18-alias correction, the two additional frozen shipped
  identifiers (`warning_codes.frozen`, `calculation_status.frozen`) and the
  concrete generated-table dataset ids are recorded here and applied to the
  design spec and the generated inventory instead.

## Cross-cutting consequences

- PR 1 changes no `src/` file, no golden, no warning code, no status meaning and
  no published page. It adds this ADR, the 9-PR plan artifact, five readiness
  briefs under `docs/plans/`, `docs/README.md` map rows, and the narrow
  spec/inventory amendments listed above (the generator and its generated
  artifact are regenerated together).
- Each implementation PR repeats the narrow-then-full gate from the plan
  artifact and carries its own docs, API reference, migration note and
  changelog entry.
- No implementation is authorized by this ADR. The P1 design spec, as amended
  above, remains the authority for any later identity change.

## Explicitly not decided here

No new authority dataset has been chosen; no new religious or regional profile
has been accepted; no facade or export package is in scope; no model horizon is
widened; no new warning code or status meaning is introduced.
