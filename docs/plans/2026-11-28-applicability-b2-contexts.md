# Applicability B2 — Per-Context Facts Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Populate the B1 `applicability` block from the existing private traces in all four contexts, so every metadata path publishes stable model ranges, assumptions and decision kinds without changing a numeric result, warning code, status rule or method signature.

**Architecture:** B2 is four independently reviewable context slices plus a final gate task. Each context feeds the *same* private routine that already produces its metadata siblings: Prayer `run()`, Qibla `solve()`, Moon `sunset()`, Hijri `trace()`/`calendarProvenance()`. The `Applicability` value object is always passed as the new trailing argument of `CalculationMetadata::create()`; no context invents a second serializer or re-derives astronomy. The compact methods (`calculate()`, `atSunset()`, `convert()`, …) stay applicability-free. B3 owns the matrix, published guide and `0.4.0` release — none of that belongs here.

**Tech Stack:** PHP 8.2+ (no runtime dependencies), PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, Infection (MSI ≥ 85), Astro Starlight docs site, plain-PHP tooling under `tools/`.

**Design authority:** [`docs/design/2026-11-28-applicability-uncertainty-status.md`](../design/2026-11-28-applicability-uncertainty-status.md), especially §§5–6.5 (constraints and per-context facts), 6.6 (warning coherence), 9 (single-path rules), 11 (evidence) and 13 B2. [`docs/plans/2026-11-28-applicability-b1-shared.md`](2026-11-28-applicability-b1-shared.md) is the preceding leg; its envelope shape is frozen and must not be reopened. If implementation contradicts the spec, stop and fix the spec first.

**Plan location note:** follows the repository `docs/plans/` convention (the `writing-plans` default `docs/superpowers/plans/` is gitignored).

**Branch:** `feat/applicability-b2-contexts`, split from `main` at `92af8a9` (the B1 merge commit `92af8a9` includes `66e16dc`).

**Baseline (verified on the branch point):** 975 tests / 51,772 assertions; 32 arch tests / 489 assertions; coverage 99.0% vs 95% floor; MSI 93% vs 85 gate; `LibraryVersion::CURRENT = '0.4.0-dev'`; `CalculationMetadata::SCHEMA_VERSION = '1.1'`.

**Frozen artefacts:** released user-doc snapshots under `docs/user/vX.Y.Z/` are never edited. `docs/user/calculation-metadata.md`, `docs/applicability.md`, `docs/user/applicability.md`, `CHANGELOG.md` release headers, snapshot generation and `docs_site/versions.json` are B3-owned.

---

## Scope

### In scope

- Prayer: solar model span, refraction/elevation/horizon assumptions, polar fallback rule, rounding; timetable propagation verified per day.
- Qibla: geodesy id from the injected strategy, true-north reference, explicit absence of a magnetic model.
- Moon: ephemeris, conjunction search, ΔT model from the *same* decimal year that emits `delta_t_extrapolated`, `observation` vs `none` decision, caller-geometry path.
- Hijri: calendar key/range/coverage/family/authority from the single `calendarProvenance()` read, frame and offset-store assumptions, `authority` decision.
- Context metadata tests, wiring test, benchmark line only if the metadata median moves.
- Final gate evidence: `composer ci`, `composer arch`, `composer mutation`, `composer bench`, `composer changelog:check`, docs build.

### Out of scope (do not implement here)

- B1 shared vocabulary or envelope: no new enum, value object, constructor parameter, key or schema bump. `CalculationMetadata::create()` keeps sorting, de-duplication and status derivation byte-for-byte.
- New warning codes, changes to warning detail keys, changes to `CalculationStatus` rank order, or turning a hard failure into a soft warning.
- `docs/applicability.md`, `docs/user/applicability.md`, context appendices, integration snippet, `docs/user/calculation-metadata.md` updates, migration/citations/changelog and `0.4.0` release prep — B3.
- Widening `CivilDate`'s 1900–2100 span or any shipped calendar table; changing numeric goldens, exception conditions, compact-path output, or any public signature.
- A second calculation, a clock read, exception parsing, I/O, network, Composer runtime dependency, or a new `Astro` import in `src/Moon/ValueObjects`, `src/Moon/Contracts` or `src/Hijri/`.
- P0.3 validation ledger and all P1/P2 work (deferred in design spec §16).

### Non-negotiable invariants

