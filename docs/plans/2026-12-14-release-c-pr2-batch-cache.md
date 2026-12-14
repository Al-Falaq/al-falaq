# Release C PR 2 — Batch Timetable and Caller-Owned Cache Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add the frozen P2.5 batch service, cache key and caller-owned cache port: per-day delegation to the single-day source of truth, per-row partial failure with no new status, and a cache key that includes every result-affecting input.

**Architecture:** `CalculationCache` is a driven port with no core implementation; `CacheKey` is a deterministic SHA-256 over a canonical sorted key record. `BatchTimetableService` validates globally, then loops per day calling `PrayerTimesCalculator::calculateWithMetadata()` directly; it catches `UndefinedScheduleException` and `AstronomicalException` around each day and emits `BatchRow` outcomes. No static/global cache, no clock read, no I/O.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 2 row; gate section; `1 → 2 → …`).
- Governing design: `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md` §8, §10, §12–§13; `docs/design/2026-12-14-p3-ecosystem-delivery-and-adoption.md` §7.
- Shipped exceptions verified on `main`: `AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException` (extends `AstronomicalException`, exposes `coordinates`, `date`, `rule`) and `AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException` (message only).
- Construction seam verified on `main`: `CalculationParameters::create()` requires 15 arguments; test fixtures build parameters with `CalculationMethod::JAKIM->defaultParameters()` and customize via `with*()` copy methods.
- **Repository:** `al-falaq/al-falaq` only. `al-falaq/laravel` adopts the port in PR 6 — named there by repository, not edited here.

**In scope:** 4 new core types/ports, the `alfalaq.batch.row` schema flip, tests (hit equivalence, collision resistance, per-row failure, immutability), docs and inventory regenerated.

**Out of scope:** a concrete cache implementation in core, changes to `TimetableService::monthlyWithMetadata()`, new warning/status codes, changed goldens, cache of Moon series without an instant in the key.

**Branch:** `impl/release-c-pr2-batch-cache`.

## Decisions this plan locks

1. The key record is canonical JSON with recursively sorted associative keys; the hex SHA-256 is the entire key. Two requests differing in any result-affecting field get different keys.
2. A profile id never replaces the `CalculationParameters::toArray()` snapshot; caller adjustments still apply on top.
3. Instant-dependent Moon results require the full UTC sampling instant and interval in the key; core never caches such a result without them.
4. A failed day produces `BatchRow` with `outcome: null`, a failure fact naming the exception identity (`UndefinedScheduleException` / `AstronomicalException`), coordinates/date/polar rule from the batch's own loop inputs, and **no** `CalculationStatus` and no applicability block.
5. `BatchTimetableService` delegates per day to `calculateWithMetadata()`, not to `monthlyWithMetadata()`; a whole-month `try` is forbidden.
6. The default single-day delegate is derived from `CalculationParameters` via `PrayerTimesCalculator::defaultFor()`, the same seam `TimetableService` uses; an injected calculator through `with()` is the only override. No hardwired `default()` strategy set is used.

## File structure

Create:
- `src/SharedKernel/ValueObjects/CacheKey.php`
- `src/SharedKernel/Contracts/CalculationCache.php`
- `src/Prayer/ValueObjects/BatchRow.php`
- `src/Prayer/Services/BatchTimetableService.php`
- `tests/Prayer/BatchTimetableServiceTest.php`
- `tests/SharedKernel/CacheKeyTest.php`
- `tools/validate_schemas.php` (created in this PR; no such tool exists on `main`)

Modify:
- `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated)
- `docs/schemas/alfalaq.batch.row.schema.json`, `docs/user/api-reference.md`, `CHANGELOG.md`, `docs/user/changelog.md`

---

## Task 1: Test-first the cache key and port

**Files:** Create `tests/SharedKernel/CacheKeyTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;
use PHPUnit\Framework\TestCase;

final class CacheKeyTest extends TestCase
{
    public function testIdenticalRecordsProduceTheSameKey(): void
    {
        $record = ['coordinates' => [3.1390, 101.6869], 'date' => '2026-12-14', 'method' => 'jakim'];

        self::assertSame(CacheKey::fromRecord($record)->hash(), CacheKey::fromRecord(array_reverse($record))->hash());
    }

