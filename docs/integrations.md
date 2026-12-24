# integrations — wiring this library into any PHP app

There are no service providers, bundles, or config files. Every service is
constructed with plain `new` or a named factory, in any app — framework or
not.

Every PHP block below is self-contained and is executed **verbatim** by
`tests/Wiring/CalculatorWiringTest.php`. A renamed constructor, an
incompatible signature change, or an unqualified global class in a snippet
fails the build.

## Convenience facade

For common workflows the root facade composes the shipped services. It never
reads a clock, infers a zone or selects an authority; ambiguous choices require
an explicit profile or parameter set. `LocalDateContext` rules differ between
prayer and Hijri operations; see the [root facade guidance](user/api-reference.md#root-facade)
for the canonical usage and serialization requirements.

```php
use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2026, 12, 14);
$parameters = CalculationMethod::JAKIM->defaultParameters();

$schedule = AlFalaq::default()->prayerTimes($coordinates, $date, $parameters);
$outcome = AlFalaq::default()->prayerTimesWithMetadata($coordinates, $date, $parameters);
```

## Prayer times

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$calculator = PrayerTimesCalculator::default();
$params = CalculationMethod::SINGAPORE->defaultParameters();
$schedule = $calculator->calculate(
    Coordinates::fromDegrees(3.1390, 101.6869),
    CivilDate::fromYmd(2025, 3, 1),
    $params,
);
```

## Prayer times — explicit strategy wiring

Inject strategies explicitly instead of `default()`:

```php
use AlFalaq\AlFalaq\Astro\Services\MeanSolarCalculator;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Strategies\MiddleOfNightCorrection;
use AlFalaq\AlFalaq\Prayer\Strategies\NearestLatitudeHandler;
use AlFalaq\AlFalaq\Prayer\Strategies\SeasonAdjustedTwilight;

$calculator = new PrayerTimesCalculator(
    new MeanSolarCalculator(),
    new MiddleOfNightCorrection(),
    new NearestLatitudeHandler(),
    new SeasonAdjustedTwilight(),
);
```

`MeanSolarCalculator` is the stable default `SolarDayEngine` adapter: naming
it here for explicit wiring is supported (implement the port instead for test
doubles).

## Qibla

```php
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$spherical = QiblaCalculator::default(); // spherical earth
$precise = QiblaCalculator::wgs84();     // WGS84/Karney

$result = $spherical->calculate(Coordinates::fromDegrees(3.1390, 101.6869));
$preciseResult = $precise->calculate(Coordinates::fromDegrees(3.1390, 101.6869));
```

## Timetable

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$month = TimetableService::default()->monthly(
    Coordinates::fromDegrees(3.1390, 101.6869),
    2025,
    3,
    CalculationMethod::SINGAPORE->defaultParameters(),
);
```

`monthly()` returns one UTC `PrayerSchedule` per calendar day, in order.
There is no yearly helper by design: loop `monthly()`.

## Calculation metadata

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$calculator = PrayerTimesCalculator::default();
$params = CalculationMethod::SINGAPORE->defaultParameters();
$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);

$outcome = $calculator->calculateWithMetadata(
    $coordinates,
    CivilDate::fromYmd(2025, 3, 1),
    $params,
);
$metadata = $outcome->metadata->toArray();
$json = json_encode($outcome->toArray(), JSON_THROW_ON_ERROR);

$monthOutcomes = TimetableService::default()->monthlyWithMetadata(
    $coordinates,
    2025,
    3,
    $params,
);
```

`calculateWithMetadata()` and `monthlyWithMetadata()` add provenance without
changing the legacy methods: the same inputs produce the same `PrayerSchedule`
through `calculate()` / `monthly()`. The JSON shape is documented at
[Calculation Metadata](user/calculation-metadata.md).

## Qibla metadata

```php
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$qiblaOutcome = QiblaCalculator::wgs84()->calculateWithMetadata(
    Coordinates::fromDegrees(3.1390, 101.6869),
);
$qiblaMetadata = $qiblaOutcome->metadata->toArray();
```

The result stays a `QiblaResult`; `heading_reference` is always `true_north`,
and `magnetic_declination_degrees` is always `null` in core metadata because
the core ships no geomagnetic model (an opt-in magnetic heading comes from a
caller-supplied `MagneticDeclination` or the external adapter below).

### Optional magnetic declination adapter

The separately versioned `al-falaq/magnetic-declination` `0.1.0` package
(`AlFalaq\Magnetic\<Model>`; its `0.1.0` tag is pending core `v0.8.0` and
requires core `^0.8.0`) implements the core
`Qibla\Contracts\ProvidesMagneticDeclination` port over caller-supplied inert
data. It has its own source manifest, canonical SHA-256 digest and CI; the core
never requires it, reads no clock and performs no I/O or network access for it.
Its shipped example is a synthetic research fixture, not a geomagnetic model —
no concrete model, coefficients, owner or epoch are admitted until the
package's governance ADR is accepted.

Illustrative only — the external adapter is not in core dev dependencies, so
this block is intentionally not a `php` fence and is never executed by
[`CalculatorWiringTest`](../tests/Wiring/CalculatorWiringTest.php):

```text
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Magnetic\Example\ExampleDeclinationProvider;

