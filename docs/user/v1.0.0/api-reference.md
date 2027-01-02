---
title: API Reference
description: Every public class, method, and contract in al-falaq, grouped by context.
slug: v1.0.0/api-reference
---

# API Reference

This page maps the entire public surface — what to call, what to implement, and what to leave alone. Public contexts are `SharedKernel`, `Prayer`, `Qibla`, `Geomagnetism`, `Moon`, and `Hijri`; every public class-like is named below; the arch gate (`tests/ArchApiReferenceTest.php`) checks this live page, so adding a class in `src/` without an entry here fails the build (frozen version snapshots are not re-checked). `Astro/` is `@internal`: the engine behind the services, never imported from userland (the one stable exception is the `SolarDayEngine` port, its `SolarTime` return value, and the `MeanSolarCalculator` adapter for explicit prayer wiring). If the astronomy terms below are new, start with [Astronomy Fundamentals](../fundamentals/).

Conventions: public services are `final` with explicit constructor injection and `default()` / `defaultFor()` factories; the factory exceptions are `NightResolver` (wired by `PrayerTimesCalculator::default()`) and `SunnahCalculator` (`fromCalculator()`), while the single-command exceptions are the keyed-query registries `Hijri\Services\CalendarRegistry` and `Prayer\Services\ProfileRegistry` (they do have `default()` and expose `with()`/`get()`/`keys()` over an injected map); internal `Astro/Services/` classes are exempt from the factory convention. Value objects are `final readonly` and validate at construction, while static-holder classes (`Kaaba`, `Minutes`) carry no instance state and stay plain `final`; service contracts carry the `Interface` suffix (a PHP same-short-name rule — do not "simplify" it away). Time-bearing values are `DateTimeImmutable`: calculators return zero-offset UTC instants (`PrayerSchedule::all()` / `toArray()`), while `DisplaySchedule::toArray()` and `SunnahTimes::forZone()` render those same instants in the caller's display zone.

## Root facade

`AlFalaq\AlFalaq\AlFalaq` composes the shipped services for common workflows. It reads no clock, infers no zone and selects no authority; ambiguous choices require an explicit profile or parameter set. `default()` wires the shipped delegates and `with(...)` replaces them explicitly. Advanced operations stay on the underlying services. A caller-supplied `LocalDateContext` is display input only for `prayerTimes()`, `monthlyPrayerTimes()` and their metadata siblings. `PrayerSchedule`, `PrayerCalculationOutcome` and monthly arrays do not implement `SerializesToSchema`: adapt the result to that interface (supplying `schemaId()` and `toArray()`), then pass the adapter and the same context to `SchemaSerializer::wrap()` to record the P1.6 `display` block. On `hijriDate()` and `hijriDateWithMetadata()`, a `SUNSET` context is a conversion input: it requires explicit coordinates and calculation parameters and can change the returned Hijri date through the Maghrib rollover. `FAJR` is rejected at the facade on every context-accepting operation.

| Operation | Metadata sibling |
| --- | --- |
| `prayerTimes()` | `prayerTimesWithMetadata()` |
| `monthlyPrayerTimes()` | `monthlyPrayerTimesWithMetadata()` |
| `nextPrayer()` | — |
| `qibla()` | `qiblaWithMetadata()` |
| `crescentVisibility()` | `crescentGeometryWithMetadata()`, `crescentEvaluationWithMetadata()` |
| `hijriDate()` | `hijriDateWithMetadata()` |
| `convertHijri()` | — |

| Class | Key members |
| --- | --- |
| `AlFalaq` | `default()`, `with(...)`, the seven operations and six metadata siblings above |

## SharedKernel — the foundation

