# Geomagnetism API Design Review — Frozen Public Contract

- **Status:** accepted as the PR 2 implementation gate, dated 2026-12-28.
- **Authority:** [ADR — Geomagnetic model API and package architecture](../governance/magnetic-model-placement-and-extension-adr.md), `governance.adr.magnetic-model-placement-and-extension.v2`, accepted 2026-12-28; [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md), §3–§4 (intent and boundaries) and §7 (evidence gates). Where any wording detail diverges, the ADR governs.
- **Named reviewers:** independent geomagnetism domain reviewer (named organization): **Civil Aviation Authority of Malaysia (CAAM) & Airlines**. Al-falaq reviewer / core maintainer/owner (named person): **Azahari Zaman (azaharizaman@gmail.com), Core Maintainer**. The independent `al-falaq-reviewer` implementation pass runs separately at PR 1 and PR 2.
- **Normative status:** this record is the **single normative API copy** of exact public type names, signatures, constructor arguments and invariants, `CalculationSource` identity rules, and exact nested JSON payload shapes for PRs 2–5. The design spec and the implementation plans link to it and do not restate its tables or key lists. Any later correction to the frozen API is made here first, then propagated to PR 2's implementation, schemas and fixtures in the same commit.

## 1. ADR §6 reviewer sign-off

ADR v2 §6 requires the geomagnetism reviewer to review units, NED signs, geodetic conversion, height datum, epoch semantics and every model-specific accuracy statement before implementation begins. Each item below carries explicit sign-off by **Civil Aviation Authority of Malaysia (CAAM) & Airlines** (domain reviewer) and **Azahari Zaman (azaharizaman@gmail.com), Core Maintainer** (al-falaq reviewer).

| # | ADR §6 review item | Reviewed and signed-off contract | Domain sign-off | Al-falaq sign-off |
|---|---|---|---|---|
| 1 | **units** | WGS84 geodetic latitude/longitude in degrees (`Coordinates` bounds `[-90, 90]` and `[-180, 180]`); height in kilometres above the WGS84 ellipsoid (HAE); epoch as a decimal year; local field components in nanoteslas (nT); derived declination and inclination in degrees, horizontal and total intensity in nT. Core enforces finiteness of epoch, height and field components; each model enforces its own supported intervals. | Civil Aviation Authority of Malaysia (CAAM) & Airlines | Azahari Zaman |
| 2 | **NED signs** | One local geodetic north-east-down (NED) field frame: north positive toward geodetic north, east positive toward geodetic east, down positive toward the ellipsoid interior. Core derives east-positive declination `atan2(E, N)` in degrees, inclination `atan2(D, H)` in degrees, `H = hypot(N, E)` and `F = hypot(H, D)`. The Qibla magnetic heading subtracts east-positive declination from the true-north bearing (`magnetic = true − declination_east`), unwound to `[0, 360)` by the preserved scalar path. | Civil Aviation Authority of Malaysia (CAAM) & Airlines | Azahari Zaman |
| 3 | **geodetic conversion** | Core accepts validated WGS84 geodetic `Coordinates` and provider NED field components; it performs no geodetic↔geocentric conversion and owns no harmonic basis. WGS84 geodetic↔geocentric conversion, Schmidt-normalized spherical-harmonic evaluation, degree/order machinery and coefficient interpolation helpers belong solely to the external pure-PHP `al-falaq/geomagnetic-kernel` below the model packages, never to core. | Civil Aviation Authority of Malaysia (CAAM) & Airlines | Azahari Zaman |
| 4 | **height datum** | Height is **kilometres above the WGS84 ellipsoid (HAE)**, never terrain elevation, `Prayer`'s `elevationM` (metres), or mean-sea-level height; geoid conversion is out of scope. `GeomagneticHeight::surface()` is the named `0.0` km ellipsoid-surface value. The height argument has no implicit default, cannot be silently ignored and core validates finiteness only (finite negative HAE is accepted by core); each model declares and enforces its own supported HAE interval. | Civil Aviation Authority of Malaysia (CAAM) & Airlines | Azahari Zaman |
| 5 | **epoch semantics** | One core value type (`GeomagneticEpoch`) owns decimal-year construction and its `CivilDate` conversion using `year + (dayOfYear - 1) / 365.25`; providers do not reimplement it. Core validates finiteness only and sets no core epoch bound; each model separates coefficient epoch from query epoch and enforces its own covered interval. | Civil Aviation Authority of Malaysia (CAAM) & Airlines | Azahari Zaman |
| 6 | **accuracy statements** | Review rule for model-specific accuracy statements: an accuracy fact is an optional typed `DeclinationAccuracy` carrying the measured quantity, unit, metric/basis id, numeric value and its supporting `CalculationSource`; `0.0` is an ordinary numeric value and `null` is explicit absence, never a status or warning. No model may invent an uncertainty or borrow another model's semantics. **Every model-specific accuracy statement and compass-zone scheme is signed off individually by Civil Aviation Authority of Malaysia (CAAM) & Airlines with a dated citable source in that model's admission record (PR 4), and reviewed for core-contract conformance by Azahari Zaman.** This record freezes the core representation and review rule only; it approves no model-specific accuracy number, zone threshold or source. | Civil Aviation Authority of Malaysia (CAAM) & Airlines (core rule; per-model sign-off in PR 4 admission record) | Azahari Zaman (core rule; per-model conformance in PR 4 admission record) |

