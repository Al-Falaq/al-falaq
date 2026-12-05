# Release B — P1.4 extensible calculation profiles readiness

**Status:** Ready for implementation PR 4. This brief settles readiness only;
it does not authorize code or accept a new religious/regional policy.
**Sequence:** PR 4 of 9 in
`docs/artifacts/2026-12-05-release-b-pr-plan.md`.
**Design:** §7, §11, §13 and §14 of
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`.
**Decision record:** §5 of
`docs/artifacts/2026-12-05-release-b-design-gate-adr.md`.

## 1. User and policy problem

Regional methods need a named, documented identity without expanding the
closed `CalculationMethod` enum into an unbounded list. A caller must be able to
choose an authority explicitly and see which source and version produced the
result.

## 2. Current seam

`CalculationMethod` has 19 frozen cases; `defaultParameters()` constructs
validated `CalculationParameters`; strategy contracts already accept custom
behavior. Trace those before adding a registry — the profile holds identity and
metadata, not a second copy of policy values.

## 3. Boundary and package decision

Zero-dependency core: `CalculationProfile` in `Prayer\ValueObjects` and
`ProfileRegistry` in `Prayer\Services`. Code-defined profiles only in Release
B; no remote loading and no data-defined profiles without a separate ADR.
Framework types, I/O and network stay outside the core.

## 4. Compatibility plan

Every existing enum case and serialized value keeps working. The 19 legacy
aliases `prayer.profile.legacy.<enum value>` must produce
`parameters->toArray()` byte-for-byte equal to the corresponding
`CalculationMethod` defaults. New ids follow
`prayer.profile.<namespace>.<name>.v<int>` and are immutable: a changed rule
gets a new revision. No signature, golden row, warning code or status meaning
changes. A profile supplies the method layer; caller adjustments still win via
`PrayerAdjustments::combinedWith()`.

## 5. Evidence plan

Profile construction reuses existing parameter validation and rejects
contradictory Fajr/Isha/Maghrib, Madhab, high-latitude, polar, Ramadan or
adjustment choices with typed exceptions. Any *new* religious or regional
profile needs a primary source, dated interpretation, geographic/effective
scope, disputed alternatives, test vectors, a domain reviewer, a provenance
page and an ADR before it can be a core profile. None is accepted in PR 1.

## 6. Verification plan

Narrow first: 19 alias equality tests, contradictory-configuration rejection,
immutability tests, `composer arch` (new public types in the inventory),
`composer test-unit`, `composer cs`, `composer stan`, `composer
changelog:check`; then `composer ci`. No golden changes expected; any drift
needs a before/after comparison and changelog entry.

## 7. Documentation and release work

Add the provenance page and community review record, the API-reference entry,
the published profile page, a migration note, `CHANGELOG.md` and the generated
published changelog. A profile indistinguishable from an existing preset stays
a documented extension recipe rather than a core default.

## Acceptance fixtures

All 19 aliases match enum defaults byte-for-byte; unknown ids throw; a profile
cannot override caller adjustments; contradictory configurations are rejected
at construction; `ProfileRegistry::default()` registers only the 19 aliases.
