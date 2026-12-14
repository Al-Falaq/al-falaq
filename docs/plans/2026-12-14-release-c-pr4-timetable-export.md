# Release C PR 4 — Tabular CSV/JSON Export Package Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship `al-falaq/timetable-export`, a separately versioned package that writes CSV/JSON timetables from P1.6 schemas with units, status, provenance and locale-neutral machine values.

**Architecture:** A pure writer over `PrayerCalculationOutcome` rows and the shipped `SchemaSerializer` envelope. Output columns are the schema fields verbatim; the formatter may render a human `summary` column but never rewrites an ISO date, enum value, unit or machine status. No clock, no I/O, no astronomy.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies beyond the core.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 4 row; `al-falaq/locale` naming rule).
- Governing design: P1 §9/§10 schema and wire rules; P3 spec §6.
- **Repository:** new first-party repo `al-falaq/timetable-export`, namespace `AlFalaq\Export\Tabular\*`, package `0.1.0`, MIT, core `^0.6.0`.
- **Existing first-party repo consumed by name:** `al-falaq/locale` may supply presentation labels for an optional human `summary` column; the machine columns never use it.
- **In scope:** package scaffold, `CsvWriter`, `JsonWriter`, schema fixtures, README, CI.
- **Out of scope:** ICS (PR 3), CLI (PR 5), any core edit or schema change.

**Branch:** `impl/release-c-pr4-timetable-export` in `al-falaq/timetable-export`.

## Decisions this plan locks

1. CSV header is fixed: `date,prayer,time_utc,zone,status,warning_codes,schema_id,schema_version,source_ids,display_zone,summary`. The `summary` cell is empty when no formatter is installed, so header and every row always have the same 11 columns.
2. JSON output is the `SchemaSerializer::wrap()` envelope verbatim: `envelope`, `envelope_version`, `schema`, `schema_version`, optional `display`, `data`.
3. `null` facts serialize as `null`; no empty string substitution.
4. A caller formatter can add `summary` but cannot replace a machine column; tests assert ISO/enum/unit stability with an Arabic formatter installed.

## File structure (new repo)

Create: `composer.json`, `README.md`, `LICENSE`, `phpunit.xml`, `phpstan.neon`, `src/CsvWriter.php`, `src/JsonWriter.php`, `tests/CsvWriterTest.php`, `tests/JsonWriterTest.php`, `tests/fixtures/valid-success.json`, `tests/fixtures/valid-failure.json`, `tests/fixtures/invalid-status.json`, `tools/validate_fixtures.php` (created in this PR; no such tool exists on `main`).

---

## Task 1: Scaffold the package

**Files:** `composer.json`, `README.md`

- [ ] **Step 1: Write the manifest**

```json
{
  "name": "al-falaq/timetable-export",
  "description": "Deterministic CSV/JSON timetable export over al-falaq P1.6 schemas.",
  "type": "library",
  "license": "MIT",
  "require": {
    "php": "^8.2",
    "al-falaq/al-falaq": "^0.6.0"
  },
  "require-dev": {
    "phpunit/phpunit": "^11.5",
    "phpstan/phpstan": "^2.0",
    "friendsofphp/php-cs-fixer": "^3.0"
  },
  "suggest": { "al-falaq/locale": "Optional human-readable summary labels." },
  "autoload": { "psr-4": { "AlFalaq\\Export\\Tabular\\": "src/" } },
  "autoload-dev": { "psr-4": { "AlFalaq\\Export\\Tabular\\Tests\\": "tests/" } },
  "scripts": {
    "test": "phpunit --no-coverage",
    "stan": "phpstan analyse --no-progress",
    "cs": "php-cs-fixer fix --dry-run --diff",
    "validate:strict": "composer validate --strict",
    "ci": ["@validate:strict", "@cs", "@stan", "@test"]
  }
}
```

- [ ] **Step 2: Verify** — `composer install && composer validate --strict`; no committed lock file.

## Task 2: Test-first the JSON writer

**Files:** `src/JsonWriter.php`, `tests/JsonWriterTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Tabular\Tests;

use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\Export\Tabular\JsonWriter;
use PHPUnit\Framework\TestCase;

final class JsonWriterTest extends TestCase
{
    public function testEnvelopeIsTheShippedWrapperVerbatim(): void
    {
        $schedule = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::default()->calculate(
            \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2026, 12, 14),
            \AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod::JAKIM->defaultParameters(),
        );
        $context = LocalDateContext::fromZone('Asia/Kuala_Lumpur', CivilDate::fromYmd(2026, 12, 14));
        $json = JsonWriter::default()->write([$schedule], $context);
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame('alfalaq.schema-envelope', $decoded['envelope']);
        self::assertSame('1.0', $decoded['envelope_version']);
        self::assertSame('alfalaq.prayer.timetable', $decoded['schema']);
        self::assertSame('Asia/Kuala_Lumpur', $decoded['display']['zone']);
        self::assertSame('midnight', $decoded['display']['rollover']);
        self::assertSame($schedule->toArray(), $decoded['data'][0]);
    }
}
```