| Class | Key members |
| --- | --- |
| `SharedKernel\ValueObjects\Coordinates` | `fromDegrees(mixed $lat, mixed $lon): self` (lat −90…90, lon −180…180); `fromArray(array): self` (exactly `[0 => lat, 1 => lon]`); `equals()`, `toArray()` |
| `SharedKernel\ValueObjects\CivilDate` | `MIN_YEAR = 1900`, `MAX_YEAR = 2100`; `fromYmd(int, int, int): self` (1900–2100); `fromDateTime(DateTimeImmutable): self` (own-zone date); `plusDays(int): self`; `dayOfYear(): int`; `toUtcMidnight()`; `isoformat()` |
| `SharedKernel\ValueObjects\Angle` | `fromDegrees(mixed): self`; `normalized(): self` (`[0, 360)` with ulp re-clamp); `toRadians(): float` |
| `SharedKernel\ValueObjects\ObservationConditions` | `standard(): self` (1010 hPa, 10 °C, 0° dip, `solar.refraction.standard`, 16′ solar radius); immutable `withPressureHpa/withTemperatureC/withHorizonDipDeg/withRefractionModelId/withSolarRadiusArcmin(...): self` copy methods; enforced ranges `pressureHpa [300,1100]` hPa, `temperatureC (-273.15,60]` °C, `horizonDipDeg [-1,1]` °, `solarRadiusArcmin (0,60]` arcmin, and ADR-frozen id grammar `solar.refraction.<model>` (lowercase dotted model segment); public readonly `pressureHpa`, `temperatureC`, `horizonDipDeg`, `refractionModelId`, `solarRadiusArcmin`. The PR 1 ADR still records the numeric solar-radius value as an open no-source finding for PR 8; `16.0` arcmin is the PR 2 plan-frozen baseline pending that evidence. Model ids are ADR-frozen, never invented in code. Refraction inputs consumed by this PR are `pressureHpa`, `temperatureC` and `refractionModelId`; `horizonDipDeg` and `solarRadiusArcmin` are validated and stored but not yet consumed by a model (PR 1 ADR gap). See the [model-inventory ADR](../artifacts/2026-12-21-release-d-model-inventory-adr.md). |
| `SharedKernel\ValueObjects\Minutes` | `add(DateTimeImmutable, int): DateTimeImmutable`; `roundedHalfUp(DateTimeImmutable $utc): DateTimeImmutable` (zero-offset UTC; normalized to named UTC, half-up) |
| `SharedKernel\ValueObjects\JulianDay` | `fromCivilDate(CivilDate): self` (Fliegel–Van Flandern, day number at 00:00 UTC); `day` (raw float); `toFloat(): float` (astronomy internals) |
| `SharedKernel\ValueObjects\Kaaba` | `LATITUDE = 21.4225241`, `LONGITUDE = 39.8261818`; `coordinates(): Coordinates` — the single owner of the Kaaba position (the Qibla contract constants reference it) |
| `SharedKernel\ValueObjects\LocalDateContext` | `fromZone(DateTimeZone\|string $zone, CivilDate $localDate, DayRollover $rollover = MIDNIGHT): self` (IANA name or resolved zone; invalid name throws `ValidationException`); public `zone`, `localDate`, `rollover`; no coordinates, no parameters, no clock read |
| `SharedKernel\ValueObjects\LocalWallTime` | `fromTime(CivilDate $date, int $hour, int $minute, DateTimeZone\|string $zone): self` (hour/minute/zone validated; invalid input throws `ValidationException`); `resolveUtc(LocalTimeDisambiguation $disambiguation = REJECT): DateTimeImmutable` — round-trip gap/fold resolution, default rejects both; public `date`, `hour`, `minute`, `zone` |
| `SharedKernel\ValueObjects\LocaleId` | `fromString(string $tag): self` (restricted BCP 47: 2–3 letter language, optional 4-letter script, optional 2-letter or 3-digit region; canonical casing; invalid tags throw `ValidationException`); `language()`, `script()`, `region()`, `parent(): ?self` (strict BCP 47 truncation); `__toString()` |
| `SharedKernel\ValueObjects\SchemaId` | `new SchemaId(string $id, string $version)` — `alfalaq.<domain>(.<payload>)?` (one or two lowercase segments, hyphen/underscore allowed) plus a two-part dotted version; rejects malformed input with `ValidationException`; public `id`, `version`; `__toString()` returns the id |
| `SharedKernel\ValueObjects\CacheKey` | `fromRecord(array $record): self` — deterministic 64-character lowercase SHA-256 over canonical JSON with recursively sorted associative keys (list order preserved); public readonly `hash`; key formatting is internal |
| `SharedKernel\Contracts\CalculationCache` | Caller-owned cache port: `get(CacheKey $key): mixed` (null on a miss), `put(CacheKey $key, mixed $value): void`; no core implementation, static cache, I/O or clock |
| `SharedKernel\Contracts\SerializesToSchema` | Driven capability: `schemaId(): SchemaId`, `toArray(): array` — `toArray()` is the only payload serializer; a wrapper never redefines payload keys |
| `SharedKernel\Services\SchemaSerializer` | `default(): self`; `wrap(SerializesToSchema $value, ?LocalDateContext $localContext = null): array` — adds `envelope` (`alfalaq.schema-envelope`), `envelope_version` (`1.0`), `schema`, `schema_version`, optional wrapper-level `display` (`zone`, `local_date`, `rollover` together, only with a context) and `data` (the untouched `toArray()` result); no clock, no I/O |
| `SharedKernel\Enums\DayRollover` | `midnight`, `sunset`, `fajr` — caller's civil-day boundary policy; the library never derives it from a zone |
| `SharedKernel\Enums\LocalTimeDisambiguation` | `reject`, `earlier`, `later` — gap/fold policy; EARLIER/LATER name the resulting UTC instants (gap: post/pre-transition offset; fold: first/second occurrence) |
| `SharedKernel\Enums\CalculationContext` | `prayer`, `qibla`, `moon`, `hijri` — the context a metadata envelope describes |
| `SharedKernel\Enums\CalculationStatus` | `complete`, `extrapolated`, `fallback_applied`, `indeterminate`, `decision_required` (ranked in that order; derived, never supplied) |
| `SharedKernel\Enums\WarningCode` | Stable warning identifiers (`polar_fallback_applied`, `delta_t_extrapolated`, …); human messages are not part of the contract |
| `SharedKernel\Enums\SourceKind` | `algorithm`, `generated_data`, `official_data`, `caller_input` |
| `SharedKernel\Enums\ApplicabilityState` | `supported`, `extrapolated`, `unavailable` — documented validity of a model for the supplied inputs; `unavailable` is a matrix state, never a successful outcome |
| `SharedKernel\ValueObjects\ModelApplicability` | `__construct(string $id, ApplicabilityState $state, string $range, ?float $checkedValue = null, ?string $unit = null, ?string $detail = null)`; stable id grammar, documented units, six-key `toArray()` |
| `SharedKernel\ValueObjects\Applicability` | `__construct(ApplicabilityState $state, array $models, array $assumptions, DecisionKind $decision)`; de-duplicates models by `(id, state, range)`, validates finite scalar assumptions, four-key `toArray()` |
| `SharedKernel\Enums\DecisionKind` | `none`, `observation`, `authority` — policy fact about the answer; never derives or overrides `CalculationStatus` |
| `SharedKernel\ValueObjects\LibraryVersion` | `CURRENT = '1.0.0'`; `current(): self`; `fromString(string): self` (semver with optional prerelease); `__toString()` |
| `SharedKernel\ValueObjects\CalculationWarning` | `__construct(WarningCode, string $message, array $details = [])`; scalar-only details with sorted keys; `toArray()` |
| `SharedKernel\ValueObjects\CalculationSource` | `algorithm(id, ?version, ?range)`, `generatedData(id, digest, range, ?version)`, `officialData(...)`, `callerInput(id)`; five-key `toArray()` |
| `SharedKernel\ValueObjects\CalculationMetadata` | `SCHEMA_VERSION = '1.1'`; `create(CalculationContext, warnings = [], sources = [], ?LibraryVersion, ?Applicability): self` (sorts, de-duplicates, derives status); seven-key `toArray()` with `applicability` after `sources` |
| `SharedKernel\Contracts\IdentifiesCalculationSource` | Driven capability: `calculationSource(): CalculationSource`. Built-in engines/strategies declare a `SOURCE_ID`; a component without it is reported as `custom.<component>` plus an `unidentified_calculation_source` warning |
| `SharedKernel\Contracts\RefractionModel` | Driven port: `correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float` — a refraction correction in degrees; the shipped standard model is horizon-anchored and reproduces the frozen −50/60° default at standard conditions. Its `(P/1010) * (283.15/(273.15+T))` pressure/temperature factor is a first-order air-density scaling of the pinned −50/60 around the documented 1010 hPa / 10 °C (283.15 K) baseline — not an independent refraction publication or a new `solar.refraction.<model>` revision; its numeric authority remains an open no-source finding in the PR 1 ADR for PR 8's validation ledger, and a non-positive Kelvin denominator throws `ValidationException`. This is the canonical statement of that scaling and qualification. See the [model-inventory ADR](../artifacts/2026-12-21-release-d-model-inventory-adr.md). |
| `SharedKernel\Contracts\FormatsLabels` | Key-based presentation port for the optional locale package: `locale(): LocaleId`, `direction(): string` (`ltr`/`rtl`), `number(int\|float $value): string`, `label(string $domain, string $key): string`; frozen domains `prayer`, `hijri_month`, `criterion`, `warning`, `status`, `method`; unknown keys return the key unchanged. Never called by calculation or serialization |
| `SharedKernel\Contracts\DomainException` | Marker interface every domain exception implements — catch this for everything |
| `SharedKernel\Exceptions\AlFalaqException` | Abstract base for every exception in the library (`extends \RuntimeException implements DomainException`) |
| `SharedKernel\Exceptions\ValidationException` | Invalid input that is not coordinates-specific; `extends AlFalaqException` |
| `SharedKernel\Exceptions\InvalidCoordinatesException` | `outOfRange(string $which, mixed $received)`, `malformedArray()`; `extends ValidationException` |
| `SharedKernel\Exceptions\ConfigurationException` | Invalid wiring or configuration; `extends AlFalaqException` |
| `SharedKernel\Exceptions\AstronomicalException` | Inputs the astronomy cannot solve; `extends AlFalaqException` |
| `SharedKernel\Traits\HasWithersGuard`, `SharedKernel\Traits\ValidatesFinite`, `SharedKernel\Traits\ResolvesCalculationSources`, `SharedKernel\Traits\ResolvesIanaZone` | Stateless helpers used by the value objects and services; `ResolvesCalculationSources` owns the `custom.<component>` + `unidentified_calculation_source` fallback, `ResolvesIanaZone` rejects abbreviations and fixed offsets (as names or instances) without tzdb transition data, rejects host-dependent tzdb file names such as `localtime` in both string and instance form, and preserves the cause on a failed constructor; `UTC` and `GMT` are zero-offset names, `Etc/GMT±N` are fixed-offset names with POSIX reversed signs (`Etc/GMT+12` is UTC-12), and all remain accepted; their members are `private` by design |

`CacheKey` key inputs are public vocabulary: build the record with coordinates, elevation, date, library version, model/engine id, ΔT inputs, calendar/profile/dataset ids, a full canonical snapshot of every result-affecting `CalculationParameters::toArray()` field (a profile id never replaces that snapshot), any result-affecting locale or display policy, and schema ids. Canonical float encoding derives from the exact IEEE-754 bit pattern and is independent of PHP's `serialize_precision` and locale settings. For instant-dependent Moon results, include the full UTC sampling instant and sampling interval; never cache a result whose value depends on an instant absent from the key.

## Prayer — times, timetables, nights

