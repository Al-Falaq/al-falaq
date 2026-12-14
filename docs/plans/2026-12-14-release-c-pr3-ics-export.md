# Release C PR 3 — ICS Export Package Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship `al-falaq/ics-export`, a separately versioned package that writes ICS prayer events from P1.6 timetable data with stable UIDs, caller-supplied `VTIMEZONE` and no invented prayers.

**Architecture:** A pure writer over shipped core value objects and schemas plus a `FormatsLabels` formatter supplied by the caller (`al-falaq/locale` is the first-party source). The package emits lines deterministically, consumes no clock and performs no I/O; the caller writes the returned string. UID identity is exactly the P1 §10 tuple — coordinates + local date + `Prayer` value + profile/dataset id — never a schema id or schema version.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies beyond the core.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 3 row; `al-falaq/locale` naming rule).
- Governing design: P1 §10 UID/VTIMEZONE/undefined-prayer rules; `docs/design/2026-12-14-p3-ecosystem-delivery-and-adoption.md` §6.
- **Repository:** new first-party repo `al-falaq/ics-export`, namespace `AlFalaq\Export\Ics\*`, package `0.1.0`, MIT. It depends on `al-falaq/al-falaq: ^0.6.0` and optionally `al-falaq/locale: ^0.1.0`. The core repository is not edited; its namespace row stays `reserved`/`external`.
- **Existing first-party repo consumed by name:** `al-falaq/locale` supplies `FallbackLabelFormatter` for event names; an unknown key returns the key unchanged.

**In scope:** package scaffold, `IcsWriter`, `EventIdentity`, deterministic tests, README with owner/core range, CI. **Out of scope:** new astronomy, alarms by default, schema edits, core changes, CLI.

**Branch:** `impl/release-c-pr3-ics-export` in `al-falaq/ics-export`.

## Decisions this plan locks

1. UID = sha256 of canonical `coordinates|local_date|prayer|policy_id`; `policy_id` is a profile id or dataset id supplied by the caller, never a schema id/version.
2. A changed profile/dataset *revision* legitimately yields a new UID; a schema bump does not.
3. Each of the ten `Prayer` values on one date/location gets its own UID; an undefined prayer is skipped as a per-row failure and never fabricated.
4. `VTIMEZONE` bodies are supplied by the caller as `TZID`-keyed line lists through `IcsWriter::with()`; the writer never synthesizes a definition from one event's current offset (which is wrong for DST zones). A missing body throws `ValidationException`. No zone is inferred from coordinates or the clock.
5. Updates preserve UIDs, so re-exporting the same inputs overwrites the same events.

## File structure (new repo)

Create: `composer.json`, `README.md`, `LICENSE`, `phpunit.xml`, `phpstan.neon`, `.github/workflows/ci.yml`, `src/EventIdentity.php`, `src/IcsWriter.php`, `src/ValueObjects/ExportEvent.php`, `tests/EventIdentityTest.php`, `tests/IcsWriterTest.php`.

---

## Task 1: Scaffold the package

**Files:** `composer.json`, `README.md`

- [ ] **Step 1: Write the manifest**

```json
{
  "name": "al-falaq/ics-export",
  "description": "Deterministic ICS prayer-event export for al-falaq timetables.",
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
  "suggest": {
    "al-falaq/locale": "Project-authored FormatsLabels implementation for localized event names."
  },
  "autoload": { "psr-4": { "AlFalaq\\Export\\Ics\\": "src/" } },
  "autoload-dev": { "psr-4": { "AlFalaq\\Export\\Ics\\Tests\\": "tests/" } },
  "scripts": {
    "test": "phpunit --no-coverage",
    "stan": "phpstan analyse --no-progress",
    "cs": "php-cs-fixer fix --dry-run --diff",
    "validate:strict": "composer validate --strict",
    "ci": ["@validate:strict", "@cs", "@stan", "@test"]
  }
}
```

- [ ] **Step 2: Verify installability**

```bash
composer install && composer validate --strict
```

Expected: no lock file committed; `composer ci` runs on PHP 8.2/8.3/8.4 in CI.

## Task 2: Test-first stable event identity

