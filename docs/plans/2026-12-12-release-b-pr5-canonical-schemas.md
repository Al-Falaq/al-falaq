# Release B PR 5 — Canonical Schemas and Serializers Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans (recommended) or superpowers:subagent-driven-development to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the core P1.6 wire contract: `SchemaId`, `SerializesToSchema`, and `SchemaSerializer` (an opt-in wrapper over an unchanged `toArray()` payload), plus a checked-in JSON Schema register with valid/invalid fixtures for every §9 id, so a consumer can version and validate every public payload without a second serializer.

**Architecture:** `toArray()` stays the only payload serializer; `SchemaSerializer::wrap()` adds exactly five wrapper keys and an optional wrapper-level `display` block, never touching `data`. `SchemaId` validates `alfalaq.<domain>(.<payload>)?` plus a two-part version. Three version namespaces stay independent: wrapper `1.0`, every §9 payload `1.0`, nested `CalculationMetadata::SCHEMA_VERSION = '1.1'` (frozen). The inventory generator and its artefact flip together with the classes; the API reference becomes the documentation gate for *every* shipped identity, class and non-class alike.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies. JSON Schema draft 2020-12 documents validated by a small dependency-free test helper.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-05-release-b-pr-plan.md` (PR 5 row; dependency order `1 → {2, 3, 6} → 4 → 5 → {7, 8} → 9`; PR 5 consumes `LocalDateContext`, `CalendarManifest`, `CalculationProfile`/`ProfileRegistry`, `LocaleId`/`FormatsLabels` — all on `main`).
- Readiness brief: `docs/plans/2026-12-05-release-b-canonical-schemas-readiness.md` (acceptance fixtures in §8).
- Frozen design: `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §9, §11, §13–§14.
- Design-gate ADR: `docs/artifacts/2026-12-05-release-b-design-gate-adr.md` §3.
- Execution pattern: `docs/plans/2026-12-09-release-b-pr4-profile-registry.md` (red/green, same-commit inventory flip, doc sync, changelog, atomic commits).

**In scope:** three new core classes/interfaces, two unit test files, the JSON Schema document register with fixtures and one validation test, the inventory flip for 3 class rows + 13 schema ids + 6 wrapper keys + 3 manifest keys, the `ArchApiReferenceTest` extension, API-reference coverage for all shipped identities, integration-doc snippet + wiring assertions, docs/status/migration/changelog updates.

**Out of scope:** any change to `PrayerSchedule::toArray()` or any other existing `toArray()` shape; new warning code/status meaning/enum case/metadata schema key/golden row/runtime dependency; clock read or I/O in the domain; `Astro/` imports; changes to `CalculationMethod`, `CalculationParameters`, `CalculationProfile`, `ProfileRegistry` or calculator signatures; making existing outcome classes implement `SerializesToSchema` (they keep their current shape; consumers and a later release opt in); P2 §10 schema ids (`alfalaq.moon.sky_position`, `alfalaq.moon.conjunction`, `alfalaq.moon.moonset_diagnostics`, `alfalaq.moon.series`, `alfalaq.observation_report`, `alfalaq.magnetic_heading`, `alfalaq.batch.row`) — stay `reserved`; the docs-site npm-audit dependency work (pre-existing/unrelated, leave to a dependency PR).

**Naming note:** branch `impl/p1-6-canonical-schemas` implements PR 5 (P1.6). The old `impl/p1-6-formatter-contract` name was a historical misnomer for PR 6 (P1.1 core).

This plan is committed on `impl/p1-6-canonical-schemas` before implementation; the commit steps below apply during implementation.

## Decisions this plan locks (review before implementation)

1. **`SchemaId` is `final readonly` with a public validated constructor** taking `id` and `version` as public readonly properties, plus `__toString()` returning the id. Grammar: `/\Aalfalaq\.([a-z][a-z0-9_-]*)(?:\.([a-z][a-z0-9_-]*))?\z/` — one or two lowercase segments (a hyphen is allowed inside a segment so `alfalaq.schema-envelope` is valid; an underscore is allowed so `alfalaq.hijri.calendar_manifest` is valid). Version: `/\A[0-9]+\.[0-9]+\z/` so `1.0`/`1.1` pass and `1`, `v1.0`, `1.0.0` fail. Rejected values are escaped and bounded exactly like `LocaleId::printableTag()` so error messages stay valid ASCII/UTF-8.
2. **`SerializesToSchema` is a driven capability** (short name, no `Interface` suffix, per `Contracts/` convention): `schemaId(): SchemaId` and `toArray(): array`. It is a port; no existing class implements it in this PR.
3. **`SchemaSerializer` is `final` with `default()` and one command `wrap(SerializesToSchema, ?LocalDateContext = null): array`**. `wrap()` emits `envelope`, `envelope_version`, `schema`, `schema_version`, then `display` **only** when a context was supplied, then `data`. Key order follows the §9 JSON example. `data` is literally `$value->toArray()` — no key is added, removed or rewritten. Constants: `ENVELOPE = 'alfalaq.schema-envelope'`, `ENVELOPE_VERSION = '1.0'`.
4. **`display`** is `{zone: <IANA name>, local_date: <YYYY-MM-DD>, rollover: <enum value>}`, sourced from the `LocalDateContext` only. It can never be a payload key and never changes metadata shape.
5. **No second serializer.** Existing outcome/schedule classes keep their exact `toArray()` shapes; the docs snippet uses a small anonymous adapter so the wrapper is demonstrable without changing a shipped type.
6. **Inventory flip is 25 rows, all in the same commit as the new classes:** 3 class rows at `v0.6.0`, 13 §9 schema ids (everything at lines 319–332 except the already-shipped `alfalaq.metadata`), 6 wrapper keys, 3 manifest keys — each non-class row gets `shipped_in = 'v0.6.0'`. P2 §10 rows stay `reserved`. `alfalaq.metadata` stays shipped at `1.1` (untouched).
7. **`ArchApiReferenceTest` gains a real non-class documentation gate.** `assertReservedStatuses()` takes a fourth injectable `$documentedIdentities` set; every shipped `core` row's literal `id` must appear as a backticked span in `docs/user/api-reference.md`. `documentedClasses()` is tightened to ignore backticked names without a `\` so dotted/underscored identities never get mistaken for classes. Probes cover the new branch.
8. **Schema documents are named by their exact id**: `docs/schemas/<id>.schema.json`, `<id>.valid.json`, `<id>.invalid.json` (14 ids × 3 files = 42 JSON files). Filenames derive from the inventory id, so the test can prove "every shipped §9 id has a document" without a hand-maintained map. A top-level `x-schema-version` annotation locks each id's version (wrapper/payload `1.0`, metadata `1.1`).
9. **Fixture validation is dependency-free.** `tests/SharedKernel/SchemaDocumentsTest.php` contains a ~90-line recursive checker for the keyword subset used by our documents (`type`, `required`, `properties`, `additionalProperties`, `enum`, `const`, `pattern`, `format`, `items`, `minimum`, `maximum`, `minLength`). It asserts every valid fixture passes and every invalid fixture fails. No Composer dependency is added.
10. **Same-commit discipline:** new classes + inventory flip + API-reference rows/identity register + arch-test extension land in one commit (Task 3). No earlier commit contains a discovered-but-reserved new class.

## File structure

Create:

- `src/SharedKernel/ValueObjects/SchemaId.php`
- `src/SharedKernel/Contracts/SerializesToSchema.php`
- `src/SharedKernel/Services/SchemaSerializer.php`
- `tests/SharedKernel/SchemaIdTest.php`
- `tests/SharedKernel/SchemaSerializerTest.php`
- `tests/SharedKernel/SchemaDocumentsTest.php`
- `docs/schemas/<14 ids> × {schema,valid,invalid}.json` (42 files)
- `docs/plans/2026-12-12-release-b-pr5-canonical-schemas.md` (this plan)

Modify:

- `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated)
- `tests/ArchApiReferenceTest.php`, `tests/Wiring/CalculatorWiringTest.php`
- `docs/user/api-reference.md`, `docs/integrations.md`, `docs/README.md`
- `ARCHITECTURE.md`, `CONTEXT.md`, `AGENTS.md`, `docs/user/migration.md`
- `CHANGELOG.md`, `docs/user/changelog.md` (generated)

No file under `src/{Astro,Prayer,Qibla,Moon,Hijri}` changes. No golden row changes.

---

## Task 1: `SchemaId` value object

**Files:**
- Create: `tests/SharedKernel/SchemaIdTest.php`, `src/SharedKernel/ValueObjects/SchemaId.php`

- [ ] **Step 1: Write the failing test**

Create `tests/SharedKernel/SchemaIdTest.php` with exactly:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;
use PHPUnit\Framework\TestCase;

/**
 * Versioned schema identities: one or two lowercase segments under alfalaq.
 */
final class SchemaIdTest extends TestCase
{
    /**
     * One- and two-segment ids carry their version unchanged.
     *
     * @return void
     */
    public function testOneAndTwoSegmentIdsAreAcceptedWithVersion(): void
    {
        $one = new SchemaId('alfalaq.metadata', '1.1');
        $two = new SchemaId('alfalaq.prayer.outcome', '1.0');

        self::assertSame('alfalaq.metadata', $one->id);
        self::assertSame('1.1', $one->version);
        self::assertSame('alfalaq.prayer.outcome', (string) $two);
    }

    /**
     * Hyphenated and underscored segments are both valid lowercase segments.
     *
     * @return void
     */
    public function testHyphenatedAndUnderscoredSegmentsAreAccepted(): void
    {
        self::assertSame('alfalaq.schema-envelope', (string) new SchemaId('alfalaq.schema-envelope', '1.0'));
        self::assertSame(
            'alfalaq.hijri.calendar_manifest',
            (string) new SchemaId('alfalaq.hijri.calendar_manifest', '1.0'),
        );
    }

    /**
     * Malformed ids are rejected and the bad id is named in the error.
     *
     * @return void
     */
    public function testMalformedIdsAreRejectedByName(): void
    {
        $ids = [
            'alfalaq',
            'alfalaq.',
            'alfalaq.metadata.extra.too',
            'Alfalaq.metadata',
            'alfalaq.Metadata',
            'alfalaq.meta data',
            'other.metadata',
            '',
        ];

        foreach ($ids as $id) {
            try {
                new SchemaId($id, '1.0');
                self::fail(sprintf('expected ValidationException for id %s', $id));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('schema id', $exception->getMessage());
            }
        }
    }

    /**
     * Versions are two-part dotted numeric strings only.
     *
     * @return void
     */
    public function testMalformedVersionsAreRejected(): void
    {
        foreach (['', '1', 'v1.0', '1.0.0', '1.a', ' 1.0'] as $version) {
            try {
                new SchemaId('alfalaq.prayer.outcome', $version);
                self::fail(sprintf('expected ValidationException for version %s', $version));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('schema version', $exception->getMessage());
            }
        }
    }

    /**
     * Rejected values are escaped and bounded so error messages stay safe.
     *
     * @return void
     */
    public function testRejectedValuesAreEscapedAndBoundedInMessages(): void
    {
        try {
            new SchemaId("alfalaq.\x00" . str_repeat('x', 200), '1.0');
            self::fail('expected ValidationException');
        } catch (ValidationException $exception) {
            $message = $exception->getMessage();
            self::assertStringNotContainsString("\x00", $message);
            self::assertLessThan(220, strlen($message));
            self::assertSame(1, preg_match('//u', $message), 'error message must be valid UTF-8');
        }
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaIdTest.php
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId" not found`.

- [ ] **Step 3: Write the minimal implementation**

Create `src/SharedKernel/ValueObjects/SchemaId.php` with exactly:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Versioned identity of one canonical wire schema.
 *
 * The id is `alfalaq.<domain>(.<payload>)?` with one or two lowercase
 * segments (a hyphen or underscore may appear inside a segment), and the
 * version is a two-part dotted numeric string. The version is deliberately a
 * separate fact: schema versions are independent of the Composer version and
 * of the nested calculation-metadata version. This value object never reads
 * the clock, touches I/O or serializes anything.
 */
final readonly class SchemaId
{
    /** Supported id grammar: fixed prefix plus one or two lower-case segments. */
    private const ID_PATTERN = '/\Aalfalaq\.([a-z][a-z0-9_-]*)(?:\.([a-z][a-z0-9_-]*))?\z/';

    /** Schema versions are two-part dotted numeric strings (1.0, 1.1, ...). */
    private const VERSION_PATTERN = '/\A[0-9]+\.[0-9]+\z/';

    /** Maximum bytes of a rejected value echoed in an error message. */
    private const MESSAGE_VALUE_LIMIT = 64;

    /**
     * Bind one validated schema identity.
     *
     * @param string $id Stable `alfalaq.<domain>(.<payload>)?` identifier.
     * @param string $version Two-part schema version for this id.
     */
    public function __construct(
        public string $id,
        public string $version,
    ) {
        if (preg_match(self::ID_PATTERN, $this->id) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid schema id "%s": expected alfalaq.<domain>(.<payload>)? with lowercase segments.',
                self::printable($this->id),
            ));
        }

        if (preg_match(self::VERSION_PATTERN, $this->version) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid schema version "%s" for %s: expected <major>.<minor>.',
                self::printable($this->version),
                $this->id,
            ));
        }
    }

    /**
     * Stable schema identifier (without the version).
     *
     * @return string Validated schema id.
     */
    public function __toString(): string
    {
        return $this->id;
    }

    /**
     * Bound, escape and cap a rejected value before echoing it in an error.
     *
     * @param string $value Rejected caller input.
     * @return string Safe, bounded, valid UTF-8 representation.
     */
    private static function printable(string $value): string
    {
        $bounded = substr($value, 0, self::MESSAGE_VALUE_LIMIT);
        $escaped = (string) preg_replace('/[\x00-\x1F\x7F]/', '?', $bounded);
        $ascii = (string) preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn(array $matches): string => sprintf('\\x%02X', ord($matches[0])),
            $escaped,
        );

        return substr($ascii, 0, self::MESSAGE_VALUE_LIMIT);
    }
}
```

- [ ] **Step 4: Run the test and lint**

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaIdTest.php
composer lint
```

Expected: all 5 tests PASS and `php -l` clean. Do not commit yet — Task 3 lands the core slice atomically.

## Task 2: `SerializesToSchema` contract and `SchemaSerializer` service

**Files:**
- Create: `tests/SharedKernel/SchemaSerializerTest.php`, `src/SharedKernel/Contracts/SerializesToSchema.php`, `src/SharedKernel/Services/SchemaSerializer.php`

- [ ] **Step 1: Write the failing test**

Create `tests/SharedKernel/SchemaSerializerTest.php` with exactly:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;
use PHPUnit\Framework\TestCase;

/**
 * Opt-in envelope: five wrapper keys, optional display, untouched payload.
 */
final class SchemaSerializerTest extends TestCase
{
    /**
     * Without a context the wrapper adds exactly five keys and keeps data verbatim.
     *
     * @return void
     */
    public function testWrapAddsOnlyTheWrapperKeysAndKeepsPayloadByteForByte(): void
    {
        $payload = self::payload();
        $wrapped = SchemaSerializer::default()->wrap($payload);

        self::assertSame(
            ['envelope', 'envelope_version', 'schema', 'schema_version', 'data'],
            array_keys($wrapped),
        );
        self::assertSame('alfalaq.schema-envelope', $wrapped['envelope']);
        self::assertSame('1.0', $wrapped['envelope_version']);
        self::assertSame('alfalaq.prayer.schedule', $wrapped['schema']);
        self::assertSame('1.0', $wrapped['schema_version']);
        self::assertSame($payload->toArray(), $wrapped['data']);
        self::assertArrayNotHasKey('display', $wrapped);
    }

    /**
     * With a context, display is a wrapper key emitted outside data, all three parts together.
     *
     * @return void
     */
    public function testWrapWithContextEmitsDisplayOutsideData(): void
    {
        $context = LocalDateContext::fromZone(
            'America/New_York',
            CivilDate::fromYmd(2026, 12, 4),
            DayRollover::SUNSET,
        );
        $wrapped = SchemaSerializer::default()->wrap(self::payload(), $context);

        self::assertSame(
            ['envelope', 'envelope_version', 'schema', 'schema_version', 'display', 'data'],
            array_keys($wrapped),
        );
        self::assertSame([
            'zone' => 'America/New_York',
            'local_date' => '2026-12-04',
            'rollover' => 'sunset',
        ], $wrapped['display']);
        self::assertArrayNotHasKey('display', $wrapped['data']);
    }