1. Every applicability fact comes from values the service already holds. Moon adds `decimalYear` to its existing `sunset()` trace (the value is already computed) — it does not recompute it.
2. `state = EXTRAPOLATED` only when the same outcome carries `delta_t_extrapolated`; both derive from the same decimal year. `decision` never changes `status`.
3. Full eight-key applicability wire shape stays exactly as B1: `state`, `models` (six-key model facts), `assumptions`, `decision`; the common envelope stays seven keys with `applicability` after `sources`.
4. Every legacy result stays byte-identical; `ProvenanceBackwardCompatibilityTest` stays green and is not edited.
5. Public metadata exposes stable strings only: no `Astro` object, no class name, no internal engine type, no `DateTimeInterface` union.
6. Model ids reuse registered `CalculationSource` ids or `CalendarProvenance` keys and satisfy the B1 id grammar `[a-z0-9][a-z0-9._-]*`; built-in and custom-component fallback ids are already grammar-safe.
7. New code is `strict_types=1`, docblock-complete (`ArchDocsTest`), final/readonly where required, one class per file, PSR-4.
8. Each task is one commit with its own scoped verification green; context fixtures may stay red only when a task explicitly says so, and must be fixed in that task.

---

## Pre-flight

**Files:** none.

- [ ] **Step 1: Confirm branch and clean tree**

```bash
git branch --show-current
git status --short
```

Expected: `feat/applicability-b2-contexts`, clean (this plan file is the only new artifact).

- [ ] **Step 2: Re-run the baseline**

```bash
composer validate --strict
vendor/bin/phpunit --no-coverage
vendor/bin/phpunit --no-coverage --group arch
```

Expected: 975 tests / 51,772 assertions; 32 arch tests / 489 assertions. Record real numbers if they moved; never lower a gate.

- [ ] **Step 3: Read the frozen contract sections**

Read design spec §§5, 6.1–6.6, 7, 9, 11, 13 B2. Keep it open beside implementation. B1's envelope is already green; do not edit it.

---

## Task 1: Prayer applicability

**Files:**

- Modify `src/Prayer/Services/PrayerTimesCalculator.php`
- Modify `tests/Prayer/PrayerMetadataTest.php`
- Modify `tests/Prayer/TimetableMetadataTest.php`
- *(No change to `TimetableService.php` — `monthlyWithMetadata()` already calls `calculateWithMetadata()` per day, so the per-day block propagates; adding code there would be a second truth.)*

- [ ] **Step 1: Write the failing tests**

In `tests/Prayer/PrayerMetadataTest.php` add imports for `ApplicabilityState`, `DecisionKind`, and then these tests:

```php
    public function testOutcomeReportsSolarApplicabilityAssumptions(): void
    {
        $outcome = PrayerTimesCalculator::default()->calculateWithMetadata(
            self::coordinates(),
            self::date(),
            self::parameters(),
        );

        self::assertSame([
            'state' => 'supported',
            'models' => [[
                'id' => 'solar.mean-meeus',
                'state' => 'supported',
                'range' => '1900-01-01..2100-12-31 CE',
                'checked_value' => null,
                'unit' => null,
                'detail' => null,
            ]],
            'assumptions' => [
                'refraction_model' => 'standard',
                'pressure_hpa' => 1010,
                'temperature_c' => 10,
                'elevation_m' => 0.0,
                'rounding' => 'half_up_to_minute_utc',
            ],
            'decision' => 'none',
        ], $outcome->metadata->common->toArray()['applicability']);
    }

    public function testPolarFallbackAddsOnlyTheAppliedRuleAssumption(): void
    {
        $parameters = self::parameters()->withPolarCircleRule(PolarCircleRule::NEAREST_LATITUDE);
        $coordinates = Coordinates::fromDegrees(69.6492, 18.9553);
        $outcome = PrayerTimesCalculator::default()->calculateWithMetadata(
            $coordinates,
            CivilDate::fromYmd(2025, 6, 21),
            $parameters,
        );
        $applicability = $outcome->metadata->common->toArray()['applicability'];

        self::assertSame('fallback_applied', $outcome->metadata->common->status->value);
        self::assertSame('nearest_latitude', $applicability['assumptions']['polar_fallback_rule']);
        self::assertSame('supported', $applicability['state']);
        self::assertSame('none', $applicability['decision']);
    }
```