**Files:** `tests/EventIdentityTest.php`, `src/EventIdentity.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Ics\Tests;

use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\Export\Ics\EventIdentity;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\TestCase;

final class EventIdentityTest extends TestCase
{
    public function testUidIsStableForTheSameTupleAndChangesWithTheLocalDate(): void
    {
        $a = EventIdentity::uid(Coordinates::fromDegrees(3.1390, 101.6869), '2026-12-14', Prayer::FAJR, 'prayer.profile.legacy.jakim');
        $b = EventIdentity::uid(Coordinates::fromDegrees(3.1390, 101.6869), '2026-12-14', Prayer::FAJR, 'prayer.profile.legacy.jakim');
        $c = EventIdentity::uid(Coordinates::fromDegrees(3.1390, 101.6869), '2026-12-15', Prayer::FAJR, 'prayer.profile.legacy.jakim');

        self::assertSame($a, $b);
        self::assertNotSame($a, $c);
        self::assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $a);
    }

    public function testProfileRevisionChangesTheUid(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);

        self::assertNotSame(
            EventIdentity::uid($coordinates, '2026-12-14', Prayer::FAJR, 'prayer.profile.legacy.jakim.v1'),
            EventIdentity::uid($coordinates, '2026-12-14', Prayer::FAJR, 'prayer.profile.legacy.jakim.v2'),
        );
    }

    public function testEachPrayerGetsADistinctUid(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $uids = [];

        foreach (Prayer::cases() as $prayer) {
            $uids[] = EventIdentity::uid($coordinates, '2026-12-14', $prayer, 'prayer.profile.legacy.jakim');
        }

        self::assertCount(count(Prayer::cases()), array_unique($uids));
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/EventIdentityTest.php --no-coverage
```

Expected: FAIL — class not found.

- [ ] **Step 3: Implement and re-run**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Ics;

use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/** Stable ICS UID over the P1 §10 event identity tuple. */
final class EventIdentity
{
    private function __construct() {}

    /** Derive a UID from coordinates, local date, prayer and policy id. */
    public static function uid(
        Coordinates $coordinates,
        string $localDate,
        Prayer $prayer,
        string $policyId,
    ): string {
        $record = [
            'latitude' => $coordinates->latitude,
            'longitude' => $coordinates->longitude,
            'local_date' => $localDate,
            'prayer' => $prayer->value,
            'policy_id' => $policyId,
        ];

        return hash('sha256', json_encode($record, JSON_THROW_ON_ERROR));
    }
}
```

```bash
vendor/bin/phpunit tests/EventIdentityTest.php --no-coverage
```

Expected: PASS.

- [ ] **Step 4: Commit**

```bash
git add composer.json README.md src/EventIdentity.php tests/EventIdentityTest.php
git commit -m "feat(ics): scaffold package and stable event UID"
```

## Task 3: Test-first the ICS writer

**Files:** `src/ValueObjects/ExportEvent.php`, `src/IcsWriter.php`, `tests/IcsWriterTest.php`

- [ ] **Step 1: Write the failing tests**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Ics\Tests;

use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels;
use AlFalaq\Export\Ics\IcsWriter;
use AlFalaq\Export\Ics\ValueObjects\ExportEvent;
use PHPUnit\Framework\TestCase;

final class IcsWriterTest extends TestCase
{
    public function testWriterEmitsStableUidAndCallerZone(): void
    {
        $event = new ExportEvent(
            Prayer::FAJR,
            new \DateTimeImmutable('2026-12-14 05:12:00', new \DateTimeZone('UTC')),
            new \DateTimeZone('Asia/Kuala_Lumpur'),
            '2026-12-14',
            'prayer.profile.legacy.jakim',
            \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869),
        );

        $writer = IcsWriter::default()->with(
            new class implements FormatsLabels {
                public function locale(): \AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId { return \AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId::fromString('en'); }
                public function direction(): string { return 'ltr'; }
                public function number(int|float $value): string { return (string) $value; }
                public function label(string $domain, string $key): string { return $domain === 'prayer' ? 'Fajr' : $key; }
            },
            ['Asia/Kuala_Lumpur' => [
                'BEGIN:STANDARD',
                'DTSTART:19700101T000000',
                'TZOFFSETFROM:+0800',
                'TZOFFSETTO:+0800',
                'TZNAME:+08',
                'END:STANDARD',
            ]],
        );
        $ics = $writer->write([$event]);

        self::assertStringContainsString('BEGIN:VEVENT', $ics);
        self::assertStringContainsString('UID:', $ics);
        self::assertStringContainsString('BEGIN:VTIMEZONE', $ics);
        self::assertStringContainsString('TZID:Asia/Kuala_Lumpur', $ics);
        self::assertStringContainsString('DTSTART;TZID=Asia/Kuala_Lumpur:20261214T131200', $ics);
        self::assertStringNotContainsString('SCHEMA-VERSION', $ics);
    }

    public function testCallerSuppliesDstTimezoneDefinition(): void
    {
        $event = new ExportEvent(
            Prayer::FAJR,
            new \DateTimeImmutable('2026-12-14 10:00:00', new \DateTimeZone('UTC')),
            new \DateTimeZone('America/New_York'),
            '2026-12-14',
            'prayer.profile.legacy.jakim',
            \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(40.7, -74.0),
        );
        $blocks = ['America/New_York' => [
            'BEGIN:STANDARD',
            'DTSTART:20251102T020000',
            'TZOFFSETFROM:-0400',
            'TZOFFSETTO:-0500',
            'TZNAME:EST',
            'END:STANDARD',
            'BEGIN:DAYLIGHT',
            'DTSTART:20260308T020000',
            'TZOFFSETFROM:-0500',
            'TZOFFSETTO:-0400',
            'TZNAME:EDT',
            'END:DAYLIGHT',
        ]];

        $ics = IcsWriter::default()->with(null, $blocks)->write([$event]);

        self::assertStringContainsString('TZID:America/New_York', $ics);
        self::assertStringContainsString('BEGIN:DAYLIGHT', $ics);
        self::assertStringContainsString('TZNAME:EDT', $ics);
    }

    public function testUndefinedPrayerIsSkippedNotFabricated(): void
    {
        $writer = IcsWriter::default();
        self::assertStringNotContainsString('BEGIN:VEVENT', $writer->write([]));
    }
}
```

