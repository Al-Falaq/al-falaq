---
title: Framework Integration
description: Wire al-falaq into plain PHP, Laravel, Symfony, and WordPress with
  plain-new construction.
slug: v1.0.0/integration
---

# Framework Integration

al-falaq has no service providers, no bundles and no config files. A plain PHP root facade composes the shipped services for common workflows, but it reads no clock, infers no zone and selects no authority; every other service is constructed with `new` or a named factory. That means it wires the same way in every framework — the only thing that changes is where you put the construction code. This page shows the idiomatic spot in each ecosystem.

## First-party packages and recipe status

| Ecosystem | Status | Owner | Notes |
|---|---|---|---|
| Laravel | Packaged — [`al-falaq/laravel`](https://github.com/Al-Falaq/laravel) (latest tag `0.1.1`; planned `0.2.0` untagged on main) | al-falaq core team | Existing bridge; container bindings, published config and a Laravel-native clock. Adopts the core facade behind its own frozen `AlFalaqService` signatures and can opt into the core `CalculationCache` port. The planned `0.2.0` requires core `^0.8.0`; the tagged `0.1.1` supports core `^0.5.0 \|\| ^0.6.0 \|\| ^0.7.0`. |
| Presentation labels | Packaged — [`al-falaq/locale`](https://github.com/Al-Falaq/locale) | al-falaq core team | Optional `FormatsLabels` implementations and seed label packs used by the examples below. |
| Official Saudi Hijri data | Packaged — [`al-falaq/hijri-data-saudi`](https://github.com/Al-Falaq/hijri-data-saudi) | al-falaq core team | Optional KACST Umm al-Qura dataset (`uqu_saudi`) with its own manifest, digest and CC BY 4.0 attribution. |
| Geomagnetic kernel | External package — [`al-falaq/geomagnetic-kernel`](https://github.com/Al-Falaq/geomagnetic-kernel) targeting `1.0.0` | Al-Falaq maintainers (ADR v2) | Shared pure-PHP numerical kernel used by model packages, never by core; no model coefficients or policy. Core ships only the `Geomagnetism` request/evaluation contract and keeps its `php`-only runtime requirement. |
| WMM2025 geomagnetic model | External package — [`al-falaq/magnetic-wmm2025`](https://github.com/Al-Falaq/magnetic-wmm2025) targeting core `^1.0.0` + kernel `^1.0.0` | Al-Falaq maintainers (ADR v2) | First reference provider implementing `GeomagneticModel`, CI-validated against commit-pinned core/kernel release candidates with its own pinned coefficient identity, admission record and CI; publication follows the stable core/kernel tags. |
| WMMHR2025 / IGRF14 geomagnetic models | Reserved — intentionally deferred, no package yet | Al-Falaq maintainers (ADR v2) | [`Al-Falaq/magnetic-wmmhr2025`](https://github.com/Al-Falaq/magnetic-wmmhr2025) and [`Al-Falaq/magnetic-igrf14`](https://github.com/Al-Falaq/magnetic-igrf14) are name reservations only: no package, coefficients, admission record, vectors or release. Each future admission requires its own record and sign-off. |
| Magnetic declination (retired preview) | Abandoned — [`al-falaq/magnetic-declination`](https://github.com/Al-Falaq/magnetic-declination) `0.1.0`, superseded by `magnetic-wmm2025` | al-falaq core team | Abandoned/delisted synthetic fixture for the superseded v1 `ProvidesMagneticDeclination` seam; never installed as a real provider. Once published following the core/kernel stable tags, use `magnetic-wmm2025` instead. Its `v0.1.0` tag stays immutable for audit, and `AlFalaq\Magnetic\*` stays `reserved`/`external` forever. |
| Symfony | Recipe only — no package or owner yet | None named | Guidance below is plain PHP wiring; adopt it in your own application. |
| WordPress | Recipe only — no package or owner yet | None named | Guidance below is plain PHP wiring; adopt it in your own application. |
| PSR-15 middleware | Recipe only — no package or owner yet | None named | Sketch below; no `al-falaq/psr15` package exists yet. |

The optional packages are not installed with the core. Install only the ones
you use; the core keeps its `php`-only runtime requirement.

## The universal pattern

Default wiring covers nearly everyone. Reach for explicit construction only when you need a different strategy (say, WGS84 Qibla or a custom high-latitude rule):

```php
use AlFalaq\AlFalaq\Astro\Services\MeanSolarCalculator;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Strategies\MiddleOfNightCorrection;
use AlFalaq\AlFalaq\Prayer\Strategies\NearestLatitudeHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\SeasonAdjustedTwilight;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;

// Defaults — what most apps want:
$prayers = PrayerTimesCalculator::default();
$qibla = QiblaCalculator::default(); // spherical
$precise = QiblaCalculator::wgs84(); // ellipsoidal opt-in

// Rule-mapped — strategies follow your parameters:
$prayers = PrayerTimesCalculator::defaultFor($params);

// Explicit — the day engine comes first:
$prayers = new PrayerTimesCalculator(
    new MeanSolarCalculator(),
    new MiddleOfNightCorrection(),
    new NearestLatitudeHandler(),
    new SeasonAdjustedTwilight(),
);
```

`MeanSolarCalculator` is the stable default adapter for the internal day-engine port — naming it in explicit wiring is supported, and implementing the port is how test doubles plug in. Never import `Astro/` from userland otherwise; go through the feature services.

## External geomagnetic model implementations

Need a magnetic compass heading instead of true north? Construct a
`GeomagneticRequest` with explicit coordinates, a decimal-year
`GeomagneticEpoch` and an HAE `GeomagneticHeight`, pass it to an external
`Geomagnetism\Contracts\GeomagneticModel::evaluate()` implementation, and pass
the resulting `GeomagneticEvaluation` to `QiblaResult::magneticHeadingFrom()`.
The core has **no built-in magnetic model**, keeps its `php`-only runtime
requirement, reads no clock and makes no network or runtime file call; external
model packages ship their own pinned coefficient source, admission record,
accuracy/compass-zone evidence and CI.

The result is a **magnetic heading** (`alfalaq.magnetic_heading` 2.0) derived
from `qibla_true_north`, never "the Qibla bearing"; the nested
`alfalaq.geomagnetic_evaluation` 1.0 payload carries the complete model,
evaluator and coefficient identity, and `unavailable` is not a success outcome.
See [Qibla Direction](../qibla/#magnetic-headings-from-an-evaluation) for a
core-only illustration of the request/evaluation contract, sign convention and
validity rules. For a real model, once published following the core and kernel
stable tags, use the external
[`al-falaq/magnetic-wmm2025`](https://github.com/Al-Falaq/magnetic-wmm2025)
provider (targeting core `^1.0.0` and kernel `^1.0.0`) behind that contract;
until those tags and the provider release exist, no external geomagnetic
provider is available from a stable Composer release;
`Al-Falaq/magnetic-wmmhr2025` and `Al-Falaq/magnetic-igrf14` are reserved and
intentionally deferred with no package yet. The retired
`al-falaq/magnetic-declination` `0.1.0` research preview is abandoned/delisted,
its example is synthetic, and it is no longer wired to core;
`AlFalaq\Magnetic\*` stays `reserved`/`external` forever.

## Plain PHP and shared hosting

This is the first-class consumer. One file, no container:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$calculator = PrayerTimesCalculator::default();
$params = CalculationMethod::JAKIM->defaultParameters();
$zone = new DateTimeZone('Asia/Kuala_Lumpur');

// Which civil day is it *there*? Never PHP's default timezone.
$today = CivilDate::fromDateTime(new DateTimeImmutable('now', $zone));

$schedule = $calculator->calculate(
    Coordinates::fromDegrees(3.1390, 101.6869),
    $today,
    $params,
);

header('Content-Type: application/json');
echo json_encode($schedule->forZone($zone)->toArray());
```

No extensions beyond `date`, no network — it runs on the most restricted shared host. Note how the date is derived: `date('Y-m-d')` would read PHP's `date.timezone`, which on most hosts is UTC, so at 00:30 in Kuala Lumpur it would still report the *previous* civil day and you would serve yesterday's timetable. Deriving "today" from the publishing zone — or from the request's own timezone parameter — keeps the schedule and its rendering in agreement.

## Laravel

Build the calculator from the same parameters you pass to `calculate()`. `PrayerTimesCalculator::default()` always wires `NearestLatitudeHandler` for polar days; `defaultFor($params)` selects the handler named by your parameters. Because parameters are immutable values, build them per request (per user preference, per mosque setting) and derive the calculator from them. A shared singleton is safe only when every call uses the same high-latitude rule **and** the same polar rule:

```php
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;

$params = CalculationMethod::JAKIM->defaultParameters(); // from user/mosque settings
$calculator = PrayerTimesCalculator::defaultFor($params);
```

```php
// A controller method
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

public function show()
{
    $zone = new DateTimeZone($this->mosque->timezone);
    $params = CalculationMethod::JAKIM->defaultParameters();
    $calculator = PrayerTimesCalculator::defaultFor($params);
    $schedule = $calculator->calculate(
        Coordinates::fromDegrees((float) $this->mosque->lat, (float) $this->mosque->lng),
        CivilDate::fromDateTime(now($zone)->toImmutable()), // today *at the mosque*, not in the app's zone
        $params,
    );

    return response()->json(
        $schedule->forZone($zone)->toArray(),
    );
}
```

Read the clock with Carbon at the edge and pass UTC into the resolver — never let domain code see a Carbon instance:

```php
$nowUtc = now('UTC')->toImmutable();
$next = (new NextPrayerResolver())->resolve($today, $tomorrow, $nowUtc);
```

Cache monthly timetables (they are deterministic), keyed by the *complete* input — coordinates, year, month, and every field of `CalculationParameters` (method, madhab, high-latitude rule, polar rule, elevation, per-prayer adjustments) — **plus the calculation version** (`LibraryVersion::CURRENT` and `CalculationMethod::SOURCE_VERSION`). A changed input or a library upgrade that changes the algorithm is a new cache key, so a seasonal rule tweak or a corrected method can never serve a stale row. Without the version in the key, invalidate the cache on every upgrade; otherwise a TTL is unnecessary.

This key is valid only for calculators built with `defaultFor($params)`. `default()` always wires `NearestLatitudeHandler` and `MiddleOfNightCorrection` regardless of the parameters, and an injected `TimetableService` calculator keeps its own strategies, so both can produce different timetables for identical parameters. For those wirings, **require a strategy discriminator in the key or a separate cache namespace** — including the model/engine id and the wired high-latitude, polar, twilight and Isha/Maghrib rules: a TTL only delays the collision and can serve one calculator's timetable to another until expiry. `TimetableService::default()` is safe because it derives the calculator from the parameters on each call.

### The `al-falaq/laravel` bridge

If you want the configuration and clock glue supplied for you, install the
first-party bridge alongside a compatible core release (the tagged bridge
`0.1.1` supports core `0.5`, `0.6` or `0.7`; the planned, untagged `0.2.0` on
main requires core `^0.8.0`).
It auto-discovers its provider, publishes one config file and exposes the same
16 `AlFalaqService` operations whether the core facade is installed or not. Its
`prayerTimes()` and `prayerTimesWithMetadata()` now delegate to the core facade
on `0.7+` while preserving the bridge's coordinate/date resolution and clock
seam; all other operations are unchanged. The snippets above remain valid — the
bridge is additive, not a replacement.

```php
// Illustrative: requires `composer require al-falaq/laravel` and a compatible core.
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Laravel\Facades\AlFalaq as LaravelAlFalaq;

$zone = new DateTimeZone($request->input('zone', 'Asia/Kuala_Lumpur'));
$today = CivilDate::fromDateTime(new DateTimeImmutable('now', $zone)); // clock at the edge
$params = CalculationMethod::JAKIM->defaultParameters();
$schedule = LaravelAlFalaq::prayerTimes(
    Coordinates::fromDegrees(3.1390, 101.6869),
    $today,
    $params,
)->forZone($zone);
```

On core `0.7+`, applications that use the core cache port can opt into the
bridge's `CoreCacheAdapter`. It is deliberately not the default: the bridge's
own monthly cache stays as documented above, and overriding a calculator still
requires a discriminator. The adapter hashes the same full key record —
coordinates, year, month, complete parameters, library version, method source
version, package version and discriminator — so a version or parameter change
can never reuse a stale row.

```php
// Illustrative: the adapter class needs the 0.7 core cache port to be installed.
use AlFalaq\Laravel\Caching\CoreCacheAdapter;

$cache = new CoreCacheAdapter(app(\Illuminate\Contracts\Cache\Repository::class), 'alfalaq:');
```

## Symfony

**Status: recipe only.** There is no `al-falaq/symfony` package and no named
maintainer yet; the guidance below is plain PHP wiring you adopt in your own
application.

Same shape, autowiring-friendly. Build `CalculationParameters` from the user's settings entity and derive the calculator from those same parameters with `PrayerTimesCalculator::defaultFor($params)`; registering a single `default()` service would ignore per-request high-latitude and polar rules. A shared service is fine only when all calls use the same pair of rules. Inject the calculator in your service or controller and render with `forZone()`. For `psr/clock` users, Symfony's clock service plugs straight into the edge pattern: `$clock->now()` → normalise to UTC → pass in.

## WordPress

**Status: recipe only.** There is no `al-falaq/wordpress` package and no named
maintainer yet; the guidance below is plain PHP wiring you adopt in your own
application.

Shortcodes and REST endpoints both work; the constraints are old PHP habits, not the library. Guard the minimum version, keep computation out of the render path (transients for timetables), and always escape on output:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

add_shortcode('prayer_times', function ($atts) {
    if (version_compare(PHP_VERSION, '8.2', '<')) {
        return '';
    }

    // The site's timezone — not PHP's — decides which civil day it is.
    $today = CivilDate::fromDateTime(current_datetime());

    $schedule = PrayerTimesCalculator::default()->calculate(
        Coordinates::fromDegrees(3.1390, 101.6869),
        $today,
        CalculationMethod::JAKIM->defaultParameters(),
    );

    return esc_html(
        $schedule->forZone(wp_timezone())->timeFor(Prayer::FAJR)->format('H:i'),
    );
});
```

## PSR-15 middleware

**Status: recipe only.** There is no `al-falaq/psr15` package and no named
maintainer yet. A middleware can resolve the request's zone and date at the
edge, call the facade or a calculator, and put the resulting schedule in the
request attributes; the domain still receives only explicit UTC values.

```php
// Illustrative: no al-falaq/psr15 package exists; wire this in your own app.
use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$zone = new DateTimeZone($request->getQueryParams()['zone'] ?? 'UTC');
$today = CivilDate::fromDateTime(new DateTimeImmutable('now', $zone));
$params = CalculationMethod::JAKIM->defaultParameters();
$schedule = AlFalaq::default()->prayerTimes(
    Coordinates::fromDegrees(3.1390, 101.6869),
    $today,
    $params,
);

$request = $request->withAttribute('prayer_schedule', $schedule->forZone($zone));
```

## Output shapes for APIs

`PrayerSchedule::all()` keys are exactly `imsak, fajr, sunrise, syuruk, ishraq, dhuha, dhuhr, asr, maghrib, isha` in order (UTC); `toArray()` maps them to ISO-8601 strings; `DisplaySchedule::toArray()` renders the same keys in the display zone. No other keys arrive without a minor version bump — safe to serialise directly.

If you also need to record how a result was produced, see
[Calculation Metadata](../calculation-metadata/) for the opt-in
`calculateWithMetadata()` paths on prayer and Qibla results, the three Moon
metadata methods, and `convertWithMetadata()` for Hijri conversion. The compact
methods documented on this page are unchanged, remain the default, and are not
deprecated.

## See also

* [Getting Started](../getting-started/) — the three inputs in plain PHP
* [Calculation Metadata](../calculation-metadata/) — opt-in provenance for stored or audited results
* [Timezones & Display](../timezone/) — the UTC discipline behind every snippet here
* [Errors](../errors/) — what to catch at framework boundaries