$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$decimalYear = 2026.5;

// Caller-supplied authoritative inert data (example values are research placeholders).
$provider = new ExampleDeclinationProvider([
    'valid_from' => 2020.0,
    'valid_to' => 2030.0,
    'degrees_east' => 10.5,
    'uncertainty_degrees' => 0.25,
]);
$declination = $provider->at($coordinates, $decimalYear);
$result = new QiblaResult(290.0, 5214.0);
$heading = $result->magneticHeadingWith($declination);
```

The returned `MagneticHeading` is labeled `heading_reference: 'magnetic'` and
`derived_from: 'qibla_true_north'`; it never replaces `QiblaResult::direction`
or the "Qibla bearing", and `unavailable` is never a successful outcome. The
snippet is documentation only — core tests never execute external-package
snippets and core dev dependencies never install the adapter. See the
[package README](https://github.com/Al-Falaq/magnetic-declination) for its
manifest, verifier and admission gate.

## Moon metadata

```php
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$moon = CrescentCalculator::default();
$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2025, 2, 28);

$moonOutcome = $moon->atSunsetWithMetadata($coordinates, $date);
$moonMetadata = $moonOutcome->metadata->toArray();

$moonEvaluation = $moon->evaluateWithMetadata($coordinates, $date);
$moonEvaluationMetadata = $moonEvaluation->metadata->toArray();
```

The geometry outcome carries ephemeris, conjunction-search, ΔT, and solar
sources. The evaluation outcome adds the four criterion sources and the
`crescent_criterion_is_not_observation` warning; a verdict is not a sighting.

## Sunnah

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\SunnahCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$sunnah = SunnahCalculator::fromCalculator(
    PrayerTimesCalculator::default(),
    Coordinates::fromDegrees(3.1390, 101.6869),
    CivilDate::fromYmd(2025, 3, 1),
    CalculationMethod::SINGAPORE->defaultParameters(),
)->calculate();
```

The night runs tonight's maghrib → tomorrow's fajr. `forZone()` converts the
markers for display; the values are UTC.

## Crescent visibility

```php
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$crescent = CrescentCalculator::default();
$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2025, 2, 28);

$geometry = $crescent->atSunset($coordinates, $date);
$verdicts = $crescent->evaluate($coordinates, $date);
```

`$verdicts` carries one `CrescentVerdict` per criterion under the keys
`yallop`, `odeh`, `mabims1992`, and `neomabims2021`. Pass
`$crescent->evaluateGeometry($geometry)` to reuse geometry you already hold.

## Hijri conversion

```php
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$converter = GregorianToHijriConverter::default();

// The caller's own zone decides the civil date (a local wall-clock date):
$hijri = $converter->convert(
    new \DateTimeImmutable('2025-03-01 12:00:00', new \DateTimeZone('Asia/Kuala_Lumpur')),
    new UmmAlQuraCalendar(),
);

// Or roll the UTC date at the observer's maghrib:
$hijriAtSunset = $converter->convert(
    new \DateTimeImmutable('2025-03-01 12:00:00', new \DateTimeZone('UTC')),
    new UmmAlQuraCalendar(),
    Coordinates::fromDegrees(3.1390, 101.6869),
    CalculationMethod::SINGAPORE->defaultParameters(),
    changeAtSunset: true,
);
```

Other calendars are `TabularCalendar()` and
`MabimsCalendar(MabimsCountry::MY)`. An optional `OffsetStore`
implementation applies official day corrections after conversion; for MABIMS,
`MabimsCalendar::country()` identifies the member state so per-country
corrections can be keyed correctly (`name()` is `'mabims'` for all four).

## Hijri metadata

```php
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$hijriMetadataOutcome = GregorianToHijriConverter::default()->convertWithMetadata(
    new \DateTimeImmutable('2026-11-14 20:00:00', new \DateTimeZone('Asia/Kuala_Lumpur')),
    new MabimsCalendar(MabimsCountry::MY),
    Coordinates::fromDegrees(3.1390, 101.6869),
    CalculationMethod::SINGAPORE->defaultParameters(),
    changeAtSunset: true,
);

$hijriMetadata = $hijriMetadataOutcome->metadata->toArray();
```

The instant is `12:00Z` on 14 November, after the Kuala Lumpur maghrib, so the
UTC date rolls forward to 15 November. The result stays a `HijriDate`; the
metadata reports `calendar.key = mabims`, `calendar.authority = MY`, the
generated-table warning, and `hijri.maghrib-probe` as its source. `convert()`
with the same arguments returns that same date without reading provenance.

## Applicability

