<p align="center">
  <img src="al-falaq-logo.png" alt="al-falaq" width="180">
</p>

# al-falaq — Islamic astronomy for PHP

[![CI](https://github.com/Al-Falaq/al-falaq/actions/workflows/test.yml/badge.svg)](https://github.com/Al-Falaq/al-falaq/actions/workflows/test.yml)
[![Latest Version](https://img.shields.io/packagist/v/al-falaq/al-falaq.svg)](https://packagist.org/packages/al-falaq/al-falaq)
[![Total Downloads](https://img.shields.io/packagist/dt/al-falaq/al-falaq.svg)](https://packagist.org/packages/al-falaq/al-falaq)
[![PHP Version](https://img.shields.io/packagist/php-v/al-falaq/al-falaq.svg)](https://www.php.net/)
[![License](https://img.shields.io/packagist/l/al-falaq/al-falaq.svg)](LICENSE)

Offline, zero-dependency PHP 8.2+ library for Islamic astronomy: prayer times,
Qibla, Sunnah markers, crescent visibility, and Hijri conversion. Everything is
computed locally from the inputs you pass — no network calls, no framework, no
hidden clock reads. Current release: **`1.0.0`** (geomagnetism contract).

**Documentation:** [al-falaq.github.io/al-falaq](https://al-falaq.github.io/al-falaq/)
· **Package:** [al-falaq/al-falaq on Packagist](https://packagist.org/packages/al-falaq/al-falaq)

## Why al-falaq

- **No runtime dependencies.** Only PHP 8.2+ on a 64-bit build. No extensions
  beyond standard date support, no API keys, no services to start.
- **Offline and deterministic.** The library never reads "now" and never calls
  the network. Same inputs produce the same outputs forever, which makes results
  testable, replayable, and safe to cache.
- **The whole calendar, not just prayer times.** Ten daily markers (including
  Imsak, Syuruk, Ishraq and Dhuha), monthly timetables, next-prayer resolution,
  Qibla, Sunnah night fractions, four crescent-visibility criteria, and three
  Hijri calendars — Umm al-Qura, per-country MABIMS, and tabular.
- **Community conventions, made explicit.** 18 calculation presets with frozen
  defaults (Muslim World League, ISNA, Umm al-Qura, JAKIM, Kemenag, Diyanet,
  UOIF, Tehran, Morocco, and more), plus named, source-backed authority profiles
  such as the CRAAG / Algerian Ministry 2024 Algiers convention.
- **Optional fine-tuning.** You can adjust atmospheric conditions and time
  corrections when you need them, without changing any default result.
- **Explainable results.** Opt-in calculation metadata records where each number
  came from, the settings used, and any warnings, so a stored time can be
  checked later. Independent validation evidence and honest no-source findings
  are published alongside the code.
- **UTC for math, zones for display.** Compute in UTC, convert once at the edge;
  no daylight-saving surprises.

## Requirements

- PHP 8.2 or newer, 64-bit build.
- No runtime dependencies and no PHP extensions beyond standard date support.

## Install

```bash
composer require al-falaq/al-falaq
```

Nothing else to configure. See the [Packagist package](https://packagist.org/packages/al-falaq/al-falaq).

## Quickstart

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$coords = Coordinates::fromDegrees(3.1390, 101.6869); // Kuala Lumpur
$date = CivilDate::fromYmd(2025, 3, 1);               // a civil day, not a timestamp
$params = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters();

$schedule = PrayerTimesCalculator::default()->calculate($coords, $date, $params);

$display = $schedule->forZone(new DateTimeZone('Asia/Kuala_Lumpur'));
echo $display->timeFor(Prayer::FAJR)->format('H:i');    // 06:15
echo $display->timeFor(Prayer::MAGHRIB)->format('H:i'); // 19:27
```

`PrayerSchedule` holds ten UTC instants; `forZone()` converts them for display
only. That separation is what keeps a daylight-saving transition from shifting a
prayer by an hour. al-falaq never calls `now()` itself — when you need "what's
next", read the clock in your app and pass the UTC instant in.

Full walkthrough: [Getting Started](https://al-falaq.github.io/al-falaq/getting-started/).

## Beyond prayer times

All examples continue the variables above. Each capability has a full guide in
the [documentation](https://al-falaq.github.io/al-falaq/).

### Qibla and compass headings

```php
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;

$qibla = QiblaCalculator::default()->calculate($coords);   // fast path
echo round($qibla->direction, 2);                          // ~292.54°, from true north

$precise = QiblaCalculator::wgs84()->calculate($coords);   // more precise Earth model
```

`direction` is always true north and never changes. If you also want a **magnetic
compass** heading, pass a `GeomagneticEvaluation` (from an external
`GeomagneticModel` implementation) to `QiblaResult::magneticHeadingFrom()` —
the core derives declination from NED field components and ships no magnetic
model or coefficients, while nesting the full evaluation evidence in
`alfalaq.magnetic_heading` 2.0. Qibla results also include diagnostic facts
such as near-antipodal warnings.

[Qibla Direction](https://al-falaq.github.io/al-falaq/qibla/)

### Hijri dates

```php
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;

$hijri = GregorianToHijriConverter::default()->convert(
    new DateTimeImmutable('2025-03-01 12:00:00', new DateTimeZone('UTC')),
    new UmmAlQuraCalendar(),
);
echo $hijri->isoformat(); // 1446-09-01
```

[Hijri Converter](https://al-falaq.github.io/al-falaq/hijri-converter/) —
tabular, Umm al-Qura, per-country MABIMS, sunset rollover, and official
corrections.

### Timetables and "next prayer"

```php
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;

$month = (new TimetableService())->monthly(
    $coords, 2025, 3, CalculationMethod::JAKIM->defaultParameters(),
);
```

[Timetable & Next Prayer](https://al-falaq.github.io/al-falaq/timetable/) —
monthly rows plus a pure resolver that answers "Isha in 42 minutes" from
today's schedule, tomorrow's schedule, and a caller-supplied UTC instant.

### Sunnah markers, Moon details, and crescent visibility

```php
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\Prayer\Services\SunnahCalculator;

$sunnah = SunnahCalculator::fromCalculator(
    PrayerTimesCalculator::default(), $coords, $date, $params,
)->calculate();
echo $sunnah->tahajjudWindow()['from']->format('H:i'); // UTC

$verdicts = CrescentCalculator::default()->evaluate(
    $coords, CivilDate::fromYmd(2025, 2, 28),
);
$verdicts['yallop']->visible; // also 'odeh', 'mabims1992', 'neomabims2021'
```

Beyond the verdicts, the library can report the Moon's position, conjunctions,
moonset details, and a day-by-day series, and can store a caller's own sighting
report as evidence. A calculation is never an automatic sighting or an authority
announcement.

[Sunnah Times](https://al-falaq.github.io/al-falaq/sunnah-times/) ·
[Moon Sighting](https://al-falaq.github.io/al-falaq/moon-sighting/)

### Named profiles and provenance metadata

```php
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;

$profile = ProfileRegistry::default()->get('prayer.profile.authority.craag_algiers.v1');
$outcome = PrayerTimesCalculator::default()
    ->calculateWithMetadata($coords, $date, $profile->parameters);

$json = json_encode($outcome->toArray(), JSON_THROW_ON_ERROR);
```

Named profiles bundle a published set of rules with its source; they are opt-in
and never replace the 18 presets or your own adjustments. `calculate()` and
`calculateWithMetadata()` share one numeric pipeline — metadata is additive.

[Calculation Profiles](https://al-falaq.github.io/al-falaq/profiles/) ·
[Calculation Metadata](https://al-falaq.github.io/al-falaq/calculation-metadata/)

## Sibling packages

The core library is intentionally small and has **no** runtime dependencies.
Optional companion packages add extra conveniences — install only the ones you
need. Each has its own version and documentation.

| Package | What it gives you | When to use it |
| --- | --- | --- |
| [`al-falaq/locale`](https://github.com/Al-Falaq/locale) | Translated names and labels, plus numbering systems for different scripts | When your app shows month, prayer, or status labels to users in another language. It changes presentation only, never the times. |
| [`al-falaq/hijri-data-saudi`](https://github.com/Al-Falaq/hijri-data-saudi) | Official Saudi Umm al-Qura Hijri month starts (1446–1450 AH), with source details and attribution | When you need the official Saudi month-start table rather than the built-in generated Umm al-Qura calendar. |
| [`al-falaq/laravel`](https://github.com/Al-Falaq/laravel) | Laravel bindings, configuration, and helpers that wire al-falaq into a Laravel app | When your project uses Laravel and you want the library set up the Laravel way. All astronomy still happens in the core. |
| [`al-falaq/ics-export`](https://github.com/Al-Falaq/ics-export) | `.ics` calendar files from prayer timetables | When you want to import prayer times into Google Calendar, Apple Calendar, Outlook, or another calendar app. |
| [`al-falaq/timetable-export`](https://github.com/Al-Falaq/timetable-export) | CSV and JSON timetable files | When you want a spreadsheet, a data feed, or a file for another program — not a calendar import. |
| [`al-falaq/cli`](https://github.com/Al-Falaq/cli) | A command-line tool with reproducible input bundles | When you want to generate or replay timetables from a terminal or a script, for example to share an exact bug report. |
| [`al-falaq/geomagnetic-kernel`](https://github.com/Al-Falaq/geomagnetic-kernel) and admitted model packages | Planned external numerical kernel and geomagnetic model implementations | Not yet released; models target core `^1.0.0` and their own admission records. The retired `al-falaq/magnetic-declination` research preview is delisted and `AlFalaq\Magnetic\*` stays external. |

These packages are never required by the core, and the core works completely on
its own. See [Framework Integration](https://al-falaq.github.io/al-falaq/integration/)
for setup recipes.

## Accuracy and provenance

Prayer software inherits trust: someone sets an alarm by your output. The
astronomy is based on published sources (Meeus, *Astronomical Algorithms*, 2nd
ed.; USNO; Karney 2013 for WGS84 geodesics; the official tables and committee
criteria behind the presets), and numeric results are pinned by checked-in reference vectors.
Independent validation currently covers the Qibla geodesy family; the other
contexts carry documented evidence gaps rather than independent fixtures —
see the Independent Validation summary below.

See the full [Citations](https://al-falaq.github.io/al-falaq/citations/) page,
the [Independent Validation](https://al-falaq.github.io/al-falaq/validation/)
summary, and the [algorithm appendices](docs/README.md) for contributors.

## Limits and non-goals

- No CLI, HTTP endpoint, daemon, or telemetry in the core; the library is
  offline only. Use the sibling packages above for command-line or export needs.
- No built-in geomagnetic model, coefficient or kernel in the core: pass your
  own declination to `QiblaResult::magneticHeading()`, or pass a
  `GeomagneticEvaluation` from an external `GeomagneticModel` implementation
  to `QiblaResult::magneticHeadingFrom()`.
- Hijri coverage is exactly the shipped tables — Umm al-Qura 1423–1500, MABIMS
  1445–1500, and tabular conversion within the `CivilDate` window — with caller
  `OffsetStore` corrections. Tabular dates are arithmetic and can differ from
  observed months by a day or two; never present one as an observation.
- Built-in Hijri month names are `en`/`ar` only; use `al-falaq/locale` for wider
  language and numbering support.

## Framework integration

There are no service providers, bundles, facades, or config files. Every service
is constructed with plain `new` or a named factory, so the same wiring works in
Laravel, Symfony, WordPress, and plain PHP — only the location of the
construction code changes.

See [Framework Integration](https://al-falaq.github.io/al-falaq/integration/) and
the smoke-tested recipes in [`docs/integrations.md`](docs/integrations.md).

## Versioning and upgrades

The package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
While it is on `0.x`, minor releases may change the public API — read the
[Changelog](CHANGELOG.md) and the [Migration guide](https://al-falaq.github.io/al-falaq/migration/)
before upgrading.

## Contributing

Contributions are welcome. Run `composer install` and `composer ci`
(lint, code style, static analysis, changelog check, and tests) before opening a
pull request. See [`CONTRIBUTING.md`](CONTRIBUTING.md) for the rules and
[`RELEASING.md`](RELEASING.md) for the release procedure.

## Security

Please do not open a public issue for a suspected vulnerability. Report it
privately through the Security tab of this repository.

## License

al-falaq is released under the [MIT License](LICENSE).
