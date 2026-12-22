# Release D PR 3 — Rich Moon Outputs Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the frozen P2.2 Moon payloads and services as new P1.6 payloads — six value objects and four services with explicit reference-frame/time-scale/horizon/null fingerprints — proving the four-way distinction between geometry, visibility category, local observation and authority announcement, with no new warning code or status meaning.

**Architecture:** Each new value object is a `final readonly` Moon V0 carrying its own schema id and an explicit assumption block; each service is `final`, explicitly injected, `default()`-factory-based and separate from the four policy evaluators. Services consume the PR 2 seams (`Moon\Contracts\DeltaTProvider` and `SharedKernel\ValueObjects\ObservationConditions`); the direct `?float $deltaTOverride` and every `default()` numeric output remain unchanged. `CrescentGeometry`/`CrescentVerdict` are not edited; `ObservationReport` is caller evidence, never a generated claim.

**Tech Stack:** PHP 8.2, PHPUnit 11 with data providers, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 3 row; gate section; `2 → 3 → {…}`).
- Governing design: `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md` §5 (P2.2), §10 (reserved schemas), §12–§13; PR 1 ADR `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md` and PR 2 seams must be merged first.
- **Repositories:** `al-falaq/al-falaq` only. Named by identity but not edited here: `al-falaq/laravel`, `al-falaq/locale`, `al-falaq/hijri-data-saudi`, `al-falaq/magnetic-declination`.
- **In scope:** six Moon value objects, four Moon services, five schema flips, additive scalar assumption keys, four-way distinction tests, degenerate-polar and boundary/characterization fixtures, inventory class rows, api-reference, contributor and user docs, changelog, docs-map row for any new page.
- **Out of scope:** edits to `CrescentGeometry`/`CrescentVerdict` or the four policy evaluators, a universal `visible: bool`, new warning codes/status meanings, `alfalaq.moon.geometry`/`alfalaq.moon.evaluation` edits, schema `1.1` changes, Qibla (PR 4), version bump or tag.

**Branch:** `impl/release-d-pr3-rich-moon`.

## Decisions this plan locks

1. Exact FQCNs and schema ids: `Moon\ValueObjects\SkyPosition` → `alfalaq.moon.sky_position` (1.0); `ConjunctionEvent` → `alfalaq.moon.conjunction` (1.0); `MoonsetDiagnostics` → `alfalaq.moon.moonset_diagnostics` (1.0); `IlluminationSample` and `MoonSeries` → `alfalaq.moon.series` (1.0); `ObservationReport` → `alfalaq.observation_report` (1.0). Services: `Moon\Services\ConjunctionCalculator`, `TopocentricPositionCalculator`, `MoonsetDiagnosticsCalculator`, `SeriesCalculator` — each `final`, explicit ctor injection, `default()` factory, no shared base class.
2. New payloads only; `CrescentGeometry`, `CrescentVerdict`, `crescent_criterion_is_not_observation` and `DECISION_REQUIRED` remain the sole visibility-category vocabulary. There is no universal `visible: true|false` and no new warning code or `CalculationStatus`.
3. Four-way distinction, enforced by tests: (a) geometry = `SkyPosition`/`ConjunctionEvent`/`MoonsetDiagnostics`/`IlluminationSample`/`MoonSeries`; (b) visibility category = the existing verdict/`DecisionKind::OBSERVATION`; (c) local observation = `ObservationReport` carrying caller source, time, location and criterion context; (d) authority announcement = out of library scope, carried only as caller-supplied provenance, never generated or inferred from a criterion.
4. Fingerprint: every new field/payload declares `reference_frame` (apparent geocentric vs topocentric), `time_scale` (UTC instants vs TT ephemeris input), `sampling_interval` (where a series applies), horizon/atmosphere assumptions and explicit null/undefined behavior. These are additive scalar keys in the assumptions map; reuse `refraction_model`, `pressure_hpa`, `temperature_c` from PR 2 — do not rename them.
5. PR 2 seams are consumed: services accept an injected `Moon\Contracts\DeltaTProvider` and `SharedKernel\ValueObjects\ObservationConditions` through `with*()` copy methods; `default()` uses the existing Espenak provider and `ObservationConditions::standard()`. The direct `?float $deltaTOverride` on `CrescentCalculator` is untouched.
6. Degenerate polar cases (no rise/set or no conjunction in window) return documented null fields, not a new status; `unavailable` stays a rejected-input documentation state and `INDETERMINATE`/`extrapolated` are reused unchanged.
7. **Same-commit registration.** The six value-object rows and their schema flips are staged with the Task 1 implementation commit; the four service rows are staged with the Task 2 commit. Use the exact generator edits in Task 4, regenerate `docs/artifacts/public-api-inventory.json` and add the api-reference entries in those same commits; do not run `composer arch` until registration is staged. All ten classes ship at `v0.8.0`; the five Moon schemas flip `reserved → shipped` at `1.0` and are pinned in `SHIPPED_SCHEMA_VERSIONS` to `v0.8.0`. Task 4 is the final cross-check plus changelog. Any new `docs/` page's `docs/README.md` row lands in the same commit as that page.