Read the applicability block from an existing metadata outcome — no new
calculation, no extra wiring:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$outcome = PrayerTimesCalculator::default()->calculateWithMetadata(
    Coordinates::fromDegrees(3.1390, 101.6869),
    CivilDate::fromYmd(2025, 3, 1),
    CalculationMethod::SINGAPORE->defaultParameters(),
);
$applicability = $outcome->metadata->toArray()['applicability'];
$json = json_encode($applicability, JSON_THROW_ON_ERROR);
```

`applicability` is the seventh key of the shared envelope (`schema_version`
`1.1`); it reports validity ranges, assumptions and a decision kind for the
same run as the result. Status stays derived only from warnings. See the
contributor [applicability matrix](applicability.md) and the published
[Applicability guide](user/applicability.md) for how to read the block.

## Clock input (edges only)

The domain never reads the clock. Callers pass time explicitly:

```php
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\NextPrayerResolver;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$calculator = PrayerTimesCalculator::default();
$params = CalculationMethod::SINGAPORE->defaultParameters();
$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$today = $calculator->calculate($coordinates, CivilDate::fromYmd(2025, 3, 1), $params);
$tomorrow = $calculator->calculate($coordinates, CivilDate::fromYmd(2025, 3, 2), $params);
$nowUtc = new \DateTimeImmutable('2025-03-01 12:00:00', new \DateTimeZone('UTC'));

$next = NextPrayerResolver::default()->resolve($today, $tomorrow, $nowUtc);
```

If the host app uses `psr/clock` (suggested, never required), call
`$clock->now()` at the edge and pass the result in — the library never
type-hints it.

## Canonical schemas

`SchemaSerializer` wraps any value implementing `SerializesToSchema` in the
canonical envelope. `data` is the value's own `toArray()` — the prayer shape
below is unchanged — and `display` appears only when a `LocalDateContext` was
supplied:

```php
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

$payload = new class implements SerializesToSchema {
    public function schemaId(): SchemaId
    {
        return new SchemaId('alfalaq.prayer.schedule', '1.0');
    }

    public function toArray(): array
    {
        return [
            'imsak' => '2025-03-01T04:52:00+00:00',
            'fajr' => '2025-03-01T05:12:00+00:00',
            'sunrise' => '2025-03-01T06:31:00+00:00',
            'syuruk' => '2025-03-01T06:54:00+00:00',
            'ishraq' => '2025-03-01T07:39:00+00:00',
            'dhuha' => '2025-03-01T09:27:00+00:00',
            'dhuhr' => '2025-03-01T12:18:00+00:00',
            'asr' => '2025-03-01T15:04:00+00:00',
            'maghrib' => '2025-03-01T18:05:00+00:00',
            'isha' => '2025-03-01T19:21:00+00:00',
        ];
    }
};
$wrapped = SchemaSerializer::default()->wrap($payload);
$json = json_encode($wrapped, JSON_THROW_ON_ERROR);
$displayed = SchemaSerializer::default()->wrap(
    $payload,
    LocalDateContext::fromZone(
        'America/New_York',
        CivilDate::fromYmd(2026, 12, 4),
        DayRollover::MIDNIGHT,
    ),
);
```

The wrapper keys are `envelope`, `envelope_version`, `schema`, `schema_version`,
`display` (optional), `data`. JSON Schema documents and valid/invalid fixtures
for every shipped schema id live in [docs/schemas/](schemas/).

## Output shapes (JSON)

`PrayerSchedule::all()` keys `['imsak','fajr','sunrise','syuruk','ishraq','dhuha','dhuhr','asr','maghrib','isha']`
in this order, UTC `DateTimeImmutable`; `toArray(): array<string,string>` maps
same keys to `Y-m-d\TH:i:s+00:00`; `DisplaySchedule::toArray()` same keys in
display zone; `json_encode($schedule->toArray())` for consumers; no other keys
without a minor bump.

## Adapters and first-party packages

The core never registers a container, service provider or facade. Adapters are
separately versioned packages that own their configuration and clock at the
application edge; everything they pass into the domain stays an explicit UTC
instant, `CivilDate`, `Coordinates` and parameters, as in
[Clock input (edges only)](#clock-input-edges-only). No framework type appears in
this repository's `src/`.

| Package | Status | What it supplies |
|---|---|---|
| [`al-falaq/laravel`](https://github.com/Al-Falaq/laravel) | Existing first-party bridge at `0.2.0`, owned by the al-falaq core team | Container bindings, published config and the Laravel clock seam. It adopts the root [facade](#convenience-facade) behind its own frozen `AlFalaqService` signatures and may opt into the `CalculationCache` port with a caller-owned key record. It accepts core `^0.5.0 \|\| ^0.6.0 \|\| ^0.7.0`. |
| `al-falaq/symfony` | Recipe only — no package or owner yet | Autowiring guidance in the [published integration guide](user/integration.md). |
| `al-falaq/wordpress` | Recipe only — no package or owner yet | Shortcode and REST guidance in the [published integration guide](user/integration.md). |
| `al-falaq/psr15` | Recipe only — no package or owner yet | Middleware guidance in the [published integration guide](user/integration.md). |

The guide's presentation examples use
[`al-falaq/locale`](https://github.com/Al-Falaq/locale) as their label source and
[`al-falaq/hijri-data-saudi`](https://github.com/Al-Falaq/hijri-data-saudi) for
the official Saudi Hijri dataset key. Both packages are optional and are not
installed by this repository's development dependencies, so their snippets live
in the user guide rather than in the executable blocks above.

## See also

- [Integration](user/integration.md) — the published user guide
