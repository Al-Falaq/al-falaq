# Release C PR 5 — CLI Package Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship `al-falaq/cli`, a separately versioned command-line tool that produces deterministic calculations and a complete reproducibility bundle with machine-readable errors first.

**Architecture:** A thin input parser converts a saved JSON bundle into explicit core calls (facade from PR 1, services otherwise). The CLI reads the bundle and the clock **only at the process edge when the caller omits an instant** — the domain never reads a clock. Output goes through the P1.6 `SchemaSerializer`; human text is a secondary renderer.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies beyond the core and the CLI's own Symfony Console-free argument parser.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 5 row).
- Governing design: P1 §8/§9/§10; P3 spec §6.
- **Repository:** new first-party repo `al-falaq/cli`, namespace `AlFalaq\Cli\*`, package `0.1.0`, MIT, core `^0.7.0`. `^0.7.0` is required because the facade and `prayerTimesWithMetadata()` used below ship in 0.7.0 (PR 1), not in 0.6.0.
- **Existing first-party repos named by contract:** `al-falaq/locale` may supply human output labels; `al-falaq/hijri-data-saudi` may supply a dataset id in the bundle (selected explicitly, never a default). Neither repo is edited by this plan.
- **In scope:** package scaffold, `Bundle`, `Cli`, three commands (`calculate`, `timetable`, `explain`), exit codes, determinism test, README, CI.
- **Out of scope:** core edits, ICS/CSV writers (PRs 3–4), network access, hidden zone/profile defaults.

**Branch:** `impl/release-c-pr5-cli` in `al-falaq/cli`.

## Decisions this plan locks

1. Exit codes: `0` success, `2` validation/input failure, `3` calculation failure, `4` bundle write/read failure. Machine errors are emitted on stdout as JSON before any human text.
2. A bundle contains `coordinates`, `date`, `method/profile_id`, `dataset_ids`, `library_version`, `schema_ids`, `zone` and `rollover`; output contains `result` plus full `metadata` via the P1.6 wrapper.
3. Replaying the same bundle yields byte-identical output; no field is filled from PHP's default timezone or a clock inside the domain.
4. An unknown profile/dataset id throws the shipped registry's exception; no silent substitution.

## File structure (new repo)

Create: `composer.json`, `README.md`, `LICENSE`, `phpunit.xml`, `phpstan.neon`, `bin/alfalaq`, `src/Bundle.php`, `src/Cli.php`, `src/Commands/CalculateCommand.php`, `src/Commands/TimetableCommand.php`, `src/Commands/ExplainCommand.php`, `tests/CliTest.php`, `tests/fixtures/bundle.json`.

---

## Task 1: Scaffold the package and bundle

**Files:** `composer.json`, `README.md`, `src/Bundle.php`

- [ ] **Step 1: Write the manifest**

```json
{
  "name": "al-falaq/cli",
  "description": "Deterministic al-falaq CLI with a reproducibility bundle.",
  "type": "library",
  "license": "MIT",
  "require": {
    "php": "^8.2",
    "al-falaq/al-falaq": "^0.7.0"
  },
  "require-dev": {
    "phpunit/phpunit": "^11.5",
    "phpstan/phpstan": "^2.0",
    "friendsofphp/php-cs-fixer": "^3.0"
  },
  "suggest": {
    "al-falaq/locale": "Human-readable output labels.",
    "al-falaq/hijri-data-saudi": "Explicit official Saudi dataset id in a bundle."
  },
  "autoload": { "psr-4": { "AlFalaq\\Cli\\": "src/" } },
  "autoload-dev": { "psr-4": { "AlFalaq\\Cli\\Tests\\": "tests/" } },
  "bin": ["bin/alfalaq"],
  "scripts": {
    "test": "phpunit --no-coverage",
    "stan": "phpstan analyse --no-progress",
    "cs": "php-cs-fixer fix --dry-run --diff",
    "validate:strict": "composer validate --strict",
    "ci": ["@validate:strict", "@cs", "@stan", "@test"]
  }
}
```

