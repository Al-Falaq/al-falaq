# Architecture

This document explains how `al-falaq/al-falaq` is structured, how data flows
through it, and where to extend it. For installation and usage, see `README.md`
and `docs/user/`; for contributor algorithm appendices, see `docs/`; for
wiring snippets, see `docs/integrations.md`.

## 1. System overview

**High-level purpose.** `al-falaq/al-falaq` is an offline Islamic-astronomy
library. Given a location and a date, it computes prayer times, Qibla
direction, Sunnah night markers, crescent-visibility verdicts, and
Gregorian↔Hijri conversions. All results are pure values; the library
performs no I/O, no network calls, and reads no clock.

**Architectural style.** Modular monolith library organised as bounded
contexts with a ports-and-adapters (hexagonal) layout:

- `SharedKernel`, `Prayer`, `Qibla`, `Geomagnetism`, `Moon`, `Hijri` are the public
  bounded contexts.
- Each context exposes **driving ports** (the API callers invoke) and
  **driven ports** (strategy interfaces callers select or implement).
- `Astro` is an `@internal` astronomy engine shared by the contexts. It is
  not part of the public API.

**Tech stack summary.** PHP `>= 8.2` (64-bit), zero runtime dependencies
(`require: php` only). SPL plus `DateTimeImmutable` for all time math.
Dev tooling: PHPUnit 11, PHPStan (max + strict rules over `src`/`tests`),
php-cs-fixer
(`@PER`), Infection. Coverage via pcov with a ratchet gate.

## 2. Architecture diagram

```mermaid
flowchart TB
    subgraph Caller["Host app (outside src/)"]
        APP["Plain-new wiring<br/>see docs/integrations.md"]
        NOW["Clock at the edge<br/>DateTimeImmutable UTC"]
    end

    subgraph Public["Public contexts"]
        PRAYER["Prayer<br/>PrayerTimesCalculator<br/>TimetableService<br/>NextPrayerResolver<br/>SunnahCalculator"]
        QIBLA["Qibla<br/>QiblaCalculator"]
        MOON["Moon<br/>CrescentCalculator"]
        HIJRI["Hijri<br/>GregorianToHijriConverter"]
        KERNEL["SharedKernel<br/>Coordinates, CivilDate<br/>Angle, Minutes, JulianDay"]
    end

    subgraph Engine["Internal engine"]
        ASTRO["Astro (@internal)<br/>MeanSolarCalculator<br/>CrescentEphemeris<br/>GeodesyEngine / KarneyInverse<br/>DeltaTProvider"]
    end

    subgraph Data["Embedded data"]
        TABLES["UmmAlQuraMonthStarts<br/>MabimsMonthStarts<br/>Tabular algorithm"]
    end

    APP --> PRAYER & QIBLA & MOON & HIJRI
    NOW --> PRAYER & HIJRI
    PRAYER --> ASTRO
    QIBLA --> ASTRO
    MOON --> ASTRO
    HIJRI --> TABLES
    HIJRI --> PRAYER
    PRAYER & QIBLA & MOON & HIJRI --> KERNEL
    ASTRO -.->|"may use Domain VOs only,<br/>never Services"| KERNEL
```

Dependency rule, enforced by `tests/ArchLayeringTest.php`:

```
Domain (Contracts, ValueObjects, Enums, Exceptions) has ZERO inward dependencies.
Application (Services) MAY depend on Domain + Astro-internal.
Astro-internal MAY depend on Domain value objects only, never on Application.
```

Concretely: `Astro/` must not reference `Prayer/`, `Qibla/`, `Moon/`, or
`Hijri/`; `Hijri/` must not reference `Astro/` or `Moon/`; domain
(`Contracts/`, `ValueObjects/`, `Enums/`) and `Moon/Strategies/` must not
import `Astro/`. Only `Services/` and non-Moon `Strategies/` may call the
engine.

## 3. Core components and modules