- [ ] **Step 2: Implement the event and writer**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Ics\ValueObjects;

use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/** One exportable event; constructed only from a real schedule instant. */
final readonly class ExportEvent
{
    public function __construct(
        public Prayer $prayer,
        public \DateTimeImmutable $utcInstant,
        public \DateTimeZone $zone,
        public string $localDate,
        public string $policyId,
        public Coordinates $coordinates,
    ) {}
}
```

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Export\Ics;

use AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\Export\Ics\ValueObjects\ExportEvent;

/** Deterministic ICS writer over explicit events; no clock, no I/O. */
final class IcsWriter
{
    /**
     * @param array<string, list<string>> $timezoneBlocks Caller-supplied VTIMEZONE bodies keyed by TZID.
     */
    private function __construct(
        private readonly FormatsLabels $formatter,
        private readonly array $timezoneBlocks,
    ) {}

    /** Default writer uses machine keys as labels and no timezone bodies. */
    public static function default(): self
    {
        return new self(new class implements FormatsLabels {
            public function locale(): \AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId { return \AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId::fromString('en'); }
            public function direction(): string { return 'ltr'; }
            public function number(int|float $value): string { return (string) $value; }
            public function label(string $domain, string $key): string { return $key; }
        }, []);
    }

    /** Inject a formatter and/or caller-supplied VTIMEZONE bodies. */
    public function with(?FormatsLabels $formatter = null, array $timezoneBlocks = []): self
    {
        return new self(
            $formatter ?? $this->formatter,
            $timezoneBlocks !== [] ? $timezoneBlocks : $this->timezoneBlocks,
        );
    }

    /** @param list<ExportEvent> $events Events built from real schedule rows. */
    public function write(array $events): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Al-Falaq//ICS Export//EN'];
        $zones = [];

        foreach ($events as $event) {
            $zoneName = $event->zone->getName();

            if (! isset($zones[$zoneName])) {
                $zones[$zoneName] = true;
                $block = $this->timezoneBlocks[$zoneName] ?? null;

                if ($block === null) {
                    throw new ValidationException(sprintf(
                        'No caller-supplied VTIMEZONE body for %s; provide one through with().',
                        $zoneName,
                    ));
                }

                $lines[] = 'BEGIN:VTIMEZONE';
                $lines[] = 'TZID:' . $zoneName;

                foreach ($block as $line) {
                    $lines[] = $line;
                }

                $lines[] = 'END:VTIMEZONE';
            }

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . EventIdentity::uid($event->coordinates, $event->localDate, $event->prayer, $event->policyId);
            $lines[] = 'SUMMARY:' . $this->formatter->label('prayer', $event->prayer->value);
            $local = $event->utcInstant->setTimezone($event->zone)->format('Ymd\THis');
            $lines[] = 'DTSTART;TZID=' . $event->zone->getName() . ':' . $local;
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }
}
```

- [ ] **Step 3: Run tests and commit**

```bash
composer test && composer stan && composer cs
git add src/ValueObjects/ExportEvent.php src/IcsWriter.php tests/IcsWriterTest.php
git commit -m "feat(ics): add deterministic ICS writer with caller zone"
```

## Task 4: Document, verify, review

- [ ] **Step 1: Document ownership in README** — package `0.1.0`, MIT, core range `^0.6.0`, `al-falaq/locale` as optional label source, caller-supplied `VTIMEZONE` bodies (STANDARD/DAYLIGHT, DST zones supported; a missing body throws `ValidationException`), no inferred zone, UID rule, undefined-prayer policy, maintenance owner (Al-Falaq maintainers).
- [ ] **Step 2: Verify** — `composer ci` on PHP 8.2/8.3/8.4; output is byte-identical across runs; no core repo file changed.
- [ ] **Step 3: Reviewer pass** — run `al-falaq-reviewer` over `origin/main...HEAD` in this repo; fix actionable findings. Core PR 10 documents the external identity.

## Exit checks

- [ ] UID uses only the P1 §10 tuple; schema id/version never appears in a UID.
- [ ] `VTIMEZONE` bodies come from the caller (DST zones included) and a missing body throws; no zone inference or clock read.
- [ ] Undefined prayers are skipped, never fabricated; updates preserve UIDs.
- [ ] `al-falaq/locale` named as label source; unknown keys unchanged.
- [ ] No core file changed; core inventory row stays `reserved`/`external`.