Use the existing helper names (`self::coordinates()`, `self::date()`, `self::parameters()`). Tromsø around 2025-06-21 is already used by `testPolarFallbackIsVisibleInStatusWarningAndInputs()`; reuse that fixture so the fallback is guaranteed to fire. If `withPolarCircleRule()` is not the actual wither name, use the same construction the existing polar test uses — do not invent a new API.

In `tests/Prayer/TimetableMetadataTest.php` add a test that at least one day's `common->toArray()['applicability']` is non-null with `models[0]['id'] === 'solar.mean-meeus'`, and that a day without polar fallback has no `polar_fallback_rule` key while a fallback day has one (the existing `testDaySpecificPolarFallbackIsVisible()` fixture supplies both).

- [ ] **Step 2: Run the tests to verify they fail**

```bash
vendor/bin/phpunit --no-coverage --filter 'testOutcomeReportsSolarApplicabilityAssumptions|testPolarFallbackAddsOnlyTheAppliedRuleAssumption'
```

Expected: `assertSame` failure — `applicability` is still `null`.

- [ ] **Step 3: Implement the Prayer block**

In `src/Prayer/Services/PrayerTimesCalculator.php`:

- Add imports for `AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState`, `AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind`, `AlFalaq\AlFalaq\SharedKernel\ValueObjects\Applicability`, `AlFalaq\AlFalaq\SharedKernel\ValueObjects\ModelApplicability` (and `PrayerCalculationMetadata` if not already imported).
- In `calculateWithMetadata()`, replace the `CalculationMetadata::create(CalculationContext::PRAYER, $warnings, $sources)` call with:

```php
                CalculationMetadata::create(
                    CalculationContext::PRAYER,
                    $warnings,
                    $sources,
                    null,
                    self::applicability($parameters, $trace['polarFallbackRule']),
                ),
```

- Add this private static helper beside the other private helpers (full docblock required by `ArchDocsTest`):

```php
    /**
     * Applicability facts for one prayer run.
     *
     * @param CalculationParameters $parameters Policy snapshot used by the run.
     * @param PolarCircleRule|null $fallbackRule Rule that ran, or null when no polar fallback applied.
     * @return Applicability Supported solar model plus the run's assumptions.
     */
    private static function applicability(
        CalculationParameters $parameters,
        ?PolarCircleRule $fallbackRule,
    ): Applicability {
        $assumptions = [
            'refraction_model' => 'standard',
            'pressure_hpa' => 1010,
            'temperature_c' => 10,
            'elevation_m' => $parameters->elevationM,
            'rounding' => PrayerCalculationMetadata::ROUNDING,
        ];

        if ($fallbackRule !== null) {
            $assumptions['polar_fallback_rule'] = $fallbackRule->value;
        }

        return new Applicability(
            ApplicabilityState::SUPPORTED,
            [new ModelApplicability(
                'solar.mean-meeus',
                ApplicabilityState::SUPPORTED,
                sprintf('%04d-01-01..%04d-12-31 CE', CivilDate::MIN_YEAR, CivilDate::MAX_YEAR),
            )],
            $assumptions,
            DecisionKind::NONE,
        );
    }
```

Do not change `run()`, `calculate()`, warning construction, source resolution, or `TimetableService.php`. `elevation_m` comes from the same `$parameters` snapshot already recorded in the metadata policy block.

- [ ] **Step 4: Verify**

```bash
vendor/bin/phpunit --no-coverage --filter 'PrayerMetadataTest|TimetableMetadataTest|ProvenanceBackwardCompatibilityTest'
vendor/bin/phpunit --no-coverage --group arch
composer lint
composer cs
composer stan
```

Expected: all green; every legacy equality test still passes; no other context fixture changes.

- [ ] **Step 5: Commit**

```bash
git add src/Prayer/Services/PrayerTimesCalculator.php tests/Prayer/PrayerMetadataTest.php tests/Prayer/TimetableMetadataTest.php
git commit -m "feat(prayer): publish solar applicability facts in metadata"
```

---

## Task 2: Qibla applicability

**Files:**

- Modify `src/Qibla/Services/QiblaCalculator.php`
- Modify `tests/Qibla/QiblaMetadataTest.php`

- [ ] **Step 1: Write the failing tests**

In `tests/Qibla/QiblaMetadataTest.php`:

```php
    public function testOutcomeReportsSphericalGeodesyApplicability(): void
    {
        $outcome = QiblaCalculator::default()->calculateWithMetadata(self::kualaLumpur());
        $applicability = $outcome->metadata->toArray()['applicability'];

        self::assertSame([
            'state' => 'supported',
            'models' => [[
                'id' => 'qibla.spherical',
                'state' => 'supported',
                'range' => 'global',
                'checked_value' => null,
                'unit' => null,
                'detail' => 'Near-antipodal diagnostics are deferred to P2.3.',
            ]],
            'assumptions' => [
                'heading_reference' => 'true_north',
                'magnetic_declination_degrees' => null,
            ],
            'decision' => 'none',
        ], $applicability);
    }

    public function testWgs84OutcomeReportsItsOwnGeodesyId(): void
    {
        $outcome = QiblaCalculator::wgs84()->calculateWithMetadata(self::kualaLumpur());
        $applicability = $outcome->metadata->toArray()['applicability'];

        self::assertSame('qibla.wgs84-karney', $applicability['models'][0]['id']);
        self::assertSame('none', $applicability['decision']);
    }
```

Also assert in the existing custom-geodesy test that the model id equals the source id (`custom.geodesy` / `custom.test-geodesy`) so an unidentified component is never guessed. Do not change any existing source/warning assertion.

- [ ] **Step 2: Run the tests to verify they fail**

```bash
vendor/bin/phpunit --no-coverage --filter 'testOutcomeReportsSphericalGeodesyApplicability|testWgs84OutcomeReportsItsOwnGeodesyId'
```

Expected: `applicability` is still `null`.

- [ ] **Step 3: Implement the Qibla block**

In `src/Qibla/Services/QiblaCalculator.php`:

- Add imports for `ApplicabilityState`, `DecisionKind`, `Applicability`, `ModelApplicability`.
- In `calculateWithMetadata()`, bind the geodesy source once and reuse it for both blocks:

```php
        $warnings = [];
        $geodesySource = self::componentSource($this->geodesy, 'geodesy', $warnings);
        $sources = [$geodesySource];

        $applicability = new Applicability(
            ApplicabilityState::SUPPORTED,
            [new ModelApplicability(
                $geodesySource->id,
                ApplicabilityState::SUPPORTED,
                'global',
                null,
                null,
                'Near-antipodal diagnostics are deferred to P2.3.',
            )],
            [
                'heading_reference' => 'true_north',
                'magnetic_declination_degrees' => null,
            ],
            DecisionKind::NONE,
        );

        return new QiblaCalculationOutcome(
            $this->solve($observer),
            new QiblaCalculationMetadata(
                CalculationMetadata::create(CalculationContext::QIBLA, $warnings, $sources, null, $applicability),
                $observer,
            ),
        );
```

Do not call `componentSource()` twice; do not add a magnetic-declination model or change `solve()`.

- [ ] **Step 4: Verify**

```bash
vendor/bin/phpunit --no-coverage --filter QiblaMetadataTest
vendor/bin/phpunit --no-coverage --group arch
composer lint
composer cs
composer stan
```

- [ ] **Step 5: Commit**

```bash
git add src/Qibla/Services/QiblaCalculator.php tests/Qibla/QiblaMetadataTest.php
git commit -m "feat(qibla): publish geodesy applicability facts in metadata"
```

---

## Task 3: Moon applicability

**Files:**

- Modify `src/Moon/Services/CrescentCalculator.php`
- Modify `tests/Moon/MoonMetadataTest.php`

- [ ] **Step 1: Write the failing tests**

In `tests/Moon/MoonMetadataTest.php`:

```php
    public function testGeometryOutcomeReportsEphemerisAndDeltaTApplicability(): void
    {
        $outcome = CrescentCalculator::default()->atSunsetWithMetadata(self::kualaLumpur(), self::date());
        $applicability = $outcome->metadata->toArray()['applicability'];
        $span = '1900-01-01..2100-12-31 CE';

        self::assertSame([
            [
                'id' => 'moon.ephemeris.meeus-2ed',
                'state' => 'supported',
                'range' => $span,
                'checked_value' => null,
                'unit' => null,
                'detail' => null,
            ],
            [
                'id' => 'moon.conjunction-search.meeus-hourly',
                'state' => 'supported',
                'range' => $span,
                'checked_value' => null,
                'unit' => null,
                'detail' => null,
            ],
            [
                'id' => 'moon.delta-t.espenak-2005-2050',
                'state' => 'supported',
                'range' => '2005..2050',
                'checked_value' => 2025.0 + (58.0 / 365.25),
                'unit' => 'decimal_year',
                'detail' => null,
            ],
        ], $applicability['models']);
        self::assertSame([
            'refraction_model' => 'standard',
            'delta_t_origin' => 'provider',
            'geometry_source' => 'calculated',
        ], $applicability['assumptions']);
        self::assertSame('supported', $applicability['state']);
        self::assertSame('none', $applicability['decision']);
    }

    public function testEvaluationOutcomeUsesObservationDecision(): void
    {
        $outcome = CrescentCalculator::default()->evaluateWithMetadata(self::kualaLumpur(), self::date());

        self::assertSame('observation', $outcome->metadata->toArray()['applicability']['decision']);
        self::assertSame('decision_required', $outcome->metadata->common->status->value);
    }

    public function testCallerSuppliedGeometryClaimsNoCalculatedModels(): void
    {
        $geometry = CrescentCalculator::default()->atSunset(self::kualaLumpur(), self::date());
        $outcome = CrescentCalculator::default()->evaluateGeometryWithMetadata($geometry);
        $applicability = $outcome->metadata->toArray()['applicability'];

        self::assertSame([], $applicability['models']);
        self::assertSame('caller_supplied', $applicability['assumptions']['geometry_source']);
        self::assertSame('observation', $applicability['decision']);
    }
```

Extend the existing boundary tests (`testFractionalYearBoundaryIsExplicit()` / the `2050` data provider) so that on `2050-01-01` the ΔT model state is `supported` and on `2050-01-02` it is `extrapolated` with `checked_value > 2050.0`, while `status` remains `extrapolated` and the `delta_t_extrapolated` warning is still present. In the override test, assert the model id is `caller.delta-t`, its state is `supported`, its `range` is `caller_supplied`, and no extrapolation warning is emitted. Keep all result-equality tests untouched.

- [ ] **Step 2: Run the tests to verify they fail**

```bash
vendor/bin/phpunit --no-coverage --filter MoonMetadataTest
```

Expected: new assertions fail because `applicability` is `null`.

- [ ] **Step 3: Implement the Moon block**

In `src/Moon/Services/CrescentCalculator.php`:

- Add imports for `ApplicabilityState`, `DecisionKind`, `SourceKind`, `Applicability`, `ModelApplicability`. Do **not** add imports to `src/Moon/ValueObjects/` or `src/Moon/Contracts/`.
- In `sunset()`, keep `$decimalYear = (float) $date->year + ($date->dayOfYear() - 1) / 365.25;` exactly where it is and add `decimalYear: float` to the `@return array{...}` docblock and to the returned array. This is the only trace change; the value is not recomputed.
- Add a private static helper:

```php
    /**
     * Applicability facts shared by all three Moon metadata paths.
     *
     * @param string|null $deltaTOrigin Provider/override origin, null for caller geometry.
     * @param float|null $decimalYear Decimal year from the same sunset trace that emits the warning.
     * @param bool $callerGeometry True when geometry came from the caller.
     * @param DecisionKind $decision Observation for evaluations, none for geometry-only outcomes.
     * @return Applicability Model facts consistent with the outcome's warnings.
     */
    private static function applicability(
        ?string $deltaTOrigin,
        ?float $decimalYear,
        bool $callerGeometry,
        DecisionKind $decision,
    ): Applicability {
        $assumptions = [
            'refraction_model' => 'standard',
            'delta_t_origin' => $deltaTOrigin,
            'geometry_source' => $callerGeometry
                ? MoonCalculationMetadata::GEOMETRY_CALLER_SUPPLIED
                : MoonCalculationMetadata::GEOMETRY_CALCULATED,
        ];

        if ($callerGeometry) {
            return new Applicability(ApplicabilityState::SUPPORTED, [], $assumptions, $decision);
        }

        $span = sprintf('%04d-01-01..%04d-12-31 CE', CivilDate::MIN_YEAR, CivilDate::MAX_YEAR);
        $models = [
            new ModelApplicability('moon.ephemeris.meeus-2ed', ApplicabilityState::SUPPORTED, $span),
            new ModelApplicability('moon.conjunction-search.meeus-hourly', ApplicabilityState::SUPPORTED, $span),
        ];

        if ($deltaTOrigin === MoonCalculationMetadata::DELTA_T_OVERRIDE) {
            $models[] = new ModelApplicability(
                'caller.delta-t',
                ApplicabilityState::SUPPORTED,
                'caller_supplied',
                null,
                null,
                'Caller-supplied ΔT has no library-calibrated range.',
            );
            $state = ApplicabilityState::SUPPORTED;
        } else {
            $extrapolated = $decimalYear !== null
                && ($decimalYear < DeltaTProvider::VALID_FROM_YEAR || $decimalYear > DeltaTProvider::VALID_TO_YEAR);
            $models[] = new ModelApplicability(
                DeltaTProvider::MODEL_ID,
                $extrapolated ? ApplicabilityState::EXTRAPOLATED : ApplicabilityState::SUPPORTED,
                DeltaTProvider::MODEL_RANGE,
                $decimalYear,
                'decimal_year',
            );
            $state = $extrapolated ? ApplicabilityState::EXTRAPOLATED : ApplicabilityState::SUPPORTED;
        }

        return new Applicability($state, $models, $assumptions, $decision);
    }
```