One class per file, PSR-4 under `AlFalaq\AlFalaq\`. Each context follows the
same role layout:

| Role | Convention | Responsibility |
|---|---|---|
| `Contracts/` | Interfaces only | Driving ports (`*Interface` suffix) and driven ports (short strategy names). Never business logic. |
| `Services/` | `final`, explicit ctor injection, `default()` factory, one command method. Factory exceptions: `NightResolver`, `SunnahCalculator`. Single-command exceptions: `Hijri\Services\CalendarRegistry`, `Prayer\Services\ProfileRegistry` (keyed-query registries over an injected map, with `default()`) | Orchestration only. No trigonometry here. |
| `Strategies/` | `final`, one `Contracts/` interface each | Swappable policy: one rule, one algorithm. |
| `ValueObjects/` | `final readonly`, validated ctor, UTC math only | Immutable inputs and outputs (`Coordinates`, `CivilDate`, `PrayerSchedule`, `HijriDate`, …). Documented exception: the civil-time edge types (`LocalDateContext`, `LocalWallTime`) carry a caller zone because they interpret caller-local wall clocks; they never feed astronomy. |
| `Enums/` | Backed enums | Closed option sets (`CalculationMethod`, `Madhab`, `Prayer`, …) plus method-default factories. |
| `Traits/` | Stateless, `private` helpers | Shared construction/lookup helpers. Never `Concerns/` or `Util/`. |
| `Exceptions/` | `*Exception` suffix, extend `AlFalaqException` | Typed failures. `*Error` names are forbidden. |

Context map:

```mermaid
flowchart TB
    subgraph PrayerCtx["Prayer context — one context's anatomy"]
        direction TB
        DRV["Driving port<br/>PrayerTimesCalculatorInterface<br/>calculate()"]
        SVC["Service (orchestration only)<br/>PrayerTimesCalculator"]
        D1["Driven ports<br/>HighLatitudeCorrection<br/>PolarCircleHandler<br/>TwilightModel<br/>IshaRule / MaghribRule"]
        AD["Adapters (one per contract)<br/>MiddleOfNightCorrection<br/>NearestLatitudeHandler<br/>SeasonAdjustedTwilight<br/>AngleIsha / IntervalIsha ..."]
        VO["ValueObjects<br/>CalculationParameters<br/>PrayerSchedule"]
        ENG["Engine (internal)<br/>SolarDayEngine port<br/>MeanSolarCalculator"]
    end
    DRV --> SVC
    SVC --> D1
    D1 --> AD
    SVC --> VO
    SVC --> ENG
    AD -.->|validate() lives<br/>with the variant| VO
```

- `src/SharedKernel/` — cross-context foundation. `ValueObjects/`
  (`Coordinates`, `CivilDate`, `Angle`, `Minutes`, `JulianDay`, `Kaaba`,
  `LocalDateContext`, `LocalWallTime`, `LocaleId`, `SchemaId`), `Enums/` (`DayRollover`,
  `LocalTimeDisambiguation`, …),
  `Exceptions/` (`AlFalaqException` base, `ValidationException`,
  `AstronomicalException`, `ConfigurationException`, …),
  `Contracts/` (`DomainException`, `IdentifiesCalculationSource`,
  `SerializesToSchema`, `FormatsLabels` — the presentation port implemented by
  the optional locale package), and a new `Services/` role (`SchemaSerializer`,
  the opt-in envelope wrapper), `Traits/` (`HasWithersGuard`, `ResolvesCalculationSources`,
  `ValidatesFinite`, `ResolvesIanaZone`).
- `src/Prayer/` — the largest context. `PrayerTimesCalculator` (single-day
  pipeline), `TimetableService` (monthly loop), `NextPrayerResolver`
  (today/tomorrow badge), `SunnahCalculator` (night fractions).
  `ProfileRegistry` resolves the 18 legacy aliases, accepted authority revisions
  (currently `prayer.profile.authority.craag_algiers.v1`) and caller-registered
  profiles; a profile names `CalculationParameters` and never duplicates
  its policy values.
  Strategies cover Asr (closed `Madhab` shadow factor: 1.0 Shafi, 2.0 Hanafi),
  Isha (`AngleIsha`,
  `IntervalIsha`), Maghrib (`AngleMaghrib`, `MinutesAfterSunsetMaghrib`),
  high-latitude corrections (`MiddleOfNightCorrection`,
  `SeventhOfNightCorrection`, `TwilightAngleCorrection`), twilight
  (`SeasonAdjustedTwilight`), and polar-circle handlers (`NearestLatitude`,
  `NearestDay`, `Makkah`, `Throw`).
- `src/Qibla/` — `QiblaCalculator` plus two `GeodesyCalculator`
  strategies: `SphericalCalculator` (fast default) and
  `Wgs84KarneyCalculator` (precise opt-in). `SharedKernel\ValueObjects\Kaaba`
  owns the Kaaba coordinates; the seam keeps `MAKKAH_LATITUDE` /
  `MAKKAH_LONGITUDE` as API aliases and owns `SELF_DISTANCE_KM`.
  `Angle::normalized()` is the single unwind owner and `ClampsMakkahSelf` the
  single self-clamp.
- `src/Moon/` — `CrescentCalculator` plus four engine-free criterion
  strategies (`YallopEvaluator`, `OdehEvaluator`, `Mabims1992Evaluator`,
  `NeoMabims2021Evaluator`). Userland always goes through `Moon/`; never
  imports `Astro/` directly.
- `src/Hijri/` — `GregorianToHijriConverter`, four `HijriCalendar` strategies
  (`TabularCalendar`, `UmmAlQuraCalendar`, `MabimsCalendar`,
  `MonthStartTableCalendar`), the `CalendarRegistry` lookup, the
  `CalendarManifest`/`MonthStartTable` dataset descriptor and port, and the
  caller-supplied `OffsetStore` correction SPI. `Hijri/Data/` holds `@internal`
  generated tables and the two inert `MonthStartTable` implementations (a
  documented placement exception: data, not strategy).
- `src/Astro/` — `@internal` engine: `MeanSolarCalculator` (day-level solar
  geometry), `CrescentEphemeris` (sun/moon positions, sidereal time,
  moonset), `GeodesyEngine` / `KarneyInverse` (ellipsoidal geodesy),
  `DeltaTProvider`, plus engine-local `Contracts/` (`SolarDayEngine`, one
  instant-based port) and `ValueObjects/` (`SolarTime`).
  Shared Meeus theory lives once in `Traits/SharesSolarTheory`.

Supporting directories:

- `tests/` — mirrors `src/` per context, plus `Sweep/` (seeded property
  sweeps), `Wiring/` (extracts and executes every PHP block in
  `docs/integrations.md`, so the recipes cannot drift from the code),
  `Goldens/` (pinned-Python parity vectors, 25 CSVs;
  `GoldenLoader.php` loads, `GoldenAsserts.php` asserts, `Comparator.php`
  compares minutes), and the arch groups
  (`tests/Arch{Shape,Docs,Layering,ApiReference}Test.php` + `ArchSupport.php`:
  layering, shape and public-API-reference rules, `#[Group('arch')]`).
