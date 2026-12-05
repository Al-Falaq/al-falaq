# Release B — P1.3 calendar data and policy readiness

**Status:** Ready for implementation PRs 3 and 8. This brief settles readiness
only; it does not authorize code or adopt an authority dataset.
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

`uqu` stays `uqu` and `generated_table`; shipped identities and spans stay
`hijri.dataset.umm_al_qura.none.v1` and
`hijri.dataset.mabims.<my|id|sg|bn>.v1`. Manifest keys `dataset_id`,
`effective_date` and `revision` appear only through the P1.6 schema path;
`HijriCalculationOutcome::toArray()` stays byte-for-byte unchanged. A changed
source, range or rule gets a new revision, never a silent rewrite.

## 5. Evidence plan

Per dataset: stable key, family, authority/country/proxy, rule-or-table status,
Gregorian/Hijri span, source and effective date, generator and pin, digest,
license, update cadence, and estimate/generated/official classification. The
adapter's digest check is integrity, not authenticity; signing and release
verification belong to the P3 supply-chain workstream. No authority is adopted
in PR 1 — PR 8 requires its own source/license review and rollback identity.

## 6. Verification plan

Narrow first: monotonic/contiguous/29-30-day/duplicate/range/digest rejection
tests, forward and reverse range tests, sunset-frame and offset-precedence
tests, one-day disagreement examples, `composer arch`, `composer test-unit`,
`composer cs`, `composer stan`, `composer changelog:check`; then `composer ci`.
No golden row changes; a disagreement with an authority is recorded as a policy
fact, not a tolerance failure.

## 7. Documentation and release work

Add the contributor calendar-manifest appendix and provenance page, the
published calendar page and API-reference entries, a migration note, a
changelog entry and the generated published changelog. Each dataset records its
regeneration command and rollback identity.

## Acceptance fixtures

Invalid tables are rejected at construction; `uqu` is never presented as
official; an official table is selected only explicitly; sunset-frame and
offset precedence match the shipped behavior where they overlap; every dataset
carries digest, license, span and effective date before acceptance.
