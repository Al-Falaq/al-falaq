---
title: Localization
description: Locale identities and the formatter contract — localized labels
  stay out of calculation and wire payloads.
slug: v0.8.2/localization
---

# Localization

al-falaq computes in UTC and returns typed values. Presentation labels are a
separate concern: the core provides a locale identity and a formatter contract.
The optional [al-falaq/locale](https://github.com/Al-Falaq/locale) package
(0.1.0) supplies the actual formatters — see [Optional formatter
package](#optional-formatter-package). The core runtime still adds no translated
string, `intl` requirement or CLDR/ICU data; the existing `HijriMonth::label()`
seam stays frozen and still provides the in-core `en`/`ar` Hijri month labels.

## Locale identities

`LocaleId::fromString()` accepts a deliberately restricted BCP 47 subset: a
two- or three-letter language, an optional four-letter script and an optional
two-letter or three-digit region. Subtags are normalised to BCP 47 casing.

```php
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;

$locale = LocaleId::fromString('EN-latn-us'); // "en-Latn-US"
$locale->language();                          // "en"
$locale->script();                            // "Latn"
$locale->region();                            // "US"
(string) LocaleId::fromString('ar-EG')->parent(); // "ar"
```

Variants, extensions, private-use subtags and grandfathered tags are rejected
with a `ValidationException`. `parent()` is strict BCP 47 truncation only; it
does not choose a fallback locale and never reads the clock or infers a locale
from coordinates.

## Formatter contract

`FormatsLabels` is a key-based driven port. It declares four operations:
`locale(): LocaleId` (the validated locale), `direction(): string` (`ltr` or
`rtl`), `number(int|float $value): string` (localised digits) and
`label(string $domain, string $key): string` (returns the key unchanged when it
has no translation, including for an unknown domain). The shipped
implementations live in the optional `al-falaq/locale` package; the core ships
no implementation. Do not redeclare the interface in application code.

The frozen domains are `prayer`, `hijri_month`, `criterion`, `warning`,
`status` and `method`. An implementation returns the key unchanged when it has
no translation; it never invents one. The key sets are fixed by the design
spec: prayer markers, Hijri months 1–12, the four criterion names, the eight
warning codes, the five statuses and the 19 method values. An unrecognised
domain is treated exactly like an unknown key: the key is returned unchanged,
never thrown. The frozen in-core `HijriMonth::label()` seam is unchanged and
remains the only shipped `en`/`ar` month-label path.

## Fallback boundary

The formatter owns fallback, not `LocaleId`: `ar-EG → ar → en`, `fa-IR → fa → en`,
and `ms-MY → en` with machine keys unchanged for any label not supplied by a
community pack. Default numbering is `latn` for `en`, `arab` for `ar` and
`arabext` for `fa`, and an implementation may override it explicitly. Unknown
label keys return the key unchanged in every numbering system. The
shipped seed pack covers `en`, `ar` and `fa`; Urdu,
Malay, Indonesian, Turkish, Bengali and other scripts are community-pack-only,
each with a declared MIT-compatible license and a named owner. The
`FallbackLabelFormatter` works without `intl`; the opt-in `IntlLabelFormatter`
adapter uses ICU for numbers only. Both live in the optional package described
below.

Formatted strings are presentation output only. Outcome schemas keep ISO dates,
enum values, units and machine statuses locale-neutral, so a mixed
localized/ISO output is a formatter concern, not a schema change. No formatted
string is written into an astronomical value object.

## Optional formatter package

The core owns the `LocaleId` and `FormatsLabels` contracts but ships no
translated strings and requires no `intl`. The optional
[al-falaq/locale](https://github.com/Al-Falaq/locale) package (0.1.0, MIT)
supplies `FallbackLabelFormatter` for `en`, `ar` and `fa` with deterministic
Arabic-Indic / Extended Arabic-Indic / Latin digits, the documented
`ar-EG → ar → en` fallback chain, and an opt-in `IntlLabelFormatter` that uses
ICU for numbers only with the digit system pinned. Unknown keys return the key
unchanged. Formatting never changes an ISO date, enum key, unit, machine status
or calculation result. Other locales belong to separately reviewed community
packs.