- [ ] **Step 2: Implement**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Tabular;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;

/** JSON writer: one shipped wrapper around untouched payloads. */
final class JsonWriter
{
    private function __construct(private readonly SchemaSerializer $serializer) {}

    /** Default writer. */
    public static function default(): self
    {
        return new self(SchemaSerializer::default());
    }

    /** @param list<SerializesToSchema> $rows Rows to wrap. */
    public function write(array $rows, ?LocalDateContext $context = null): string
    {
        $payloads = array_map(static fn(SerializesToSchema $row): array => $row->toArray(), $rows);

        return json_encode($this->serializer->wrap(new class($payloads) implements SerializesToSchema {
            public function __construct(private readonly array $payloads) {}
            public function schemaId(): \AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId
            {
                return new \AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId('alfalaq.prayer.timetable', '1.0');
            }
            public function toArray(): array { return $this->payloads; }
        }, $context), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    }
}
```

- [ ] **Step 3: Run and commit**

```bash
vendor/bin/phpunit tests/JsonWriterTest.php --no-coverage && composer stan
git add composer.json README.md src/JsonWriter.php tests/JsonWriterTest.php
git commit -m "feat(tabular): add schema-preserving JSON writer"
```

## Task 3: Test-first the CSV writer

**Files:** `src/CsvWriter.php`, `tests/CsvWriterTest.php`

- [ ] **Step 1: Write the failing test (schema-derived status and locale neutrality)**

`PrayerSchedule` has no `date` property and its `toArray()` is a flat map keyed by
prayer value, so the date is an explicit argument and the prayer rows come from
`PrayerCalculationOutcome`. Status, warning codes and source ids come from the
outcome's metadata — they are never hard-coded.

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Tabular\Tests;

use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\Export\Tabular\CsvWriter;
use PHPUnit\Framework\TestCase;

final class CsvWriterTest extends TestCase
{
    public function testStatusAndProvenanceComeFromMetadataAndMachineColumnsStayNeutral(): void
    {
        $date = CivilDate::fromYmd(2026, 12, 14);
        $outcome = PrayerTimesCalculator::default()->calculateWithMetadata(
            Coordinates::fromDegrees(3.1390, 101.6869),
            $date,
            CalculationMethod::JAKIM->defaultParameters(),
        );
        $meta = $outcome->toArray()['metadata'];
        $formatter = new class implements FormatsLabels {
            public function locale(): LocaleId { return LocaleId::fromString('ar'); }
            public function direction(): string { return 'rtl'; }
            public function number(int|float $value): string { return (string) $value; }
            public function label(string $domain, string $key): string { return 'ال' . $key; }
        };
        $context = LocalDateContext::fromZone('Asia/Kuala_Lumpur', $date);

        $csv = CsvWriter::default()->with($formatter)->write($date, [$outcome], $context);
        $lines = explode("\n", trim($csv));

        self::assertStringStartsWith('date,prayer,time_utc,zone,status,warning_codes,schema_id,schema_version,source_ids,display_zone,summary', $csv);
        self::assertCount(11, explode(',', $lines[0]));
        self::assertCount(11, explode(',', $lines[1]));
        self::assertStringContainsString('2026-12-14,fajr,', $csv);
        self::assertStringContainsString(',' . $meta['status'] . ',', $lines[1]);
        self::assertStringContainsString('Asia/Kuala_Lumpur', $lines[1]);
        self::assertStringContainsString('alfalaq.prayer.outcome', $csv);
    }
}
```

- [ ] **Step 2: Implement**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Tabular;

use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;

/** CSV writer: rows derive from P1.6 outcome metadata, never from constants. */
final class CsvWriter
{
    private const HEADER = 'date,prayer,time_utc,zone,status,warning_codes,schema_id,schema_version,source_ids,display_zone,summary';

    private function __construct(private readonly ?FormatsLabels $formatter) {}

    /** Default writer without a formatter. */
    public static function default(): self
    {
        return new self(null);
    }

    /** Inject a formatter for the optional summary column only. */
    public function with(FormatsLabels $formatter): self
    {
        return new self($formatter);
    }