- In `atSunsetWithMetadata()`, derive the origin from the already-traced source and pass the block:

```php
        $deltaTOrigin = $trace['deltaTSource']->kind === SourceKind::CALLER_INPUT
            ? MoonCalculationMetadata::DELTA_T_OVERRIDE
            : MoonCalculationMetadata::DELTA_T_PROVIDER;
        $applicability = self::applicability($deltaTOrigin, $trace['decimalYear'], false, DecisionKind::NONE);
```

then use `CalculationMetadata::create(CalculationContext::MOON, $warnings, $trace['sources'], null, $applicability)`.

- In `evaluateWithMetadata()`, use the same two lines but with `DecisionKind::OBSERVATION` and the local `$sources` list.
- In `evaluateGeometryWithMetadata()`, use `self::applicability(null, null, true, DecisionKind::OBSERVATION)` and pass it as the trailing argument. It has no trace and must not invent an ephemeris or ΔT fact.
- Do not change `sunset()`'s numeric logic, warning creation, criteria fan-out, or `atSunset()`/`evaluate()` results.

- [ ] **Step 4: Verify**

```bash
vendor/bin/phpunit --no-coverage --filter MoonMetadataTest
vendor/bin/phpunit --no-coverage --group arch
composer lint
composer cs
composer stan
```

Expected: all green; the eight-case warning/status table and all legacy result-equality tests unchanged. Verify with `grep -R "Astro" src/Moon/ValueObjects src/Moon/Contracts` that no new import appeared.

- [ ] **Step 5: Commit**

```bash
git add src/Moon/Services/CrescentCalculator.php tests/Moon/MoonMetadataTest.php
git commit -m "feat(moon): publish ephemeris and delta-t applicability facts"
```

---

## Task 4: Hijri applicability

**Files:**

- Modify `src/Hijri/Services/GregorianToHijriConverter.php`
- Modify `tests/Hijri/HijriMetadataTest.php`

- [ ] **Step 1: Write the failing tests**

In `tests/Hijri/HijriMetadataTest.php`:

```php
    public function testCivilOutcomeReportsCalendarApplicability(): void
    {
        $outcome = self::converter()->convertWithMetadata(
            new \DateTimeImmutable('2026-11-15T04:00:00+00:00'),
            new TabularCalendar(),
        );
        $applicability = $outcome->metadata->common->toArray()['applicability'];

        self::assertSame([
            'state' => 'supported',
            'models' => [[
                'id' => 'tabular',
                'state' => 'supported',
                'range' => '1900-01-01..2100-12-31 CE',
                'checked_value' => null,
                'unit' => null,
                'detail' => 'tabular',
            ]],
            'assumptions' => [
                'frame' => 'civil_date',
                'offset_store' => null,
                'coverage' => 'arithmetic_rule',
            ],
            'decision' => 'authority',
        ], $applicability);
        self::assertSame('complete', $outcome->metadata->common->status->value);
    }
```