- `examples/` — runnable snippets plus `bench.php` (performance-tripwire
  harness: loose 50ms/30000ms tripwires, PRD 2ms/1000ms/16MB references not
  gated).
- `tools/` — `export_goldens.py` (pin-parity prayer vectors from `PYTHON_PIN`,
  `--pin/--path/--out`), `gen_hijri.py` (month-start tables + goldens,
  `--path/--pin/--out`, writes in place), `gen_self_prayer_goldens.php`
  (drift-gated Tehran/Morocco/UOIF goldens, regenerate + diff-review in place),
  `gen_t2_drift_goldens.php` (drift-gated Turkey/Kemenag/Brunei rows; the
  official-table rows are preserved verbatim),
  `gen_jakim_esolat_goldens.php` (JAKIM golden from the public e-Solat API;
  writes official values verbatim, empties only unpublished/invalid markers,
  network only at regen),
  `gen_qibla_spherical.py` / `gen_qibla_wgs84.py` (CSV to stdout, diff against
  committed; diagnostics to stderr), `gen_moonsighting.py` (crescent
  characterization goldens, regenerate + diff-review),
  `golden_cities.py` (shared 23-city Qibla / 24-city Moon grids),
  `goldens.py` (single entrypoint: `--list` contracts, delegating regen per
  target including `prayer-jakim`; `composer goldens`),
  `coverage_gate.php` (coverage ratchet).
- `docs/` — contributor-facing algorithm appendices and internals
  (`prayer.md`, `qibla.md`, `moon.md`, `hijri.md`, `sunnah.md`, `polar.md`,
  `migration.md`), `integrations.md` (executable wiring recipes), and
  `README.md` (the scope map). The published user guide lives in
  `docs/user/`; `docs/plans/` holds historical implementation plans.

## 4. Data flow

All computation is UTC in, UTC out. Time zones only appear at the display
edge via `forZone()`. The domain never reads the clock; callers pass
`$nowUtc` explicitly.

**Prayer, single day** (`PrayerTimesCalculator::calculate()`):

1. Normalise input (`Coordinates` value object or `[lat, lon]` pair) and
   validate parameters (e.g. `isRamadan` requires Umm al-Qura).
2. Check whether the sun is defined for the date/place via the engine
   (`MeanSolarCalculator::isSolarDefined`). If not, dispatch to the
   configured `PolarCircleHandler` (nearest latitude / nearest day /
   Makkah coordinates / throw) and re-probe.
3. Fetch the solar day (`solarTime`: transit, sunrise, sunset) and the next
   sunrise to derive night length.
4. Resolve high-latitude portions via `HighLatitudeCorrection`, or apply
   the Moon-Sighting-Committee seasonal branch (`TwilightModel`) when that
   method or rule is active — both owned by the internal `NightResolver`
   step, which returns the unadjusted fajr/isha temps.
5. Compute each marker (fajr/isha temps from `NightResolver` → sunrise → dhuhr transit → Asr
   shadow → maghrib angle/interval → isha angle/interval), combine
   method-plus-caller offsets (`PrayerAdjustments::combinedWith`), then
   apply a single half-up rounding (`Minutes::roundedHalfUp`) per marker.
6. Return an immutable `PrayerSchedule` (ten UTC instants). `syuruk` is a
   sunrise alias; `imsak` derives from final fajr; ishraq/dhuha derive from
   adjusted sunrise.

```mermaid
sequenceDiagram
    participant H as Host app
    participant C as PrayerTimesCalculator
    participant E as SolarDayEngine
    participant P as PolarCircleHandler
    participant N as NightResolver
    H->>C: calculate(coords, date, params)
    C->>E: isSolarDefined(coords, date, elev)
    alt sun undefined (polar day or night)
        C->>P: resolve(coords, date, probe)
        P-->>C: effective coords and date
    end
    C->>E: solarTime(effCoords, effDate)
    E-->>C: transit, sunrise, sunset
    C->>N: night.resolve() — portions or seasonal temps
    N->>E: hourAngle() for fajr and isha temps
    N-->>C: unadjusted fajr and isha temps
    C->>E: hourAngle() for maghrib
    C->>E: afternoon() for asr
    C->>C: maghribBase() — single maghrib owner
    C-->>H: PrayerSchedule (ten UTC instants)
```