    public function testDifferentCustomFajrAngleChangesTheKey(): void
    {
        $base = ['coordinates' => [3.1390, 101.6869], 'date' => '2026-12-14', 'fajr_angle' => 18.0];

        self::assertNotSame(CacheKey::fromRecord($base)->hash(), CacheKey::fromRecord(['fajr_angle' => 19.0] + $base)->hash());
    }

    public function testSamplingInstantIsPartOfAnInstantDependentKey(): void
    {
        $base = ['schema' => 'alfalaq.moon.series', 'interval_minutes' => 60];

        self::assertNotSame(
            CacheKey::fromRecord($base + ['instant_utc' => '2026-12-14T12:00:00+00:00'])->hash(),
            CacheKey::fromRecord($base + ['instant_utc' => '2026-12-14T13:00:00+00:00'])->hash(),
        );
    }

    public function testKeyIsSixtyFourLowercaseHexCharacters(): void
    {
        self::assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', CacheKey::fromRecord(['a' => 1])->hash());
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/SharedKernel/CacheKeyTest.php --no-coverage
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey" not found`.

## Task 2: Implement the key and the port

**Files:** Create `src/SharedKernel/ValueObjects/CacheKey.php`, `src/SharedKernel/Contracts/CalculationCache.php`

- [ ] **Step 1: Add the key value object**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

/**
 * Deterministic identity of one calculation input record.
 *
 * The record is canonicalised by recursively sorting associative keys; the
 * hash is sha256 of the resulting JSON. Key *inputs* are public vocabulary;
 * their formatting is an internal detail.
 */
final readonly class CacheKey
{
    /** Bind one already-computed hash; use fromRecord() to derive one. */
    private function __construct(public string $hash) {}

    /** Derive a key from a canonicalisable record. */
    public static function fromRecord(array $record): self
    {
        return new self(hash('sha256', json_encode(self::canonical($record), JSON_THROW_ON_ERROR)));
    }

    /** Recursively sort associative arrays so key order cannot change the hash. */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $out = [];

        foreach ($value as $key => $item) {
            $out[$key] = self::canonical($item);
        }

        if (array_keys($out) !== range(0, count($out) - 1)) {
            ksort($out, SORT_STRING);
        }

        return $out;
    }
}
```

- [ ] **Step 2: Add the caller-owned cache port**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CacheKey;

/**
 * Caller-owned cache port; the core ships no implementation and no global state.
 */
interface CalculationCache
{
    /** Return a cached value or null for a miss. */
    public function get(CacheKey $key): mixed;

    /** Store a value under a deterministic key. */
    public function put(CacheKey $key, mixed $value): void;
}
```

- [ ] **Step 3: Run the key tests and commit**

```bash
vendor/bin/phpunit tests/SharedKernel/CacheKeyTest.php --no-coverage
composer arch
git add src/SharedKernel/ValueObjects/CacheKey.php src/SharedKernel/Contracts/CalculationCache.php tests/SharedKernel/CacheKeyTest.php
git commit -m "feat(cache): add deterministic CacheKey and caller-owned port"
```

Expected: green; `ArchDocsTest` and `ArchShapeTest` accept the docblocks and `final readonly`.

## Task 3: Test-first the per-row batch failure behavior

**Files:** Create `tests/Prayer/BatchTimetableServiceTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\HighLatitudeRule;
use AlFalaq\AlFalaq\Prayer\Services\BatchTimetableService;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\TestCase;

final class BatchTimetableServiceTest extends TestCase
{
    public function testOneMonthProducesOneRowPerDayInOrder(): void
    {
        $rows = BatchTimetableService::default()->monthly(
            Coordinates::fromDegrees(3.1390, 101.6869),
            2026,
            2,
            CalculationMethod::JAKIM->defaultParameters(),
        );

        self::assertCount(28, $rows);
        self::assertSame('2026-02-01', $rows[0]->date->isoformat());
        self::assertSame('2026-02-28', $rows[27]->date->isoformat());
    }

    public function testDefaultWiringMatchesMonthlySourceOfTruthForCustomRules(): void
    {
        // The batch must be a per-day view of the same single-day pipeline the
        // monthly service uses, including parameter-selected strategies.
        $coordinates = Coordinates::fromDegrees(60.0, 10.0);
        $parameters = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters()
            ->withHighLatitudeRule(HighLatitudeRule::SEVENTH_OF_NIGHT);

        $monthly = TimetableService::default()->monthlyWithMetadata($coordinates, 2026, 2, $parameters);
        $rows = BatchTimetableService::default()->monthly($coordinates, 2026, 2, $parameters);

        self::assertCount(count($monthly), $rows);

        foreach ($rows as $index => $row) {
            self::assertNotNull($row->outcome);
            self::assertSame($monthly[$index]->toArray(), $row->outcome->toArray());
        }
    }

    public function testFailureRowCarriesNoStatusAndNoApplicability(): void
    {
        // A polar calculator injected through with() throws for every day;
        // the batch must still return a row and must not invent a status.
        $calculator = new class implements \AlFalaq\AlFalaq\Prayer\Contracts\PrayerMetadataCalculatorInterface {
            public function calculate(\AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates $coordinates, \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate $date, CalculationParameters $parameters): \AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule
            {
                throw \AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException::polar($coordinates, $date, 'none');
            }

            public function calculateWithMetadata(\AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates $coordinates, \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate $date, CalculationParameters $parameters): \AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome
            {
                throw \AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException::polar($coordinates, $date, 'none');
            }

            public function maghribAt(\AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates $coordinates, \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate $date, CalculationParameters $parameters): \DateTimeImmutable
            {
                throw \AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException::polar($coordinates, $date, 'none');
            }
        };

        $rows = BatchTimetableService::default()->with($calculator)->monthly(
            Coordinates::fromDegrees(78.0, 15.0),
            2026,
            2,
            CalculationMethod::JAKIM->defaultParameters(),
        );

        self::assertCount(28, $rows);
        self::assertNull($rows[0]->outcome);
        self::assertSame('UndefinedScheduleException', $rows[0]->failureException);
        self::assertArrayNotHasKey('status', $rows[0]->toArray());
        self::assertArrayNotHasKey('applicability', $rows[0]->toArray());
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Prayer/BatchTimetableServiceTest.php --no-coverage
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\Prayer\Services\BatchTimetableService" not found`.

## Task 4: Implement BatchRow and BatchTimetableService

**Files:** Create `src/Prayer/ValueObjects/BatchRow.php`, `src/Prayer/Services/BatchTimetableService.php`

- [ ] **Step 1: Add the row value object with its frozen schema id**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * One batch row: either an outcome or a documented per-day failure.
 *
 * A failure row intentionally carries no CalculationStatus and no
 * applicability block; `unavailable` remains a documentation state.
 */
final readonly class BatchRow implements SerializesToSchema
{
    /** Bind one row; use the named factories. */
    private function __construct(
        public CivilDate $date,
        public Coordinates $coordinates,
        public ?PrayerCalculationOutcome $outcome,
        public ?string $failureException,
        public ?string $polarRule,
    ) {}

    /** A successful day. */
    public static function success(CivilDate $date, Coordinates $coordinates, PrayerCalculationOutcome $outcome): self
    {
        return new self($date, $coordinates, $outcome, null, null);
    }

    /** A failed day with the exception identity and the batch's active polar rule. */
    public static function failure(
        CivilDate $date,
        Coordinates $coordinates,
        string $exception,
        ?string $polarRule,
    ): self {
        return new self($date, $coordinates, null, $exception, $polarRule);
    }

    /** The frozen batch-row schema identity. */
    public function schemaId(): SchemaId
    {
        return new SchemaId('alfalaq.batch.row', '1.0');
    }

    /** Wire shape: success rows wrap the outcome; failure rows carry only the failure fact. */
    public function toArray(): array
    {
        $base = ['date' => $this->date->isoformat(), 'coordinates' => ['latitude' => $this->coordinates->latitude, 'longitude' => $this->coordinates->longitude]];

        if ($this->outcome !== null) {
            return $base + ['outcome' => $this->outcome->toArray(), 'failure' => null];
        }

        return $base + [
            'outcome' => null,
            'failure' => ['exception' => $this->failureException, 'polar_rule' => $this->polarRule],
        ];
    }
}
```

- [ ] **Step 2: Add the per-day batch service**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Prayer\Services;

use AlFalaq\AlFalaq\Prayer\Contracts\PrayerMetadataCalculatorInterface;
use AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException;
use AlFalaq\AlFalaq\Prayer\ValueObjects\BatchRow;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Monthly batch over the single-day source of truth (P2.5).
 *
 * Global validation happens before the loop. Each day calls the metadata
 * single-day path directly so one failure neither loses earlier rows nor
 * blocks later days. The shipped monthly service is unchanged.
 */
final class BatchTimetableService
{
    /**
     * Bind an optional single-day delegate.
     *
     * A null delegate means "derive it from each call's parameters" via
     * PrayerTimesCalculator::defaultFor(), matching TimetableService.
     */
    private function __construct(private readonly ?PrayerMetadataCalculatorInterface $calculator) {}

    /** Build the service; the delegate is derived from parameters per call. */
    public static function default(): self
    {
        return new self(null);
    }

    /** Return a copy with an explicit metadata-capable calculator. */
    public function with(PrayerMetadataCalculatorInterface $calculator): self
    {
        return new self($calculator);
    }

    /** Derive the method-aware single-day pipeline when nothing was injected. */
    private static function derive(CalculationParameters $parameters): PrayerMetadataCalculatorInterface
    {
        $calculator = PrayerTimesCalculator::defaultFor($parameters);

        if (! $calculator instanceof PrayerMetadataCalculatorInterface) {
            throw new \LogicException('The default calculator must implement PrayerMetadataCalculatorInterface.');
        }

        return $calculator;
    }

    /** @return list<BatchRow> One row per day, in calendar order. */
    public function monthly(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters $parameters,
    ): array {
        // TimetableService::daysInMonth() is private; derive the day count from
        // the same UTC civil-date primitive instead of widening its API.
        $days = (int) CivilDate::fromYmd($year, $month, 1)->toUtcMidnight()->format('t');
        $rule = $parameters->polarCircleRule instanceof \AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule
            ? $parameters->polarCircleRule->value
            : null;
        $calculator = $this->calculator ?? self::derive($parameters);
        $rows = [];

        for ($day = 1; $day <= $days; ++$day) {
            $date = CivilDate::fromYmd($year, $month, $day);

            try {
                $rows[] = BatchRow::success($date, $coordinates, $calculator->calculateWithMetadata($coordinates, $date, $parameters));
            } catch (UndefinedScheduleException $e) {
                $rows[] = BatchRow::failure($date, $coordinates, $e::class, $e->rule ?? $rule);
            } catch (AstronomicalException $e) {
                $rows[] = BatchRow::failure($date, $coordinates, $e::class, $rule);
            }
        }

        return $rows;
    }
}
```

- [ ] **Step 3: Run the batch tests**

```bash
vendor/bin/phpunit tests/Prayer/BatchTimetableServiceTest.php --no-coverage
```

Expected: green — 28 ordered rows, failure rows carry no `status`/`applicability`.

- [ ] **Step 4: Commit**

```bash
git add src/Prayer/ValueObjects/BatchRow.php src/Prayer/Services/BatchTimetableService.php tests/Prayer/BatchTimetableServiceTest.php
git commit -m "feat(batch): add per-day batch service with partial-failure rows"
```

## Task 5: Schema, inventory, docs and gates

**Files:** `docs/schemas/alfalaq.batch.row.schema.json`, `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `docs/user/api-reference.md`, `CHANGELOG.md`, `docs/user/changelog.md`

- [ ] **Step 1: Add the JSON Schema document and fixtures**

Create `docs/schemas/alfalaq.batch.row.schema.json` declaring `date`, `coordinates`, `outcome` (nullable) and `failure` (nullable, with `exception` and `polar_rule`), with `additionalProperties: false` at the failure-fact level. Add exactly three fixtures at these paths: `docs/schemas/fixtures/batch-row-valid-success.json`, `docs/schemas/fixtures/batch-row-valid-failure.json` and `docs/schemas/fixtures/batch-row-invalid-status.json` (the last adds a `status` key). Create `tools/validate_schemas.php` (no schema validator ships on `main`):

```php
<?php

declare(strict_types=1);

// tools/validate_schemas.php — checks the checked-in fixtures against the
// frozen payload rules for alfalaq.batch.row.
$root = dirname(__DIR__);

$files = glob($root . '/docs/schemas/fixtures/batch-row-*.json') ?: [];

if (count($files) !== 3) {
    fwrite(STDERR, sprintf('Expected 3 batch-row fixtures, found %d.', count($files)) . "\n");
    exit(1);
}

foreach ($files as $file) {
    $row = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $failure = $row['failure'] ?? null;
    $invalid = $failure !== null && array_key_exists('status', $failure);
    $expectedInvalid = str_contains(basename($file), 'invalid');

    if ($invalid !== $expectedInvalid) {
        fwrite(STDERR, sprintf("%s: unexpected status key state\n", basename($file)));
        exit(1);
    }

    echo basename($file) . ": OK\n";
}
```

Confirm:

```bash
php tools/validate_schemas.php
```

Expected: two valid fixtures pass, the `status` fixture is reported as the expected invalid case.

- [ ] **Step 2: Flip the four core class rows and the batch schema row**

In `tools/generate_api_inventory.php`, add to `$shippedClasses`:

```php
            'CacheKey' => 'v0.7.0',
            'CalculationCache' => 'v0.7.0',
            'BatchTimetableService' => 'v0.7.0',
            'BatchRow' => 'v0.7.0',
```

Add the matching notes to `$shippedNotes` (the generator throws
`LogicException('Missing shipped note for …')` without them):

```php
            'CacheKey' => 'Shipped by P2.5 (PR 2); deterministic hash over a canonical key record.',
            'CalculationCache' => 'Shipped by P2.5 (PR 2); caller-owned driven port, no core implementation.',
            'BatchTimetableService' => 'Shipped by P2.5 (PR 2); per-day delegate with partial-failure rows.',
            'BatchRow' => 'Shipped by P2.5 (PR 2); success outcome or documented failure fact, no new status.',
```

In `schemaRows()`, change `['alfalaq.batch.row', '1.0', 'reserved', 'P2 §10']` to `['alfalaq.batch.row', '1.0', 'shipped', 'P2 §10']`.

Then:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: four classes and the schema are `shipped` at `v0.7.0`; other reserved P2 rows (Moon, magnetic) stay reserved.

- [ ] **Step 3: Document and changelog**

Add `docs/user/api-reference.md` entries for the four types and the `alfalaq.batch.row` identity row; add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md` stating the batch/cache additions and explicitly "no new warning code, status meaning, golden row, `toArray()` change or runtime dependency". Then `composer changelog`.

- [ ] **Step 4: Narrow gates, full gate, reviewer pass**

```bash
composer lint && composer cs && composer stan && composer arch && composer test-unit
composer api-inventory:check && composer changelog:check && composer validate --strict
composer ci
```

Run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; fix actionable findings. Open the PR with `release-readiness`.

## Exit checks (fresh-eyes self-review)

- [ ] Cache key includes the full `CalculationParameters` snapshot; a custom Fajr angle changes the key.
- [ ] No core cache implementation, no global/static state; `CalculationCache` is a port only.
- [ ] Per-day delegate to `calculateWithMetadata()` is proven by the test with an injected throwing calculator; default wiring equals `TimetableService::monthlyWithMetadata()` for a non-default high-latitude rule.
- [ ] Failure rows have `outcome: null`, exception identity and batch-owned coordinates/date/rule — no status, no applicability.
- [ ] `TimetableService::monthlyWithMetadata()` unchanged; no golden, warning, status or schema-`1.1` change.
- [ ] Inventory rows flipped in the same commit as code; docs map and changelog agree.