Use the same converter/calendar construction already present in the file's civil-frame tests (`self::converter()` is illustrative — match the actual helper). Add a sunset-frame assertion that `assumptions.frame === 'sunset_rollover'` and `assumptions.offset_store === 'caller'` when an `OffsetStore` is supplied, and a MABIMS assertion that the model `detail` contains the family and authority. Keep the existing `calendar` block assertions verbatim — applicability must not duplicate or replace calendar provenance.

- [ ] **Step 2: Run the tests to verify they fail**

```bash
vendor/bin/phpunit --no-coverage --filter 'testCivilOutcomeReportsCalendarApplicability|HijriMetadataTest'
```

Expected: new assertions fail because `applicability` is `null`.

- [ ] **Step 3: Implement the Hijri block**

In `src/Hijri/Services/GregorianToHijriConverter.php`:

- Add imports for `ApplicabilityState`, `DecisionKind`, `Applicability`, `ModelApplicability` (and `HijriDateFrame` if not already imported).
- In `convertWithMetadata()`, reuse the already-read `$provenance` and pass the block as the trailing argument of the existing `CalculationMetadata::create(CalculationContext::HIJRI, $warnings, $sources)` call:

```php
                CalculationMetadata::create(
                    CalculationContext::HIJRI,
                    $warnings,
                    $sources,
                    null,
                    self::applicability(
                        $provenance,
                        $changeAtSunset ? HijriDateFrame::SUNSET_ROLLOVER : HijriDateFrame::CIVIL_DATE,
                        $offsets !== null,
                    ),
                ),
```

- Add this private static helper with a full docblock:

```php
    /**
     * Applicability facts from the single calendar-provenance read.
     *
     * @param CalendarProvenance $provenance Calendar identity already resolved for this outcome.
     * @param HijriDateFrame $frame Frame that selected the civil date.
     * @param bool $hasOffsets True when a caller offset store was supplied.
     * @return Applicability Calendar coverage plus the frame/offset assumptions.
     */
    private static function applicability(
        CalendarProvenance $provenance,
        HijriDateFrame $frame,
        bool $hasOffsets,
    ): Applicability {
        $detailParts = [$provenance->family === null ? 'custom' : $provenance->family->value];
        if ($provenance->authority !== null && trim($provenance->authority) !== '') {
            $detailParts[] = $provenance->authority;
        }

        $range = $provenance->range;
        if ($range === null || trim($range) === '') {
            $range = 'not published';
        }

        $models = [];

        if (preg_match('/\A[a-z0-9][a-z0-9._-]*\z/', $provenance->key) === 1) {
            $models[] = new ModelApplicability(
                $provenance->key,
                ApplicabilityState::SUPPORTED,
                $range,
                null,
                null,
                implode(' / ', $detailParts),
            );
        }

        return new Applicability(
            ApplicabilityState::SUPPORTED,
            $models,
            [
                'frame' => $frame->value,
                'offset_store' => $hasOffsets ? 'caller' : null,
                'coverage' => $provenance->coverage?->value,
            ],
            DecisionKind::AUTHORITY,
        );
    }
```

Do not call `calendarProvenance()` again; do not import `Astro` or `Moon`; do not change the `calendar` metadata block, warning codes or `OFFICIAL_TABLE` policy. A custom calendar key outside the B1 id grammar must **not** become a new exception condition (frozen spec §5.1/§10): omit the model fact for such a key (`models = []`) while keeping the frame/offset/coverage assumptions and the `authority` decision; the key stays verbatim in the `calendar` provenance block. A blank/whitespace range normalizes to `not published` and a blank authority is omitted from the detail, so no valid `CalendarProvenance` can turn `convertWithMetadata()` into a new `ValidationException`. B3 documents this behavior.

- [ ] **Step 4: Verify**

```bash
vendor/bin/phpunit --no-coverage --filter HijriMetadataTest
vendor/bin/phpunit --no-coverage --group arch
composer lint
composer cs
composer stan
```

Expected: all green; status stays `complete` despite `decision = authority`.

- [ ] **Step 5: Commit**

```bash
git add src/Hijri/Services/GregorianToHijriConverter.php tests/Hijri/HijriMetadataTest.php
git commit -m "feat(hijri): publish calendar applicability facts in metadata"
```

---

## Task 5: Final gates, wiring and frozen surface

**Files (only if needed):**