**Timetable** (`TimetableService::monthly()`): thin loop that builds a
method-aware calculator via `defaultFor($parameters)` and calls the
single-day pipeline once per calendar day. No yearly helper by design;
callers loop months.

```mermaid
sequenceDiagram
    participant H as Host app
    participant T as TimetableService
    participant C as PrayerTimesCalculator
    H->>T: monthly(coords, year, month, params)
    T->>C: defaultFor(params) or injected double
    loop once per calendar day
        T->>C: calculate(coords, day, params)
        C-->>T: PrayerSchedule
    end
    T-->>H: list of PrayerSchedule in order
```

**Next prayer** (`NextPrayerResolver::resolve()`): pure function of
`($today, $tomorrow, $nowUtc)`. Scans both schedules in canonical key
order and returns the first instant after `$nowUtc`. `$nowUtc` must already
be UTC; the resolver validates this.

**Sunnah markers** (`SunnahCalculator`): night runs
`today.maghrib → tomorrow.fajr`. Middle, first-third, and second-third are
fractions of that UTC interval, rounded once. DST-safe because all math is
UTC.

**Qibla** (`QiblaCalculator::calculate()`): normalise observer coordinates,
call `GeodesyCalculator::inverse($observer)` (spherical Todhunter/haversine
or WGS84/Karney), wrap the bearing/distance in an immutable `QiblaResult`.

```mermaid
sequenceDiagram
    participant H as Host app
    participant Q as QiblaCalculator
    participant G as GeodesyCalculator
    participant N as Angle unwind
    H->>Q: calculate(observer)
    Q->>G: inverse(observer)
    G->>N: unwind bearing to [0, 360)
    N-->>G: bearing (360.0 ulp re-clamped)
    G-->>Q: direction and distanceKm
    Note over Q: Makkah-self clamps to 0.0 once
    Q-->>H: QiblaResult
```

**Crescent** (`CrescentCalculator`): two phases.

1. `atSunset($coordinates, $date)` runs the Meeus pipeline on the engine:
   fractional-hour sunset, Julian Day anchored on the UTC sunset instant
   (TT for the ephemeris, UT for sidereal time), parallax-corrected
   topocentric moon against geocentric sun, elongation (ARCL), moon age via
   the `ConjunctionSearch` port (30-day hourly ARCL-minimum search, tests
   substitute canned geometry math), analytic moonset and lag. Returns an
   immutable `CrescentGeometry`.
2. `evaluate()` / `evaluateGeometry()` fans that single geometry bundle out
   to the four criterion strategies and returns verdicts keyed by
   criterion. Strategies are pure polynomials over the geometry; only the
   service touches the engine. The no-moonset window (null age) is owned by
   `Mabims1992Evaluator` as the alt/elongation-only fallback.

```mermaid
sequenceDiagram
    participant H as Host app
    participant C as CrescentCalculator
    participant E as CrescentEphemeris
    participant S as SolarDayEngine
    participant Y as YallopEvaluator
    participant O as OdehEvaluator
    participant M as Mabims1992Evaluator
    participant V as NeoMabims2021Evaluator
    H->>C: atSunset(coords, date)
    C->>S: hourAngleFloat(sunset depression)
    S-->>C: fractional-hour sunset
    C->>E: solarGeocentric and lunarGeocentric (TT)
    C->>E: siderealTime (UT) and topocentric()
    C->>E: moonsetJulianDay()
    E-->>C: NAN when the moon never sets
    C-->>H: CrescentGeometry (null lag and age iff no moonset)
    H->>C: evaluateGeometry(geometry)
    par one call per criterion
        C->>Y: evaluate(geometry)
    and
        C->>O: evaluate(geometry)
    and
        C->>M: evaluate(geometry, owns null window)
    and
        C->>V: evaluate(geometry)
    end
    C-->>H: verdicts keyed by criterion
```

**Hijri conversion** (`GregorianToHijriConverter::convert()`):

1. Resolve the civil date. Default frame: the caller's own zone decides the
   date. With `changeAtSunset: true`, use the UTC date and roll it at the
   observer's maghrib (probed through `PrayerTimesCalculatorInterface`,
   `calculate()` with `maghribAt()` fallback — never reimplemented).
2. Convert the civil date via the selected `HijriCalendar` (tabular
   arithmetic or month-start table lookup).
3. Optionally apply an `OffsetStore` day correction via `shift()`. The
   calendar itself is date-only and never sees a time zone.

```mermaid
sequenceDiagram
    participant H as Host app
    participant G as GregorianToHijriConverter
    participant P as PrayerTimesCalculator
    participant K as HijriCalendar
    participant O as OffsetStore
    H->>G: convert(civilDate, calendar, frame)
    alt changeAtSunset frame
        G->>P: maghribAt(coords, date, params)
        P-->>G: maghrib instant (never reimplemented here)
    end
    G->>K: fromGregorian(resolved date)
    K-->>G: HijriDate
    opt caller-supplied correction
        G->>O: shift(hijri, offset)
    end
    G-->>H: HijriDate
```