## 2. Frozen public types, signatures and invariants

All new core public types live under `AlFalaq\AlFalaq\Geomagnetism\{Contracts,ValueObjects}\` following `src/{Context}/{Role}/`, one class per file, `declare(strict_types=1)` and `final readonly` for value objects. `GeomagneticModel` is a short-named driven port in `Contracts/` (no `Interface` suffix). Only `GeomagneticEvaluation` and `MagneticHeading` implement `SerializesToSchema` and publish a `SchemaId` (the two versioned payloads in §4); `GeomagneticModel` is an interface, and the request and assessment value objects expose `toArray()` only for nested embedding, with no independent schema id — this qualifies design spec §3.3's shorthand that "all public types are `final readonly` and `SerializesToSchema`". No provider discovery, model coefficient, kernel code, clock read, I/O or network access enters core; `AlFalaq\Magnetic\*` stays `reserved`/`external` forever.

### 2.1 `Geomagnetism` context

| Type | Signature and constructor arguments | Invariants |
|---|---|---|
| `AlFalaq\AlFalaq\Geomagnetism\Contracts\GeomagneticModel` | `public function evaluate(GeomagneticRequest $request): GeomagneticEvaluation;` | Driven port, exactly one method; no sibling `atHeight()` or capability interface. A non-zero height is never silently ignored. Consumers construct their selected provider explicitly. |
| `AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEpoch` | `private function __construct(private float $decimalYear)`; `public static function fromDecimalYear(mixed $decimalYear): self`; `public static function fromCivilDate(CivilDate $date): self`; `public function decimalYear(): float` | `fromCivilDate()` computes `$date->year + ($date->dayOfYear() - 1) / 365.25`. `fromDecimalYear()` requires a finite float (via `ValidatesFinite`; bools, non-numeric and `NaN`/`INF` raise `ValidationException`). No core epoch interval; model validates coverage. |
| `AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticHeight` | `private function __construct(private float $kilometres)`; `public static function surface(): self` (returns `0.0` km HAE); `public static function fromKilometres(mixed $kilometres): self`; `public function kilometres(): float` | Finite float only (via `ValidatesFinite`; `ValidationException` on non-finite). Finite negative HAE is accepted by core; each model rejects heights outside its declared interval. HAE only; no implicit default. |
| `AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticRequest` | `public function __construct(public Coordinates $coordinates, public GeomagneticEpoch $epoch, public GeomagneticHeight $height)`; `public function toArray(): array` (shape `array{coordinates: array{latitude: float, longitude: float}, epoch_decimal_year: float, height_km: float}`) | All three arguments required, no implicit height default. `$coordinates` is a validated `Coordinates` value (`[-90, 90]` latitude, `[-180, 180]` longitude; `InvalidCoordinatesException` on bounds). WGS84 geodetic degrees; no other validation in core. |
| `AlFalaq\AlFalaq\Geomagnetism\ValueObjects\DeclinationAccuracy` | `public function __construct(public string $quantity, public string $unit, public string $metricId, public float $value, public CalculationSource $source)`; `public function toArray(): array` | `$quantity`, `$unit`, `$metricId` non-blank valid UTF-8 strings; `$value` finite float (`0.0` is an ordinary numeric value, never unknown); `$source` is a `CalculationSource` subject to the nested-source JSON-safety guard in §3. No core enum of metrics or units; scheme/metric identity is carried by `$metricId`. |
| `AlFalaq\AlFalaq\Geomagnetism\ValueObjects\CompassZoneAssessment` | `public function __construct(public string $schemeId, public string $zoneId, public CalculationSource $source)`; `public function toArray(): array` | `$schemeId` and `$zoneId` are non-blank valid UTF-8 strings; arbitrary scheme-defined zone ids, **not** a closed core enum and **not** a status; `$source` is a `CalculationSource` subject to the nested-source JSON-safety guard in §3. Horizontal intensity is present on the evaluation so a consumer can inspect the measurement a scheme classified. |
| `AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation` implements `SerializesToSchema` | `public function __construct(public GeomagneticRequest $request, public string $modelFamily, public string $modelRevision, public CalculationSource $evaluatorSource, public CalculationSource $coefficientSource, public float $northNanotesla, public float $eastNanotesla, public float $downNanotesla, public ?DeclinationAccuracy $declinationAccuracy = null, public ?CompassZoneAssessment $compassZoneAssessment = null)`; `public function declinationDegreesEast(): float`; `public function inclinationDegrees(): float`; `public function horizontalIntensityNt(): float`; `public function totalIntensityNt(): float`; `public function schemaId(): SchemaId` (`alfalaq.geomagnetic_evaluation`, `1.0`); `public function toArray(): array` | `$modelFamily`: stable lowercase id matching `\A[a-z0-9][a-z0-9._-]*\z` (valid UTF-8). `$modelRevision`: immutable, non-blank valid UTF-8, serialized verbatim (opaque revision, not parsed as semver). NED components finite floats (via `ValidatesFinite`). Derived quantities are computed once in a single private method from NED components — never supplied by a provider — using `atan2(E, N)` for east-positive declination, `atan2(D, H)` for inclination, `hypot(N, E)` for `H` and `hypot(H, D)` for `F` (never `sqrt(N² + E²)` or `sqrt(N² + E² + D²)`, which overflow for finite extreme components). Degenerate `H = 0.0` or any non-finite derived intensity/angle raises `ValidationException`, never `NaN`/`INF`, so `toArray()` is always JSON-safe. Optional assessments default to `null` and serialize as explicit `null`. Nested `evaluatorSource` and `coefficientSource` obey §3. No `status`, `applicability_status` or `unavailable` key. |

### 2.2 Qibla integration

| Type | Signature and constructor arguments | Invariants |
|---|---|---|
| `AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult` | **Added:** `public function magneticHeadingFrom(GeomagneticEvaluation $evaluation): MagneticHeading`. **Preserved unchanged:** `public float $direction`, `public float $distanceKm`, `public function magneticHeading(mixed $declinationEast): float`, `public function toArray(): array` (`direction_degrees`, `distance_km`). | `magneticHeadingFrom()` delegates east-positive subtraction and angle unwinding to the preserved `magneticHeading($evaluation->declinationDegreesEast())` / `Angle::normalized()` path and returns `new MagneticHeading($headingDegrees, $evaluation)`. No rounding of `QiblaResult::direction` or its magnetic sibling. The scalar `magneticHeading()` signature, body and `ValidationException` checks stay byte-identical. |
| `AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticHeading` implements `SerializesToSchema` | `public function __construct(public float $headingDegrees, public GeomagneticEvaluation $evaluation)`; `public function schemaId(): SchemaId` (`alfalaq.magnetic_heading`, `2.0`); `public function toArray(): array`; private constants `HEADING_REFERENCE = 'magnetic'`, `DERIVED_FROM = 'qibla_true_north'`. | `$headingDegrees` is a finite float in `[0, 360)`; no rounding. The payload is always labeled magnetic and derived from `qibla_true_north`, never "the Qibla bearing". The full evaluation evidence is nested verbatim via `$evaluation->toArray()`. No status keys. |

### 2.3 Preserved and removed v1 symbols

| Status | Symbol or payload |
|---|---|
| **Preserved** | `QiblaResult::direction` (true-north bearing), `QiblaResult::toArray()` (`direction_degrees`, `distance_km`), `QiblaResult::magneticHeading(mixed $declinationEast): float` (signature, arithmetic and `ValidationException` checks), all prayer/Moon/Hijri/Qibla geodesy goldens, and common metadata `alfalaq.metadata` `1.1`. |
| **Removed (intentional break)** | `Qibla\Contracts\ProvidesMagneticDeclination` (`at(Coordinates, float): MagneticDeclination`), `Qibla\ValueObjects\MagneticDeclination`, `QiblaResult::magneticHeadingWith(MagneticDeclination): MagneticHeading`, and the flat `alfalaq.magnetic_heading` `1.0` payload with its `model_id`, `epoch`, `valid_range`, `uncertainty_degrees` keys. |
| **Added / versioned** | The `Geomagnetism` context above, `QiblaResult::magneticHeadingFrom(GeomagneticEvaluation): MagneticHeading`, `alfalaq.geomagnetic_evaluation` `1.0`, and `alfalaq.magnetic_heading` `2.0`. |

## 3. `CalculationSource` identity rules

1. Evaluations reuse the existing `SharedKernel\ValueObjects\CalculationSource` and `SharedKernel\Enums\SourceKind` vocabulary (`algorithm`, `generated_data`, `official_data`, `caller_input`) — no new source kind, warning code or status. Ids match `\A[a-z0-9][a-z0-9._-]*\z`; digests, when present, are lowercase 64-character SHA-256 (`<Source>.digest` is nullable in general, but `coefficient_source.digest` is required non-null because coefficient data always carries a pinned SHA-256 digest); `version` and `range` are nullable, non-blank strings serialized verbatim (a `coefficient_source` built by `officialData()` or `generatedData()` always has a non-null digest and range). Every nested `<Source>` has exactly the five keys specified in §4.
2. **Model identity** distinguishes the stable lowercase `model_family` from the immutable `model_revision`. A stored evaluation and a stored magnetic heading identify the exact coefficient dataset (`id`, non-null `digest`, non-null `range`) and evaluator (`id`, `kind`, `version`, `digest`, `range`); a Composer package version alone is never provenance.
3. **Null evaluator-version identity rule:** `evaluator_source.version` **may be `null`**. In that case the immutable `modelRevision` identifies the evaluator revision. No extra non-null version constraint is imposed on `evaluatorSource`. A wired component without a registered `SOURCE_ID` is never guessed from a class name.
4. **Nested JSON-safety and coefficient-identity constructor rules:** `GeomagneticEvaluation`'s constructor — **not** the shared `CalculationSource` factories — rejects with `ValidationException`: (a) a blank (`trim($value) === ''`) or malformed UTF-8 (`preg_match('//u', $value) !== 1`) `version` or `range` on nested `evaluatorSource` and `coefficientSource`, so `toArray()` is always JSON-safe; and (b) a `coefficientSource` whose `digest` or `range` is `null`, so a source built by `CalculationSource::algorithm()` or `callerInput()` cannot strip the pinned coefficient identity required by rule 2 and §4.1. Valid strings, including non-ASCII UTF-8, serialize verbatim. The same UTF-8/blank guard applies to any `CalculationSource` carried by `DeclinationAccuracy` and `CompassZoneAssessment`. Shared `CalculationSource` factories remain unchanged for existing consumers. PR 2's contract tests exercise both constructor guards.

## 4. Exact JSON payload shapes

`toArray()` is the only serializer; wrappers reuse it verbatim. Every key below is required; no `status`, `applicability_status`, `unavailable` or flat v1 `model_id`/`epoch`/`valid_range`/`uncertainty_degrees` key appears in either payload. In the type notation below, `float` denotes a finite JSON number, `string` a valid UTF-8 string, and `<Source>` is exactly:

```text
<Source> = {
  id: string,
  kind: string,
  version: string|null,
  digest: string|null,
  range: string|null
}
```

### 4.1 `alfalaq.geomagnetic_evaluation` `1.0` — `GeomagneticEvaluation::toArray()`

Exact key/type enumeration (every key present; nested objects reuse their own `toArray()` verbatim):

| Key | Type | Notes |
|---|---|---|
| `request` | `object` | `GeomagneticRequest::toArray()` verbatim, with exactly the three keys below. |
| `request.coordinates` | `object {latitude: float, longitude: float}` | `Coordinates::toArray()` verbatim, WGS84 geodetic degrees. |
| `request.epoch_decimal_year` | `float` | `GeomagneticEpoch::decimalYear()`. |
| `request.height_km` | `float` | `GeomagneticHeight::kilometres()`, HAE kilometres; always present (implicit height is invalid). |
| `model_family` | `string` | Stable lowercase family id. |
| `model_revision` | `string` | Immutable model revision; identifies evaluator revision when `evaluator_source.version` is `null`. |
| `evaluator_source` | `<Source>` | Evaluator `CalculationSource::toArray()`; `version` may be `null`. |
| `coefficient_source` | `<Source>` | Coefficient dataset `CalculationSource::toArray()`; `digest` and `range` required non-null lowercase SHA-256 / covered range. |
| `north_nt` | `float` | Local geodetic north component, nanoteslas. |
| `east_nt` | `float` | Local geodetic east component, nanoteslas. |
| `down_nt` | `float` | Local geodetic down component, nanoteslas. |
| `declination_degrees_east` | `float` | Core-derived `atan2(E, N)` in degrees, east-positive. |
| `inclination_degrees` | `float` | Core-derived `atan2(D, H)` in degrees. |
| `horizontal_intensity_nt` | `float` | Core-derived `hypot(N, E)` in nanoteslas, strictly `> 0`. |
| `total_intensity_nt` | `float` | Core-derived `hypot(H, D)` in nanoteslas, finite. |
| `declination_accuracy` | `<Accuracy>\|null` | Explicit `null` when the model declares no citable estimate. |
| `compass_zone_assessment` | `<CompassZoneAssessment>\|null` | Explicit `null` when the model declares no scheme. |

Nested assessment shapes:

```text
<Accuracy>              = {quantity: string, unit: string, metric_id: string, value: float, source: <Source>}
<CompassZoneAssessment> = {scheme_id: string, zone_id: string, source: <Source>}
```

Structural illustration with both assessments `null` (illustrative values only — **not** official model vectors, ids, accuracy claims or a real coefficient digest; the all-zero digest is a lowercase-hex placeholder standing in for the required non-null SHA-256):

```json
{
  "request": {
    "coordinates": { "latitude": 3.139, "longitude": 101.6869 },
    "epoch_decimal_year": 2025.0,
    "height_km": 0.0
  },
  "model_family": "geomagnetic.model.example",
  "model_revision": "example-revision",
  "evaluator_source": {
    "id": "geomagnetic.evaluator.example",
    "kind": "algorithm",
    "version": null,
    "digest": null,
    "range": null
  },
  "coefficient_source": {
    "id": "geomagnetic.coefficients.example",
    "kind": "official_data",
    "version": null,
    "digest": "0000000000000000000000000000000000000000000000000000000000000000",
    "range": "2025.0..2030.0"
  },
  "north_nt": 100.0,
  "east_nt": 10.0,
  "down_nt": -100.0,
  "declination_degrees_east": 5.710593137499642,
  "inclination_degrees": -44.85747259731694,
  "horizontal_intensity_nt": 100.4987562112089,
  "total_intensity_nt": 141.77446878757826,
  "declination_accuracy": null,
  "compass_zone_assessment": null
}
```

### 4.2 `alfalaq.magnetic_heading` `2.0` — `MagneticHeading::toArray()`

| Key | Type | Notes |
|---|---|---|
| `heading_degrees` | `float` | Magnetic compass heading in `[0, 360)`, no rounding. |
| `heading_reference` | `'magnetic'` | Constant label; never the true-north Qibla bearing. |
| `derived_from` | `'qibla_true_north'` | Constant label pointing at the unchanged true-north bearing. |
| `evaluation` | `object` | Full `alfalaq.geomagnetic_evaluation` `1.0` payload from `$evaluation->toArray()`, verbatim; carries the complete model/data/evaluator identity and evidence. |

Shape notation:

```text
{
  heading_degrees: float in [0, 360),
  heading_reference: 'magnetic',
  derived_from: 'qibla_true_north',
  evaluation: <alfalaq.geomagnetic_evaluation 1.0 payload verbatim>
}
```

## 5. Explicit boundary of this review

**No model-specific formulas, coefficient values, epoch/height validity intervals, accuracy numbers, uncertainty estimates, compass-zone schemes or thresholds, and no official comparison vectors are frozen in this record.** Those belong solely to the external `al-falaq/geomagnetic-kernel` (numerical primitives) and to each model package's own admission record (WMM2025 in PR 4), after sign-off by **Civil Aviation Authority of Malaysia (CAAM) & Airlines** and **Azahari Zaman**, with pinned source files, SHA-256 digests and dated citable sources. This PR changes no `src/`, schema document, API inventory row, warning code, status meaning or version number.