---

## Task 1: Test-first the value-object shape and the four-way distinction

**Files:** create `tests/Moon/RichMoonValueObjectsTest.php`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Moon;

use AlFalaq\AlFalaq\Moon\ValueObjects\ConjunctionEvent;
use AlFalaq\AlFalaq\Moon\ValueObjects\IlluminationSample;
use AlFalaq\AlFalaq\Moon\ValueObjects\MoonSeries;
use AlFalaq\AlFalaq\Moon\ValueObjects\MoonsetDiagnostics;
use AlFalaq\AlFalaq\Moon\ValueObjects\ObservationReport;
use AlFalaq\AlFalaq\Moon\ValueObjects\SkyPosition;
use PHPUnit\Framework\TestCase;

final class RichMoonValueObjectsTest extends TestCase
{
    /** @return array<string, array{0: object}> */
    public static function payloadProvider(): array
    {
        // Each sample() is a named constructor on the VO implemented in Task 2.
        return [
            'sky_position' => [SkyPosition::sample()],
            'conjunction' => [ConjunctionEvent::sample()],
            'moonset_diagnostics' => [MoonsetDiagnostics::sample()],
            'illumination_sample' => [IlluminationSample::sample()],
            'moon_series' => [MoonSeries::sample()],
            'observation_report' => [ObservationReport::sample()],
        ];
    }

    /** @dataProvider payloadProvider */
    public function testEveryPayloadDeclaresItsFingerprint(object $payload): void
    {
        $row = $payload->toArray();

        foreach (['reference_frame', 'time_scale', 'horizon_assumption', 'null_behavior'] as $key) {
            self::assertArrayHasKey($key, $row);
            self::assertIsString($row[$key]);
        }
        if ($payload instanceof MoonSeries) {
            self::assertArrayHasKey('sampling_interval', $row);
        }
    }

    public function testEachPayloadCarriesItsFrozenSchemaId(): void
    {
        self::assertSame('alfalaq.moon.sky_position', SkyPosition::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.conjunction', ConjunctionEvent::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.moonset_diagnostics', MoonsetDiagnostics::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.series', IlluminationSample::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.series', MoonSeries::sample()->schemaId()->id);
        self::assertSame('alfalaq.observation_report', ObservationReport::sample()->schemaId()->id);
    }

    // SchemaId::id is a public readonly property, not a method — read ->id.
    public function testObservationReportIsEvidenceAndNeverAnnouncesAnAuthority(): void
    {
        $row = ObservationReport::sample()->toArray();

        foreach (['source', 'observed_at_utc', 'location', 'criterion_id'] as $key) {
            self::assertArrayHasKey($key, $row);
        }
        foreach (['status', 'decision', 'visible', 'authority_announcement'] as $forbidden) {
            self::assertArrayNotHasKey($forbidden, $row);
        }
        foreach ((new \ReflectionClass(ObservationReport::class))->getMethods() as $method) {
            self::assertDoesNotMatchRegularExpression('/(visible|verdict|decision|announce)/i', $method->getName());
        }
    }