## 5. Design patterns and principles

```mermaid
flowchart LR
    subgraph Callers["Callers"]
        APP["Host app"]
        TST["Tests and doubles"]
    end
    subgraph Driving["Driving ports (stable entry points)"]
        DP1["PrayerTimesCalculatorInterface"]
        DP2["TimetableServiceInterface"]
        DP3["CrescentCalculator"]
    end
    subgraph Services["Services (orchestration)"]
        SV["final services<br/>explicit ctor injection<br/>default() factories"]
    end
    subgraph Driven["Driven ports (extension points)"]
        SP1["IshaRule / MaghribRule"]
        SP2["HighLatitudeCorrection"]
        SP3["GeodesyCalculator"]
        SP4["CrescentEvaluator"]
    end
    APP --> DP1 & DP2 & DP3
    TST --> DP1 & DP2 & DP3
    DP1 & DP2 & DP3 --> SV
    SV --> SP1 & SP2 & SP3 & SP4
```

- **Ports and adapters.** Service contracts (`PrayerTimesCalculatorInterface`,
  `TimetableServiceInterface`, `NextPrayerResolverInterface`) are driving
  ports, each implemented once in `Services/`. Strategy contracts
  (`IshaRule`, `MaghribRule`, `HighLatitudeCorrection`,
  `PolarCircleHandler`, `TwilightModel`, `GeodesyCalculator`,
  `HijriCalendar`, `OffsetStore`, `MonthStartTable`, `CrescentEvaluator`) are driven ports with
  one or more `Strategies/` implementations or caller-supplied doubles.
- **Strategy over branching.** Method differences (madhhab, angles vs.
  intervals, night rules, polar fallbacks, geodesic models, calendar
  systems, visibility criteria) are separate strategy classes, not flags in
  a god class. `CalculationMethod::defaultParameters()` freezes the
  19-method preset table; `defaultFor()` maps parameters to strategies.
- **Explicit construction, no container.** Services take strategies by
  constructor injection and expose `default()` / `defaultFor()` named
  factories for the common wirings. There are no service providers,
  bundles, or config files. `docs/integrations.md` shows plain-`new`
  construction for every feature.
- **Immutable value objects.** Inputs and outputs are `final readonly`
  (`Coordinates` validates ranges and finiteness at construction;
  `CivilDate` owns calendar arithmetic; `Minutes` owns offset addition and
  rounding). Outputs are new instances, never mutated state.
- **UTC math, display at the edge.** All domain math is UTC on
  `DateTimeImmutable`. Zones appear only through `forZone()` /
  `toArray()` when rendering. Mutable `DateTime` and `DateTimeInterface`
  unions are banned by `ArchShapeTest`.
- **Explicit clock.** The domain never calls "now". Host apps read their
  clock (optionally via the suggested `psr/clock` adapter) and pass the
  instant in. This keeps every calculation deterministic and testable.
- **Offline and dependency-free.** No I/O, no network, no framework types
  in `src/` (`curl_`, `exec`, `http` URLs are banned by `ArchShapeTest`; the
  runtime `composer.json` must stay `php`-only). The library is stateless:
  same inputs always produce the same outputs.
- **Fail fast with typed exceptions.** `ValidationException` for bad
  caller input, `ConfigurationException` for inconsistent wiring (e.g.
  `isRamadan` without Umm al-Qura, `changeAtSunset` without coordinates),
  `AstronomicalException` (incl. `UndefinedScheduleException`) when the sky
  itself is undefined (polar day/night). All extend `AlFalaqException`.
- **Parity by golden vectors.** Every numeric behaviour is pinned against
  the Python implementation (`PYTHON_PIN`, see `CONTRIBUTING.md`) in
  `tests/Goldens/`. Each vector cites its source (Meeus page/edition or
  Takwim URL + date). Intentional divergence updates docs and goldens
  together; code wins, docs follow.
- **Machine-checked shape.** The arch groups (`composer arch`) enforce `final`
  services and `final readonly` value objects (property-free static holders
  aside), `*Exception` naming, no `Util/` namespace, `Contracts/` holding
  interfaces only and the exact `*Interface` suffix set, one named class per
  file, private trait helpers (the two Hijri contract traits aside),
  `default()` factories for public-context services (the two documented
  exceptions aside; `Astro/Services/` is internal), mandatory docblocks
  (`@param $name` /
  `@return` on all public API), and the layering rules above. The API
  reference is checked in both directions. `composer arch` runs these in
  isolation.

Key trade-off: the `Astro/` engine is deliberately duplicated in structure
from the pinned Python rather than replaced with a generic astronomy
package, because behavioural parity (down to whole-second seasonal caps and
signed-latitude gates) matters more than reuse. The cost is contained by
keeping all trig behind the engine boundary so `Services/` stay readable.

## 6. Data storage and persistence

There is no database, cache, or file storage. "Persistence" in this library
means versioned astronomical tables shipped as code:

- `Hijri/Data/UmmAlQuraMonthStarts.php` (years 1423–1500) and
  `Hijri/Data/MabimsMonthStarts.php` (years 1445–1500) are generated lookup
  tables. Provenance, digests, and regeneration steps live in
  `UQ_PROVENANCE.md` and `tools/gen_hijri.py`.