| Class | Key members |
| --- | --- |
| `Prayer\Enums\CalculationMethod` (19 cases: 18 presets + NONE) | `MUSLIM_WORLD_LEAGUE, EGYPTIAN, KARACHI, UMM_AL_QURA, DUBAI, MOON_SIGHTING_COMMITTEE, NORTH_AMERICA, KUWAIT, QATAR, SINGAPORE, TURKEY, TEHRAN, MOROCCO, JAKIM, KEMENAG, MUIS, BRUNEI, UOIF, NONE`; `SOURCE_VERSION = 'method-defaults-v2'`; `defaultParameters(): CalculationParameters` (throws on `NONE`) |
| `Prayer\Enums\Prayer` (10 cases) | `IMSAK, FAJR, SUNRISE, SYURUK, ISHRAQ, DHUHA, DHUHR, ASR, MAGHRIB, ISHA` (schedule order) |
| `Prayer\Enums\Madhab` | `SHAFI->shadowLength() = 1.0`, `HANAFI = 2.0` |
| `Prayer\Enums\HighLatitudeRule` | `NONE, MIDDLE_OF_NIGHT, SEVENTH_OF_NIGHT, TWILIGHT_ANGLE, SEASONAL_TWILIGHT` |
| `Prayer\Enums\PolarCircleRule` | `NONE, NEAREST_LATITUDE, NEAREST_DAY, MAKKAH` |
| `Prayer\ValueObjects\CalculationParameters` | `create(...)` full factory; `withMadhab/withElevationM/withAdjustments/withMethodAdjustments/withRamadan/withFajrAngle/withIshaRule/withMaghribRule/withHighLatitudeRule/withPolarCircleRule/withImsakOffset/withIshraqOffset/withDhuhaOffset/withDhuhrOffset()`; `toArray()` policy snapshot (rules expanded, both adjustment layers) |
| `Prayer\ValueObjects\CalculationProfile` | `create(string $id, CalculationParameters $parameters, string $authority, string $source, string $version, ?string $country = null, ?LocaleId $language = null, ?CivilDate $effectiveDate = null): self` (id grammar `prayer.profile.<namespace>.<name>.v<int>`, `legacy` namespace reserved, non-blank authority/source/version, alpha-2 country); `legacyAlias(CalculationMethod): self` (18 frozen aliases byte-for-byte equal to enum defaults, throws for `NONE`); public readonly `id`, `parameters`, `?authority`, `?country`, `?language`, `?source`, `?version`, `?effectiveDate`, `?int $revision` (derived from the id) |
| `Prayer\ValueObjects\PrayerAdjustments` | `empty(): self`; `with(Prayer, int [-60,60]): self`; `for(Prayer): int`; `combinedWith(self): self`; `toArray()` (all ten keys in enum order, unset reads 0) |
| `Prayer\ValueObjects\PrayerSchedule` | `timeFor(Prayer)`, `all()` (ordered UTC), `toArray()` (UTC ISO-8601), `forZone(DateTimeZone): DisplaySchedule`, `nightLength()` |
| `Prayer\ValueObjects\DisplaySchedule` | `timeFor(Prayer)`, `all()`, `toArray()` (display-zone ISO-8601) |
| `Prayer\ValueObjects\NextPrayer` | `__construct(Prayer $prayer, DateTimeImmutable $at, int $inSeconds)` |
| `Prayer\ValueObjects\NightPortions` | `fajrPortion`, `ishaPortion` — the night split the high-latitude rules use |
| `Prayer\ValueObjects\SunnahTimes` | `__construct(middleOfNight, firstThird, lastThird, fajr, maghrib)`; `tahajjudWindow()`; `nightFraction(float $f in (0,1))`; `forZone(DateTimeZone): self` |
| `Prayer\ValueObjects\PrayerCalculationMetadata` | `ROUNDING = 'half_up_to_minute_utc'`; `__construct(CalculationMetadata $common, requested/effective coordinates+date, CalculationParameters, ?PolarCircleRule $fallbackRule)`; `toArray()` |
| `Prayer\ValueObjects\PrayerCalculationOutcome` | `__construct(PrayerSchedule $result, PrayerCalculationMetadata $metadata)`; `toArray()` (`result` + `metadata`) |
| `Prayer\ValueObjects\BatchRow` | Implements `SerializesToSchema`; `schemaId() = alfalaq.batch.row` 1.0; `success(CivilDate, Coordinates, PrayerCalculationOutcome): self`; `failure(CivilDate, Coordinates, string $exception, ?string $polarRule): self` (rejects a blank exception identity or unknown polar rule with `ValidationException`); public `date`, `coordinates`, `outcome`, `failureException`, `polarRule`; `toArray()` wraps the outcome on success, or carries `outcome: null` and `failure: {exception, polar_rule}` with no `status` or applicability block |
| `Prayer\Contracts\PrayerTimesCalculatorInterface` | `calculate(Coordinates, CivilDate, CalculationParameters): PrayerSchedule`; `maghribAt(Coordinates, CivilDate, CalculationParameters): DateTimeImmutable` |
| `Prayer\Contracts\PrayerMetadataCalculatorInterface` | Extends `PrayerTimesCalculatorInterface`: `calculateWithMetadata(Coordinates, CivilDate, CalculationParameters): PrayerCalculationOutcome` |
| `Prayer\Contracts\TimetableServiceInterface` | `monthly(Coordinates, int $year, int $month, CalculationParameters): list<PrayerSchedule>` |
| `Prayer\Contracts\NextPrayerResolverInterface` | `resolve(PrayerSchedule $today, PrayerSchedule $tomorrow, DateTimeImmutable $nowUtc): NextPrayer` |
| `Prayer\Contracts\IshaRule` | Driven port for the Isha rule: `angle(): ?float`, `minutesAfterMaghrib(): ?int`, `validate(): void` |
| `Prayer\Contracts\MaghribRule` | Driven port for the Maghrib rule: `angle(): ?float`, `minutesAfterSunset(): ?int`, `validate(): void` |
| `Prayer\Contracts\HighLatitudeCorrection` | `portions(float $fajrAngle, ?float $ishaAngle): NightPortions` |
| `Prayer\Contracts\TwilightModel` | `seasonalSeconds(int $dayOfYear, int $year, float $latitude): array{morning: int, evening: int}` — the MSC seasonal caps |
| `Prayer\Contracts\PolarCircleHandler` | `resolve(Coordinates $coordinates, CivilDate $date, callable $isSolvable): array{coordinates: Coordinates, date: CivilDate, rule?: PolarCircleRule}` — `rule` identifies the fallback that actually ran |
| `Prayer\Services\PrayerTimesCalculator` | `default(): self`; `defaultFor(CalculationParameters): self`; `withObservationConditions(ObservationConditions): self` (opt-in refraction/horizon inputs; the shipped engine only; see `SharedKernel\Contracts\RefractionModel` above for the scaling and its no-source qualification); `observationConditions(): ?ObservationConditions`; `calculate(Coordinates\|array, CivilDate, CalculationParameters): PrayerSchedule`; `calculateWithMetadata(...): PrayerCalculationOutcome` (implements `PrayerMetadataCalculatorInterface`); `maghribAt(...): DateTimeImmutable` |
| `Prayer\Services\TimetableService` | `default(): self`; `monthly(Coordinates, int $year, int $month, CalculationParameters): list<PrayerSchedule>`; `monthlyWithMetadata(...): list<PrayerCalculationOutcome>` (injected calculator must implement `PrayerMetadataCalculatorInterface`) |
| `Prayer\Services\BatchTimetableService` | `default(): self`; `with(PrayerMetadataCalculatorInterface): self` (the only override; default derives the delegate per call via `PrayerTimesCalculator::defaultFor($parameters)`); `monthly(Coordinates, int $year, int $month, CalculationParameters): list<BatchRow>` — global month/year validation before the loop, per-day `calculateWithMetadata()`, per-day `UndefinedScheduleException` / `AstronomicalException` caught into failure rows |
| `Prayer\Services\NextPrayerResolver` | `default(): self`; `resolve(PrayerSchedule $today, PrayerSchedule $tomorrow, DateTimeImmutable $nowUtc): NextPrayer` (`$nowUtc` must be zero-offset UTC) |
| `Prayer\Services\SunnahCalculator` | `fromCalculator(PrayerTimesCalculatorInterface, Coordinates, CivilDate, CalculationParameters): self`; `__construct(PrayerSchedule $today, PrayerSchedule $tomorrow)`; `calculate(): SunnahTimes` |
| `Prayer\Services\NightResolver` | The step that owns the fajr/isha resolution (seasonal / NONE-raw / portions). Exposed for introspection; not a driving port |
| `Prayer\Services\ProfileRegistry` | `default(): self` (registers the 18 legacy aliases in enum declaration order followed by accepted P2.4 revisions, currently `prayer.profile.authority.craag_algiers.v1`); `with(CalculationProfile): self` (new registry; rejects a duplicate id); `get(string $id): CalculationProfile` (unknown id throws `ValidationException`); `keys(): list<string>` |
| `Prayer\Strategies\AngleIsha`, `Prayer\Strategies\IntervalIsha` | `IshaRule` implementations (angle vs minutes-after-Maghrib); `IdentifiesCalculationSource` with `SOURCE_ID` |
| `Prayer\Strategies\AngleMaghrib`, `Prayer\Strategies\MinutesAfterSunsetMaghrib` | `MaghribRule` implementations (angle vs minutes-after-sunset); `IdentifiesCalculationSource` with `SOURCE_ID` |
| `Prayer\Strategies\MiddleOfNightCorrection`, `Prayer\Strategies\SeventhOfNightCorrection`, `Prayer\Strategies\TwilightAngleCorrection` | `HighLatitudeCorrection` implementations; `IdentifiesCalculationSource` with `SOURCE_ID` |
| `Prayer\Strategies\NearestLatitudeHandler`, `Prayer\Strategies\NearestDayHandler`, `Prayer\Strategies\MakkahHandler`, `Prayer\Strategies\ThrowHandler` | `PolarCircleHandler` implementations; `IdentifiesCalculationSource` with `SOURCE_ID` (`ThrowHandler`'s `prayer.polar.none` is policy-only and never emitted) |
| `Prayer\Strategies\SeasonAdjustedTwilight` | `TwilightModel` implementation (MSC seasonal caps); one `SOURCE_ID` for both the seasonal mode and the twilight model |
| `Prayer\Traits\NormalizesCoordinatesInput` | Helper that accepts a `Coordinates` value object or a `[lat, lon]` pair |
| `Prayer\Exceptions\UndefinedScheduleException` | `polar(Coordinates, CivilDate, ?string $rule)`; extends `AstronomicalException` |

## Qibla — bearings and distances

| Class | Key members |
| --- | --- |
| `Qibla\Services\QiblaCalculator` | `default(): self` (spherical); `wgs84(): self` (Karney); `calculate(Coordinates\|array): QiblaResult`; `calculateWithMetadata(Coordinates\|array): QiblaCalculationOutcome` (shares the private `solve()` trace, which also derives the additive diagnostics key) |
| `Qibla\Contracts\GeodesyCalculator` | `MAKKAH_LATITUDE = 21.4225241`, `MAKKAH_LONGITUDE = 39.8261818` (both referencing `SharedKernel\ValueObjects\Kaaba`), `SELF_DISTANCE_KM = 0.001`; `inverse(Coordinates): array{direction, distanceKm}` |
| `Qibla\ValueObjects\MagneticHeading` | Implements `SerializesToSchema`; `schemaId() = alfalaq.magnetic_heading` 2.0; `__construct(float $headingDegrees [0,360), GeomagneticEvaluation $evaluation)`; retains `$evaluation`; `toArray()` (`heading_degrees`, `heading_reference: magnetic`, `derived_from: qibla_true_north`, `evaluation` — the complete `alfalaq.geomagnetic_evaluation` 1.0 payload verbatim, with no flat v1 `model_id`/`epoch`/`valid_range`/`uncertainty_degrees` keys); magnetic compass heading derived from the immutable true-north Qibla bearing, never "the Qibla bearing", no rounding, no `status` or `unavailable` outcome |
| `Qibla\ValueObjects\QiblaResult` | `__construct(float $direction [0,360), float $distanceKm)`; `magneticHeading(mixed $declinationEast): float` (preserved scalar path); `magneticHeadingFrom(GeomagneticEvaluation): MagneticHeading` (delegates to the numeric path, nests the full evaluation evidence); `toArray()` (`direction_degrees` then `distance_km`) |
| `Qibla\ValueObjects\QiblaCalculationMetadata` | `HEADING_REFERENCE = 'true_north'`; `__construct(CalculationMetadata $common, Coordinates $coordinates)`; `toArray()` (common keys, `input`, `heading_reference`, always-null `magnetic_declination_degrees`) |
| `Qibla\ValueObjects\QiblaDiagnostics` | `__construct(float $convergenceDegrees, bool $nearAntipodal, float $bearingPrecisionDegrees = 1e-9)`; `toArray()` (`convergence_degrees`, `near_antipodal`, `bearing_precision_degrees`); fixed `0.0` port-level convergence value (not a measured iterative residual), near-antipodal band (≈0.7° spherical / ≈0.6° WGS84 at 19937.3 km), and 1e-9° bearing precision, no status or warning code |
| `Qibla\ValueObjects\QiblaCalculationOutcome` | `__construct(QiblaResult $result, QiblaCalculationMetadata $metadata, ?QiblaDiagnostics $diagnostics = null)`; `toArray()` (`result` + `metadata` unchanged, plus trailing optional `diagnostics` — additive key bumping `alfalaq.qibla.outcome` to payload 1.1) |
| `Qibla\Strategies\SphericalCalculator`, `Qibla\Strategies\Wgs84KarneyCalculator` | The two `GeodesyCalculator` implementations (spherical default; WGS84/Karney opt-in); `IdentifiesCalculationSource` with `SOURCE_ID`/`SOURCE_VERSION` (`qibla.spherical`/`todhunter-haversine`, `qibla.wgs84-karney`/`geographiclib-2.1`) |
| `Qibla\Traits\ClampsMakkahSelf` | Helper that clamps bearing and distance to 0.0 below `GeodesyCalculator::SELF_DISTANCE_KM` |

## Geomagnetism — NED field evaluations and provenance

Core provides the request/result contract and derives field quantities from the provider's local geodetic north-east-down (NED) components in nanoteslas; it ships no model, coefficient, geodetic↔geocentric conversion or spherical-harmonic kernel. Height is kilometres above the WGS84 ellipsoid (HAE) with no implicit default, epoch is a finite decimal year, and core validates finiteness only while each external model enforces its own covered interval. `AlFalaq\Magnetic\*` stays `reserved`/`external` forever.

| Class | Key members |
| --- | --- |
| `Geomagnetism\Contracts\GeomagneticModel` | Short-named driven port implemented by external model packages: `evaluate(GeomagneticRequest): GeomagneticEvaluation`; exactly one method, no provider discovery in core |
| `Geomagnetism\ValueObjects\GeomagneticEpoch` | `fromDecimalYear(mixed): self` (finite only), `fromCivilDate(CivilDate): self` (`year + (dayOfYear - 1) / 365.25`), `decimalYear(): float`; no core epoch bound |
| `Geomagnetism\ValueObjects\GeomagneticHeight` | `surface(): self` (`0.0` km HAE), `fromKilometres(mixed): self` (finite only, negative HAE accepted by core), `kilometres(): float`; no implicit default |
| `Geomagnetism\ValueObjects\GeomagneticRequest` | `__construct(Coordinates, GeomagneticEpoch, GeomagneticHeight)` (all three required); `toArray()` (`coordinates`, `epoch_decimal_year`, `height_km`) |
| `Geomagnetism\ValueObjects\DeclinationAccuracy` | `__construct(string $quantity, string $unit, string $metricId, float $value, CalculationSource $source)` (non-blank valid UTF-8 text, finite value where `0.0` is ordinary, nested-source UTF-8 guard); `toArray()` |
| `Geomagnetism\ValueObjects\CompassZoneAssessment` | `__construct(string $schemeId, string $zoneId, CalculationSource $source)` (arbitrary scheme-defined ids, not a closed enum or status, nested-source UTF-8 guard); `toArray()` |
| `Geomagnetism\ValueObjects\GeomagneticEvaluation` | Implements `SerializesToSchema`; `schemaId() = alfalaq.geomagnetic_evaluation` 1.0; `__construct(GeomagneticRequest, string $modelFamily, string $modelRevision, CalculationSource $evaluatorSource, CalculationSource $coefficientSource, float $northNanotesla, float $eastNanotesla, float $downNanotesla, ?DeclinationAccuracy $declinationAccuracy = null, ?CompassZoneAssessment $compassZoneAssessment = null)`; `declinationDegreesEast(): float` (`atan2(E, N)`), `inclinationDegrees(): float` (`atan2(D, H)`), `horizontalIntensityNt(): float` (`hypot(N, E) > 0`), `totalIntensityNt(): float` (`hypot(H, D)`); constructor rejects non-finite or degenerate NED, blank/malformed UTF-8 nested source text and a `coefficientSource` with `null` digest or range; `toArray()` emits explicit `null` assessments and no status keys |
| `Geomagnetism\Traits\ValidatesGeomagneticPayloads` | Stateless private helper trait shared by the Geomagnetism value objects: Unicode non-blank UTF-8 text guard and ASCII-`trim()` plus UTF-8 nested `CalculationSource` version/range guard |

## Moon — crescent geometry and criteria

| Class | Key members |
| --- | --- |
| `Moon\Services\CrescentCalculator` | `default(): self`; `withDeltaTProvider(DeltaTProvider): self`; `deltaTProvider(): DeltaTProvider` (recommended `DeltaTProvider` adapter for opt-in wiring; `default()` keeps the legacy static Espenak path); `atSunset(Coordinates, CivilDate, ?float $deltaTOverride): CrescentGeometry`; `atSunsetWithMetadata(...): CrescentGeometryOutcome`; `evaluate(...): array{yallop, odeh, mabims1992, neomabims2021}`; `evaluateGeometry(CrescentGeometry): same`; `evaluateWithMetadata(...): CrescentEvaluationOutcome`; `evaluateGeometryWithMetadata(CrescentGeometry): CrescentEvaluationOutcome` |
| `Moon\Services\EphemerisConjunctionSearch` | The `ConjunctionSearch` implementation (30-day hourly ARCL-minimum moon-age search); `default(): self`; `IdentifiesCalculationSource` with `SOURCE_ID = 'moon.conjunction-search.meeus-hourly'` |
| `Moon\Services\TopocentricPositionCalculator` | `default(): self` (Meeus ephemeris + `EspenakDeltaTProvider::default()` + `ObservationConditions::standard()`); `withDeltaTProvider(DeltaTProvider): self`; `withObservationConditions(ObservationConditions): self`; `at(Coordinates, \DateTimeImmutable $instant): SkyPosition` (zero-offset UTC instant required, ΔT applied to TT ephemeris); no `Astro` type in public signatures, no clock or I/O. See the [Moon Sighting](moon-sighting.md). |
| `Moon\Services\MoonsetDiagnosticsCalculator` | `default(): self`; `withDeltaTProvider(DeltaTProvider): self`; `withObservationConditions(ObservationConditions): self`; `at(Coordinates, CivilDate): MoonsetDiagnostics` — returns `moonset_utc: null` with `null_behavior: undefined_no_moonset` (no `status` key, no new warning code) when the moon never crosses the horizon on that date. See the [Moon Sighting](moon-sighting.md). |
| `Moon\Services\SeriesCalculator` | `default(): self`; `withDeltaTProvider(DeltaTProvider): self`; `withObservationConditions(ObservationConditions): self`; `between(\DateTimeImmutable $startUtc, \DateTimeImmutable $endUtc, int $stepMinutes = 60): MoonSeries` — zero-offset UTC bounds, `1..1440` minute cadence, capped at 1000 samples, exact-cadence `IlluminationSample` list from geocentric elongation. See the [Moon Sighting](moon-sighting.md). |
| `Moon\Services\ConjunctionCalculator` | `default(): self`; `withDeltaTProvider(DeltaTProvider): self`; `withObservationConditions(ObservationConditions): self`; `search(CivilDate $start, CivilDate $end): ConjunctionEvent` — hourly geocentric ARCL-minimum search with the frozen forward-slope guard, refined to whole seconds, capped at 366 inclusive days; emits both-null with `null_behavior: no_conjunction_in_window` (no `status` key, no new warning code); `FALLBACK_MAX_SEPARATION_DEG = 5.0` gates only the boundary forward-slope, final-hour slope and global-minimum fallback branches as a bounded-work heuristic. See the [Moon Sighting](moon-sighting.md). |
| `Moon\ValueObjects\CrescentGeometry` | `sunAltitude, moonAltitude, elongationDeg, moonAgeHours, ?lagMinutes, deltaAzimuthDeg, illuminatedFraction, arcvGeoDeg, widthArcmin, ?ageAtMoonsetHours`; `toArray()` (ten-key wire shape) |
| `Moon\ValueObjects\CrescentVerdict` | `__construct(string $criterion, bool $visible, float $score, string $zone)`; `toArray()` |
| `Moon\ValueObjects\MoonCalculationMetadata` | `GEOMETRY_CALCULATED`, `GEOMETRY_CALLER_SUPPLIED`, `DELTA_T_PROVIDER`, `DELTA_T_OVERRIDE`; `CRITERIA = ['yallop', 'odeh', 'mabims1992', 'neomabims2021']`; `__construct(CalculationMetadata $common, ?Coordinates, ?CivilDate, ?float $deltaTSeconds, ?CalculationSource, string $geometrySource, list<string> $criteria)`; `toArray()` (common keys, `input`, `delta_t`, `geometry_source`, `criteria`) |
| `Moon\ValueObjects\CrescentGeometryOutcome` | `__construct(CrescentGeometry $result, MoonCalculationMetadata $metadata)`; `toArray()` (`result` + `metadata`) |
| `Moon\ValueObjects\CrescentEvaluationOutcome` | `__construct(CrescentGeometry $result, array $verdicts, MoonCalculationMetadata $metadata)` (exactly the four `CRITERIA` keys); `toArray()` (geometry + fixed-order verdicts, then metadata) |
| `Moon\ValueObjects\SkyPosition` | Implements `SerializesToSchema`; `schemaId() = alfalaq.moon.sky_position` 1.0; `__construct(\DateTimeImmutable $instantUtc, Coordinates $coordinates, float $altitudeDeg, float $azimuthDeg, float $deltaTSeconds, ObservationConditions $conditions, string $horizonAssumption = 'none_topocentric')`; `sample(): self`; `toArray()` declares `reference_frame: topocentric`, `time_scale: utc`, `horizon_assumption`, `null_behavior: none` plus `refraction_model`/`pressure_hpa`/`temperature_c` from `ObservationConditions`, `altitude_deg`, `azimuth_deg`, `delta_t_seconds`, `instant_utc`, `latitude`, `longitude`; `time_scale: utc` describes the emitted instant, while the TT/ΔT ephemeris correction is carried by `delta_t_seconds`; `ObservationConditions` are carried verbatim as caller assumption metadata only. See the [Moon Sighting](moon-sighting.md). |
| `Moon\ValueObjects\ConjunctionEvent` | Implements `SerializesToSchema`; `schemaId() = alfalaq.moon.conjunction` 1.0; `__construct(\DateTimeImmutable $windowStartUtc, \DateTimeImmutable $windowEndUtc, ?\DateTimeImmutable $conjunctionUtc, ?float $minimumSeparationDeg, ObservationConditions $conditions, string $horizonAssumption = 'none_geocentric')`; `sample(): self`; `toArray()` declares `reference_frame: apparent_geocentric`, `time_scale: utc`, `horizon_assumption`, `null_behavior` (`none` or `no_conjunction_in_window`), `refraction_model`, `pressure_hpa`, `temperature_c`, `conjunction_utc`, `minimum_separation_deg`, `window_start_utc`, `window_end_utc`; a populated conjunction must lie inside the window with `minimum_separation_deg` in `[0, 180]`, while both-null emits `no_conjunction_in_window`. See the [Moon Sighting](moon-sighting.md). |
| `Moon\ValueObjects\MoonsetDiagnostics` | Implements `SerializesToSchema`; `schemaId() = alfalaq.moon.moonset_diagnostics` 1.0; `__construct(CivilDate $date, Coordinates $coordinates, ?\DateTimeImmutable $moonsetUtc, float $deltaTSeconds, ObservationConditions $conditions, string $horizonAssumption = 'fixed_depression_-0.8333_deg')`; `sample(): self`; `toArray()` declares `reference_frame: apparent_geocentric`, `time_scale: utc`, `horizon_assumption`, `null_behavior` (`none` or `undefined_no_moonset`), `refraction_model`, `pressure_hpa`, `temperature_c`, `moonset_utc`, `date`, `latitude`, `longitude`, `delta_t_seconds`; `ObservationConditions` are carried verbatim as caller assumption metadata only. See the [Moon Sighting](moon-sighting.md). |
| `Moon\ValueObjects\IlluminationSample` | Implements `SerializesToSchema`; `schemaId() = alfalaq.moon.series` 1.0; `__construct(\DateTimeImmutable $instantUtc, float $elongationDeg, float $illuminatedFraction, ObservationConditions $conditions, string $horizonAssumption = 'none_geocentric')`; `sample(): self`; `toArray()` declares `reference_frame: apparent_geocentric`, `time_scale: utc`, `horizon_assumption`, `null_behavior: none`, `refraction_model`, `pressure_hpa`, `temperature_c`, `instant_utc`, `elongation_deg`, `illuminated_fraction`. See the [Moon Sighting](moon-sighting.md). |
| `Moon\ValueObjects\MoonSeries` | Implements `SerializesToSchema`; `schemaId() = alfalaq.moon.series` 1.0; `__construct(\DateTimeImmutable $startUtc, \DateTimeImmutable $endUtc, int $samplingIntervalMinutes, array $samples, ObservationConditions $conditions, string $horizonAssumption = 'none_geocentric')`; `sample(): self`; `samples(): non-empty-list<IlluminationSample>`; `toArray()` declares `reference_frame: apparent_geocentric`, `time_scale: utc`, `horizon_assumption`, `null_behavior: none`, `refraction_model`, `pressure_hpa`, `temperature_c`, `sampling_interval`, `sampling_interval_minutes`, `start_utc`, `end_utc`, `samples` (non-empty list of `IlluminationSample` arrays inside `[start_utc, end_utc]` at exact `sampling_interval_minutes` cadence). See the [Moon Sighting](moon-sighting.md). |
| `Moon\ValueObjects\ObservationReport` | Implements `SerializesToSchema`; `schemaId() = alfalaq.observation_report` 1.0; `__construct(string $source, \DateTimeImmutable $observedAtUtc, string $location, string $criterionId, string $note = '')`; `sample(): self`; `toArray()` carries `source`, `observed_at_utc`, `location`, `criterion_id`, `note` and `reference_frame: caller_supplied`, `time_scale: utc`, `horizon_assumption: caller_supplied`, `null_behavior: none` — caller evidence only, with no `status`, `decision`, `visible` or `authority_announcement` key or method. See the [Moon Sighting](moon-sighting.md). |
| `Moon\Traits\ValidatesMoonPayloads` | Stateless private helpers shared by the rich Moon payload value objects: `assertUtc()` rejects non-zero-offset instants and `assertText()` rejects blank or whitespace-only strings; no clock, I/O or `Astro` import |
| `Moon\Traits\ResolvesUtcJulianDay` | Stateless private helpers shared by the four rich Moon services: `assertUtcInstant()`, `julianDayUtc()`, `instantFromJulianDay()`, `decimalYearFromInstant()` and `decimalYearFromCivilDate()`; reuses `ValidatesMoonPayloads::assertUtc()`, no clock, I/O or `Astro` import |
| `Moon\Contracts\CrescentEvaluator` | `evaluate(CrescentGeometry): CrescentVerdict` |
| `Moon\Contracts\ConjunctionSearch` | Port for moon-age search (tests substitute doubles): `ageDays(float $julianDayTt): float`, `separation(float, float, float, float): float` |
| `Moon\Contracts\DeltaTProvider` | Driven port supplying ΔT: `forDecimalYear(float $decimalYear): DeltaTValue` — an injected provider reports its own `DeltaTValue` id/range and `extrapolated` state through `applicability`, with no vocabulary change; a direct `$deltaTOverride` still takes precedence. See the [model-inventory ADR](../artifacts/2026-12-21-release-d-model-inventory-adr.md). |
| `Moon\ValueObjects\DeltaTValue` | `exact(float $seconds, string $sourceId, int $validFrom, int $validThrough): self`; `extrapolated(...)`: same signature with `applicability = extrapolated`; public readonly `seconds`, `sourceId`, `validFrom`, `validThrough`, `applicability`; validates finite seconds, lowercase dotted source id grammar and `validFrom < validThrough`. See the [model-inventory ADR](../artifacts/2026-12-21-release-d-model-inventory-adr.md). |
| `Moon\Services\EspenakDeltaTProvider` | Recommended opt-in `DeltaTProvider` adapter (returned by `CrescentCalculator::deltaTProvider()` for explicit `withDeltaTProvider()` wiring; `CrescentCalculator::default()` keeps the legacy static Espenak path): `default(): self`; `forDecimalYear(float $decimalYear): DeltaTValue` over the frozen Espenak 2005–2050 polynomial; rejects years outside 2005..2050 with `AstronomicalException` and emits revision `moon.delta-t.espenak-2005-2050.v1` |
| `Moon\Strategies\YallopEvaluator`, `Moon\Strategies\OdehEvaluator`, `Moon\Strategies\Mabims1992Evaluator`, `Moon\Strategies\NeoMabims2021Evaluator` | The four visibility criteria; `IdentifiesCalculationSource` with `SOURCE_ID` (`moon.criterion.yallop`, `moon.criterion.odeh`, `moon.criterion.mabims-1992`, `moon.criterion.neo-mabims-2021`) |

The four rich Moon services (`TopocentricPositionCalculator`, `MoonsetDiagnosticsCalculator`, `SeriesCalculator`, `ConjunctionCalculator`) share one default-wired ΔT envelope of `2005-01-01..2050-01-01 CE` from `EspenakDeltaTProvider::default()`: default-wired calls on later dates throw `AstronomicalException`, and callers needing later instants inject a `DeltaTProvider`. Their `ObservationConditions` are carried verbatim as caller assumption metadata in the payload fingerprint (`refraction_model`, `pressure_hpa`, `temperature_c`): `TopocentricPositionCalculator`, `SeriesCalculator`, and `ConjunctionCalculator` produce unrefracted geometric outputs, while `MoonsetDiagnosticsCalculator` uses the fixed `-50/60°` depression (`solar.horizon-dip` pin), so caller pressure, temperature and `refraction_model` are metadata only and do not numerically alter moonset. No new refraction model is wired in these services. These pure geometry payloads emit no metadata, warning or status block, so `DeltaTValue::applicability` is not surfaced on them.

## Hijri — calendars and the bridge

| Class | Key members |
| --- | --- |
| `Hijri\Services\GregorianToHijriConverter` | `default(): self`; `MAGHRIB_PROBE_SOURCE_ID = 'hijri.maghrib-probe'`; `OFFSET_SOURCE_ID = 'hijri.offset.caller'`; `convert(DateTimeImmutable, HijriCalendar, ?Coordinates, ?CalculationParameters, bool $changeAtSunset = false, ?OffsetStore $offsets = null): HijriDate`; `convertWithMetadata(...): HijriCalculationOutcome` (same arguments; shares the private trace with `convert()` and reads `DescribesCalendar` only after the numeric path succeeds) |
| `Hijri\Services\CalendarRegistry` | `default(): self` (registers `tabular`, `uqu` and the five dataset ids); `with(string $key, HijriCalendar): self` (rejects blank keys and a dataset id bound to a different identity); `get(string $key): HijriCalendar` (builds a shipped dataset on first use and memoises it); `keys(): list<string>`; the generic `mabims` key is not registered because it cannot choose a member state |
| `Hijri\Contracts\HijriCalendar` | `fromGregorian(CivilDate): HijriDate`; `toGregorian(HijriDate): CivilDate`; `monthLength(int, int): int`; `shift(HijriDate, int): HijriDate` (validates the start date; ±3650-day cap); `name(): string` |
| `Hijri\Contracts\DescribesCalendar` | `calendarProvenance(): CalendarProvenance` (opt-in capability; deliberately not part of `HijriCalendar`) |
| `Hijri\Contracts\OffsetStore` | `offsetDaysFor(HijriDate, HijriCalendar): int` (caller-implemented; 0 = no-op) |
| `Hijri\Contracts\MonthStartTable` | `key(): string`; `manifest(): CalendarManifest`; `hijriStart(): HijriDate` (Hijri year, month 1, day 1); `starts(): non-empty-list<CivilDate>` (whole Hijri years of month starts plus one sentinel: 12n + 1 entries for n >= 1; inert data only) |
| `Hijri\Strategies\TabularCalendar` | `__construct(int $adjustmentDays = 0 [-2,2])`; `name() = 'tabular'`; `DescribesCalendar` → `calendarProvenance()`: `tabular` / `arithmetic_rule`, range `1900-01-01..2100-12-31 CE`, authority/digest/source/license null |
| `Hijri\Strategies\UmmAlQuraCalendar` | `name() = 'uqu'`; coverage 1423-01…1500-12 AH; `DescribesCalendar` → `calendarProvenance()`: `umm_al_qura` / `generated_table`, authority `null`, range `1423-01..1500-12 AH`, digest `UmmAlQuraMonthStarts::SHA256`, source `tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7`, license `MIT`; this is a generated table, not an official Saudi dataset |
| `Hijri\Strategies\MabimsCalendar` | `__construct(MabimsCountry)`; `country(): MabimsCountry`; `name() = 'mabims'`; coverage 1445-01…1500-12 AH; `DescribesCalendar` → `calendarProvenance()`: `mabims` / `generated_table`, per-country `authority` from `MabimsCountry`, range `1445-01..1500-12 AH`, digest `MabimsMonthStarts::digestFor(MabimsCountry)`, source `tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7`, license `MIT`; the key stays generic, so key per-country corrections by `calendar.authority`, not `calendar.key` |
| `Hijri\Strategies\MonthStartTableCalendar` | `__construct(MonthStartTable)`; validates whole Hijri years with a month-1/day-1 anchor, ascending starts, 29/30-day months and the canonical SHA-256 digest; `name()` stays the provenance key (`mabims` for every member state), while range errors name `manifest()->datasetId` and `manifest(): CalendarManifest` / `authority(): ?string` expose the dataset identity; implements `HijriCalendar` and `DescribesCalendar`; no I/O |
| `Hijri\ValueObjects\HijriDate` | `__construct(int $year >= 1, int $month 1–12, int $day 1–30)`; `isoformat()`; `toArray()` (`year`, `month`, `day`, `iso`); `compareTo()`; `equals()` |
| `Hijri\ValueObjects\HijriCalculationMetadata` | `FALLBACK_MAGHRIB_ONLY = 'maghrib_only'`; `__construct(CalculationMetadata $common, DateTimeImmutable $requestedInstant, HijriDateFrame $frame, CivilDate $resolvedCivilDate, CalendarProvenance $calendar, ?int $offsetDays, bool $maghribFallbackApplied, ?Coordinates $coordinates = null, ?CalculationParameters $parameters = null)`; rejects a non-hijri envelope, civil-frame astronomy inputs or fallback, and sunset frames without coordinates and parameters; `toArray()` (common keys, `input`, `effective`, `calendar`, `offsets`, `fallback`) |
| `Hijri\ValueObjects\HijriCalculationOutcome` | `__construct(HijriDate $result, HijriCalculationMetadata $metadata)`; `toArray()` (`result` + `metadata`) |
| `Hijri\ValueObjects\CalendarProvenance` | `__construct(string $key, ?CalendarFamily, ?CalendarCoverage, ?string $authority = null, ?string $range = null, ?string $digest = null, ?string $source = null, ?string $license = null)`; the key is stored verbatim (no trimming or normalization) and may be any non-blank label, not only a `CalculationSource` id; rejects half-described family/coverage and table-backed data without a lowercase SHA-256 digest and range (official tables also need authority, source, and license); `toArray()` (eight-key wire shape) |
| `Hijri\ValueObjects\CalendarManifest` | `__construct(string $datasetId, CalendarProvenance $provenance, ?CivilDate $effectiveDate = null)`; dataset id grammar `hijri.dataset.<family>.<authority-or-none>.v<int>` with the family segment matched before the (possibly dotted) authority; validated against the provenance family and lowercased authority; `revision` is derived from the id and must fit in an `int`; table-backed coverage only, never the `tabular` family (official tables also need an effective date) |
| `Hijri\Enums\HijriMonth` | int enum 1–12; `label(string $locale): string` (`en`/`ar`) |
| `Hijri\Enums\MabimsCountry` | `MY, ID, SG, BN`; `referenceCoordinates()`; `fromString(string)` (case-insensitive) |
| `Hijri\Enums\HijriDateFrame` | `CIVIL_DATE`, `SUNSET_ROLLOVER` |
| `Hijri\Enums\CalendarFamily` | `TABULAR`, `UMM_AL_QURA`, `MABIMS` |
| `Hijri\Enums\CalendarCoverage` | `ARITHMETIC_RULE`, `GENERATED_TABLE`, `OFFICIAL_TABLE` |
| `Hijri\Traits\LooksUpMonthStarts`, `Hijri\Traits\ShiftsHijriDays` | Helpers shared by the month-start calendars: `LooksUpMonthStarts` contributes `fromGregorian`/`toGregorian`/`monthLength` and shares ISO parsing plus range-checked indexing with the adapter through `Hijri\Data\MonthStartData`; `ShiftsHijriDays` contributes `shift` |
| `Hijri\Exceptions\HijriOutOfRangeException` | `forDate(string $calendar, string $iso, string $range)`; extends `ValidationException` |
| `Hijri\Exceptions\HijriDataException` | `forMonthStart(string $iso)`; `forEmptyTable(string $calendar)`; `forNonAscendingStarts(string $calendar, string $previous, string $next)`; `forInvalidMonthLength(string $calendar, int $days)`; `forDigestMismatch(string $calendar, string $expected, string $actual)`; `forInvalidHijriStart(string $calendar, string $iso)`; `forInvalidHijriStartMonth(string $calendar, string $iso)`; `forPartialHijriYear(string $calendar, int $months)`; malformed table data (shipped or caller-supplied); extends `AlFalaqException` |

## The one stable internal export

`Astro/` is `@internal` except for the wiring seam below: a caller who wants a custom solar engine (or a test double) implements this port, and cannot do so without the value object it returns.

| Class | Key members |
| --- | --- |
| `Astro\Contracts\SolarDayEngine` | `solarTime(Coordinates, CivilDate, mixed $elevationM): SolarTime`; `hourAngleFloat(Coordinates, CivilDate, mixed, float $angleDeg, bool $afterTransit): ?float`; `hourAngle(Coordinates, CivilDate, mixed, float, bool): ?DateTimeImmutable`; `afternoon(Coordinates, CivilDate, mixed, mixed $shadowLength): ?DateTimeImmutable`; `isSolarDefined(Coordinates, CivilDate, mixed): bool` |
| `Astro\ValueObjects\SolarTime` | `transit`, `sunrise`, `sunset` — all UTC `DateTimeImmutable` (the constructor rejects other zones) |
| `Astro\Services\MeanSolarCalculator` | Default `SolarDayEngine` adapter: `__construct(float $refractionCorrectionDeg = -50/60)` (finite, in `[-5.0, 5.0]` degrees; otherwise `ValidationException`), `withObservationConditions(ObservationConditions, RefractionModel): self`, `solarTime`, `hourAngleFloat`, `hourAngle`, `afternoon`, `isSolarDefined`; `SOURCE_ID` / `SOURCE_VERSION` constants |

Implement the port for a test double, or construct `Astro\Services\MeanSolarCalculator` (the default adapter) for explicit prayer wiring per `docs/integrations.md`.

## Optional packages (external)

These types ship in separate Composer packages on the core contract line.
They are deliberately absent from core `src/` and from the core discovery
gate: their namespace rows stay `reserved`/`external` in the core inventory
by design, and each package owns its own version, license and maintenance.
Formatting never changes a numeric answer, an ISO date, an enum key, a unit or
a machine status; the official dataset is selected explicitly and never
replaces the generated `uqu` table. The non-geomagnetic versions below are the
Release C targets from the frozen delivery plan; the geomagnetic rows
(kernel, WMM2025, the two deferred reservations and the retired preview)
follow the Magnetism ADR v2 targeting and retirement entries instead. Each
package owns its actual tag and release timing, and a target that has not
been tagged yet does not change its core inventory row.

| Package | Public identity | Version / owner | Notes |
| --- | --- | --- | --- |
| `al-falaq/locale` | `AlFalaq\Locale\FallbackLabelFormatter`, `AlFalaq\Locale\IntlLabelFormatter`, `AlFalaq\Locale\ValueObjects\NumberingSystem` | 0.2.x · Al-Falaq maintainers (MIT) | Deterministic `FormatsLabels` implementation with `en`/`ar`/`fa` project-authored seed labels and a documented fallback chain; opt-in ICU adapter for numbers only with pinned `-u-nu-` digit systems; package-owned `latn`/`arab`/`arabext` enum, overridable per formatter. |
| `al-falaq/hijri-data-saudi` | `AlFalaq\Data\Hijri\Saudi\SaudiMonthStartTable`; `uqu_saudi` calendar key | 0.2.x · Al-Falaq maintainers (CC BY 4.0) | `MonthStartTable` over official KACST 1446–1450 AH starts; register `uqu_saudi` explicitly through `CalendarRegistry::with()`; owns the signed release manifests and rollback identities. |
| `al-falaq/laravel` | `AlFalaq\Laravel\*` | 0.1.1 tagged (latest release); 0.2.0 planned and untagged on main · Al-Falaq maintainers (MIT) | Opts into the core root facade and an optional core cache adapter behind unchanged signatures. The planned `0.2.0` requires core `^0.8.0`; tagged `0.1.1` supports core `^0.5.0 \|\| ^0.6.0 \|\| ^0.7.0`. |
| `al-falaq/ics-export` | `AlFalaq\Export\Ics\*` | 0.1.0 · Al-Falaq maintainers (MIT) | Deterministic ICS prayer-event export with stable UIDs and a caller-supplied VTIMEZONE. |
| `al-falaq/timetable-export` | `AlFalaq\Export\Tabular\*` | 0.1.0 · Al-Falaq maintainers (MIT) | Deterministic CSV/JSON timetable export over the P1.6 schemas with machine-neutral columns. |
| `al-falaq/cli` | `AlFalaq\Cli\*` | 0.1.0 · Al-Falaq maintainers (MIT) | Deterministic CLI with explicit profile/dataset selection, documented exit codes, machine-readable errors and a reproducibility bundle. |
| `al-falaq/geomagnetic-kernel` | `AlFalaq\GeomagneticKernel\*` | targeting 1.0.0 · Al-Falaq maintainers (MIT) | Shared pure-PHP numerical kernel for admitted model packages (never a core dependency): WGS84 geodesy and Schmidt semi-normalized spherical-harmonic primitives, plus a development-only conformance suite. Declares core `^1.0.0` in `require-dev` for that suite. |
| `al-falaq/magnetic-wmm2025` | `AlFalaq\Magnetic\Wmm2025\*` | targeting 1.0.0 · Al-Falaq maintainers (MIT) | First reference `GeomagneticModel` provider over pinned WMM2025 coefficients, declaring core `^1.0.0` and kernel `^1.0.0`; CI-validated against commit-pinned core/kernel release candidates, with publication following the stable tags. |
| `Al-Falaq/magnetic-wmmhr2025` | — (reserved name only) | intentionally deferred · Al-Falaq maintainers | Reserved repository with no package, coefficients, admission record, vectors or release; a future admission requires its own record and sign-off. |
| `Al-Falaq/magnetic-igrf14` | — (reserved name only) | intentionally deferred · Al-Falaq maintainers | Reserved repository with no package, coefficients, admission record, vectors or release; a future admission requires its own record and sign-off. |
| `al-falaq/magnetic-declination` | `AlFalaq\Magnetic\Example\ExampleDeclinationProvider` | 0.1.0 · Al-Falaq core team (MIT; abandoned research preview, superseded by `al-falaq/magnetic-wmm2025`) | Abandoned/delisted synthetic research fixture implementing the superseded v1 `ProvidesMagneticDeclination` seam; its immutable `v0.1.0` tag and commit stay for audit only. It is never installed as a real provider; once published following the core/kernel stable tags, use `magnetic-wmm2025` instead. `AlFalaq\Magnetic\*` stays `reserved`/`external` in the core inventory forever. |

The remaining P3 §12 namespace families — `AlFalaq\Symfony\*`,
`AlFalaq\WordPress\*` and `AlFalaq\Psr15\*` — are reserved for named-owner
recipes; no first-party package ships them. Every namespace row above and in
the inventory stays `reserved`/`external` in the core inventory by design:
the core neither discovers, versions nor maintains these packages.

## Wire contract and identity register

Every shipped identity in `docs/artifacts/public-api-inventory.json` is listed
here; `composer arch` checks this live page, so a shipped row missing from it fails the build (frozen snapshots are not re-checked). Schema versions are
independent of the Composer version. Unknown keys are ignored by consumers: an
additive payload key is a minor schema bump; removal, rename, unit or meaning
change is a major bump with an ADR. See [Compatibility](../compatibility/) for
the published versioning and deprecation policy.

The shipped solar source ids are `solar.refraction.standard`, `solar.horizon-dip`
and `solar.radius.standard`; the `solar.refraction.<model>` and
`solar.radius.<convention>` grammars remain reserved for future models.
The shipped ΔT revision id is `moon.delta-t.espenak-2005-2050.v1` under the
`dataset_id.delta_t` dataset identity; the `moon.delta-t.<model>.v<int>` and
`dataset_id.hijri` rows remain reserved. See the
[model-inventory ADR](../artifacts/2026-12-21-release-d-model-inventory-adr.md)
for the frozen model and revision inventory.

The five P2.2 Moon payload schemas declare an explicit fingerprint block
(`reference_frame`, `time_scale`, `horizon_assumption`, `null_behavior`) plus
`refraction_model`, `pressure_hpa` and `temperature_c` on computed payloads
(reused unrenamed from `ObservationConditions`), with `sampling_interval` where
a series applies. `alfalaq.moon.sky_position` is `topocentric`;
`alfalaq.moon.conjunction`, `alfalaq.moon.moonset_diagnostics` and
`alfalaq.moon.series` are `apparent_geocentric`; `alfalaq.observation_report` is
`caller_supplied` evidence with no visibility verdict or authority announcement.
All five emit zero-offset UTC instants described by `time_scale: utc`; the
TT/ΔT ephemeris correction is carried by `delta_t_seconds` only on payloads
that have it (`SkyPosition`, `MoonsetDiagnostics`), and each payload states
explicit null behavior (`none`, `no_conjunction_in_window`,
`undefined_no_moonset`). See the
[Moon Sighting](moon-sighting.md).

| Kind | Identity | Notes |
| --- | --- | --- |
| class | `AlFalaq\AlFalaq\AlFalaq` | P1.5 facade; delegates only, no hidden defaults |
| class | `BatchRow` | P2.5 batch row; success outcome or failure fact, no new status |
| class | `BatchTimetableService` | P2.5 per-day batch service |
| class | `CacheKey` | P2.5 deterministic key over a canonical record |
| class | `CalculationCache` | P2.5 caller-owned cache port |
| class | `CalculationProfile` | immutable named policy identity |
| class | `CalendarManifest` | immutable dataset descriptor |
| class | `CalendarRegistry` | keyed calendar lookup |
| class | `DayRollover` | civil-day boundary enum |
| class | `FormatsLabels` | key-based presentation port |
| class | `LocalDateContext` | caller civil-time context |
| class | `LocalTimeDisambiguation` | gap/fold policy enum |
| class | `LocalWallTime` | caller wall clock |
| class | `LocaleId` | restricted BCP 47 identity |
| class | `CompassZoneAssessment` | magnetism PR 2 optional scheme-defined compass-zone statement |
| class | `DeclinationAccuracy` | magnetism PR 2 optional typed declination accuracy fact |
| class | `GeomagneticEvaluation` | magnetism PR 2 NED field evaluation and `alfalaq.geomagnetic_evaluation` 1.0 payload |
| class | `GeomagneticEpoch` | magnetism PR 2 finite decimal-year epoch |
| class | `GeomagneticHeight` | magnetism PR 2 finite HAE height in kilometres |
| class | `GeomagneticModel` | magnetism PR 2 one-method driven port implemented by external model packages |
| class | `GeomagneticRequest` | magnetism PR 2 coordinates/epoch/height request |
| class | `ValidatesGeomagneticPayloads` | magnetism PR 2 stateless private guard trait |
| class | `MagneticHeading` | magnetism PR 2 breaking `alfalaq.magnetic_heading` 2.0 with nested evaluation evidence |
| class | `MonthStartTable` | inert month-start data port |
| class | `MonthStartTableCalendar` | validating table adapter |
| class | `ProfileRegistry` | keyed profile lookup |
| class | `QiblaDiagnostics` | P2.3 additive diagnostics key on `alfalaq.qibla.outcome` 1.1 |
| class | `ResolvesIanaZone` | stateless zone resolver |
| class | `SchemaId` | versioned canonical schema identity |
| class | `SchemaSerializer` | opt-in envelope wrapper |
| class | `SerializesToSchema` | driven payload capability |
| schema_id | `alfalaq.batch.row` | payload 1.0 |
| schema_id | `alfalaq.benchmark.report` | P3 §9 benchmark report 1.0 |
| schema_id | `alfalaq.benchmark.run` | P3 §9 benchmark run 1.0 |
| schema_id | `alfalaq.formatted_labels` | payload 1.0 |
| schema_id | `alfalaq.hijri.calendar_manifest` | payload 1.0 |
| schema_id | `alfalaq.hijri.date` | payload 1.0 |
| schema_id | `alfalaq.hijri.outcome` | payload 1.0 |
| schema_id | `alfalaq.local_context` | payload 1.0 |
| schema_id | `alfalaq.geomagnetic_evaluation` | payload 1.0 |
| schema_id | `alfalaq.magnetic_heading` | payload 2.0 |
| schema_id | `alfalaq.metadata` | common metadata envelope 1.1 (frozen) |
| schema_id | `alfalaq.moon.conjunction` | payload 1.0; apparent geocentric, UTC, `none`/`no_conjunction_in_window` — [Moon Sighting](moon-sighting.md) |
| schema_id | `alfalaq.moon.evaluation` | payload 1.0 |
| schema_id | `alfalaq.moon.geometry` | payload 1.0 |
| schema_id | `alfalaq.moon.moonset_diagnostics` | payload 1.0; apparent geocentric, UTC, `none`/`undefined_no_moonset` — [Moon Sighting](moon-sighting.md) |
| schema_id | `alfalaq.moon.series` | payload 1.0; apparent geocentric, UTC, `sampling_interval`, `none` — [Moon Sighting](moon-sighting.md) |
| schema_id | `alfalaq.moon.sky_position` | payload 1.0; topocentric, UTC, `none` — [Moon Sighting](moon-sighting.md) |
| schema_id | `alfalaq.observation_report` | payload 1.0; caller-supplied evidence, UTC, `none`, no verdict — [Moon Sighting](moon-sighting.md) |
| schema_id | `alfalaq.prayer.outcome` | payload 1.0 |
| schema_id | `alfalaq.prayer.schedule` | payload 1.0 |
| schema_id | `alfalaq.prayer.timetable` | payload 1.0 |
| schema_id | `alfalaq.profile` | payload 1.0 |
| schema_id | `alfalaq.qibla.outcome` | payload 1.1 |
| schema_id | `alfalaq.release.attestation` | P3 §11 release attestation 1.0 |
| schema_id | `alfalaq.schema-envelope` | wrapper 1.0 |
| enum_value | `calculation_status.frozen` | five frozen meanings |
| artifact | `compatibility_inventory` | generated register |
| artifact | `compatibility_policy_page` | published policy |
| enum_value | `day_rollover.fajr` | frozen value |
| enum_value | `day_rollover.midnight` | frozen value |
| enum_value | `day_rollover.sunset` | frozen value |
| dataset_id | `hijri.dataset.mabims.bn.v1` | generated table |
| dataset_id | `hijri.dataset.mabims.id.v1` | generated table |
| dataset_id | `hijri.dataset.mabims.my.v1` | generated table |
| dataset_id | `hijri.dataset.mabims.sg.v1` | generated table |
| dataset_id | `hijri.dataset.umm_al_qura.none.v1` | generated table |
| dataset_id | `hijri.dataset.umm_al_qura.saudi.v1` | official KACST dataset (external package) |
| label_domain | `label_domain.criterion` | frozen label domain |
| label_domain | `label_domain.hijri_month` | frozen label domain |
| label_domain | `label_domain.method` | frozen label domain |
| label_domain | `label_domain.prayer` | frozen label domain |
| label_domain | `label_domain.status` | frozen label domain |
| label_domain | `label_domain.warning` | frozen label domain |
| enum_value | `local_time_disambiguation.earlier` | frozen value |
| enum_value | `local_time_disambiguation.later` | frozen value |
| enum_value | `local_time_disambiguation.reject` | frozen value |
| schema_key | `manifest_key.dataset_id` | additive manifest key |
| schema_key | `manifest_key.effective_date` | additive manifest key |
| schema_key | `manifest_key.revision` | derived manifest key |
| profile_id | `prayer.profile.authority.craag_algiers.v1` | CRAAG / Algerian Ministry 2024 Algiers revision (opt-in) |
| profile_id | `prayer.profile.legacy.brunei` | enum-default alias |
| profile_id | `prayer.profile.legacy.dubai` | enum-default alias |
| profile_id | `prayer.profile.legacy.egyptian` | enum-default alias |
| profile_id | `prayer.profile.legacy.jakim` | enum-default alias |
| profile_id | `prayer.profile.legacy.karachi` | enum-default alias |
| profile_id | `prayer.profile.legacy.kemenag` | enum-default alias |
| profile_id | `prayer.profile.legacy.kuwait` | enum-default alias |
| profile_id | `prayer.profile.legacy.moon_sighting_committee` | enum-default alias |
| profile_id | `prayer.profile.legacy.morocco` | enum-default alias |
| profile_id | `prayer.profile.legacy.muis` | enum-default alias |
| profile_id | `prayer.profile.legacy.muslim_world_league` | enum-default alias |
| profile_id | `prayer.profile.legacy.north_america` | enum-default alias |
| profile_id | `prayer.profile.legacy.qatar` | enum-default alias |
| profile_id | `prayer.profile.legacy.singapore` | enum-default alias |
| profile_id | `prayer.profile.legacy.tehran` | enum-default alias |
| profile_id | `prayer.profile.legacy.turkey` | enum-default alias |
| profile_id | `prayer.profile.legacy.umm_al_qura` | enum-default alias |
| profile_id | `prayer.profile.legacy.uoif` | enum-default alias |
| profile_id | `profile_id.authority` | immutable authority profile namespace |
| profile_id | `profile_id.community` | immutable community profile namespace |
| schema_key | `schema_key.data` | wrapper key |
| schema_key | `schema_key.display` | wrapper key |
| schema_key | `schema_key.envelope` | wrapper key |
| schema_key | `schema_key.envelope_version` | wrapper key |
| schema_key | `schema_key.qibla.diagnostics` | additive diagnostics key |
| schema_key | `schema_key.schema` | wrapper key |
| schema_key | `schema_key.schema_version` | wrapper key |
| calendar_key | `uqu_saudi` | official KACST dataset key (external package) |
| calendar_key | `uqu` | generated table key |
| warning_code | `warning_codes.frozen` | eight frozen codes |

## What not to touch

The rest of `Astro/` (`CrescentEphemeris`, `GeodesyEngine`, `KarneyInverse`, `DeltaTProvider`) is `@internal` — covered by semantic versioning only insofar as the public services behave identically.
