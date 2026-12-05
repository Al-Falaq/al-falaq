# Release B — P1.1 locale and formatting readiness

**Status:** Design-ready for PRs 6–7; P1 remains deferred in the current
`0.5.0` project status until Release B is approved. This brief settles
readiness only; it does not authorize code.
**Sequence:** PR 6 (core contract) and PR 7 (optional package) of 9 in
`docs/artifacts/2026-12-05-release-b-pr-plan.md`.
**Design:** §4, §11, §13 and §14 of
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`.
**Decision record:** §2 of
`docs/artifacts/2026-12-05-release-b-design-gate-adr.md`.

## 1. User and policy problem

Applications need localized prayer, month, criterion, warning and status labels
in RTL and non-Latin numeral systems. Localized output is presentation only;
the caller selects a locale, script and numbering system. A missing locale has
one documented, deterministic fallback, never a fabricated translation.

## 2. Current seam

`HijriMonth::label(string $locale)` supports `en`/`ar` without intl and stays
frozen. `PrayerSchedule::toArray()` is a stable machine shape, not a
presentation API. No formatter contract, locale value object or numbering
control exists today.

## 3. Boundary and package decision

Core: `LocaleId` in `SharedKernel\ValueObjects`, `FormatsLabels` in
`SharedKernel\Contracts`; no translated strings in astronomical value objects
and no `intl` requirement in `composer.json`. Optional package
`al-falaq/locale` (`AlFalaq\Locale\*`) owns `FallbackLabelFormatter`,
`IntlLabelFormatter` and `NumberingSystem`; the package declares its own SemVer
and a maintenance owner for its contents. This package holds the design spec's
"deterministic core pack" — the seed labels are project-authored `en`/`ar`/`fa`
under MIT and live in this package, not in `src/`;
other scripts are community packs with a declared compatible license.

## 4. Compatibility plan

Reserved identifiers from design-spec §11 are additive. `HijriMonth::label()`,
all calculation results, all `toArray()` shapes, machine statuses, enum keys,
units and ISO dates stay unchanged. Unknown label keys return the key itself.
An additive label key is a minor change in the locale package, not a core
schema change.

## 5. Evidence plan

Translation source and license are fixed by the design-gate ADR: project-authored
seed labels, MIT; no CLDR/ICU data copied. Community packs must record source,
license, reviewer and effective date before acceptance. No external data in
core tests.

## 6. Verification plan

Core PR: `composer lint`, `composer test-unit`, `composer cs`, `composer stan`,
`composer arch`, `composer changelog:check`, `composer validate --strict`, and
`composer api-inventory:check` after flipping this PR's core-scope reserved
rows — `LocaleId`, `FormatsLabels` and the six separately registered label
domains `label_domain.prayer`, `label_domain.hijri_month`,
`label_domain.criterion`, `label_domain.warning`, `label_domain.status` and
`label_domain.method` — to `shipped` with a `shipped_in` version in
`tools/generate_api_inventory.php` and regenerating
`docs/artifacts/public-api-inventory.json` in the same commit. The
`alfalaq.formatted_labels` schema id stays `reserved` until PR 5; the
`AlFalaq\Locale\*` namespace and `numbering_system.*` rows are `scope: external`
and stay `reserved` in the core inventory by design (the package carries its
own version). `composer arch` only asserts the documented↔discovered and
reserved-status rules. Then `composer ci`. Package PR: snapshot tests for Arabic RTL,
Arabic-Indic digits, Persian digits, a Latin locale, missing-locale fallback,
mixed localized/ISO output and a zone offset that crosses the displayed date;
a no-`intl` run must pass; package smoke test plus its own CI. No core golden
changes.

## 7. Documentation and release work

Document the fallback order (`ar-EG` → `ar` → `en`, `fa-IR` → `fa` → `en`) in
the formatter contract, add the published localization page and API-reference
entry, hand-author the migration note, update `CHANGELOG.md` and regenerate the
published changelog. The package declares the core version range it supports.

## Acceptance fixtures

Snapshots cover RTL direction, `arab` and `arabext` digits, Latin output,
missing-locale fallback, mixed localized/ISO output and a date-crossing zone
offset; no translated string appears in a wire payload; the fallback formatter
works without `intl`.