- `TabularCalendar` is pure arithmetic (no table). `MabimsCalendar` adds
  per-country (`MabimsCountry`) rules on top of shared month starts.
  `MonthStartTableCalendar` wraps one inert `MonthStartTable` whose manifest
  carries the immutable dataset id; range errors name that id.
- Official day corrections are not stored; callers supply them through the
  `OffsetStore` SPI, applied as `calendar->shift($hijri, $offset)`.
  `MabimsCalendar::country()` exposes the bound member state so a correction
  table can be keyed per country even though `name()` is always `'mabims'`;
  for a registry-resolved calendar use `authority()` or
  `manifest()->datasetId` instead, since all four MABIMS datasets share the
  generic `mabims` key.

There are no migrations. Table changes are code changes: regenerate via the
tool, update provenance, and pin new golden vectors.

```mermaid
flowchart LR
    PIN["PYTHON_PIN checkout"]
    GEN["tools/gen_hijri.py"]
    TAB["Month-start tables<br/>UmmAlQuraMonthStarts<br/>MabimsMonthStarts"]
    CAL["HijriCalendar strategies<br/>tabular / Umm al-Qura / MABIMS"]
    CONV["GregorianToHijriConverter"]
    OFF["OffsetStore (caller-owned)"]
    GOLD["Golden CSVs + provenance docs"]
    PIN --> GEN
    GEN --> TAB
    GEN --> GOLD
    TAB --> CAL
    CAL --> CONV
    OFF --> CONV
```

## 7. Security, authentication and authorization

Not applicable in the usual sense: this is a stateless compute library
with no users, sessions, credentials, or network surface.

The relevant hardening is input validation and a minimal attack surface:

- Every public entry point validates at the boundary. `Coordinates`
  rejects non-finite and out-of-range values; `CivilDate` rejects
  impossible dates; resolvers reject non-UTC or missing context with typed
  exceptions rather than silent clamping.
- No secrets, no tokens, no serialised payloads to sign or encrypt.
  Magnetic field evaluations for Qibla are caller-supplied through an external
  `GeomagneticModel`, never fetched.
- Offline-by-construction (`ArchShapeTest::testOfflineOnly`) means there is no
  SSRF, DNS, or update-channel risk from the library itself.

Host apps remain responsible for their own auth, rate limiting, and output
escaping; `DisplaySchedule::toArray()` returns plain ISO-8601 strings with
no HTML.

## 8. Integration seams and extension points

**Call these (driving ports — stable entry points):**

- Prayer: `PrayerTimesCalculatorInterface` (`PrayerTimesCalculator`),
  `TimetableServiceInterface` (`TimetableService`),
  `NextPrayerResolverInterface` (`NextPrayerResolver`), plus concrete
  `SunnahCalculator` and `QiblaCalculator`.
- Moon: `CrescentCalculator` (`atSunset()` for geometry,
  `evaluate()` / `evaluateGeometry()` for verdicts).
- Hijri: `GregorianToHijriConverter::convert()` with a `HijriCalendar`.

**Implement or select these (driven ports — extension points):**

- Prayer behaviour: `IshaRule`, `MaghribRule`,
  `HighLatitudeCorrection`, `PolarCircleHandler`, `TwilightModel`.
- Qibla precision: `GeodesyCalculator` (`default()` = spherical,
  `wgs84()` = Karney).
- Moon criteria: `CrescentEvaluator` (four shipped; inject doubles in
  tests via the same contract).
- Hijri data: `HijriCalendar` (tabular / Umm al-Qura / MABIMS) and
  `OffsetStore` (caller-owned corrections).

**Payload contracts (versioned — do not change without a minor bump):**

- `PrayerSchedule::all()` keys, in order: `imsak, fajr, sunrise, syuruk,
  ishraq, dhuha, dhuhr, asr, maghrib, isha` — UTC `DateTimeImmutable`.
  `toArray()` maps the same keys to `Y-m-d\TH:i:s+00:00`;
  `DisplaySchedule::toArray()` renders the same keys in the display zone.
- `QiblaResult`: bearing in `[0, 360)` plus distance in km.
- `CrescentGeometry` / `CrescentVerdict`: altitudes, elongation, ages,
  lag, azimuth delta, illumination, width; verdicts keyed `yallop, odeh,
  mabims1992, neomabims2021`.
- `HijriDate`: year/month/day; calendar identity stays with the
  `HijriCalendar` instance the caller used for conversion
  (`MabimsCalendar::country()` narrows MABIMS further). Month labels are
  `en`/`ar` only via `HijriMonth::label()` (no ICU).

### Calculation provenance (A1–A3)

`PrayerTimesCalculator::calculateWithMetadata()` and
`TimetableService::monthlyWithMetadata()` return the unchanged result plus a
metadata envelope. `QiblaCalculator::calculateWithMetadata()` and the Moon
methods (`atSunsetWithMetadata()`, `evaluateWithMetadata()`,
`evaluateGeometryWithMetadata()`) extend the same vocabulary to their contexts.
`GregorianToHijriConverter::convertWithMetadata()` completes the surface for
Hijri. The vocabulary is shared (`SharedKernel\Enums` +
`ValueObjects\CalculationMetadata`), which Hijri reuses without touching the
common key set.