    /** @param list<PrayerCalculationOutcome> $outcomes One per day, in order. */
    public function write(CivilDate $date, array $outcomes, ?LocalDateContext $context = null): string
    {
        $lines = [self::HEADER];

        foreach ($outcomes as $outcome) {
            $meta = $outcome->toArray()['metadata'];
            $warnings = implode(' ', array_column($meta['warnings'], 'code'));
            $sources = implode(' ', array_column($meta['sources'], 'id'));

            foreach ($outcome->result->toArray() as $prayer => $instant) {
                $row = [
                    $date->isoformat(),
                    (string) $prayer,
                    (string) $instant,
                    'UTC',
                    $meta['status'],
                    $warnings,
                    'alfalaq.prayer.outcome',
                    '1.0',
                    $sources,
                    $context?->zone->getName() ?? '',
                ];

                // The column is always present; an absent formatter yields an
                // empty cell, never a shorter row.
                $row[] = $this->formatter?->label('prayer', (string) $prayer) ?? '';

                $lines[] = implode(',', $row);
            }
        }

        return implode("\n", $lines) . "\n";
    }
}
```

- [ ] **Step 3: Run and commit**

```bash
vendor/bin/phpunit tests/CsvWriterTest.php --no-coverage && composer stan
git add src/CsvWriter.php tests/CsvWriterTest.php
git commit -m "feat(tabular): add locale-neutral CSV writer"
```

## Task 4: Fixtures, docs, review

- [ ] **Step 1: Add the three fixtures and their validator** — each fixture is a full P1.6 envelope (`envelope`, `envelope_version`, `schema`, `schema_version`, `data`). `valid-success.json` wraps `alfalaq.prayer.timetable` data; `valid-failure.json` has a `data[0]` row with `outcome: null` and a `failure` fact and **no** `status`; `invalid-status.json` adds `status` to that failure fact. Create `tools/validate_fixtures.php` (no fixture validator ships on `main`):

```php
<?php

declare(strict_types=1);

// tools/validate_fixtures.php — checks the checked-in P1.6 wire fixtures.
$files = glob(__DIR__ . '/../tests/fixtures/*.json') ?: [];

if (count($files) !== 3) {
    fwrite(STDERR, sprintf('Expected 3 wire fixtures, found %d.', count($files)) . "\n");
    exit(1);
}

$allowedSchemas = ['alfalaq.prayer.timetable', 'alfalaq.prayer.outcome'];

foreach ($files as $file) {
    $doc = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

    foreach (['envelope', 'envelope_version', 'schema', 'schema_version', 'data'] as $key) {
        if (! array_key_exists($key, $doc)) {
            fwrite(STDERR, sprintf('%s: missing envelope key %s\n', basename($file), $key));
            exit(1);
        }
    }

    if ($doc['envelope'] !== 'alfalaq.schema-envelope' || $doc['envelope_version'] !== '1.0'
        || ! in_array($doc['schema'], $allowedSchemas, true) || ! is_array($doc['data'])) {
        fwrite(STDERR, sprintf('%s: invalid wrapper\n', basename($file)));
        exit(1);
    }

    foreach ($doc['data'] as $row) {
        // A null fact must stay null, never become an empty string.
        if (array_key_exists('outcome', $row) && $row['outcome'] === '') {
            fwrite(STDERR, sprintf('%s: null fact serialized as empty string\n', basename($file)));
            exit(1);
        }
    }

    $failure = $doc['data'][0]['failure'] ?? null;
    $hasStatus = $failure !== null && array_key_exists('status', $failure);
    $expectedInvalid = str_contains(basename($file), 'invalid');

    if ($hasStatus !== $expectedInvalid) {
        fwrite(STDERR, sprintf("%s: unexpected status key state\n", basename($file)));
        exit(1);
    }

    echo basename($file) . ": OK\n";
}
```

Run `php tools/validate_fixtures.php`; expected: two valid fixtures pass and the `invalid-status.json` case is recognised as the expected invalid fixture.
- [ ] **Step 2: Document** — README states package `0.1.0`, MIT, core `^0.6.0`, `al-falaq/locale` optional, fixed column contract, `null` serialization, named owner.
- [ ] **Step 3: Verify and review** — `composer ci` on PHP 8.2/8.3/8.4; `al-falaq-reviewer` over `origin/main...HEAD`; fix findings. Core PR 10 documents the external identity.

## Exit checks

- [ ] Columns and JSON envelope match P1.6 schemas exactly; a schedule list uses `alfalaq.prayer.timetable`, not `alfalaq.prayer.schedule`; no invented key.
- [ ] Header and every CSV row have the same 11 columns, with `summary` empty when no formatter is installed.
- [ ] An Arabic formatter never changes ISO dates, enum keys, units or statuses.
- [ ] `null` facts stay `null`; failure fixtures reject an added `status`.
- [ ] `al-falaq/locale` named by repository; no core file changed; core inventory row stays `reserved`/`external`.