- [ ] **Step 2: Add the bundle value object**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Cli;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;

/** Complete, replayable input record for one CLI invocation. */
final readonly class Bundle
{
    /** Bind validated bundle parts; use fromJson(). */
    private function __construct(
        public Coordinates $coordinates,
        public CivilDate $date,
        public string $profileId,
        public array $datasetIds,
        public string $libraryVersion,
        public array $schemaIds,
        public ?LocalDateContext $context,
    ) {}

    /** Parse a saved bundle; malformed fields throw ValidationException. */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        foreach (['coordinates', 'date', 'profile_id', 'dataset_ids', 'library_version', 'schema_ids'] as $required) {
            if (! array_key_exists($required, $data)) {
                throw new ValidationException(sprintf('Bundle is missing required key "%s".', $required));
            }
        }

        return new self(
            Coordinates::fromArray($data['coordinates']),
            CivilDate::fromYmd(...array_map('intval', explode('-', (string) $data['date']))),
            (string) $data['profile_id'],
            (array) $data['dataset_ids'],
            (string) $data['library_version'],
            (array) $data['schema_ids'],
            isset($data['zone'])
                ? LocalDateContext::fromZone((string) $data['zone'], CivilDate::fromYmd(...array_map('intval', explode('-', (string) $data['date']))))
                : null,
        );
    }
}
```

- [ ] **Step 3: Verify** — `composer install && composer validate --strict`.

## Task 2: Test-first deterministic CLI behavior

**Files:** `tests/CliTest.php`, `tests/fixtures/bundle.json`, `src/Cli.php`, `src/Commands/*.php`, `bin/alfalaq`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Tests;

use AlFalaq\Cli\Cli;
use PHPUnit\Framework\TestCase;

final class CliTest extends TestCase
{
    public function testReplayingABundleIsByteIdentical(): void
    {
        $bundle = (string) file_get_contents(__DIR__ . '/fixtures/bundle.json');
        $cli = Cli::default();

        self::assertSame($cli->run('calculate', $bundle), $cli->run('calculate', $bundle));
    }

    public function testMachineErrorsUseExitCodeTwo(): void
    {
        $cli = Cli::default();
        $result = $cli->run('calculate', '{"date":"not-a-date"}');

        self::assertSame(2, $result->exitCode);
        self::assertStringStartsWith('{"error":', $result->stdout);
    }

    public function testUnknownCommandIsAValidationFailure(): void
    {
        // A valid bundle is required: Bundle::fromJson() runs before the
        // command match, so an empty bundle would fail for the wrong reason.
        $bundle = (string) file_get_contents(__DIR__ . '/fixtures/bundle.json');
        $result = Cli::default()->run('explode', $bundle);

        self::assertSame(2, $result->exitCode);
        self::assertStringContainsString('Unknown command', $result->stdout);
    }

    public function testMalformedBundleJsonUsesExitCodeFour(): void
    {
        $result = Cli::default()->run('calculate', '{not json');

        self::assertSame(4, $result->exitCode);
        self::assertStringStartsWith('{"error":', $result->stdout);
    }
}
```

- [ ] **Step 2: Implement the CLI**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Cli;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\AlFalaqException;
use AlFalaq\Cli\Commands\CalculateCommand;
use AlFalaq\Cli\Commands\ExplainCommand;
use AlFalaq\Cli\Commands\TimetableCommand;

/** Result of one CLI run: machine output first, then human text. */
final readonly class RunResult
{
    public function __construct(
        public int $exitCode,
        public string $stdout,
        public string $human = '',
    ) {}
}

/** Command dispatcher; no clock read and no I/O inside the domain. */
final class Cli
{
    private function __construct() {}

    /** Build the default dispatcher. */
    public static function default(): self
    {
        return new self();
    }