- `IdentifiesCalculationSource` is the capability built-in engines and
  strategies implement; each declares a `SOURCE_ID` constant as the single
  source of truth. A wired component without the interface is reported as
  `custom.<component>` with an `unidentified_calculation_source` warning,
  never guessed.
- Metadata is built at orchestration boundaries (`PrayerTimesCalculator`,
  `TimetableService`), never inside `Astro/`; `Astro` only exposes engine
  identity through the shared contract.
- One private `run()` serves both `calculate()` and
  `calculateWithMetadata()`, so the numeric pipeline cannot drift. The compact
  method returns `run()['schedule']`; the metadata method wraps the same value.
- The surface is additive-only: existing methods, return types, numeric
  outputs, and exception behavior are unchanged. `CalculationMetadata` schema
  `1.1` is independent of the package version, and warning codes are stable
  within schema major version 1.
- `NightResolver` reports its selected mode (`seasonal`, `none`, `portions`)
  beside the two instants; the calculator uses that internal trace to list
  only the night strategy that actually ran.
- Qibla's `calculate()` and `calculateWithMetadata()` share one private
  `solve()`; exactly one geodesy source is reported. `heading_reference` is
  always `true_north` and `magnetic_declination_degrees` is always `null` —
  no magnetic model ships, so the metadata makes that absence explicit.
- Moon's legacy `atSunset()` / `evaluate()` and the three metadata methods
  share one private `sunset()` numeric routine; the evaluation methods fan out
  through the unchanged `evaluateGeometry()`.
- A Moon geometry outcome lists solar, ephemeris, conjunction-search, and ΔT
  sources; evaluation adds the four `moon.criterion.*` sources and the
  `crescent_criterion_is_not_observation` warning (`decision_required`).
  Caller-supplied geometry lists only the criteria and invents no inputs.
- `Moon\ValueObjects` never imports `Astro` (layering gate). The calibrated ΔT
  bounds travel through `CalculationSource::range` (`2005..2050`), which the
  metadata object parses instead of duplicating the provider constants.
- Hijri's `convert()` and `convertWithMetadata()` share one private `trace()`;
  the compact method returns `trace()['date']` and never calls
  `DescribesCalendar`, builds warnings, or reads provenance. Built-in calendars
  report their own `CalendarProvenance`; a custom calendar without the opt-in
  capability is reported in the `calendar` block with an
  `unidentified_calculation_source` warning, never as a `CalculationSource`.
- Only the sunset frame's maghrib probe (`hijri.maghrib-probe`) and a supplied
  `OffsetStore` (`hijri.offset.caller`) contribute Hijri sources. The
  maghrib-only fallback flag is aggregated across forward and backward probes
  and its warning names the resolved civil date. Coverage warnings are driven
  by `CalendarProvenance::coverage`: generated tables warn
  `generated_calendar_table`, arithmetic rules warn
  `tabular_calendar_estimate`, and official tables emit no coverage warning.

The full decision record is
[`docs/design/2026-11-15-provenance-explainability-foundation.md`](docs/design/2026-11-15-provenance-explainability-foundation.md);
the contributor summary is [`docs/provenance.md`](docs/provenance.md).

### Applicability (B1–B3)

Applicability is a **shared-envelope fact**, not a second calculation. The
`applicability` key is the seventh key of `CalculationMetadata::toArray()`
(schema `1.1`, after `sources`). Each service builds it at the orchestration
boundary from the *same* private trace that produced the result and the rest of
the metadata — `run()` for Prayer, `solve()` for Qibla, `sunset()` for Moon,
`trace()` for Hijri. Nothing inside `Astro/` builds or reads it, no context
recomputes astronomy or reads the clock for it, and no new warning code or
status meaning is introduced. `status` remains warning-derived: an
applicability state or decision kind never overrides it. `unavailable` is a
documentation state for rejected inputs only — the typed exception is thrown
before metadata is built, so no successful outcome carries it.

The slices are **B1** — shared vocabulary (`ApplicabilityState`,
`DecisionKind`, `ModelApplicability`, `Applicability`) plus the envelope key;
**B2** — per-context facts read from the existing prayer/Qibla/Moon/Hijri
traces; **B3** — the contributor matrix ([`docs/applicability.md`](docs/applicability.md)),
published user guide and `0.4.0` release preparation. Canonical per-context
ranges, spans and assumptions live in the matrix and are not duplicated here.
The executable recipe is in [`docs/integrations.md`](docs/integrations.md).

**What NOT to do:**

- Do not import `Astro/` from userland — go through `Moon/` or the
  relevant service (stable exception: the `SolarDayEngine` port +
  `MeanSolarCalculator` adapter for explicit Prayer wiring).
  `ArchLayeringTest` fails engine imports outside
  `Services/` and non-Moon `Strategies/`.
