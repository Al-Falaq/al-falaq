# Release B — P1.3 calendar data and policy readiness

**Status:** Design-ready for PRs 3 and 8; P1 remains deferred in the current
`0.5.0` project status until Release B is approved. This brief settles
readiness only; it does not authorize code or adopt an authority dataset.
**Sequence:** PR 3 (core model) and PR 8 (first data package) of 9 in
`docs/artifacts/2026-12-05-release-b-pr-plan.md`.
**Design:** §6, §11, §13 and §14 of
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`.
**Decision record:** §4 of
`docs/artifacts/2026-12-05-release-b-design-gate-adr.md`.

## 1. User and policy problem

Users must be able to tell a rule-generated estimate from an official
authority announcement and choose one explicitly. A table-backed authority
calendar is a policy fact for that authority and range, never universal
astronomical truth.

## 2. Current seam

`HijriCalendar` drives conversion; `TabularCalendar`, `UmmAlQuraCalendar` and
`MabimsCalendar` own it; `OffsetStore` applies caller corrections;
`CalendarProvenance` reports per-result identity and the generated tables embed
SHA-256 constants. Trace these before adding a manifest or adapter.

## 3. Boundary and package decision

Core: `CalendarManifest` in `Hijri\ValueObjects`, `MonthStartTable` in
`Hijri\Contracts`, `MonthStartTableCalendar` in `Hijri\Strategies` and
`CalendarRegistry` in `Hijri\Services`. Data packages
(`al-falaq/hijri-data-<authority>`, `AlFalaq\Data\Hijri\<Authority>\*`) supply
inert `readonly` arrays only: no I/O, no network, no autoload side effects and
no executable code from the data author.

## 4. Compatibility plan

`uqu` stays `uqu` and `generated_table`; the identities assigned to the shipped
generated tables — introduced as manifest data by PR 3 — are
`hijri.dataset.umm_al_qura.none.v1` and the four MABIMS ids
`hijri.dataset.mabims.my.v1`, `hijri.dataset.mabims.id.v1`,
`hijri.dataset.mabims.sg.v1`, `hijri.dataset.mabims.bn.v1` — five concrete rows
registered as reserved before PR 3. The segment is
lowercased (`strtolower($country->value)`, e.g. `MY` → `my`), never the raw enum
value.
Manifest keys `dataset_id`,
`effective_date` and `revision` appear only through the P1.6 schema path;
`HijriCalculationOutcome::toArray()` stays byte-for-byte unchanged. A changed
source, range or rule gets a new revision, never a silent rewrite.

## 5. Evidence plan

Per dataset: stable key, family, authority/country/proxy, rule-or-table status,
Gregorian/Hijri span, source and effective date, generator and pin, digest,
license, update cadence, and estimate/generated/official classification. The
adapter's digest check is integrity, not authenticity; signing, release
verification and rollback identity belong to the P3 supply-chain workstream.
No authority is adopted in PR 1 — PR 8 requires its own source/license review
and regeneration command; it does not own P3's rollback identity.

## 6. Verification plan

Narrow first: strictly-increasing/contiguous-Hijri-months-1–12/29-30-day/
duplicate/non-empty-range/non-empty-version-revision/digest rejection tests,
forward and reverse range tests, sunset-frame and offset-precedence tests,
one-day disagreement examples, `composer lint`, `composer test-unit`, `composer
cs`, `composer stan`, `composer arch`, `composer changelog:check`, `composer
validate --strict`, and `composer api-inventory:check` after flipping this PR's
core-scope reserved rows — `CalendarManifest`, `MonthStartTable`,
`MonthStartTableCalendar`, `CalendarRegistry` and the five concrete
generated-table dataset identities `hijri.dataset.umm_al_qura.none.v1` and
`hijri.dataset.mabims.{my,id,sg,bn}.v1` — to `shipped` with a `shipped_in`
version in `tools/generate_api_inventory.php` and regenerating
`docs/artifacts/public-api-inventory.json` in the same commit. The
`alfalaq.hijri.calendar_manifest` schema id and the `manifest_key.*` rows stay
`reserved` until PR 5 delivers the schemas and serializer. `composer arch` only
asserts the documented↔discovered and reserved-status rules. Then `composer ci`. No golden row changes; a disagreement with an
authority is recorded as a policy fact, not a tolerance failure.

## 7. Documentation and release work

Add the contributor calendar-manifest appendix and provenance page, the
published calendar page and API-reference entries, a migration note, a
changelog entry and the generated published changelog. Each dataset records its
regeneration command; rollback identity is recorded by P3, not in the data
package.

## Acceptance fixtures

Invalid tables are rejected at construction; `uqu` is never presented as
official; an official table is selected only explicitly; sunset-frame and
offset precedence match the shipped behavior where they overlap; every dataset
carries digest, license, span and effective date before acceptance.