    /** Run one named command against a saved bundle. */
    public function run(string $command, string $bundleJson): RunResult
    {
        try {
            $bundle = Bundle::fromJson($bundleJson);

            $output = match ($command) {
                'calculate' => (new CalculateCommand())->execute($bundle),
                'timetable' => (new TimetableCommand())->execute($bundle),
                'explain' => (new ExplainCommand())->execute($bundle),
                default => throw new \AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException(sprintf('Unknown command "%s".', $command)),
            };

            return new RunResult(0, $output);
        } catch (\JsonException $e) {
            return new RunResult(4, json_encode(['error' => 'Malformed bundle: ' . $e->getMessage()], JSON_THROW_ON_ERROR));
        } catch (\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException $e) {
            return new RunResult(2, json_encode(['error' => $e->getMessage()], JSON_THROW_ON_ERROR));
        } catch (AlFalaqException $e) {
            return new RunResult(3, json_encode(['error' => $e->getMessage()], JSON_THROW_ON_ERROR));
        }
    }
}
```

```php
<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Commands;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\Cli\Bundle;

/** One-day calculation with a complete reproducibility envelope. */
final class CalculateCommand
{
    /** Execute the command; profile ids are resolved, never guessed. */
    public function execute(Bundle $bundle): string
    {
        $parameters = ProfileRegistry::default()->get($bundle->profileId)->parameters;
        $outcome = AlFalaq::default()->prayerTimesWithMetadata(
            $bundle->coordinates,
            $bundle->date,
            $parameters,
            $bundle->context,
        );

        return json_encode(SchemaSerializer::default()->wrap($outcome, $bundle->context), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    }
}
```

`TimetableCommand` and `ExplainCommand` mirror `CalculateCommand`: `timetable` calls `monthlyPrayerTimesWithMetadata()` over the bundle's year/month; `explain` prints `result` plus full `metadata` from the same outcome and never recomputes a status. Add `bin/alfalaq` as a three-line entry point that passes `$argv` to `Cli::default()->run()` and exits with `RunResult::$exitCode`.

- [ ] **Step 3: Add the fixture**

```json
{
  "coordinates": [3.139, 101.6869],
  "date": "2026-12-14",
  "profile_id": "prayer.profile.legacy.jakim",
  "dataset_ids": ["hijri.dataset.umm_al_qura.none.v1"],
  "library_version": "0.6.0",
  "schema_ids": ["alfalaq.prayer.outcome"],
  "zone": "Asia/Kuala_Lumpur"
}
```

- [ ] **Step 4: Run and commit**

```bash
vendor/bin/phpunit tests/CliTest.php --no-coverage && composer stan && composer cs
git add composer.json README.md bin/alfalaq src tests
git commit -m "feat(cli): add deterministic CLI with reproducibility bundle"
```

## Task 3: Document, verify, review

- [ ] **Step 1: README** — package `0.1.0`, MIT, core `^0.7.0`, exit codes, bundle schema, explicit profile/dataset selection, `al-falaq/locale` and `al-falaq/hijri-data-saudi` named as optional first-party repos, no core file changed.
- [ ] **Step 2: Verify** — `composer ci` on PHP 8.2/8.3/8.4; replay twice and diff byte-for-byte; no hidden zone or profile; unknown ids throw with exit code 2/3.
- [ ] **Step 3: Reviewer pass** — `al-falaq-reviewer` over `origin/main...HEAD`; fix findings. Core PR 10 documents the external identity.

## Exit checks

- [ ] Exit codes 0/2/3/4 are documented and tested; machine errors precede human output.
- [ ] Bundle replay is byte-identical; no domain clock read, no inferred zone/profile/dataset.
- [ ] Output is the shipped P1.6 envelope with `result` plus full `metadata`.
- [ ] `al-falaq/locale` and `al-falaq/hijri-data-saudi` named by repository; no core edit; core inventory row stays `reserved`/`external`.
