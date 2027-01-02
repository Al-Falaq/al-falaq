---
title: Migration
description: Upgrade between al-falaq versions — what changed, what breaks, and what to do.
slug: v1.0.0/migration
---

# Migration

This page collects the changes that require your attention when upgrading.

## Unreleased

## 1.0.0

### Core `1.0.0` — evaluation-based geomagnetism (breaking)

The `Geomagnetism` context replaces the Release D scalar magnetic-declination
preview with a full NED field evaluation contract. This is an **intentional
breaking change** in core `1.0.0`:

| Removed (v1) | Replacement (`1.0.0`) |
| --- | --- |
| `Qibla\Contracts\ProvidesMagneticDeclination::at(Coordinates, float): MagneticDeclination` | `Geomagnetism\Contracts\GeomagneticModel::evaluate(GeomagneticRequest): GeomagneticEvaluation` |
| `Qibla\ValueObjects\MagneticDeclination` | `Geomagnetism\ValueObjects\GeomagneticRequest` + `GeomagneticEvaluation` (with `GeomagneticEpoch`, `GeomagneticHeight`, `DeclinationAccuracy`, `CompassZoneAssessment`) |
| `QiblaResult::magneticHeadingWith(MagneticDeclination): MagneticHeading` | `QiblaResult::magneticHeadingFrom(GeomagneticEvaluation): MagneticHeading` |
| `alfalaq.magnetic_heading` `1.0` flat payload (`model_id`, `epoch`, `valid_range`, `uncertainty_degrees`) | `alfalaq.magnetic_heading` `2.0` with `evaluation` nesting the complete `alfalaq.geomagnetic_evaluation` `1.0` payload |

Height is now explicit kilometres above the WGS84 ellipsoid (HAE), with no
implicit default (`GeomagneticHeight::surface()` is `0.0` km HAE), and epoch is
a decimal year (`GeomagneticEpoch::fromCivilDate()` uses
`year + (dayOfYear - 1) / 365.25`). Core derives east-positive declination
`atan2(E, N)`, inclination `atan2(D, H)`, `H = hypot(N, E)` and `F = hypot(H, D)`
from NED components in nanoteslas; it ships no model, coefficients or kernel.
A `coefficientSource` must carry a non-null pinned SHA-256 `digest` and `range`,
and optional accuracy/compass-zone assessments default to explicit `null`.