- Do not read the clock inside the domain — pass `$nowUtc` from the edge.
- Do not add framework types, containers, or I/O to `src/`; wiring recipes
  belong in `docs/integrations.md` as plain-`new` snippets (and must be
  covered by `tests/Wiring/`).
- Do not add a `Util/` namespace, `*Error` classes, mutable `DateTime`, or
  an `Interface` suffix outside service contracts (the suffix avoids a PHP
  same-short-name import collision — see `AGENTS.md` gotchas).
- Do not add output keys or reorder `all()` without a minor version bump.

## 9. Deployment and infrastructure

There is none beyond packaging: this is a `type: library` Composer package
with no build step, no daemon, no CLI, and no assets.

What affects code design:

```mermaid
flowchart TB
    ST["Static gate (PHP 8.4)<br/>lint + cs + stan + audit"]
    MT["Matrix gate<br/>8.2 / 8.3 / 8.4 x UTC<br/>+ 8.4 America/New_York"]
    BE["Bench tripwire<br/>loose 50ms / 30000ms"]
    MU["Mutation gate (MSI 85)<br/>infection, KarneyInverse excluded"]
    WIN["Windows gate (manual + v* tags)<br/>same UTC goldens"]
    ST --> MT
    MT --> BE
    MT --> MU
    MT -.->|release only| WIN
```

- `composer.json` runtime stays `php`-only; CI asserts zero locked runtime
  packages. The `config.platform.php = 8.2.0` pin keeps the lock
  installable on 8.2/8.3/8.4 — never resolve the lock on a newer PHP
  without it.
- CI (`.github/workflows/test.yml`, Ubuntu-only) runs lint/cs/stan once on
  PHP 8.4, then tests plus `bench --budget` on 8.2/8.3/8.4 × UTC plus one
  `America/New_York` leg on 8.4. A manual Windows gate runs on `v*` tags.
- Quality gates before merge: `composer ci` (lint + cs + stan + test),
  `composer arch`, coverage ratchet (`tools/coverage_gate.php`, floor only
  moves up, currently 95), and the bench budget. Mutation testing
  (`composer mutation`, MSI ≥ 85 configured in `infection.json.dist`)
  runs in CI. Scope is deliberate: PHPStan max + strict rules cover
  `src`/`tests` (shipped code); `examples/` + `tools/` get lint + cs plus
  golden-regen verification instead — strict max flags only working
  idioms there (exhaustive matches, I/O guards), never defects.
- Optional packages (`AlFalaq\Locale\*` in `al-falaq/locale` and
  `AlFalaq\Data\Hijri\Saudi\*` in `al-falaq/hijri-data-saudi`) are outside core
  `src/`: their namespace rows stay `reserved` in the core inventory, and the core
  integrates only their core-scope dataset id and calendar key identities.

## 10. Optional packages (external boundary)

The packages below keep the core a single zero-dependency package; adoption and
ecosystem features ship as separately versioned packages, never as new `src/`
namespaces:

| Package | Namespace | Role |
| --- | --- | --- |
| `al-falaq/cli` | `AlFalaq\Cli\*` | deterministic CLI with explicit selection and a reproducibility bundle |
| `al-falaq/ics-export` | `AlFalaq\Export\Ics\*` | ICS prayer-event export |
| `al-falaq/timetable-export` | `AlFalaq\Export\Tabular\*` | CSV/JSON tabular timetable export |
| `al-falaq/locale` | `AlFalaq\Locale\*` | localized labels and numbering |
| `al-falaq/hijri-data-saudi` | `AlFalaq\Data\Hijri\Saudi\*` | official Saudi Umm al-Qura dataset and release manifests (signed attestation pending the package tag) |
| `al-falaq/laravel` | `AlFalaq\Laravel\*` | Laravel bridge/facade and optional cache adapter |
| `al-falaq/geomagnetic-kernel` + admitted model packages | external | shared pure-PHP numerical kernel and per-model providers implementing `Geomagnetism\Contracts\GeomagneticModel` (targeting core `^1.0.0`); retired `al-falaq/magnetic-declination` preview is delisted |

The advanced-astronomy additions shipped in `0.8.0` (current patch `0.8.2`); no further
model-inventory work is deferred. The core keeps only the contracts these packages implement plus plain-`new`
wiring recipes in [`docs/integrations.md`](docs/integrations.md); no
framework, I/O or package dependency crosses into `src/`. Every external
namespace row (`AlFalaq\Cli\*`, `AlFalaq\Export\Ics\*`,
`AlFalaq\Export\Tabular\*`, `AlFalaq\Locale\*`,
`AlFalaq\Data\Hijri\Saudi\*`, `AlFalaq\Laravel\*`,
`AlFalaq\Magnetic\*`, plus the named-owner
`AlFalaq\Symfony\*`, `AlFalaq\WordPress\*` and `AlFalaq\Psr15\*` families)
stays `reserved`/`external` in the generated core inventory by design;
`AlFalaq\Magnetic\*` never flips to `shipped`.
Package identities, versions and owners are documented in
[`docs/user/api-reference.md`](docs/user/api-reference.md); the core neither
discovers, versions nor maintains them.