    public function testFrozenDecisionVocabularyIsUnchanged(): void
    {
        self::assertCount(8, \AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode::cases());
        self::assertCount(5, \AlFalaq\AlFalaq\SharedKernel\Enums\CalculationStatus::cases());
        self::assertContains('OBSERVATION', array_map(
            static fn(\AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind $kind): string => $kind->name,
            \AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind::cases(),
        ));
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Moon/RichMoonValueObjectsTest.php --no-coverage
```

Expected: FAIL — six classes not found.

- [ ] **Step 3: Implement the six value objects** at `src/Moon/ValueObjects/` with `final readonly`, validated constructors, the frozen `schemaId()` values, an assumption/fingerprint block in `toArray()`, and docblocks on every class-like and public method (`@param`/`@return` for all typed values). `Moon\ValueObjects` must not import `Astro` (AGENTS.md gotcha). Keep the field names stable: they are the additive assumption vocabulary.
- [ ] **Step 4: Green and commit**

```bash
vendor/bin/phpunit tests/Moon/RichMoonValueObjectsTest.php --no-coverage
composer arch
git add src/Moon/ValueObjects tests/Moon/RichMoonValueObjectsTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(moon): add six rich Moon payload value objects with explicit fingerprints"
```

## Task 2: Test-first the four services with boundary and degenerate fixtures

**Files:** create `tests/Moon/RichMoonServicesTest.php`.

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Moon;

use AlFalaq\AlFalaq\Moon\Contracts\DeltaTProvider;
use AlFalaq\AlFalaq\Moon\Services\ConjunctionCalculator;
use AlFalaq\AlFalaq\Moon\Services\MoonsetDiagnosticsCalculator;
use AlFalaq\AlFalaq\Moon\Services\SeriesCalculator;
use AlFalaq\AlFalaq\Moon\Services\TopocentricPositionCalculator;
use AlFalaq\AlFalaq\Moon\ValueObjects\DeltaTValue;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\TestCase;

final class RichMoonServicesTest extends TestCase
{
    /** @return array<string, array{0: string}> */
    public static function deltaTBoundaryInstantProvider(): array
    {
        return [
            'lower' => ['2005-01-01T00:00:00+00:00'],
            'mid' => ['2026-12-14T12:00:00+00:00'],
            'upper' => ['2050-12-31T23:00:00+00:00'],
        ];
    }

    /** @dataProvider deltaTBoundaryInstantProvider */
    public function testInjectedProviderIsUsedAtDeltaTBoundaries(string $instant): void
    {
        $provider = new class implements DeltaTProvider {
            public ?float $lastYear = null;

            public function forDecimalYear(float $decimalYear): DeltaTValue
            {
                $this->lastYear = $decimalYear;

                return DeltaTValue::exact(69.0, 'moon.delta-t.espenak-2005-2050.v1', 2005, 2050);
            }
        };

        $position = TopocentricPositionCalculator::default()
            ->withDeltaTProvider($provider)
            ->at(Coordinates::fromDegrees(3.1390, 101.6869), new \DateTimeImmutable($instant));

        // The service derives the decimal year from the instant; assert the
        // seam was called with a finite in-range year, not with the fixture's
        // literal (a 2026 instant is not the decimal year 2026.0).
        self::assertNotNull($provider->lastYear);
        self::assertTrue(is_finite($provider->lastYear));
        self::assertGreaterThanOrEqual(2005.0, $provider->lastYear);
        self::assertLessThanOrEqual(2051.0, $provider->lastYear);
        self::assertSame(69.0, $position->toArray()['delta_t_seconds']);
    }

    public function testDegeneratePolarMoonsetReturnsDocumentedNullsWithoutNewStatus(): void
    {
        $diagnostics = MoonsetDiagnosticsCalculator::default()->at(
            Coordinates::fromDegrees(78.0, 15.0),
            CivilDate::fromYmd(2026, 12, 21),
        );
        $row = $diagnostics->toArray();

        self::assertNull($row['moonset_utc']);
        self::assertSame('undefined_no_moonset', $row['null_behavior']);
        self::assertArrayNotHasKey('status', $row);
        self::assertCount(8, \AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode::cases());
    }

    public function testSeriesUsesTheSuppliedSamplingInterval(): void
    {
        $series = SeriesCalculator::default()->between(
            new \DateTimeImmutable('2026-12-14T00:00:00+00:00'),
            new \DateTimeImmutable('2026-12-15T00:00:00+00:00'),
            60,
        );

        self::assertSame(60, $series->toArray()['sampling_interval_minutes']);
        self::assertCount(25, $series->samples());
    }

    public function testConjunctionSearchConsumesObservationConditions(): void
    {
        $conditions = ObservationConditions::standard()->withRefractionModelId('solar.refraction.bennett');
        $event = ConjunctionCalculator::default()
            ->withObservationConditions($conditions)
            ->search(CivilDate::fromYmd(2026, 12, 1), CivilDate::fromYmd(2027, 1, 31));

        self::assertSame('solar.refraction.bennett', $event->toArray()['refraction_model']);
    }

    public function testDefaultServiceOutputIsCharacterizationStable(): void
    {
        $position = TopocentricPositionCalculator::default()->at(
            Coordinates::fromDegrees(3.1390, 101.6869),
            new \DateTimeImmutable('2026-12-14T12:00:00+00:00'),
        );

        self::assertSame('topocentric', $position->toArray()['reference_frame']);
        self::assertSame('utc', $position->toArray()['time_scale']);
        self::assertTrue(is_finite($position->toArray()['altitude_deg']));
    }
}
```

Keep the asserted keys (`delta_t_seconds`, `moonset_utc`, `null_behavior`, `sampling_interval_minutes`, `refraction_model`, `reference_frame`, `time_scale`, `altitude_deg`) as the frozen payload field names; implementers define the named factories to match. Do not weaken an assertion to `assertTrue(count() > 0)`.

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Moon/RichMoonServicesTest.php --no-coverage
```

Expected: FAIL — four services not found.

- [ ] **Step 3: Implement the four services** at `src/Moon/Services/` with `default()` factories, `withDeltaTProvider()`/`withObservationConditions()` copy methods, and no import of `Astro` types in public signatures. The Espenak provider from PR 2 is the default; a caller-supplied `DeltaTProvider` (including an `extrapolated` `DeltaTValue`) flows through unchanged. Set the fingerprint keys explicitly on every returned payload.
- [ ] **Step 4: Green and commit**

```bash
vendor/bin/phpunit tests/Moon/RichMoonServicesTest.php --no-coverage
vendor/bin/phpunit tests/Goldens/MoonGoldensTest.php --no-coverage
vendor/bin/phpunit tests/Moon/CrescentCalculatorTest.php --no-coverage
composer arch
git add src/Moon/Services tests/Moon/RichMoonServicesTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(moon): add four rich Moon services over PR 2 model seams"
```

## Task 3: Document the fingerprint and the four-way distinction

**Files:** modify `docs/moon.md`, `docs/provenance.md`, `docs/user/moon-sighting.md`; optionally create a new contributor page.

- [ ] **Step 1: Add a fingerprint table to `docs/moon.md`** with one row per new payload and columns `reference_frame | time_scale | sampling_interval | horizon/atmosphere assumptions | null behavior`. State explicitly: geometry ≠ visibility category ≠ local observation ≠ authority announcement; `ObservationReport` is caller evidence and never upgrades a criterion into an announcement.
- [ ] **Step 2: Document the additive scalar keys in `docs/provenance.md`** — `reference_frame`, `time_scale`, `sampling_interval`, `horizon_assumption` are additive and scalar; `refraction_model`, `pressure_hpa`, `temperature_c` are reused from PR 2 and never renamed; envelope schema stays `1.1`; no new warning code or status. Add a short user-facing paragraph to `docs/user/moon-sighting.md` describing the new outputs without promising a universal visibility flag.
- [ ] **Step 3: If a new contributor page is added, land its `docs/README.md` map row in the same commit** (per `ArchDocsTest::testDocsMapLinksResolve`); do not add the row earlier. Otherwise no map change is needed because all facts live in existing mapped pages.
- [ ] **Step 4: Commit**

```bash
git add docs/moon.md docs/provenance.md docs/user/moon-sighting.md docs/README.md
git commit -m "docs(moon): document rich payload fingerprints and four-way distinction"
```

## Task 4: Flip inventory rows, api-reference and changelog

**Files:** `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated), `docs/user/api-reference.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated).

- [ ] **Step 1: Seed the ten class rows** in `tools/generate_api_inventory.php`: add each of `SkyPosition`, `ConjunctionEvent`, `MoonsetDiagnostics`, `IlluminationSample`, `MoonSeries`, `ObservationReport`, `ConjunctionCalculator`, `TopocentricPositionCalculator`, `MoonsetDiagnosticsCalculator`, `SeriesCalculator` to `$classOwners` (owner `P2 §5`) and `$shippedClasses` (`v0.8.0`), with a `$shippedNotes` entry for each (the generator throws `LogicException('Missing shipped note for …')` otherwise). Use FQCN-short ids matching the discovered class short names.
- [ ] **Step 2: Flip the five Moon schemas and pin their first version** — in `schemaRows()` change each of `alfalaq.moon.sky_position`, `alfalaq.moon.conjunction`, `alfalaq.moon.moonset_diagnostics`, `alfalaq.moon.series`, `alfalaq.observation_report` from `reserved` to `shipped` (still `1.0`, owner `P2 §10`), and add each to `SHIPPED_SCHEMA_VERSIONS` with `'v0.8.0'`. For **each** of the five ids also create `docs/schemas/<id>.schema.json`, `<id>.valid.json` and `<id>.invalid.json` in the same commit as its flip: `SchemaDocumentsTest` reads shipped ids from the regenerated inventory and requires all three files for every id. **That test is not in the `arch` group**, so `composer arch` alone will not catch a missing document — run the dedicated command below before committing. Stage those files alongside the generator, artifact and api-reference in the implementation commit that ships the matching VO.
- [ ] **Step 3: Regenerate and check**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php --no-coverage
```

Expected: the six schemas (five Moon + `alfalaq.observation_report`) are `shipped 1.0` at `v0.8.0`, and the dedicated schema-document test passes with all three files per shipped id; `alfalaq.magnetic_heading`, `schema_key.qibla.diagnostics`, `profile_id.community` and `profile_id.authority` remain reserved; `AlFalaq\Magnetic\*` stays `reserved`/`external`.

- [ ] **Step 4: Api-reference and changelog** — add the ten classes and five schema ids to `docs/user/api-reference.md`, each with its fingerprint summary and the ADR link. Add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md` containing: "new additive Moon payloads and services; no new warning code, status meaning, golden row, `toArray()` key order change to existing payloads, enum case or metadata schema `1.1` change." Then `composer changelog`.
- [ ] **Step 5: Commit the inventory/docs change together**

```bash
git add CHANGELOG.md docs/user/changelog.md
git commit -m "docs(moon): add P2.2 changelog entry"
```

## Verification (final)

Narrow first, then the full gate with the 95% coverage ratchet intact:

```bash
vendor/bin/phpunit tests/Moon/RichMoonValueObjectsTest.php --no-coverage
vendor/bin/phpunit tests/Moon/RichMoonServicesTest.php --no-coverage
vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php --no-coverage
vendor/bin/phpunit --filter 'Moon' --no-coverage
composer api-inventory:check
composer arch
composer changelog:check
composer validate --strict
composer lint && composer cs && composer stan && composer test-unit
composer ci
```

Expected: green; `alfalaq.moon.geometry`/`alfalaq.moon.evaluation` goldens unchanged; warning-code and status counts still `8`/`5`; no new status in any new payload.

## Commit messages

- `feat(moon): add six rich Moon payload value objects with explicit fingerprints`
- `feat(moon): add four rich Moon services over PR 2 model seams`
- `docs(moon): document rich payload fingerprints and four-way distinction`
- `docs(moon): add P2.2 changelog entry`

## Reviewer pass

Run the read-only `al-falaq-reviewer` over `origin/main...HEAD` and fix actionable findings before merge. This PR touches `src/`, `tests/` and `tools/`, so open it with the `release-readiness` label; **do not force-run** `composer mutation` — the label triggers the sharded workflow. Verify no `Astro` import in `Moon\ValueObjects`/`Moon\Contracts`, no new warning code or status, and no change to the existing Moon geometry/evaluation payloads.

## Exit checks (fresh-eyes self-review)

- [ ] All six value objects and four services exist with the exact FQCNs and five schema ids from P2 §5/§10.
- [ ] Every payload declares reference frame, time scale, sampling interval (where applicable), horizon/atmosphere assumptions and null behavior; the fingerprint table in `docs/moon.md` matches `toArray()`.
- [ ] Four-way distinction is proven by tests: geometry payloads carry no verdict; verdict uses `DecisionKind::OBSERVATION` and `crescent_criterion_is_not_observation`; `ObservationReport` exposes no visibility/decision/announce method or key.
- [ ] Degenerate polar fixtures use documented nulls; no new status or warning code; `8`/`5` counts hold; `unavailable` is still rejected-input documentation only.
- [ ] PR 2 seams are consumed via opt-in copy methods; the direct `?float $deltaTOverride` and all `default()` numeric outputs are unchanged.
- [ ] Inventory flips, api-reference, docs-map row (if a new page was added) and changelog landed in the same respective commits; `v0.8.0` pins present.
- [ ] `composer api-inventory:check`, `composer arch` and `composer ci` are green with the 95% ratchet.