The preserved scalar `QiblaResult::magneticHeading(mixed $declinationEast): float`,
true-north `direction`, `toArray()`, all prayer/Moon/Hijri/Qibla geodesy goldens
and common metadata `alfalaq.metadata` `1.1` are byte-identical. No warning
code, status meaning or `unavailable` outcome was added. The retired
`al-falaq/magnetic-declination` research preview is abandoned/delisted and
superseded by `al-falaq/magnetic-wmm2025` (once published following the core
and kernel stable tags);
`AlFalaq\Magnetic\*` stays `reserved`/`external` forever. See
[Qibla Direction](../qibla/#magnetic-headings-from-an-evaluation) and
[Framework Integration](../integration/#external-geomagnetic-model-implementations).

## 0.8.2

### Patch release — no migration required

`0.8.2` fixes Windows CRLF line endings in checked-in Moon schema fixtures used
by `composer test`, following the `v0.8.1` Windows release-gate failure. No
calculation, signature, result, golden row, warning code, status meaning,
metadata schema, `toArray()` shape or runtime dependency changed; existing
`0.8.0` and `0.8.1` callers need no code change.

## 0.8.1

### Patch release — no migration required

`0.8.1` fixes a Windows-only governance-record validation harness failure that blocked the `v0.8.0` Windows release gate. No calculation, signature, result, golden row, warning code, status meaning, metadata schema, `toArray()` shape or runtime dependency changed; existing `0.8.0` callers need no code change.

## 0.8.0

### Advanced astronomy additions are additive — no migration required

The Release D additions — `ObservationConditions`, `RefractionModel`,
`DeltaTProvider`/`DeltaTValue`, the rich Moon geometry and observation-report
payloads, `QiblaDiagnostics`, `MagneticDeclination`/`MagneticHeading`, and
`prayer.profile.authority.craag_algiers.v1` — are opt-in. No signature,
default numeric output, golden row, warning code, status meaning, metadata
schema, method-enum case or existing `toArray()` field changed, and caller
`with*()` adjustments still take precedence. The only shape change is a trailing
`diagnostics` key on `alfalaq.qibla.outcome` (`1.0` → `1.1`), which consumers
may ignore; `result` fields and the common `1.1` envelope stay byte-identical.
Magnetic declination is a caller-supplied/external-package fact, never a
built-in model, and a Moon criterion or observation report is evidence, never
an automatic sighting or authority announcement.

`ProfileRegistry::default()` now appends `prayer.profile.authority.craag_algiers.v1`
(CRAAG / Algerian Ministry of Religious Affairs and Wakfs 2024 Algiers
convention: 18° Fajr, 17° Isha, Maghrib 3 minutes after sunset) after the 18
legacy aliases; select it explicitly by id only when you want that convention.
One narrow collision case requires a code change: if your application
previously registered a caller-defined profile with the id
`prayer.profile.authority.craag_algiers.v1` through
`ProfileRegistry::default()->with()`, that call now throws
`ValidationException` because the id is already registered. Rename your custom
profile to a distinct id (your own namespace or a new revision id), update
references to that id, and register it under the new identity; profile ids are
immutable and `with()` rejects duplicates rather than replacing a rule.

## 0.7.0

### Facade, batch and cache are additive — no migration required

`AlFalaq\AlFalaq\AlFalaq` (the P1.5 root facade) and the P2.5 batch/cache
types (`CacheKey`, `CalculationCache`, `BatchTimetableService`, `BatchRow`
and the `alfalaq.batch.row` schema) are opt-in. Existing service wiring,
signatures, results, golden rows, warning codes, status meanings, metadata
schema and `toArray()` shapes are unchanged; nothing is discovered or
injected implicitly, and there is no hidden container, clock or authority.
Adopt the facade or the batch service only where a single-entry workflow or
per-day batching helps.

### Exports, CLI and bridges are optional packages

The `0.7.0` upgrade needs no code change: no signature, result, golden row,
warning code, status meaning, metadata schema or `toArray()` shape changed.
ICS export (`al-falaq/ics-export`), tabular export
(`al-falaq/timetable-export`) and the CLI (`al-falaq/cli`) ship on their own
version streams, as do the locale/formatting, official Saudi dataset and
Laravel adapter packages; the core keeps only contracts and plain-`new`
wiring recipes. Their namespace rows stay `reserved`/`external` in the core
inventory by design. The published adoption and governance pages added for
this release — [Benchmarks](../benchmarks/), [Why al-falaq](../why-al-falaq/)
and [Supply Chain](../supply-chain/) — are documentation only; see
[Framework Integration](../integration/) for wiring.

## 0.6.0

### Additive civil-time types — no migration required

`LocalDateContext`, `LocalWallTime`, `DayRollover` and
`LocalTimeDisambiguation` are opt-in additions in `SharedKernel`. They let a
caller supply a zone, local civil date and day-boundary policy without changing
any existing signature, golden row, warning code, status meaning or metadata
schema. Default metadata now reports `library_version` as `0.6.0`, so the
*values* in `HijriCalculationOutcome::toArray()` change while its shape does
not. Wall-clock resolution rejects DST gaps and folds by default;
existing calls keep the same behavior. See
[Timezones & Display](../timezone/) for examples.

### Calendar dataset identities — no migration required

`CalendarManifest`, `MonthStartTable`, `MonthStartTableCalendar` and
`CalendarRegistry` are opt-in additions in `Hijri`. Existing calendar keys,
conversions, metadata and `HijriCalculationOutcome::toArray()` are unchanged;
the five dataset ids are additive. See
[Hijri Converter](../hijri-converter/#choosing-a-dataset-explicitly) for dataset
selection.

### Locale identity and formatter contract — no migration required

`LocaleId` and `FormatsLabels` are opt-in additions in `SharedKernel`. They
carry a validated BCP 47 identity and a key-based presentation port; no
translated string, numbering system, `intl` requirement, calculation output,
`toArray()` shape or wire field changed. See [Localization](../localization/).

### Calculation profiles are additive (Release B)

`CalculationProfile` and `ProfileRegistry` are new opt-in types. Every
`CalculationMethod` case, serialized value and default parameter set is
unchanged, and existing `defaultParameters()` callers need no migration.
Callers who want named selection can resolve
`prayer.profile.legacy.<enum value>` from `ProfileRegistry::default()`
and pass `$profile->parameters` where they previously passed
`$method->defaultParameters()`.

### Canonical schemas are additive (Release B)

`SchemaId`, `SerializesToSchema` and `SchemaSerializer` are new opt-in types.
No existing `toArray()` shape changes — notably the prayer schedule shape in
[Framework Integration](../integration/) is byte-for-byte the same. Wrap a value
only when you need a versioned envelope; the wrapper adds `envelope`,
`envelope_version`, `schema`, `schema_version`, optional `display` and `data`,
and never rewrites a payload key. A `LocalDateContext` adds `display` at the
wrapper level only. Adding a payload key is a minor schema bump; removing,
renaming or changing a unit or meaning is a major bump with an ADR. Schema
versions are independent of the library version and of nested metadata
`1.1`.

### Release B packages are optional

The `0.6.0` upgrade needs no code change: every new type is opt-in and no
existing signature, result, golden row, warning code, status meaning, metadata
schema or `toArray()` shape changed. The formatter and official Saudi dataset
live in separately versioned packages; see [Localization](../localization/) and
[Hijri Converter](../hijri-converter/#official-saudi-dataset-optional-package).

## 0.4.1

### JAKIM Subuh now uses the official 18° angle — review stored schedules

The `JAKIM` preset replaces the obsolete 20° Fajr angle with the official 18°
decision of the 116th MKI Muzakarah (20–21 November 2019), applied nationwide
from Ramadan 2020. Subuh moves about eight minutes later, and Imsak (defined as
ten minutes before Subuh) moves with it. The other markers, including Isha at
18°, are unchanged. No signature, exception, serialized key or schema version
changed; if you cache or republish JAKIM times from an earlier release,
regenerate them.

To keep the previous convention, override the preset explicitly:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;

$params = CalculationMethod::JAKIM->defaultParameters()->withFajrAngle(20.0);
```

Every preset's metadata now reports
`CalculationMethod::SOURCE_VERSION = 'method-defaults-v2'`. JAKIM's golden is
an official e-Solat timetable record at the authority's published zone
reference points, drift-gated to ±5 minutes rather than checked for minute
parity against the old Python pin. See [Citations](../citations/) for the sources
and the [changelog](../changelog/) for the full release note.

## 0.4.0

### Additive applicability — no migration required

Metadata envelopes now use schema `1.1`, which adds one `applicability` key
recording validity ranges, assumptions and decision kinds. If you parse
metadata, ignore unknown keys; a result written under schema `1.0` stays
readable, and a stored payload without the new block is not a failed
calculation. Compact methods, return types, exception behavior and numeric
results are unchanged. See [Applicability](../applicability/) for what the block
means and [Calculation Metadata](../calculation-metadata/) for the full envelope
shape.

## 0.3.0

### Additive provenance API — no migration required

The calculation-metadata surface is purely additive. Existing methods, return
types, exception behavior, and numeric results are unchanged. Adopt the
opt-in methods only where you need the provenance envelope; see
[Calculation Metadata](../calculation-metadata/):

* Prayer: `PrayerTimesCalculator::calculateWithMetadata()` and
  `TimetableService::monthlyWithMetadata()`;
* Qibla: `QiblaCalculator::calculateWithMetadata()`;
* Moon: `CrescentCalculator::atSunsetWithMetadata()`,
  `evaluateWithMetadata()`, and `evaluateGeometryWithMetadata()`;
* Hijri: `GregorianToHijriConverter::convertWithMetadata()` returns a
  `HijriCalculationOutcome` with the same `HijriDate` and a provenance envelope.

## 0.2.0

### `ClockView` removed

`SharedKernel\Contracts\ClockView` shipped in 0.1.1 but the library never
used it. If you implemented the optional clock port for your edge, remove the
implementation and migrate any type hints to a host-owned clock interface (or
a PSR clock interface). Keep the adapter only if host code still calls
`now()` or uses it to supply `$nowUtc`; the library still takes `$nowUtc`
explicitly, and the `psr/clock` suggestion is unchanged.

### `TWILIGHT_ANGLE` requires an angle-based Isha

The prayer pipeline now rejects parameters that combine
`HighLatitudeRule::TWILIGHT_ANGLE` with an interval-based Isha rule — through
`PrayerTimesCalculator::default()` as well as `defaultFor()`. `calculate()`
raises `ConfigurationException` from `NightResolver` before the seasonal
split; previously the Moonsighting Committee / `SEASONAL_TWILIGHT` path could
skip that check. If you override a preset such as Umm al-Qura or Qatar with
`TWILIGHT_ANGLE`, choose a compatible high-latitude rule or switch Isha to an
angle-based rule (`AngleIsha`).

## 0.1.0

Everything below ships in 0.1.0 — the first tagged release.

The guiding promise for the architecture changes: `default()` / `defaultFor()` factories keep working across them — only explicit construction and custom strategy implementations need attention there. The [Hijri surface changes](#hijri-surface-changes) are the exception: they remove or narrow three public methods, so callers of those methods must update even when everything else is built through factories. Bugfixes that need no action are marked as such.

### Architecture deepening

One batch of seam-clarifying changes. If you wire with factories (as the [Framework Integration](../integration/) page recommends), skip to the next section — nothing here touches you.

1. **`PrayerTimesCalculator::__construct` takes the day engine first.** Inject `SolarDayEngine` (`MeanSolarCalculator` is the stable default adapter) ahead of the three strategies:

   ```php
   // Before:
   new PrayerTimesCalculator($highLatitude, $polar, $twilight);
   // After:
   new PrayerTimesCalculator(new MeanSolarCalculator(), $highLatitude, $polar, $twilight);
   ```

2. **Rule interfaces gain members.** `IshaRule` / `MaghribRule` gain `validate()`; `HighLatitudeCorrection::portions()` narrows to `(float $fajrAngle, ?float $ishaAngle)`; `PrayerTimesCalculatorInterface` gains `maghribAt()`. Custom strategy implementations must add the members (the shipped adapters already carry them).

3. **`AsrRule` seam deleted.** `AsrRule`, `ShafiAsr`, and `HanafiAsr` are gone; read the closed enum instead (it already carried the factor):

   ```php
   // Before:
   $asrRule = match ($madhab) { Madhab::SHAFI => new ShafiAsr(), /* ... */ };
   $asrRule->shadowLength();
   // After:
   $madhab->shadowLength(); // 1.0 Shafi, 2.0 Hanafi
   ```

4. **`SolarModel` folded into `SolarDayEngine`.** Hint the day-engine port; the narrow interface no longer exists. (`hourAngle` vs `hourAngleFloat` intentionally stay a pair: floored instants for minute parity, raw fractional hours for sub-second Julian-day math.)

5. **`QiblaCalculator` requires its geodesy.** `new QiblaCalculator()` with no argument no longer exists — use `::default()` / `::wgs84()` or inject a `GeodesyCalculator`. Kaaba digits moved with it (`GeodesyEngine::MAKKAH_*` → `GeodesyCalculator::MAKKAH_*`).

6. **`CrescentCalculator` takes a `ConjunctionSearch`.** Pass `EphemerisConjunctionSearch::default()` (or a test double) as the new argument; `LunarPosition` is deleted.

7. **Ramadan consistency fails fast.** `isRamadan` outside Umm al-Qura now throws in `create()` / `withRamadan()`, not at `calculate()` time. Move any rescue logic to parameter construction.

### `nightFraction` strictly-interior clamp (pure bugfix)

`SunnahTimes::nightFraction()` now clamps the minute-rounded result strictly inside the night. Before, on very short nights the rounded output could equal an anchor; after, `maghrib < result < fajr` always holds (for nights longer than two minutes). No caller changes needed:

```php
// Before: could return exactly maghrib on very short nights.
$night->nightFraction(0.001);
// After: clamped one minute inside the anchor.
```

### Hijri surface changes

Three intentional breaks, all SemVer-minor justified because the previous shapes could not express the required behaviour:

1. **`HijriDate::plusDays()` removed.** A Hijri date cannot know its own month length without a calendar, so day arithmetic moved to the calendar:

   ```php
   // Before:
   $date->plusDays(1);
   // After:
   $calendar->shift($date, 1);
   ```

2. **`HijriCalendar::fromGregorian()` narrowed to `CivilDate`.** The old `DateTimeImmutable|CivilDate` union forced the calendar to guess a frame; the caller now decides (see [Hijri Converter](../hijri-converter/)) and the calendar stays date-only. The interface also gained `toGregorian()` and `shift()`.

3. **Calendar coverage is explicit.** `UmmAlQuraCalendar` covers 1423-01…1500-12 AH and `MabimsCalendar` covers 1445-01…1500-12 AH; outside those spans they raise `HijriOutOfRangeException` instead of extrapolating. `HijriOutOfRangeException::forDate()` takes a range label as its third argument.

## See also

* [Changelog](../changelog/) — the release-by-release record
* [Errors](../errors/) — the exception hierarchy these changes throw into
* [Framework Integration](../integration/) — factory-first wiring that avoids most breakage
* [Independent Validation](../validation/) — what is checked against evidence outside the pinned implementation
