---
title: Calculation Profiles
description: Named, immutable prayer-policy identities — the 18 legacy aliases,
  shipped ADR revisions and caller-defined profiles.
slug: v0.8.2/profiles
---

# Calculation Profiles

A calculation profile names one validated set of prayer parameters so a
caller can select a policy by identity instead of rebuilding it. The
profile holds identity and metadata only — every angle, rule and offset
lives in `CalculationParameters`, which continues to own validation.
Registering or resolving a profile does not by itself change a calculation
result, add a warning, or enter the calculation-metadata envelope — the
parameters the caller passes still determine the result. The default
registry also appends accepted P2.4 revisions, currently
`prayer.profile.authority.craag_algiers.v1`; see
[Accepted authority profiles](../calculation-methods/#accepted-authority-profiles).

## Legacy aliases

`ProfileRegistry::default()` registers the 18 legacy aliases in enum
declaration order, followed by accepted P2.4 revisions (currently
`prayer.profile.authority.craag_algiers.v1`). Each alias id is
`prayer.profile.legacy.<enum value>` — for example
`prayer.profile.legacy.jakim` — and its parameters are byte-for-byte the
enum defaults. `NONE` has no defaults and therefore no alias; it stays an
explicit `CalculationParameters::create()` recipe, as before.

```php
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$profile = ProfileRegistry::default()->get('prayer.profile.legacy.jakim');
$coords = Coordinates::fromDegrees(3.1390, 101.6869); // Kuala Lumpur
$date = CivilDate::fromYmd(2025, 3, 1);
$schedule = PrayerTimesCalculator::defaultFor($profile->parameters)
    ->calculate($coords, $date, $profile->parameters);
```

An unknown id throws `ValidationException`. There is no silent fallback
to another authority's profile.

## Caller-defined profiles

Code-defined profiles use a versioned id,
`prayer.profile.<namespace>.<name>.v<int>`, and must carry non-blank
authority, source and version metadata:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;

$profile = CalculationProfile::create(
    id: 'prayer.profile.community.example.v1',
    parameters: CalculationMethod::QATAR->defaultParameters()->withFajrAngle(18.5),
    authority: 'Example Authority',
    source: 'Example guidance 2026',
    version: '1.0',
);
$registry = ProfileRegistry::default()->with($profile);
```

A changed rule is a new revision id, never an edit: registering the same
id twice is rejected. Profiles are code-defined only in this release —
there is no remote loading and no data-file profile format. A new
religious or regional core profile must pass the eight-field governance gate
in [How new profiles are accepted](../calculation-methods/#how-new-profiles-are-accepted);
until then it remains a documented extension recipe like the example above.

## Adjustments still layer

A profile supplies the method adjustment layer. Caller adjustments add
on top through `PrayerAdjustments::combinedWith()` — a +5 method offset
plus a +3 caller offset yields +8, bounded to ±60 minutes per prayer —
so registering a profile can never override a caller's jurisdiction.

## See also

* [Calculation Methods](../calculation-methods/) — the 18 presets behind the aliases
* [Calculation Metadata](../calculation-metadata/) — what the provenance envelope records
* [Errors](../errors/) — profile validation failures
