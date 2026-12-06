# Release B — P1.4 extensible calculation profiles readiness

**Status:** Design-ready for PR 4; P1 remains deferred in the current `0.5.0`
project status until Release B is approved. This brief settles readiness only;
it does not authorize code or accept a new religious/regional policy.
**Sequence:** PR 4 of 9 in
`docs/artifacts/2026-12-05-release-b-pr-plan.md`, after PR 6 (which delivers the
`LocaleId` used by `CalculationProfile::language: ?LocaleId`).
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
`ProfileRegistry` in `Prayer\Services`. `CalculationProfile::language` is a
`?LocaleId` from PR 6, so PR 4 must not land before PR 6. Code-defined profiles
only in Release B; no remote loading and no data-defined profiles without a
separate ADR.
Framework types, I/O and network stay outside the core.

## 4. Compatibility plan

Every existing enum case and serialized value keeps working. The 18 legacy
aliases `prayer.profile.legacy.<enum value>` — one per case with defaults — must
produce `parameters->toArray()` byte-for-byte equal to the corresponding
`CalculationMethod::<case>->defaultParameters()->toArray()`;
`CalculationMethod::NONE` has no defaults and no alias, and stays an explicit
`CalculationParameters::create()` recipe. New ids follow
`prayer.profile.<namespace>.<name>.v<int>` and are immutable: a changed rule
gets a new revision. No signature, golden row, warning code or status meaning
changes. A profile supplies the method layer;
`PrayerAdjustments::combinedWith()` sums the method and caller offsets per
prayer (+5 method plus +3 caller yields +8, not an override).

## 5. Evidence plan

Profile construction reuses existing `CalculationParameters` validation — the
report's "contradictory configurations" are its Ramadan/method compatibility and
`dhuha >= ishraq` checks — and rejects a non-legacy profile with missing
authority metadata with `ConfigurationException`/`ValidationException`; no new
contradiction rule is invented beyond those checks. Any *new* religious or regional
profile needs a primary source, dated interpretation, geographic/effective
scope, disputed alternatives, test vectors, a domain reviewer, a provenance
page and an ADR before it can be a core profile. None is accepted in PR 1.

## 6. Verification plan

Narrow first: 18 alias equality tests, a `NONE`-has-no-alias test,
missing-authority metadata rejection, immutability tests, `composer lint`,
`composer test-unit`, `composer cs`, `composer stan`, `composer arch`,
`composer changelog:check`, `composer validate --strict`, and
`composer api-inventory:check` after flipping this PR's core-scope reserved
rows (`CalculationProfile` and `ProfileRegistry`) to `shipped` with a
`shipped_in` version in `tools/generate_api_inventory.php` and regenerating
`docs/artifacts/public-api-inventory.json` in the same commit. The
`alfalaq.profile` schema id and the `profile_id.community`/`profile_id.authority`
family rows stay `reserved` until a profile actually ships (schema id in PR 5).
`composer arch` only asserts the documented↔discovered and reserved-status
rules. Then `composer ci`. No golden changes expected; any drift needs a
before/after comparison and changelog entry.

## 7. Documentation and release work

Add the provenance page and community review record, the API-reference entry,
the published profile page, a migration note, `CHANGELOG.md` and the generated
published changelog. A profile indistinguishable from an existing preset stays
a documented extension recipe rather than a core default.

## Acceptance fixtures

All 18 aliases match enum defaults byte-for-byte; `NONE` has no alias; unknown
ids throw; a profile cannot override caller adjustments; a non-legacy profile
with missing authority metadata is rejected at construction;
`ProfileRegistry::default()` registers only the 18 aliases.
