---
title: Framework Integration
description: Wire al-falaq into plain PHP, Laravel, Symfony, and WordPress with
  plain-new construction.
slug: v0.6.0/integration
---

# Framework Integration

al-falaq has no service providers, no bundles, no config files, and no facades. Every service is constructed with plain `new` or a named factory, which means it wires the same way in every framework — the only thing that changes is where you put the construction code. This page shows the idiomatic spot in each ecosystem.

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

This key is valid only for calculators built with `defaultFor($params)`. `default()` always wires `NearestLatitudeHandler` and `MiddleOfNightCorrection` regardless of the parameters, and an injected `TimetableService` calculator keeps its own strategies, so both can produce different timetables for identical parameters. For those wirings, include the calculator's strategy identity in the key (or set a TTL). `TimetableService::default()` is safe because it derives the calculator from the parameters on each call.

## Symfony

Same shape, autowiring-friendly. Build `CalculationParameters` from the user's settings entity and derive the calculator from those same parameters with `PrayerTimesCalculator::defaultFor($params)`; registering a single `default()` service would ignore per-request high-latitude and polar rules. A shared service is fine only when all calls use the same pair of rules. Inject the calculator in your service or controller and render with `forZone()`. For `psr/clock` users, Symfony's clock service plugs straight into the edge pattern: `$clock->now()` → normalise to UTC → pass in.

## WordPress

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

## Output shapes for APIs

`PrayerSchedule::all()` keys are exactly `imsak, fajr, sunrise, syuruk, ishraq, dhuha, dhuhr, asr, maghrib, isha` in order (UTC); `toArray()` maps them to ISO-8601 strings; `DisplaySchedule::toArray()` renders the same keys in the display zone. No other keys arrive without a minor version bump — safe to serialise directly.

If you also need to record how a result was produced, see
[Calculation Metadata](calculation-metadata/) for the opt-in
`calculateWithMetadata()` paths on prayer and Qibla results, the three Moon
metadata methods, and `convertWithMetadata()` for Hijri conversion. The compact
methods documented on this page are unchanged, remain the default, and are not
deprecated.

## See also

* [Getting Started](getting-started/) — the three inputs in plain PHP
* [Calculation Metadata](calculation-metadata/) — opt-in provenance for stored or audited results
* [Timezones & Display](timezone/) — the UTC discipline behind every snippet here
* [Errors](errors/) — what to catch at framework boundaries