- Modify `tests/Wiring/CalculatorWiringTest.php` — assert that a metadata outcome from the wiring snippet has a non-null applicability block; no new fenced snippet (B3 owns `docs/integrations.md`).
- Modify `examples/bench.php` — only if the metadata median moved enough to warrant a new printed line; do **not** change tripwires.
- No documentation page changes in this task.

- [ ] **Step 1: Cross-context assertions**

Run and confirm green:

```bash
vendor/bin/phpunit --no-coverage --filter 'Applicability|Metadata'
vendor/bin/phpunit --no-coverage --filter ProvenanceBackwardCompatibilityTest
```

Expected: every metadata path emits a non-null applicability block with the right id/decision; all legacy `calculate()` vs `calculateWithMetadata()->result` comparisons stay byte-identical.

- [ ] **Step 2: Run the complete gate**

```bash
composer validate --strict
composer lint
composer cs
composer stan
composer test-unit
composer test
composer arch
composer changelog:check
composer ci
```

Expected: 0 lint errors, 0 CS findings, 0 PHPStan errors, coverage ≥ 95% (never lowered), all tests green (at least 975 tests / 51,772 assertions plus the new ones), arch 32+ tests green.

- [ ] **Step 3: Mutation, benchmark, docs build**

```bash
composer mutation
composer bench
(cd docs_site && npm run build) # subshell keeps the shell at the repository root for Step 5
```

Expected: MSI ≥ 85; benchmark within 50 ms single-day / 30,000 ms year; docs build succeeds. If a new mutant escapes, add the missing assertion in the owning test; do not lower the gate, add a baseline entry, or change tripwires. Record MSI and medians in the PR body.

- [ ] **Step 4: Verify the frozen surface**

```bash
git diff --stat main...HEAD
git status --short
```

Check by hand:

- no files under `docs/user/v*/`, no `docs/user/calculation-metadata.md`, no `docs/applicability.md` or `docs/user/applicability.md`;
- no `CHANGELOG.md`, snapshot, `docs_site/versions.json`, `LibraryVersion::CURRENT` or `SCHEMA_VERSION` change;
- no `WarningCode`, `CalculationStatus`, `CalculationMetadata::deriveStatus()`, numeric golden, exception condition or compact-path change;
- no new `Astro` import in `src/Moon/ValueObjects`, `src/Moon/Contracts`, `src/Hijri/`; no clock/I/O/network or Composer runtime dependency;
- no second `componentSource()` call, no second `calendarProvenance()` read, no recomputed decimal year.

- [ ] **Step 5: Commit only if files changed**

```bash
git add tests/Wiring/CalculatorWiringTest.php examples/bench.php
git commit -m "test: assert applicability facts in wiring and benchmark metadata"
```

If no file changed, report that explicitly and do not create an empty commit.

---

## Final acceptance checklist

- [ ] Every metadata path in Prayer, Qibla, Moon and Hijri emits the correct applicability block; no successful outcome contains `UNAVAILABLE`.
- [ ] `state = EXTRAPOLATED` appears only alongside `delta_t_extrapolated`, and both derive from the same decimal year.
- [ ] `decision = OBSERVATION` for Moon evaluations, `AUTHORITY` for Hijri, `NONE` for Prayer/Qibla/geometry-only; no status meaning changes.
- [ ] Compact paths, numeric goldens, warning codes, exception conditions and all eight status transitions are byte-identical to `main`.
- [ ] `composer validate --strict`, `ci`, `arch`, `mutation`, `bench`, `changelog:check` and docs build green; coverage floor not lowered; MSI ≥ 85.
- [ ] No B1 shape change, no new warning code, no `Astro` import in forbidden namespaces, no runtime dependency.
- [ ] B3 documentation and release work still untouched.

## Rollback

Each context task is one self-contained commit; revert only that context if its gate fails. Task 4 depends on the B1 envelope but not on the other contexts. Task 5 is test/benchmark-only. Never weaken a gate to absorb a failure.

## After B2: the B3 boundary

B3 writes `docs/applicability.md` (contributor matrix) and `docs/user/applicability.md` (published guide), links both, updates context appendices, `docs/user/calculation-metadata.md` examples, `docs/user/migration.md`, `ARCHITECTURE.md`, `AGENTS.md`, `CONTEXT.md`, verifies `ArchApiReferenceTest` in both directions, and prepares `0.4.0` exactly as `v0.3.0` was prepared. Do not tag or push a release unless the user asks.