    /**
     * The wrapper round-trips through JSON and puts no object on the wire.
     *
     * @return void
     */
    public function testWrapIsLosslessAndWireSafe(): void
    {
        $payload = self::payload();
        $wrapped = SchemaSerializer::default()->wrap($payload);
        $decoded = json_decode(
            json_encode($wrapped, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame($wrapped, $decoded);
        self::assertSame($payload->toArray(), $decoded['data']);

        foreach ($wrapped as $value) {
            self::assertFalse(is_object($value), 'No object may reach the wire.');
        }
    }

    /**
     * One reusable payload implementation of the driven capability.
     *
     * @return SerializesToSchema Test payload.
     */
    private static function payload(): SerializesToSchema
    {
        return new class implements SerializesToSchema {
            /**
             * Payload schema identity.
             *
             * @return SchemaId Id and version.
             */
            public function schemaId(): SchemaId
            {
                return new SchemaId('alfalaq.prayer.schedule', '1.0');
            }

            /**
             * Canonical payload.
             *
             * @return array<string, string> One ISO-8601 time.
             */
            public function toArray(): array
            {
                return ['fajr' => '2025-03-01T05:12:00+00:00'];
            }
        };
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaSerializerTest.php
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer" not found`.

- [ ] **Step 3: Write the contract and the service**

Create `src/SharedKernel/Contracts/SerializesToSchema.php` with exactly:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Driven capability for a value that publishes one canonical payload.
 *
 * `toArray()` is the only payload serializer: an opt-in wrapper must reuse it
 * verbatim and never redefine a payload key. An implementation declares the
 * schema id and version of its payload; it never reads the clock, performs
 * I/O or imports the internal Astro engine.
 */
interface SerializesToSchema
{
    /**
     * Versioned id of this payload's schema.
     *
     * @return SchemaId Stable id and payload version.
     */
    public function schemaId(): SchemaId;

    /**
     * The canonical JSON-safe payload.
     *
     * @return array<string, mixed> Payload keys owned by this value.
     */
    public function toArray(): array;
}
```

Create `src/SharedKernel/Services/SchemaSerializer.php` with exactly:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Services;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;

/**
 * Opt-in canonical envelope around an existing SerializesToSchema payload.
 *
 * The wrapper adds `envelope`, `envelope_version`, `schema`,
 * `schema_version`, an optional wrapper-level `display`, and `data` — and
 * nothing else. `data` is the untouched `toArray()` result, so no shipped
 * payload shape changes. Wrapper `1.0`, payload versions from §9 and the
 * nested metadata envelope `1.1` are three independent namespaces. The
 * service never reads the clock, performs I/O or serializes a second time.
 */
final class SchemaSerializer
{
    /** Fixed wrapper id, itself a registered §9 schema id. */
    private const ENVELOPE = 'alfalaq.schema-envelope';

    /** Wrapper format version; never a payload or metadata version. */
    private const ENVELOPE_VERSION = '1.0';

    /**
     * Default serializer: the wrapper has no configuration.
     *
     * @return self Default serializer.
     */
    public static function default(): self
    {
        return new self();
    }

    /**
     * Wrap one payload in the canonical envelope.
     *
     * `display` appears only when a LocalDateContext was supplied; it carries
     * the context's zone, local date and DayRollover value together and is
     * never written inside `data`.
     *
     * @param SerializesToSchema $value Value whose `toArray()` owns the payload.
     * @param LocalDateContext|null $localContext Caller's civil-time context, or null.
     * @return array<string, mixed> Canonical envelope.
     */
    public function wrap(SerializesToSchema $value, ?LocalDateContext $localContext = null): array
    {
        $schemaId = $value->schemaId();
        $wrapped = [
            'envelope' => self::ENVELOPE,
            'envelope_version' => self::ENVELOPE_VERSION,
            'schema' => $schemaId->id,
            'schema_version' => $schemaId->version,
        ];

        if ($localContext !== null) {
            $wrapped['display'] = [
                'zone' => $localContext->zone->getName(),
                'local_date' => $localContext->localDate->isoformat(),
                'rollover' => $localContext->rollover->value,
            ];
        }

        $wrapped['data'] = $value->toArray();

        return $wrapped;
    }
}
```

- [ ] **Step 4: Run the tests and lint**

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaSerializerTest.php tests/SharedKernel/SchemaIdTest.php
composer lint
```

Expected: all 8 tests PASS. Run `composer cs-fix` if PER formatting objects; re-run until clean. Do not commit yet.

## Task 3: Flip the inventory, extend the arch gate, document the surface, commit the core slice

**Files:**
- Modify: `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated), `tests/ArchApiReferenceTest.php`, `docs/user/api-reference.md`, `ARCHITECTURE.md`, `CONTEXT.md`, `AGENTS.md`, `docs/README.md`

- [ ] **Step 1: Flip this PR's reserved inventory rows in the generator**

In `tools/generate_api_inventory.php`:

(a) Extend `$shippedClasses` (after the `ProfileRegistry` entry, line 416) with:

```php
            'SchemaId' => 'v0.6.0',
            'SerializesToSchema' => 'v0.6.0',
            'SchemaSerializer' => 'v0.6.0',
```

(b) Extend `$shippedNotes` (after the `ProfileRegistry` entry, line 432) with:

```php
            'SchemaId' => 'Shipped by P1.6 (PR 5); versioned canonical schema identity.',
            'SerializesToSchema' => 'Shipped by P1.6 (PR 5); driven payload-serialization capability.',
            'SchemaSerializer' => 'Shipped by P1.6 (PR 5); opt-in canonical envelope wrapper.',
```

(c) In `schemaRows()` (lines 318–340), change the status from `reserved` to `shipped` on exactly these 13 rows, leaving `alfalaq.metadata` (already `shipped` at `1.1`) and all seven `P2 §10` rows untouched:

```php
            ['alfalaq.schema-envelope', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.prayer.schedule', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.prayer.outcome', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.prayer.timetable', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.qibla.outcome', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.moon.geometry', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.moon.evaluation', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.hijri.date', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.hijri.outcome', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.hijri.calendar_manifest', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.profile', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.local_context', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.formatted_labels', '1.0', 'shipped', 'P1 §9'],
```

(d) Replace lines 507–510 (wrapper keys) with these shipped rows (note the 10th `shippedIn` argument):

```php
        foreach (['envelope', 'envelope_version', 'schema', 'schema_version', 'data'] as $key) {
            $add('schema_key.' . $key, 'schema_key', 'shipped', 'core', 'P1 §9 / P1 §11', '1.0', 'Wrapper-level key; never a payload key.', true, true, 'v0.6.0');
        }
        $add('schema_key.display', 'schema_key', 'shipped', 'core', 'P1 §8–§9 / P1 §11', '1.0', 'Optional display wrapper block; never a payload key.', true, true, 'v0.6.0');
```

Leave `schema_key.qibla.diagnostics` (line 512) `reserved` — it belongs to P2 §6/§10.

(e) Replace the three manifest-key rows (lines 513–515) with:

```php
        $add('manifest_key.dataset_id', 'schema_key', 'shipped', 'core', 'P1 §6 / P1 §11', '1.1', 'Additive manifest key; consumers ignore unknown keys.', true, true, 'v0.6.0');
        $add('manifest_key.effective_date', 'schema_key', 'shipped', 'core', 'P1 §6 / P1 §11', '1.1', 'Additive manifest key; consumers ignore unknown keys.', true, true, 'v0.6.0');
        $add('manifest_key.revision', 'schema_key', 'shipped', 'core', 'P1 §6 / P1 §11', '1.1', 'Derived from the dataset id; never an independent revision.', true, true, 'v0.6.0');
```

- [ ] **Step 2: Regenerate the inventory and check it**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: `Wrote public API inventory: docs/artifacts/public-api-inventory.json`, then `Public API inventory is current: ...`. The three classes carry `first_version: "v0.6.0"` / `status: "shipped"`; the 13 schemas and 9 new keys are `shipped` with `shipped_in: "v0.6.0"` (schema ids keep their `1.0` as `shipped_in` through the `schemas()`/`reserved()` path — that is expected and consistent with `alfalaq.metadata`'s `1.1`); `alfalaq.metadata` is unchanged; all P2 §10 rows remain `reserved`.

- [ ] **Step 3: Extend `ArchApiReferenceTest` to gate non-class identities**

In `tests/ArchApiReferenceTest.php`:

(a) Tighten `documentedClasses()` (line 236) so dotted/underscored identities are not mistaken for classes:

```php
            foreach ($matches[1] as $name) {
                // Only namespace-qualified names document a class here;
                // dotted/underscored identity ids live in a separate table.
                if (str_contains($name, '\\')) {
                    $documented[$name] = true;
                }
            }
```

(b) Add this method immediately after `documentedClasses()`:

```php
    /**
     * Backticked identities in the reference, including non-class rows.
     *
     * @param string $reference Full text of the reference page.
     * @return array<string, true> Literal identities as keys.
     */
    private static function documentedIdentities(string $reference): array
    {
        preg_match_all('/`([^`\r\n]+)`/', $reference, $matches);
        $identities = [];

        foreach ($matches[1] as $identity) {
            $identities[$identity] = true;
        }

        return $identities;
    }
```

(c) Extend the `assertReservedStatuses()` signature (line 327) with a fourth parameter and replace its documentation block:

```php
    /**
     * Assert that every reserved row carries its register's status.
     *
     * Class rows are checked against discovery and the API reference; every
     * other shipped core row must have its literal id documented in the
     * reference too, so a non-class identity cannot flip to shipped silently.
     * External-scope rows stay reserved. Discovery and documentation are
     * injectable so synthetic probes can exercise every branch.
     *
     * @param list<array<string, mixed>> $rows Reserved identifier rows.
     * @param list<string> $discovered Fully-qualified class names found by discovery.
     * @param array<string, true> $documented Namespace-relative documented class names.
     * @param array<string, true> $documentedIdentities Literal documented identities.
     * @return void
     */
    private static function assertReservedStatuses(
        array $rows,
        array $discovered,
        array $documented,
        array $documentedIdentities = [],
    ): void {
```

(d) Replace the documentation check at lines 355–361 with:

```php
            if ($kind === 'class' && $status === 'shipped') {
                self::assertArrayHasKey(
                    substr($classId, strlen(self::PREFIX)),
                    $documented,
                    sprintf('Shipped reserved class %s is missing from the API reference.', $classId),
                );
            } elseif ($status === 'shipped') {
                self::assertArrayHasKey(
                    $id,
                    $documentedIdentities,
                    sprintf('Shipped reserved identity %s is missing from the API reference.', $id),
                );
            }
```

(e) Update the call in `testReservedIdentifiersFollowTheirRegisterStatus()` (line 70):

```php
        self::assertReservedStatuses(
            $rows,
            self::publicClasses(),
            self::documentedClasses($reference),
            self::documentedIdentities($reference),
        );
```

(f) In `testReservedRuleChecksNonClassKinds()` (line 108), pass the identity so the still-valid register-owned row passes:

```php
        self::assertReservedStatuses(
            [self::reservedRow('alfalaq.metadata', 'schema_id', 'shipped', 'core')],
            [],
            [],
            ['alfalaq.metadata' => true],
        );
```

(g) Add this probe immediately after `testReservedRuleChecksNonClassKinds()`:

```php
    /**
     * Probe: a shipped non-class identity without a reference entry fails.
     */
    public function testReservedRuleDetectsUndocumentedShippedIdentity(): void
    {
        self::assertRuleFails(
            [self::reservedRow('alfalaq.probe.schema', 'schema_id', 'shipped', 'core')],
            [],
            [],
        );
    }
```

- [ ] **Step 4: Add the three class rows and the identity register to the API reference**

In `docs/user/api-reference.md`, insert these rows after the `LocaleId` row (line 24) in the SharedKernel table:

```markdown
| `SharedKernel\ValueObjects\SchemaId` | `new SchemaId(string $id, string $version)` — `alfalaq.<domain>(.<payload>)?` (one or two lowercase segments, hyphen/underscore allowed) plus a two-part dotted version; rejects malformed input with `ValidationException`; public `id`, `version`; `__toString()` returns the id |
| `SharedKernel\Contracts\SerializesToSchema` | Driven capability: `schemaId(): SchemaId`, `toArray(): array` — `toArray()` is the only payload serializer; a wrapper never redefines payload keys |
| `SharedKernel\Services\SchemaSerializer` | `default(): self`; `wrap(SerializesToSchema $value, ?LocalDateContext $localContext = null): array` — adds `envelope` (`alfalaq.schema-envelope`), `envelope_version` (`1.0`), `schema`, `schema_version`, optional wrapper-level `display` (`zone`, `local_date`, `rollover` together, only with a context) and `data` (the untouched `toArray()` result); no clock, no I/O |
```

Insert this new section immediately before `## What not to touch` (line 158). It lists every shipped identity (the 79 ids below); those with a `\` are also documented in the class tables above. The `assertReservedStatuses()` extension in Task 3 Step 3 enforces coverage of this table.

```markdown
## Wire contract and identity register

Every shipped identity in `docs/artifacts/public-api-inventory.json` is listed
here; `composer arch` fails when a shipped row is missing. Schema versions are
independent of the Composer version. Unknown keys are ignored by consumers: an
additive payload key is a minor schema bump; removal, rename, unit or meaning
change is a major bump with an ADR. See [Canonical schemas](../schemas/) for
the checked-in JSON Schema documents and fixtures.

| Kind | Identity | Notes |
| --- | --- | --- |
| class | `CalculationProfile` | immutable named policy identity |
| class | `CalendarManifest` | immutable dataset descriptor |
| class | `CalendarRegistry` | keyed calendar lookup |
| class | `DayRollover` | civil-day boundary enum |
| class | `FormatsLabels` | key-based presentation port |
| class | `LocalDateContext` | caller civil-time context |
| class | `LocalTimeDisambiguation` | gap/fold policy enum |
| class | `LocalWallTime` | caller wall clock |
| class | `LocaleId` | restricted BCP 47 identity |
| class | `MonthStartTable` | inert month-start data port |
| class | `MonthStartTableCalendar` | validating table adapter |
| class | `ProfileRegistry` | keyed profile lookup |
| class | `ResolvesIanaZone` | stateless zone resolver |
| class | `SchemaId` | versioned canonical schema identity |
| class | `SchemaSerializer` | opt-in envelope wrapper |
| class | `SerializesToSchema` | driven payload capability |
| schema_id | `alfalaq.formatted_labels` | payload 1.0 |
| schema_id | `alfalaq.hijri.calendar_manifest` | payload 1.0 |
| schema_id | `alfalaq.hijri.date` | payload 1.0 |
| schema_id | `alfalaq.hijri.outcome` | payload 1.0 |
| schema_id | `alfalaq.local_context` | payload 1.0 |
| schema_id | `alfalaq.metadata` | common metadata envelope 1.1 (frozen) |
| schema_id | `alfalaq.moon.evaluation` | payload 1.0 |
| schema_id | `alfalaq.moon.geometry` | payload 1.0 |
| schema_id | `alfalaq.prayer.outcome` | payload 1.0 |
| schema_id | `alfalaq.prayer.schedule` | payload 1.0 |
| schema_id | `alfalaq.prayer.timetable` | payload 1.0 |
| schema_id | `alfalaq.profile` | payload 1.0 |
| schema_id | `alfalaq.qibla.outcome` | payload 1.0 |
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
| schema_key | `schema_key.data` | wrapper key |
| schema_key | `schema_key.display` | wrapper key |
| schema_key | `schema_key.envelope` | wrapper key |
| schema_key | `schema_key.envelope_version` | wrapper key |
| schema_key | `schema_key.schema` | wrapper key |
| schema_key | `schema_key.schema_version` | wrapper key |
| calendar_key | `uqu` | generated table key |
| warning_code | `warning_codes.frozen` | eight frozen codes |
```

- [ ] **Step 5: Update architecture and status docs**

In `ARCHITECTURE.md`:
- In the `src/SharedKernel/` bullet (around line 118), change `(`LocalDateContext`, `LocalWallTime`, `LocaleId`)` to `(`LocalDateContext`, `LocalWallTime`, `LocaleId`, `SchemaId`)`, change `` `Contracts/` (`DomainException`, `IdentifiesCalculationSource`, `` to `` `Contracts/` (`DomainException`, `IdentifiesCalculationSource`, `SerializesToSchema`, ``, and append after the `FormatsLabels` clause: `, and a new `Services/` role (`SchemaSerializer`, the opt-in envelope wrapper)`.
- Do not touch any other bullet; no new Service exception is needed because `SchemaSerializer` follows the normal `default()` + one-command shape.

In `CONTEXT.md`, replace the whole block from `On the `0.6.0` line P1.2 civil-time types,` through `P2.x configurable models, observation reports, magnetic model and caches.` with exactly:

```markdown
On the `0.6.0` line P1.2 civil-time types, the P1.3
calendar manifest, `MonthStartTable` port, `MonthStartTableCalendar` adapter,
`CalendarRegistry`, the P1.1 core contract (`LocaleId`, `FormatsLabels`),
the P1.4 profile registry (`CalculationProfile`, `ProfileRegistry`), and the
P1.6 canonical schema core (`SchemaId`, `SerializesToSchema`,
`SchemaSerializer`) have landed. Still deferred:
P1.1 edge formatter package and
P2.x configurable models, observation reports, magnetic model and caches.
```

In `AGENTS.md`, replace the whole block from `Release B is in progress: P1.2 added the` through `contract: `docs/validation.md`.` with exactly:

```markdown
Release B is in progress: P1.2 added the
opt-in civil-time types (`LocalDateContext`, `LocalWallTime`, `DayRollover`,
`LocalTimeDisambiguation`), P1.3 added the calendar manifest, `MonthStartTable`
port, `MonthStartTableCalendar` adapter and `CalendarRegistry`, P1.1 added
`LocaleId` and `FormatsLabels`, P1.4 added the profile registry
(`CalculationProfile`, `ProfileRegistry`), and P1.6 added the canonical schema
core (`SchemaId`, `SerializesToSchema`, `SchemaSerializer`) with an opt-in
wrapper on the `0.6.0` line; the rest of P1
and the remaining P2 programme stay deferred. Canonical facts: `docs/applicability.md`; validation
contract: `docs/validation.md`.
```

In `docs/README.md` line 48, replace the sentence `The remaining P1 workstreams are pending.` with:

```text
P1.6 canonical schema core (`SchemaId`, `SerializesToSchema`,
`SchemaSerializer`) has landed; its plan is [P1.6 core plan](plans/2026-12-12-release-b-pr5-canonical-schemas.md).
The remaining P1 workstreams are pending.
```

Make no other change to that row.

- [ ] **Step 6: Commit the whole core slice, then check the gate at this commit**

```bash
git add src/SharedKernel/ValueObjects/SchemaId.php tests/SharedKernel/SchemaIdTest.php src/SharedKernel/Contracts/SerializesToSchema.php src/SharedKernel/Services/SchemaSerializer.php tests/SharedKernel/SchemaSerializerTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json tests/ArchApiReferenceTest.php docs/user/api-reference.md ARCHITECTURE.md CONTEXT.md AGENTS.md docs/README.md
git commit -m "feat(shared-kernel): add canonical schemas and serializers"
composer arch
composer api-inventory:check
```

Expected: `composer arch` green — all three new classes discovered, shipped and documented; all 79 shipped identities documented, including the 25 flipped in this commit. No earlier commit contains a discovered-but-reserved new class.

## Task 4: JSON Schema documents, fixtures and the validation test

**Files:**
- Create: `tests/SharedKernel/SchemaDocumentsTest.php` and 42 files under `docs/schemas/`

- [ ] **Step 1: Write the failing validation test**

Create `tests/SharedKernel/SchemaDocumentsTest.php` with exactly this content. It derives every required filename from the checked-in inventory, so adding a shipped §9 id without a document fails the build.

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use PHPUnit\Framework\TestCase;

/**
 * Checked-in JSON Schema documents and their valid/invalid fixtures.
 */
final class SchemaDocumentsTest extends TestCase
{
    /**
     * Every shipped §9 schema id has a document and both fixtures.
     *
     * @return void
     */
    public function testEveryShippedSchemaIdHasADocumentAndFixtures(): void
    {
        foreach (self::shippedIds() as $id) {
            foreach (['schema', 'valid', 'invalid'] as $suffix) {
                self::assertFileExists(self::path($id, $suffix), sprintf('Missing %s fixture for %s.', $suffix, $id));
            }

            $document = self::decode($id, 'schema');
            self::assertSame('https://json-schema.org/draft/2020-12/schema', $document['$schema'] ?? null);
            self::assertSame($id, $document['$id'] ?? null);
            self::assertIsArray($document['properties'] ?? null, sprintf('%s must declare properties.', $id));
        }

        self::assertGreaterThanOrEqual(14, count(self::shippedIds()));
    }

    /**
     * Valid fixtures validate; invalid fixtures fail for a named reason.
     *
     * @return void
     */
    public function testValidFixturesValidateAndInvalidOnesFail(): void
    {
        foreach (self::shippedIds() as $id) {
            self::assertNull(self::validate(self::decode($id, 'valid'), self::decode($id, 'schema'), $id), sprintf('%s valid fixture must pass.', $id));
            self::assertNotNull(self::validate(self::decode($id, 'invalid'), self::decode($id, 'schema'), $id), sprintf('%s invalid fixture must fail.', $id));
        }
    }

    /**
     * The three version namespaces stay independent.
     *
     * @return void
     */
    public function testSchemaVersionsStayIndependent(): void
    {
        self::assertSame('1.0', self::decode('alfalaq.schema-envelope', 'schema')['x-schema-version'] ?? null);
        self::assertSame('1.1', self::decode('alfalaq.metadata', 'schema')['x-schema-version'] ?? null);

        foreach (self::shippedIds() as $id) {
            if ($id !== 'alfalaq.metadata') {
                self::assertSame('1.0', self::decode($id, 'schema')['x-schema-version'] ?? null, sprintf('%s payload must start at 1.0.', $id));
            }
        }
    }

    /**
     * Shipped schema ids from the generated inventory.
     *
     * @return list<string> Sorted shipped schema ids.
     */
    private static function shippedIds(): array
    {
        $inventory = json_decode(
            (string) file_get_contents(dirname(__DIR__, 2) . '/docs/artifacts/public-api-inventory.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $ids = [];

        foreach ($inventory['schemas'] as $row) {
            if ($row['status'] === 'shipped') {
                $ids[] = (string) $row['id'];
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * Absolute path of one checked-in JSON file.
     *
     * @param string $id Schema id.
     * @param string $suffix schema, valid or invalid.
     * @return string Absolute file path.
     */
    private static function path(string $id, string $suffix): string
    {
        return dirname(__DIR__, 2) . '/docs/schemas/' . $id . '.' . $suffix . '.json';
    }

    /**
     * Decode one checked-in JSON file.
     *
     * @param string $id Schema id.
     * @param string $suffix schema, valid or invalid.
     * @return array<string, mixed> Decoded document.
     */
    private static function decode(string $id, string $suffix): array
    {
        $decoded = json_decode((string) file_get_contents(self::path($id, $suffix)), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * Validate one value against the keyword subset used by our documents.
     *
     * @param mixed $value Candidate value.
     * @param array<string, mixed> $schema Schema document or sub-schema.
     * @param string $path Current path for error messages.
     * @return string|null Failure reason, or null when valid.
     */
    private static function validate(mixed $value, array $schema, string $path): ?string
    {
        $types = isset($schema['type'])
            ? (is_array($schema['type']) ? $schema['type'] : [$schema['type']])
            : [];

        if ($types !== [] && ! self::matchesType($value, $types)) {
            return sprintf('%s: expected %s, got %s', $path, implode('|', $types), get_debug_type($value));
        }

        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return sprintf('%s: const mismatch', $path);
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return sprintf('%s: value outside enum', $path);
        }

        if (is_string($value)) {
            if (isset($schema['pattern']) && preg_match((string) $schema['pattern'], $value) !== 1) {
                return sprintf('%s: pattern mismatch', $path);
            }

            if (isset($schema['minLength']) && strlen($value) < $schema['minLength']) {
                return sprintf('%s: too short', $path);
            }

            if (isset($schema['format'])) {
                $format = match ($schema['format']) {
                    'date-time' => '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\+00:00|Z)$/',
                    'date' => '/^\d{4}-\d{2}-\d{2}$/',
                    default => null,
                };

                if ($format !== null && preg_match($format, $value) !== 1) {
                    return sprintf('%s: bad %s format', $path, $schema['format']);
                }
            }
        }

        if (is_int($value) || is_float($value)) {
            if (isset($schema['minimum']) && $value < $schema['minimum']) {
                return sprintf('%s: below minimum', $path);
            }

            if (isset($schema['maximum']) && $value > $schema['maximum']) {
                return sprintf('%s: above maximum', $path);
            }
        }

        if (is_array($value)) {
            foreach ($schema['required'] ?? [] as $key) {
                if (! array_key_exists($key, $value)) {
                    return sprintf('%s.%s: required key missing', $path, $key);
                }
            }

            foreach ($value as $key => $item) {
                if (isset($schema['properties'][$key])) {
                    $failure = self::validate($item, $schema['properties'][$key], $path . '.' . $key);

                    if ($failure !== null) {
                        return $failure;
                    }
                } elseif (($schema['additionalProperties'] ?? true) === false) {
                    return sprintf('%s.%s: additional key', $path, $key);
                }
            }

            if (isset($schema['items'])) {
                foreach ($value as $index => $item) {
                    $failure = self::validate($item, $schema['items'], $path . '[' . $index . ']');

                    if ($failure !== null) {
                        return $failure;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Whether a decoded JSON value matches one of the declared types.
     *
     * @param mixed $value Candidate value.
     * @param list<string> $types Declared JSON Schema types.
     * @return bool True on a type match.
     */
    private static function matchesType(mixed $value, array $types): bool
    {
        foreach ($types as $type) {
            $match = match ($type) {
                'object' => is_array($value) && ! array_is_list($value),
                'array' => is_array($value) && array_is_list($value),
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'null' => $value === null,
                default => false,
            };

            if ($match) {
                return true;
            }
        }

        return false;
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php
```

Expected: FAIL — no JSON files (the `assertFileExists` calls fail).

- [ ] **Step 3: Write the 14 schema documents**

Create these files under `docs/schemas/`. Every document uses draft 2020-12, an `x-schema-version` annotation, and only the keywords the validator supports. `type: ["string", "null"]` expresses a nullable fact that must still be present.

`alfalaq.schema-envelope.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.schema-envelope",
  "title": "al-falaq canonical envelope",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["envelope", "envelope_version", "schema", "schema_version", "data"],
  "additionalProperties": false,
  "properties": {
    "envelope": { "const": "alfalaq.schema-envelope" },
    "envelope_version": { "const": "1.0" },
    "schema": { "type": "string", "pattern": "^alfalaq\\." },
    "schema_version": { "type": "string", "pattern": "^[0-9]+\\.[0-9]+$" },
    "display": {
      "type": "object",
      "required": ["zone", "local_date", "rollover"],
      "additionalProperties": false,
      "properties": {
        "zone": { "type": "string", "minLength": 1 },
        "local_date": { "type": "string", "format": "date" },
        "rollover": { "enum": ["midnight", "sunset", "fajr"] }
      }
    },
    "data": { "type": "object" }
  }
}
```

`alfalaq.metadata.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.metadata",
  "title": "al-falaq common calculation metadata envelope 1.1",
  "x-schema-version": "1.1",
  "type": "object",
  "required": ["schema_version", "context", "status", "library_version", "warnings", "sources", "applicability"],
  "properties": {
    "schema_version": { "const": "1.1" },
    "context": { "enum": ["prayer", "qibla", "moon", "hijri"] },
    "status": { "enum": ["complete", "extrapolated", "fallback_applied", "indeterminate", "decision_required"] },
    "library_version": { "type": "string" },
    "warnings": { "type": "array", "items": { "type": "object" } },
    "sources": { "type": "array", "items": { "type": "object" } },
    "applicability": { "type": ["object", "null"] }
  }
}
```

`alfalaq.prayer.schedule.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.prayer.schedule",
  "title": "al-falaq prayer schedule payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["imsak", "fajr", "sunrise", "syuruk", "ishraq", "dhuha", "dhuhr", "asr", "maghrib", "isha"],
  "additionalProperties": false,
  "properties": {
    "imsak": { "type": "string", "format": "date-time" },
    "fajr": { "type": "string", "format": "date-time" },
    "sunrise": { "type": "string", "format": "date-time" },
    "syuruk": { "type": "string", "format": "date-time" },
    "ishraq": { "type": "string", "format": "date-time" },
    "dhuha": { "type": "string", "format": "date-time" },
    "dhuhr": { "type": "string", "format": "date-time" },
    "asr": { "type": "string", "format": "date-time" },
    "maghrib": { "type": "string", "format": "date-time" },
    "isha": { "type": "string", "format": "date-time" }
  }
}
```

`alfalaq.prayer.outcome.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.prayer.outcome",
  "title": "al-falaq prayer outcome payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["result", "metadata"],
  "additionalProperties": false,
  "properties": {
    "result": { "type": "object" },
    "metadata": { "type": "object" }
  }
}
```

`alfalaq.prayer.timetable.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.prayer.timetable",
  "title": "al-falaq monthly timetable payload",
  "x-schema-version": "1.0",
  "type": "array",
  "items": { "type": "object" }
}
```

`alfalaq.qibla.outcome.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.qibla.outcome",
  "title": "al-falaq Qibla outcome payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["result", "metadata"],
  "additionalProperties": false,
  "properties": {
    "result": {
      "type": "object",
      "required": ["direction_degrees", "distance_km"],
      "additionalProperties": false,
      "properties": {
        "direction_degrees": { "type": "number", "minimum": 0, "maximum": 360 },
        "distance_km": { "type": "number", "minimum": 0 }
      }
    },
    "metadata": { "type": "object" }
  }
}
```

`alfalaq.moon.geometry.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.moon.geometry",
  "title": "al-falaq crescent geometry payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["sun_altitude_degrees", "moon_altitude_degrees", "elongation_degrees", "moon_age_hours", "lag_minutes", "delta_azimuth_degrees", "illuminated_fraction", "arcv_geocentric_degrees", "width_arcminutes", "age_at_moonset_hours"],
  "additionalProperties": false,
  "properties": {
    "sun_altitude_degrees": { "type": "number" },
    "moon_altitude_degrees": { "type": "number" },
    "elongation_degrees": { "type": "number", "minimum": 0 },
    "moon_age_hours": { "type": "number", "minimum": 0 },
    "lag_minutes": { "type": ["number", "null"] },
    "delta_azimuth_degrees": { "type": "number" },
    "illuminated_fraction": { "type": "number", "minimum": 0, "maximum": 1 },
    "arcv_geocentric_degrees": { "type": "number", "minimum": 0 },
    "width_arcminutes": { "type": "number", "minimum": 0 },
    "age_at_moonset_hours": { "type": ["number", "null"] }
  }
}
```

`alfalaq.moon.evaluation.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.moon.evaluation",
  "title": "al-falaq crescent evaluation payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["geometry", "verdicts", "metadata"],
  "additionalProperties": false,
  "properties": {
    "geometry": { "type": "object" },
    "verdicts": {
      "type": "object",
      "required": ["yallop", "odeh", "mabims1992", "neomabims2021"],
      "properties": {
        "yallop": { "type": "object" },
        "odeh": { "type": "object" },
        "mabims1992": { "type": "object" },
        "neomabims2021": { "type": "object" }
      }
    },
    "metadata": { "type": "object" }
  }
}
```

`alfalaq.hijri.date.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.hijri.date",
  "title": "al-falaq Hijri date payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["year", "month", "day", "iso"],
  "additionalProperties": false,
  "properties": {
    "year": { "type": "integer", "minimum": 1 },
    "month": { "type": "integer", "minimum": 1, "maximum": 12 },
    "day": { "type": "integer", "minimum": 1, "maximum": 30 },
    "iso": { "type": "string", "format": "date" }
  }
}
```

`alfalaq.hijri.outcome.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.hijri.outcome",
  "title": "al-falaq Hijri outcome payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["result", "metadata"],
  "additionalProperties": false,
  "properties": {
    "result": {
      "type": "object",
      "required": ["year", "month", "day", "iso"],
      "properties": {
        "year": { "type": "integer", "minimum": 1 },
        "month": { "type": "integer", "minimum": 1, "maximum": 12 },
        "day": { "type": "integer", "minimum": 1, "maximum": 30 },
        "iso": { "type": "string", "format": "date" }
      }
    },
    "metadata": { "type": "object" }
  }
}
```

`alfalaq.hijri.calendar_manifest.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.hijri.calendar_manifest",
  "title": "al-falaq Hijri calendar manifest payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["dataset_id", "provenance", "effective_date", "revision"],
  "properties": {
    "dataset_id": { "type": "string", "pattern": "^hijri\\.dataset\\." },
    "provenance": { "type": "object" },
    "effective_date": { "type": ["string", "null"], "format": "date" },
    "revision": { "type": "integer", "minimum": 1 }
  }
}
```

`alfalaq.profile.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.profile",
  "title": "al-falaq calculation profile payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["id", "parameters", "authority", "country", "language", "source", "version", "effective_date", "revision"],
  "properties": {
    "id": { "type": "string", "pattern": "^prayer\\.profile\\." },
    "parameters": { "type": "object" },
    "authority": { "type": ["string", "null"] },
    "country": { "type": ["string", "null"] },
    "language": { "type": ["string", "null"] },
    "source": { "type": ["string", "null"] },
    "version": { "type": ["string", "null"] },
    "effective_date": { "type": ["string", "null"], "format": "date" },
    "revision": { "type": ["integer", "null"], "minimum": 1 }
  }
}
```

`alfalaq.local_context.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.local_context",
  "title": "al-falaq caller local-date context payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["zone", "local_date", "rollover"],
  "additionalProperties": false,
  "properties": {
    "zone": { "type": "string", "minLength": 1 },
    "local_date": { "type": "string", "format": "date" },
    "rollover": { "enum": ["midnight", "sunset", "fajr"] }
  }
}
```

`alfalaq.formatted_labels.schema.json`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "alfalaq.formatted_labels",
  "title": "al-falaq locale-neutral formatted labels payload",
  "x-schema-version": "1.0",
  "type": "object",
  "required": ["locale", "direction", "labels"],
  "properties": {
    "locale": { "type": "string", "minLength": 1 },
    "direction": { "enum": ["ltr", "rtl"] },
    "labels": { "type": "object" }
  }
}
```

- [ ] **Step 4: Write the 28 fixtures**

Every `.valid.json` must satisfy its document; every `.invalid.json` must violate exactly one documented rule. Write these files (shown compactly; each is a complete JSON document):

| File | Contents |
| --- | --- |
| `alfalaq.schema-envelope.valid.json` | `{"envelope":"alfalaq.schema-envelope","envelope_version":"1.0","schema":"alfalaq.prayer.schedule","schema_version":"1.0","display":{"zone":"America/New_York","local_date":"2026-12-04","rollover":"midnight"},"data":{"fajr":"2025-03-01T05:12:00+00:00"}}` |
| `alfalaq.schema-envelope.invalid.json` | `{"envelope":"alfalaq.schema-envelope","envelope_version":"1.0","schema":"alfalaq.prayer.schedule","schema_version":"1.0","display":{"zone":"UTC","local_date":"2026-12-04"},"data":{}}` (display missing `rollover`) |
| `alfalaq.metadata.valid.json` | `{"schema_version":"1.1","context":"prayer","status":"complete","library_version":"0.5.0","warnings":[],"sources":[],"applicability":null}` (nullable key present) |
| `alfalaq.metadata.invalid.json` | `{"schema_version":"1.0","context":"prayer","status":"complete","library_version":"0.5.0","warnings":[],"sources":[],"applicability":null}` (wrong nested version) |
| `alfalaq.prayer.schedule.valid.json` | all ten keys from the document set to distinct `2025-03-01T..:..:..+00:00` strings |
| `alfalaq.prayer.schedule.invalid.json` | same, but without `isha` |
| `alfalaq.prayer.outcome.valid.json` | `{"result":{"fajr":"2025-03-01T05:12:00+00:00"},"metadata":{}}` |
| `alfalaq.prayer.outcome.invalid.json` | `{"result":{}}` (missing metadata) |
| `alfalaq.prayer.timetable.valid.json` | `[{"fajr":"2025-03-01T05:12:00+00:00"},{"fajr":"2025-03-02T05:11:00+00:00"}]` |
| `alfalaq.prayer.timetable.invalid.json` | `["not-an-object"]` |
| `alfalaq.qibla.outcome.valid.json` | `{"result":{"direction_degrees":292.4,"distance_km":2134.6},"metadata":{}}` |
| `alfalaq.qibla.outcome.invalid.json` | `{"result":{"direction_degrees":400.0,"distance_km":2134.6},"metadata":{}}` |
| `alfalaq.moon.geometry.valid.json` | ten keys with numeric values and `lag_minutes: null`, `age_at_moonset_hours: null` |
| `alfalaq.moon.geometry.invalid.json` | same but `illuminated_fraction: 1.4` |
| `alfalaq.moon.evaluation.valid.json` | `{"geometry":{},"verdicts":{"yallop":{},"odeh":{},"mabims1992":{},"neomabims2021":{}},"metadata":{}}` |
| `alfalaq.moon.evaluation.invalid.json` | same but verdicts missing `neomabims2021` |
| `alfalaq.hijri.date.valid.json` | `{"year":1446,"month":9,"day":1,"iso":"1446-09-01"}` |
| `alfalaq.hijri.date.invalid.json` | `{"year":1446,"month":13,"day":1,"iso":"1446-13-01"}` |
| `alfalaq.hijri.outcome.valid.json` | `{"result":{"year":1446,"month":9,"day":1,"iso":"1446-09-01"},"metadata":{}}` |
| `alfalaq.hijri.outcome.invalid.json` | `{"result":{"year":1446,"month":9,"day":1,"iso":"1446-09-01"}}` |
| `alfalaq.hijri.calendar_manifest.valid.json` | `{"dataset_id":"hijri.dataset.umm_al_qura.none.v1","provenance":{},"effective_date":null,"revision":1}` |
| `alfalaq.hijri.calendar_manifest.invalid.json` | same but `"revision":"1"` (string) |
| `alfalaq.profile.valid.json` | `{"id":"prayer.profile.community.example.v1","parameters":{},"authority":"Example Authority","country":null,"language":null,"source":"Example guidance","version":"1.0","effective_date":null,"revision":1}` |
| `alfalaq.profile.invalid.json` | same but without `version` |
| `alfalaq.local_context.valid.json` | `{"zone":"Asia/Kuala_Lumpur","local_date":"2026-12-04","rollover":"sunset"}` |
| `alfalaq.local_context.invalid.json` | same but `"rollover":"sunrise"` (locale-neutral enum key, unknown value) |
| `alfalaq.formatted_labels.valid.json` | `{"locale":"fa-IR","direction":"rtl","labels":{"prayer.fajr":"فجر"}}` |
| `alfalaq.formatted_labels.invalid.json` | same but `"direction":"auto"` |

- [ ] **Step 5: Run the validation test and check the docs map prerequisite**

```bash
vendor/bin/phpunit tests/SharedKernel/SchemaDocumentsTest.php
composer lint
```

Expected: all 3 tests PASS for 14 ids. If a fixture fails, fix the fixture — never weaken the schema to make it pass.

- [ ] **Step 6: Add the `docs/schemas/` map row and commit the schema slice**

In `docs/README.md`, insert this row into the Page map table after the `validation.md` row (line 32):

```markdown
| [schemas/](schemas/) | versioned JSON Schema documents and valid/invalid fixtures for every shipped §9 id | [user/integration.md](user/integration.md) |
```

```bash
git add tests/SharedKernel/SchemaDocumentsTest.php docs/schemas docs/README.md
git commit -m "test(schemas): add checked-in JSON Schema register and fixtures"
```

## Task 5: Integration-doc contract test

**Files:**
- Modify: `docs/integrations.md`, `tests/Wiring/CalculatorWiringTest.php`

- [ ] **Step 1: Add a documented schema example**

Insert this section in `docs/integrations.md` immediately before `## Output shapes (JSON)` (shown in a four-backtick fence because it contains a PHP fence):

````markdown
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
        return ['fajr' => '2025-03-01T05:12:00+00:00'];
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
for every shipped schema id live in [docs/schemas/](../schemas/).
````

Do not edit any existing snippet in this page — their output shapes are frozen.

- [ ] **Step 2: Add the section expectation**

In `tests/Wiring/CalculatorWiringTest.php`, add this entry to `SECTION_EXPECTATIONS` just before `'Clock input (edges only)'`:

```php
        'Canonical schemas' => [
            'wrapped' => 'array',
            'json' => 'string',
            'displayed' => 'array',
        ],
```

- [ ] **Step 3: Add concrete assertions to the contract test**

In `testDocumentedSnippetsRunAsWritten()`, after the `$next` assertions (around line 386), insert:

```php
        $schemas = $bySection['Canonical schemas'];
        $wrapped = $schemas['wrapped'] ?? null;
        self::assertIsArray($wrapped);
        self::assertSame(
            ['envelope', 'envelope_version', 'schema', 'schema_version', 'data'],
            array_keys($wrapped),
        );
        self::assertSame('alfalaq.schema-envelope', $wrapped['envelope']);
        self::assertSame('1.0', $wrapped['envelope_version']);
        self::assertSame('alfalaq.prayer.schedule', $wrapped['schema']);
        self::assertSame('1.0', $wrapped['schema_version']);
        self::assertSame(['fajr' => '2025-03-01T05:12:00+00:00'], $wrapped['data']);

        $json = $schemas['json'] ?? null;
        self::assertIsString($json);
        self::assertSame($wrapped, json_decode($json, true, 512, JSON_THROW_ON_ERROR));

        $displayed = $schemas['displayed'] ?? null;
        self::assertIsArray($displayed);
        self::assertSame([
            'zone' => 'America/New_York',
            'local_date' => '2026-12-04',
            'rollover' => 'midnight',
        ], $displayed['display']);
        self::assertArrayNotHasKey('display', $displayed['data']);
```

- [ ] **Step 4: Run the wiring test and commit**

```bash
vendor/bin/phpunit tests/Wiring/CalculatorWiringTest.php
git add docs/integrations.md tests/Wiring/CalculatorWiringTest.php
git commit -m "test(wiring): execute canonical schema examples from the docs"
```

Expected: all wiring tests PASS; the extracted schema snippet defines `$wrapped`, `$json` and `$displayed` with the exact wrapper shape.

## Task 6: Migration note and changelog

**Files:**
- Modify: `docs/user/migration.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] ** Step 1: Add the migration note**

In `docs/user/migration.md`, insert this section immediately before `## See also`:

```markdown
### Canonical schemas are additive (Release B)

`SchemaId`, `SerializesToSchema` and `SchemaSerializer` are new opt-in types.
No existing `toArray()` shape changes — notably the prayer schedule shape in
[Framework Integration](integration/) is byte-for-byte the same. Wrap a value
only when you need a versioned envelope; the wrapper adds `envelope`,
`envelope_version`, `schema`, `schema_version`, optional `display` and `data`,
and never rewrites a payload key. A `LocalDateContext` adds `display` at the
wrapper level only. Adding a payload key is a minor schema bump; removing,
renaming or changing a unit or meaning is a major bump with an ADR. Schema
versions are independent of the library version and of nested metadata
`1.1`.
```

- [ ] **Step 2: Add the changelog entry**

Append this bullet to the `### Added` list in `CHANGELOG.md` after the P1.4 bullet:

```markdown
- P1.6 canonical schemas and serializers (Release B, PR 5): `SchemaId`,
  `SerializesToSchema` and `SchemaSerializer` in `SharedKernel`. `toArray()`
  stays the only payload serializer; `SchemaSerializer` adds an opt-in wrapper
  (`envelope`, `envelope_version`, `schema`, `schema_version`, optional
  wrapper-level `display`, `data`) and never redefines a payload key. Every
  §9 schema id ships at `1.0`, the wrapper at `1.0`, and nested metadata stays
  `1.1`; JSON Schema documents with valid/invalid fixtures are checked in under
  `docs/schemas/`. No signature, warning code, status meaning, enum case,
  golden row, `toArray()` shape or runtime dependency changed.
```

- [ ] **Step 3: Regenerate the published changelog**

```bash
composer changelog
composer changelog:check
```

Expected: `docs/user/changelog.md` regenerated and `changelog:check` green. Never hand-edit the generated page.

- [ ] **Step 4: Commit the docs slice**

```bash
git add docs/user/migration.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs(changelog): record P1.6 canonical schemas"
```

## Task 7: Narrow gates, full gate and self-review

- [ ] **Step 1: Run the narrow gates**

```bash
composer lint
composer cs
composer stan
composer test-unit
composer arch
composer api-inventory:check
composer changelog:check
composer validate --strict
```

Expected: every command green. `composer stan` must accept the `array<string, mixed>` wrapper return and the validator's `mixed` recursion. No coverage floor is lowered.

- [ ] **Step 2: Run the full gate**

```bash
composer ci
```

Expected: green with the 95% coverage ratchet intact (lint + cs + stan + changelog:check + api-inventory:check + test). If coverage dips, add branch tests (invalid id/version, printable escape, with/without context, validator failure branches) rather than lowering the floor. No golden changes expected.

- [ ] **Step 3: Push and open the PR without the release-readiness label**

```bash
git push -u origin impl/p1-6-canonical-schemas
gh pr create --title "P1.6 canonical schemas and serializers" --body "..."
```

Do **not** add `release-readiness` — a dedicated PR will add it after approval. Leave the unrelated docs-site npm-audit build failure to a dependency PR. After opening, check PR comments/CI with `gh`, reply to and resolve valid review threads.

## Exit checks (fresh-eyes self-review)

- [ ] Design §9 covered: `SchemaId` grammar and version; `SerializesToSchema` short-name contract; `SchemaSerializer::default()` + one command; wrapper keys and order from the §9 example; three independent version namespaces (`1.0` wrapper, `1.0` payloads, `1.1` nested metadata).
- [ ] Readiness acceptance fixtures: documents + valid/invalid fixtures for all 14 shipped §9 ids; ISO-8601 UTC strings; explicit units in numeric key names; nullable facts present with `null`; locale-neutral enum keys; no internal class names on the wire; `display` only with a context and all three keys together, never inside `data`.
- [ ] Frozen constraints: no new warning code/status meaning/enum case/metadata schema key/golden row/runtime dependency; php-only runtime require; no clock read or I/O in the domain; no `Astro/` import; no change to `CalculationMethod`, `CalculationParameters`, `CalculationProfile`, `ProfileRegistry` or calculator signatures; no existing `toArray()` shape changed.
- [ ] Inventory discipline: exactly 25 rows flipped in the core-slice commit (3 classes, 13 schemas, 6 wrapper keys, 3 manifest keys); `alfalaq.metadata` untouched; P2 §10 rows still `reserved`; `composer api-inventory:check` green.
- [ ] Arch discipline: every one of the 79 shipped identities documented in the API reference; new probes cover the undocumented-identity branch; `composer arch` green at the core-slice commit.
- [ ] Docs discipline: API reference class rows + identity register, `ARCHITECTURE.md`, `CONTEXT.md`, `AGENTS.md`, `docs/README.md` map rows, integration snippet + wiring assertions, migration note, changelog + regenerated page — all in the commits named above.
- [ ] No placeholders: every code block is complete; the inventory flip, arch extension, schema documents, fixtures and doc snippets are written out in full.
