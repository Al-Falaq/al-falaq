# Release B PR 3 — Calendar Manifest and Generic Table Adapter Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the core P1.3 calendar data model: `CalendarManifest`, the inert `MonthStartTable` port, the validating `MonthStartTableCalendar` adapter and the keyed `CalendarRegistry`, with the five shipped generated-table dataset identities.

**Architecture:** The manifest is a data-package descriptor that composes an existing per-result `CalendarProvenance`; the dataset id is the single identity and its trailing `.v<int>` is the only revision fact. The adapter validates one inert table once at construction (ascending starts, 29/30-day months, digest, Hijri anchor) and then performs pure in-memory conversion. The registry resolves calendar keys and dataset ids to calendars; the generic `mabims` key is deliberately absent because it cannot choose a member state. Five internal `MonthStartTable` implementations wrap the already-generated UQ/MABIMS tables, so the dataset identities ship without renaming `uqu` or changing any output.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer PER, no new runtime dependency.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-05-release-b-pr-plan.md` (PR 3 row, dependency order, per-PR gate).
- Readiness brief: `docs/plans/2026-12-05-release-b-calendar-data-readiness.md`.
- Frozen design: `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §6, §11, §13–§15.
- Design-gate ADR: `docs/artifacts/2026-12-05-release-b-design-gate-adr.md` §4.
- Existing seams: `HijriCalendar`, `DescribesCalendar`, `CalendarProvenance`, `LooksUpMonthStarts`, `ShiftsHijriDays`, `UmmAlQuraCalendar`, `MabimsCalendar`, `UmmAlQuraMonthStarts`, `MabimsMonthStarts`.

**In scope:** the four core classes, five dataset identities, validation, registry, equivalence/acceptance tests, inventory flip, API reference, contributor/user docs, migration note, changelog.

**Out of scope:** an official authority dataset and its source/license review (PR 8), JSON Schema documents and serializers (PR 5), signing/rollback identity (P3), facade wiring (Release C), any change to existing calendar outputs or keys.

This plan is committed on `impl/p1-3-calendar-manifest` before implementation; the commit steps below apply during implementation.

## Decisions this plan locks (review before implementation)

These are the points where the frozen design leaves an implementation detail open. Each is chosen to satisfy a design requirement rather than to add scope.

1. **`MonthStartTable` adds `hijriStart(): HijriDate`** beyond the design's `key()`, `manifest()` and `starts()`. The adapter must validate contiguous Hijri months and 29/30-day lengths at construction; that is impossible without knowing which Hijri month `starts()[0]` is. Parsing the human-readable range label would be worse. The §11 register freezes class identities, not method lists, so this is additive.
2. **`CalendarManifest` composes `CalendarProvenance`** instead of copying its eight fields. This reuses the existing validation (table coverage needs range + lowercase SHA-256; official tables need authority/source/license) and guarantees the manifest and the per-result identity cannot drift.
3. **`revision` is derived, never accepted.** The constructor parses the dataset id and exposes `public int $revision`. There is no second revision input.
4. **`effectiveDate` is `?CivilDate`.** It is optional for generated tables and required for `OFFICIAL_TABLE`. Generated tables have no authority effective date to claim.
5. **The digest covers every entry of `starts()`, including the sentinel**, joined by LF with no trailing newline. This matches `tools/gen_hijri.py` and the constants already embedded in the generated tables.
6. **`CalendarRegistry::default()` registers `tabular`, `uqu` (the legacy calendar) and the five dataset ids (manifest-backed adapters).** The generic `mabims` key is intentionally not registered: it cannot choose a member state, and the library must not silently choose one. `get('mabims')` throws and lists the known keys.
7. **Core generated-table `MonthStartTable` implementations live in `Hijri\Data`** and are `@internal`. That namespace is already excluded from the public API inventory and reference gate, so the five shipped identities are exposed through the public `MonthStartTable`/`CalendarManifest` interface without adding unregistered public classes. `tests/ArchShapeTest.php::testContextPortsAreImplementedInStrategies()` still requires driven ports to be implemented in `Strategies/`, so Task 5 adds both classes to `PLACEMENT_EXCEPTIONS` with an explicit "inert data, not a strategy" reason; `testPlacementAllowListsDoNotRot()` keeps the exception honest.

## File structure

Create:

- `src/Hijri/ValueObjects/CalendarManifest.php`
- `src/Hijri/Contracts/MonthStartTable.php`
- `src/Hijri/Strategies/MonthStartTableCalendar.php`
- `src/Hijri/Services/CalendarRegistry.php`
- `src/Hijri/Data/MonthStartData.php` (`@internal` ISO→`CivilDate` parser)
- `src/Hijri/Data/UmmAlQuraMonthStartTable.php` (`@internal`)
- `src/Hijri/Data/MabimsMonthStartTable.php` (`@internal`)
- `tests/Hijri/CalendarManifestTest.php`
- `tests/Hijri/MonthStartTableCalendarTest.php`
- `tests/Hijri/GeneratedMonthStartTablesTest.php`
- `tests/Hijri/CalendarRegistryTest.php`
- `tests/Hijri/MonthStartTableEquivalenceTest.php`
- `tests/Hijri/CalendarManifestConverterTest.php`

Modify:

- `src/Hijri/Exceptions/HijriDataException.php` (add data-validation factories)
- `tests/ArchShapeTest.php` (placement exceptions for the inert `Hijri\Data` tables)
- `tools/generate_api_inventory.php` (flip this PR's reserved rows)
- `docs/artifacts/public-api-inventory.json` (regenerated)
- `docs/user/api-reference.md`
- `docs/hijri.md`
- `docs/user/hijri-converter.md`
- `docs/user/errors.md`
- `docs/user/migration.md`
- `CHANGELOG.md`
- `docs/user/changelog.md` (regenerated by `composer changelog`)

No file under `src/Prayer`, `src/Qibla`, `src/Moon` or `src/Astro` changes. No golden row changes.

---

## Task 1: `CalendarManifest` value object

**Files:**
- Create: `src/Hijri/ValueObjects/CalendarManifest.php`
- Test: `tests/Hijri/CalendarManifestTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;

/**
 * Calendar manifest: dataset identity grammar, derived revision, coverage rules.
 */
final class CalendarManifestTest extends TestCase
{
    /**
     * The trailing dataset-id revision is the only revision fact.
     *
     * @return void
     */
    public function testRevisionIsDerivedFromTheDatasetId(): void
    {
        $manifest = self::manifest('hijri.dataset.umm_al_qura.none.v3');

        self::assertSame(3, $manifest->revision);
        self::assertSame('uqu', $manifest->provenance->key);
    }

    /**
     * A dataset id without a revision is rejected.
     *
     * @return void
     */
    public function testMalformedDatasetIdIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.umm_al_qura.none');
    }

    /**
     * The authority segment is the lowercased provenance authority.
     *
     * @return void
     */
    public function testAuthoritySegmentMustMatchProvenance(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.mabims.id.v1', CalendarFamily::MABIMS, 'MY');
    }

    /**
     * The family segment is the provenance family value.
     *
     * @return void
     */
    public function testFamilySegmentMustMatchProvenance(): void
    {
        $this->expectException(ValidationException::class);
        self::manifest('hijri.dataset.mabims.my.v1', CalendarFamily::UMM_AL_QURA);
    }

    /**
     * A manifest describes table data, never an arithmetic rule.
     *
     * @return void
     */
    public function testArithmeticCoverageIsRejected(): void
    {
        $this->expectException(ValidationException::class);
        new CalendarManifest(
            'hijri.dataset.umm_al_qura.none.v1',
            new CalendarProvenance(
                'uqu',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::ARITHMETIC_RULE,
                range: '1900-01-01..2100-12-31 CE',
            ),
        );
    }

    /**
     * An official table must state when its revision takes effect.
     *
     * @return void
     */
    public function testOfficialTableRequiresAnEffectiveDate(): void
    {
        $this->expectException(ValidationException::class);
        new CalendarManifest('hijri.dataset.umm_al_qura.saudi.v1', self::officialProvenance());
    }

    /**
     * An official table accepts an effective date.
     *
     * @return void
     */
    public function testOfficialTableAcceptsAnEffectiveDate(): void
    {
        $manifest = new CalendarManifest(
            'hijri.dataset.umm_al_qura.saudi.v1',
            self::officialProvenance(),
            CivilDate::fromYmd(2025, 6, 26),
        );

        self::assertSame('2025-06-26', $manifest->effectiveDate?->isoformat());
        self::assertSame(1, $manifest->revision);
    }

    /**
     * Build a generated-table manifest for one dataset id.
     *
     * @param string $datasetId Dataset identity under test.
     * @param CalendarFamily $family Provenance family.
     * @param string $authority Authority code or 'none'.
     * @return CalendarManifest Valid manifest.
     */
    private static function manifest(
        string $datasetId,
        CalendarFamily $family = CalendarFamily::UMM_AL_QURA,
        string $authority = 'none',
    ): CalendarManifest {
        return new CalendarManifest(
            $datasetId,
            new CalendarProvenance(
                'uqu',
                $family,
                CalendarCoverage::GENERATED_TABLE,
                authority: $authority === 'none' ? null : $authority,
                range: '1445-01..1446-12 AH',
                digest: str_repeat('a', 64),
                source: 'test',
                license: 'MIT',
            ),
        );
    }

    /**
     * Official-table provenance with every required field.
     *
     * @return CalendarProvenance Valid official identity.
     */
    private static function officialProvenance(): CalendarProvenance
    {
        return new CalendarProvenance(
            'uqu',
            CalendarFamily::UMM_AL_QURA,
            CalendarCoverage::OFFICIAL_TABLE,
            authority: 'Saudi',
            range: '1445-01..1446-12 AH',
            digest: str_repeat('a', 64),
            source: 'Saudi authority dataset',
            license: 'Restricted',
        );
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/CalendarManifestTest.php`
Expected: FAIL with `Class "AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest" not found`.

- [ ] **Step 3: Write the minimal implementation**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\ValueObjects;

use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Immutable descriptor of one Hijri calendar dataset revision.
 *
 * The dataset id is the identity: `hijri.dataset.<family>.<authority-or-none>.v<int>`.
 * Its trailing revision is the single revision fact; there is no independent
 * revision input to drift. This is a data-package descriptor, not a replacement
 * for the per-result `CalendarProvenance`.
 */
final readonly class CalendarManifest
{
    /** Dataset id: lowercase family and authority segments plus a positive revision. */
    private const DATASET_ID_PATTERN = '/\Ahijri\.dataset\.([a-z0-9][a-z0-9._-]*)\.([a-z0-9][a-z0-9._-]*)\.v([1-9][0-9]*)\z/';

    /** Revision derived from the dataset id's trailing `.v<int>`. */
    public int $revision;

    /**
     * Bind one dataset descriptor.
     *
     * @param string $datasetId Immutable identity `hijri.dataset.<family>.<authority-or-none>.v<int>`.
     * @param CalendarProvenance $provenance Per-result identity this dataset describes.
     * @param CivilDate|null $effectiveDate Date the revision takes effect; required for official tables.
     */
    public function __construct(
        public string $datasetId,
        public CalendarProvenance $provenance,
        public ?CivilDate $effectiveDate = null,
    ) {
        if (preg_match(self::DATASET_ID_PATTERN, $datasetId, $matches) !== 1) {
            throw new ValidationException(sprintf(
                "Calendar manifest dataset id '%s' must match hijri.dataset.<family>.<authority-or-none>.v<int>.",
                $datasetId,
            ));
        }

        $family = $provenance->family;
        $coverage = $provenance->coverage;

        if ($family === null || $coverage === null) {
            throw new ValidationException('Calendar manifest requires a provenance with family and coverage.');
        }

        if ($coverage !== CalendarCoverage::GENERATED_TABLE && $coverage !== CalendarCoverage::OFFICIAL_TABLE) {
            throw new ValidationException('Calendar manifest requires table-backed coverage.');
        }

        $authority = $provenance->authority === null ? 'none' : strtolower($provenance->authority);

        if ($matches[1] !== $family->value || $matches[2] !== $authority) {
            throw new ValidationException(sprintf(
                "Calendar manifest dataset id '%s' must carry family '%s' and authority segment '%s'.",
                $datasetId,
                $family->value,
                $authority,
            ));
        }

        if ($coverage === CalendarCoverage::OFFICIAL_TABLE && $effectiveDate === null) {
            throw new ValidationException('Official table manifests require an effective date.');
        }

        $this->revision = (int) $matches[3];
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/CalendarManifestTest.php`
Expected: PASS (7 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Hijri/ValueObjects/CalendarManifest.php tests/Hijri/CalendarManifestTest.php
git commit -m "feat(hijri): add calendar dataset manifest"
```

---

## Task 2: `MonthStartTable` port

**Files:**
- Create: `src/Hijri/Contracts/MonthStartTable.php`

This task is a contract only; Task 4's adapter tests exercise it through a fixture.

- [ ] **Step 1: Write the contract**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Contracts;

use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Inert month-start data for one Hijri dataset revision.
 *
 * Implementations return plain readonly data only: no I/O, no network, no
 * autoload side effects and no executable code from the data author. `starts()`
 * follows the shipped table convention: one Gregorian day per supported Hijri
 * month plus a final sentinel one month past the last supported month.
 */
interface MonthStartTable
{
    /**
     * Calendar key shared by every dataset revision of this tradition.
     *
     * @return string Stable non-blank key, for example 'uqu' or 'mabims'.
     */
    public function key(): string;

    /**
     * Dataset descriptor for this table.
     *
     * @return CalendarManifest Manifest whose digest covers `starts()`.
     */
    public function manifest(): CalendarManifest;

    /**
     * First Hijri month represented by `starts()[0]`.
     *
     * The adapter needs this anchor to validate contiguous Hijri months and
     * 29/30-day lengths without parsing a human-readable range label.
     *
     * @return HijriDate Hijri year, month 1-12 and day 1.
     */
    public function hijriStart(): HijriDate;

    /**
     * Month starts plus one sentinel, ascending.
     *
     * @return non-empty-list<CivilDate> At least two entries (one month plus sentinel).
     */
    public function starts(): array;
}
```

- [ ] **Step 2: Verify the file parses and the suite is still green**

Run: `php -l src/Hijri/Contracts/MonthStartTable.php && composer test-unit`
Expected: `No syntax errors detected`; existing suite PASS.

- [ ] **Step 3: Commit**

```bash
git add src/Hijri/Contracts/MonthStartTable.php
git commit -m "feat(hijri): add inert month-start table port"
```

---

## Task 3: Data-validation exception factories

**Files:**
- Modify: `src/Hijri/Exceptions/HijriDataException.php`
- Tested indirectly by Task 4.

- [ ] **Step 1: Add the factories**

Replace the class docblock and body with:

```php
/**
 * Hijri month-start table data is malformed (for example a normalized
 * impossible day such as `2023-02-30`, non-ascending starts, a month that is
 * not 29/30 days, a digest mismatch or a non-day-1 anchor).
 *
 * Both the shipped generated tables and caller-supplied `MonthStartTable`
 * packages are validated by `MonthStartTableCalendar` at construction. A
 * shipped-data defect is fixed by regenerating with `tools/gen_hijri.py`; a
 * custom package must be corrected by its author. This extends
 * `AlFalaqException`, not `ValidationException`: retrying the same call with
 * different input cannot fix broken table data.
 */
final class HijriDataException extends AlFalaqException
{
    /**
     * Build a malformed month-start error.
     *
     * @param string $iso Rejected stored day.
     * @return self Ready to throw.
     */
    public static function forMonthStart(string $iso): self
    {
        return new self(sprintf(
            'Malformed generated month start %s: expected a real YYYY-MM-DD day.',
            $iso,
        ));
    }

    /**
     * A table must carry at least one month plus a sentinel.
     *
     * @param string $calendar Calendar key.
     * @return self Ready to throw.
     */
    public static function forEmptyTable(string $calendar): self
    {
        return new self(sprintf(
            'Calendar %s must provide at least one month plus a sentinel start.',
            $calendar,
        ));
    }

    /**
     * Starts must strictly ascend; duplicates are rejected.
     *
     * @param string $calendar Calendar key.
     * @param string $previous Earlier stored day.
     * @param string $next Day that did not advance.
     * @return self Ready to throw.
     */
    public static function forNonAscendingStarts(string $calendar, string $previous, string $next): self
    {
        return new self(sprintf(
            'Calendar %s month starts must strictly ascend without duplicates: %s then %s.',
            $calendar,
            $previous,
            $next,
        ));
    }

    /**
     * One table month is not 29 or 30 days.
     *
     * @param string $calendar Calendar key.
     * @param int $days Observed month length.
     * @return self Ready to throw.
     */
    public static function forInvalidMonthLength(string $calendar, int $days): self
    {
        return new self(sprintf(
            'Calendar %s has a month of %d days; table months must be 29 or 30 days.',
            $calendar,
            $days,
        ));
    }

    /**
     * The canonical table digest disagrees with the manifest.
     *
     * @param string $calendar Calendar key.
     * @param string $expected Manifest digest.
     * @param string $actual Digest of the supplied starts.
     * @return self Ready to throw.
     */
    public static function forDigestMismatch(string $calendar, string $expected, string $actual): self
    {
        return new self(sprintf(
            'Calendar %s table digest %s does not match the manifest digest %s.',
            $calendar,
            $actual,
            $expected,
        ));
    }

    /**
     * The Hijri anchor is not the first day of a month.
     *
     * @param string $calendar Calendar key.
     * @param string $iso Rejected anchor date.
     * @return self Ready to throw.
     */
    public static function forInvalidHijriStart(string $calendar, string $iso): self
    {
        return new self(sprintf(
            'Calendar %s Hijri anchor %s must be the first day of a month.',
            $calendar,
            $iso,
        ));
    }
}
```

- [ ] **Step 2: Verify the file parses**

Run: `php -l src/Hijri/Exceptions/HijriDataException.php`
Expected: `No syntax errors detected`.

- [ ] **Step 3: Commit**

```bash
git add src/Hijri/Exceptions/HijriDataException.php
git commit -m "feat(hijri): add table-data validation errors"
```

---

## Task 4: `MonthStartTableCalendar` adapter

**Files:**
- Create: `src/Hijri/Strategies/MonthStartTableCalendar.php`
- Test: `tests/Hijri/MonthStartTableCalendarTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Generic table adapter: validation at construction, then pure conversion.
 */
final class MonthStartTableCalendarTest extends TestCase
{
    /** @var non-empty-list<string> Three months plus a sentinel. */
    private const STARTS = ['2023-07-19', '2023-08-18', '2023-09-16', '2023-10-16'];

    /**
     * Every supported month converts both ways.
     *
     * @return void
     */
    public function testConvertsBothWaysWithinTheSpan(): void
    {
        $calendar = self::calendar();

        self::assertSame('1445-01-01', $calendar->fromGregorian(CivilDate::fromYmd(2023, 7, 19))->isoformat());
        self::assertSame('1445-02-01', $calendar->fromGregorian(CivilDate::fromYmd(2023, 8, 18))->isoformat());
        self::assertSame('1445-03-01', $calendar->fromGregorian(CivilDate::fromYmd(2023, 9, 16))->isoformat());
        self::assertSame('2023-09-30', $calendar->toGregorian(new HijriDate(1445, 3, 15))->isoformat());
    }

    /**
     * Month lengths come from the validated starts.
     *
     * @return void
     */
    public function testMonthLengths(): void
    {
        $calendar = self::calendar();

        self::assertSame(30, $calendar->monthLength(1445, 1));
        self::assertSame(29, $calendar->monthLength(1445, 2));
        self::assertSame(30, $calendar->monthLength(1445, 3));
    }

    /**
     * The floor and the sentinel are out of range.
     *
     * @return void
     */
    public function testOutOfRangeDatesRaise(): void
    {
        $calendar = self::calendar();

        foreach ([CivilDate::fromYmd(2023, 7, 18), CivilDate::fromYmd(2023, 10, 16)] as $date) {
            try {
                $calendar->fromGregorian($date);
                self::fail('expected HijriOutOfRangeException');
            } catch (HijriOutOfRangeException $exception) {
                self::assertStringContainsString('uqu', $exception->getMessage());
            }
        }
    }

    /**
     * An invalid month index is caller input, not malformed data.
     *
     * @return void
     */
    public function testMonthIndexIsValidated(): void
    {
        $this->expectException(ValidationException::class);
        self::calendar()->monthLength(1445, 13);
    }

    /**
     * The described identity is the manifest provenance verbatim.
     *
     * @return void
     */
    public function testProvenanceComesFromTheManifest(): void
    {
        $calendar = self::calendar();

        self::assertSame('uqu', $calendar->name());
        self::assertSame('uqu', $calendar->calendarProvenance()->key);
        self::assertSame('1445-01..1445-03 AH', $calendar->calendarProvenance()->range);
    }

    /**
     * Duplicate starts are rejected.
     *
     * @return void
     */
    public function testNonAscendingStartsAreRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(['2023-07-19', '2023-07-19', '2023-08-18', '2023-09-17']));
    }

    /**
     * A 28-day month is rejected.
     *
     * @return void
     */
    public function testInvalidMonthLengthIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(['2023-07-19', '2023-08-16', '2023-09-15', '2023-10-15']));
    }

    /**
     * A digest that does not cover the starts is rejected.
     *
     * @return void
     */
    public function testDigestMismatchIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(self::STARTS, digest: str_repeat('b', 64)));
    }

    /**
     * A table without a sentinel is rejected.
     *
     * @return void
     */
    public function testSingleStartIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(['2023-07-19']));
    }

    /**
     * The Hijri anchor must be a month's first day.
     *
     * @return void
     */
    public function testInvalidAnchorIsRejected(): void
    {
        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar(self::table(self::STARTS, anchor: new HijriDate(1445, 1, 2)));
    }

    /**
     * Build a calendar around the default fixture table.
     *
     * @return MonthStartTableCalendar Valid adapter.
     */
    private static function calendar(): MonthStartTableCalendar
    {
        return new MonthStartTableCalendar(self::table(self::STARTS));
    }

    /**
     * Build one fixture table.
     *
     * @param non-empty-list<string> $starts Stored ISO starts.
     * @param HijriDate|null $anchor Hijri anchor, default 1445-01-01.
     * @param string|null $digest Manifest digest, default the canonical digest.
     * @return MonthStartTable Fixture table.
     */
    private static function table(
        array $starts,
        ?HijriDate $anchor = null,
        ?string $digest = null,
    ): MonthStartTable {
        return new FakeMonthStartTable(
            'uqu',
            new CalendarManifest(
                'hijri.dataset.umm_al_qura.none.v1',
                new CalendarProvenance(
                    'uqu',
                    CalendarFamily::UMM_AL_QURA,
                    CalendarCoverage::GENERATED_TABLE,
                    range: '1445-01..1445-03 AH',
                    digest: $digest ?? hash('sha256', implode("\n", $starts)),
                    source: 'test',
                    license: 'MIT',
                ),
            ),
            $anchor ?? new HijriDate(1445, 1, 1),
            array_map(
                static fn(string $iso): CivilDate => CivilDate::fromDateTime(
                    new DateTimeImmutable($iso, new DateTimeZone('UTC')),
                ),
                $starts,
            ),
        );
    }
}

/**
 * Test-only month-start table.
 */
final class FakeMonthStartTable implements MonthStartTable
{
    /**
     * @param non-empty-list<CivilDate> $starts Month starts plus sentinel.
     */
    public function __construct(
        private readonly string $key,
        private readonly CalendarManifest $manifest,
        private readonly HijriDate $hijriStart,
        private readonly array $starts,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function manifest(): CalendarManifest
    {
        return $this->manifest;
    }

    public function hijriStart(): HijriDate
    {
        return $this->hijriStart;
    }

    public function starts(): array
    {
        return $this->starts;
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/MonthStartTableCalendarTest.php`
Expected: FAIL with `Class "AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar" not found`.

- [ ] **Step 3: Write the minimal implementation**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Strategies;

use AlFalaq\AlFalaq\Hijri\Contracts\DescribesCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use AlFalaq\AlFalaq\Hijri\Traits\ShiftsHijriDays;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Generic Hijri calendar backed by one inert month-start table.
 *
 * The constructor validates the whole table once: at least one month plus a
 * sentinel, strictly ascending starts, 29/30-day months, a digest matching the
 * manifest, and a valid Hijri anchor. Conversion then performs no I/O and
 * reuses only the validated list.
 */
final class MonthStartTableCalendar implements HijriCalendar, DescribesCalendar
{
    use ShiftsHijriDays;

    /** @var non-empty-list<CivilDate> Validated starts including the sentinel. */
    private readonly array $starts;

    /** @var CalendarProvenance Described identity from the manifest. */
    private readonly CalendarProvenance $provenance;

    /** @var HijriDate Hijri year/month of the first start (day 1). */
    private readonly HijriDate $hijriStart;

    /**
     * Validate and bind one month-start table.
     *
     * @param MonthStartTable $table Inert data with manifest, anchor and starts.
     */
    public function __construct(MonthStartTable $table)
    {
        $manifest = $table->manifest();
        $provenance = $manifest->provenance;
        $starts = $table->starts();
        $key = $table->key();

        if (count($starts) < 2) {
            throw HijriDataException::forEmptyTable($key);
        }

        $previous = $starts[0];

        foreach (array_slice($starts, 1) as $start) {
            if ($start->compareTo($previous) <= 0) {
                throw HijriDataException::forNonAscendingStarts(
                    $key,
                    $previous->isoformat(),
                    $start->isoformat(),
                );
            }

            $days = (int) $previous->toUtcMidnight()->diff($start->toUtcMidnight())->days;

            if ($days < 29 || $days > 30) {
                throw HijriDataException::forInvalidMonthLength($key, $days);
            }

            $previous = $start;
        }

        $digest = hash('sha256', implode("\n", array_map(
            static fn(CivilDate $start): string => $start->isoformat(),
            $starts,
        )));

        if ($provenance->digest !== $digest) {
            throw HijriDataException::forDigestMismatch(
                $key,
                (string) $provenance->digest,
                $digest,
            );
        }

        $hijriStart = $table->hijriStart();

        if ($hijriStart->day !== 1) {
            throw HijriDataException::forInvalidHijriStart($key, $hijriStart->isoformat());
        }

        $this->starts = $starts;
        $this->provenance = $provenance;
        $this->hijriStart = $hijriStart;
    }

    /**
     * Stable calendar key.
     *
     * @return string Manifest provenance key.
     */
    public function name(): string
    {
        return $this->provenance->key;
    }

    /**
     * Describe this dataset-backed calendar.
     *
     * @return CalendarProvenance Manifest provenance verbatim.
     */
    public function calendarProvenance(): CalendarProvenance
    {
        return $this->provenance;
    }

    /**
     * Convert a Gregorian day to its Hijri date by table lookup.
     *
     * @param CivilDate $date Gregorian day.
     * @return HijriDate Matching Hijri date.
     */
    public function fromGregorian(CivilDate $date): HijriDate
    {
        $count = count($this->starts);

        if ($date->compareTo($this->starts[0]) < 0 || $date->compareTo($this->starts[$count - 1]) >= 0) {
            throw HijriOutOfRangeException::forDate(
                $this->name(),
                $date->isoformat(),
                (string) $this->provenance->range,
            );
        }

        $low = 0;
        $high = $count - 2;

        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);

            if ($date->compareTo($this->starts[$middle]) >= 0) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        $offset = $this->hijriStart->month - 1 + $low;
        $days = (int) $this->starts[$low]->toUtcMidnight()->diff($date->toUtcMidnight())->days;

        return new HijriDate(
            $this->hijriStart->year + intdiv($offset, 12),
            $offset % 12 + 1,
            $days + 1,
        );
    }

    /**
     * Convert a Hijri date to the Gregorian day it starts on.
     *
     * @param HijriDate $date Hijri date; its month length is enforced here.
     * @return CivilDate Matching Gregorian day.
     */
    public function toGregorian(HijriDate $date): CivilDate
    {
        $index = $this->tableIndex($date->year, $date->month);
        $length = $this->monthLength($date->year, $date->month);

        if ($date->day > $length) {
            throw new ValidationException(sprintf(
                'Invalid Hijri day %d for %s %s: month has %d days.',
                $date->day,
                $this->name(),
                $date->isoformat(),
                $length,
            ));
        }

        return $this->starts[$index]->plusDays($date->day - 1);
    }

    /**
     * Number of days in one supported Hijri month.
     *
     * @param int $year Hijri year.
     * @param int $month Hijri month 1-12.
     * @return int 29 or 30.
     */
    public function monthLength(int $year, int $month): int
    {
        if ($month < 1 || $month > 12) {
            throw new ValidationException(sprintf(
                '%s month must be within [1, 12], got %d.',
                $this->name(),
                $month,
            ));
        }

        $index = $this->tableIndex($year, $month);

        return (int) $this->starts[$index]->toUtcMidnight()
            ->diff($this->starts[$index + 1]->toUtcMidnight())->days;
    }

    /**
     * Flat table index for one Hijri year-month, range-checked.
     *
     * @param int $year Hijri year.
     * @param int $month Hijri month 1-12.
     * @return int Zero-based index into the month starts.
     */
    private function tableIndex(int $year, int $month): int
    {
        $index = ($year - $this->hijriStart->year) * 12 + ($month - $this->hijriStart->month);

        if ($index < 0 || $index >= count($this->starts) - 1) {
            throw HijriOutOfRangeException::forDate(
                $this->name(),
                sprintf('%04d-%02d', $year, $month),
                (string) $this->provenance->range,
            );
        }

        return $index;
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/MonthStartTableCalendarTest.php`
Expected: PASS (10 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Hijri/Strategies/MonthStartTableCalendar.php tests/Hijri/MonthStartTableCalendarTest.php
git commit -m "feat(hijri): add validating month-start table adapter"
```

---

## Task 5: Generated-table implementations and the five dataset identities

**Files:**
- Create: `src/Hijri/Data/MonthStartData.php`
- Create: `src/Hijri/Data/UmmAlQuraMonthStartTable.php`
- Create: `src/Hijri/Data/MabimsMonthStartTable.php`
- Test: `tests/Hijri/GeneratedMonthStartTablesTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;

/**
 * The five shipped generated-table identities mirror the generated constants.
 */
final class GeneratedMonthStartTablesTest extends TestCase
{
    /**
     * Umm al-Qura identity, anchor and starts.
     *
     * @return void
     */
    public function testUmmAlQuraTableMirrorsTheGeneratedConstants(): void
    {
        $table = new UmmAlQuraMonthStartTable();
        $manifest = $table->manifest();
        $starts = $table->starts();

        self::assertSame('uqu', $table->key());
        self::assertSame('hijri.dataset.umm_al_qura.none.v1', $manifest->datasetId);
        self::assertSame(1, $manifest->revision);
        self::assertSame(CalendarFamily::UMM_AL_QURA, $manifest->provenance->family);
        self::assertSame(CalendarCoverage::GENERATED_TABLE, $manifest->provenance->coverage);
        self::assertNull($manifest->provenance->authority);
        self::assertSame(UmmAlQuraMonthStarts::SHA256, $manifest->provenance->digest);
        self::assertNull($manifest->effectiveDate);
        self::assertSame(
            sprintf('%04d-%02d-01', UmmAlQuraMonthStarts::FIRST_YEAR, UmmAlQuraMonthStarts::FIRST_MONTH),
            $table->hijriStart()->isoformat(),
        );
        self::assertCount(count(UmmAlQuraMonthStarts::STARTS), $starts);
        self::assertSame(UmmAlQuraMonthStarts::STARTS[0], $starts[0]->isoformat());
        self::assertSame(
            UmmAlQuraMonthStarts::STARTS[count(UmmAlQuraMonthStarts::STARTS) - 1],
            $starts[count($starts) - 1]->isoformat(),
        );
        self::assertSame(
            hash('sha256', implode("\n", array_map(
                static fn(CivilDate $date): string => $date->isoformat(),
                $starts,
            ))),
            $manifest->provenance->digest,
        );
    }

    /**
     * Every MABIMS country has its own identity, digest and table.
     *
     * @return void
     */
    public function testMabimsTablesMirrorTheGeneratedConstants(): void
    {
        foreach (MabimsCountry::cases() as $country) {
            $table = new MabimsMonthStartTable($country);
            $manifest = $table->manifest();
            $starts = $table->starts();
            $expected = MabimsMonthStarts::forCountry($country);

            self::assertSame('mabims', $table->key());
            self::assertSame(
                sprintf('hijri.dataset.mabims.%s.v1', strtolower($country->value)),
                $manifest->datasetId,
            );
            self::assertSame(1, $manifest->revision);
            self::assertSame(CalendarFamily::MABIMS, $manifest->provenance->family);
            self::assertSame(CalendarCoverage::GENERATED_TABLE, $manifest->provenance->coverage);
            self::assertSame($country->value, $manifest->provenance->authority);
            self::assertSame(MabimsMonthStarts::digestFor($country), $manifest->provenance->digest);
            self::assertNull($manifest->effectiveDate);
            self::assertSame(
                sprintf('%04d-%02d-01', MabimsMonthStarts::FIRST_YEAR, MabimsMonthStarts::FIRST_MONTH),
                $table->hijriStart()->isoformat(),
            );
            self::assertCount(count($expected), $starts);
            self::assertSame($expected[0], $starts[0]->isoformat());
            self::assertSame($expected[count($expected) - 1], $starts[count($starts) - 1]->isoformat());
        }
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/GeneratedMonthStartTablesTest.php`
Expected: FAIL with `Class "AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable" not found`.

- [ ] **Step 3: Write the minimal implementation**

`src/Hijri/Data/MonthStartData.php`:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Shared parsing for the generated month-start constants.
 *
 * @internal
 */
final class MonthStartData
{
    /**
     * Parse generated ISO month starts into validated civil dates.
     *
     * @param non-empty-list<string> $starts Stored YYYY-MM-DD days.
     * @return non-empty-list<CivilDate> Parsed days in input order.
     */
    public static function civilDates(array $starts): array
    {
        return array_map(static function (string $iso): CivilDate {
            $dateTime = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new \DateTimeZone('UTC'));

            if ($dateTime === false || $dateTime->format('Y-m-d') !== $iso) {
                throw HijriDataException::forMonthStart($iso);
            }

            return CivilDate::fromDateTime($dateTime);
        }, $starts);
    }
}
```

`src/Hijri/Data/UmmAlQuraMonthStartTable.php`:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Inert month-start table for the shipped Umm al-Qura generated data.
 *
 * The key stays `uqu` and the coverage stays `generated_table`; this class
 * gives the data its manifest identity, not official status.
 *
 * @internal
 */
final class UmmAlQuraMonthStartTable implements MonthStartTable
{
    /** Generator and commit pin that produced the shipped month-start table. */
    private const DATA_SOURCE = 'tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7';

    /** Redistribution status of the generated table. */
    private const DATA_LICENSE = 'MIT';

    /**
     * Stable calendar key.
     *
     * @return string Always 'uqu'.
     */
    public function key(): string
    {
        return 'uqu';
    }

    /**
     * Manifest for the shipped Umm al-Qura generated dataset.
     *
     * @return CalendarManifest Dataset identity, range, digest and pin.
     */
    public function manifest(): CalendarManifest
    {
        return new CalendarManifest(
            'hijri.dataset.umm_al_qura.none.v1',
            new CalendarProvenance(
                $this->key(),
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::GENERATED_TABLE,
                range: sprintf(
                    '%d-%02d..%d-%02d AH',
                    UmmAlQuraMonthStarts::FIRST_YEAR,
                    UmmAlQuraMonthStarts::FIRST_MONTH,
                    UmmAlQuraMonthStarts::LAST_YEAR,
                    UmmAlQuraMonthStarts::LAST_MONTH,
                ),
                digest: UmmAlQuraMonthStarts::SHA256,
                source: self::DATA_SOURCE,
                license: self::DATA_LICENSE,
            ),
        );
    }

    /**
     * First supported Hijri month of the table.
     *
     * @return HijriDate First year, Muharram, day 1.
     */
    public function hijriStart(): HijriDate
    {
        return new HijriDate(
            UmmAlQuraMonthStarts::FIRST_YEAR,
            UmmAlQuraMonthStarts::FIRST_MONTH,
            1,
        );
    }

    /**
     * Generated month starts plus the sentinel, as civil dates.
     *
     * @return non-empty-list<CivilDate> Starts in stored order, sentinel last.
     */
    public function starts(): array
    {
        return MonthStartData::civilDates(UmmAlQuraMonthStarts::STARTS);
    }
}
```

`src/Hijri/Data/MabimsMonthStartTable.php`:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Data;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;

/**
 * Inert month-start table for one shipped MABIMS member-state generated data.
 *
 * The calendar key stays generic `mabims`; the member state is the manifest
 * authority and the dataset-id segment (lowercased ISO code).
 *
 * @internal
 */
final class MabimsMonthStartTable implements MonthStartTable
{
    /** Generator and commit pin that produced the shipped month-start tables. */
    private const DATA_SOURCE = 'tools/gen_hijri.py @ a7baa8b202790d3bc84c47a610ac763be6c0b7e7';

    /** Redistribution status of the generated tables. */
    private const DATA_LICENSE = 'MIT';

    /**
     * Bind one member state's generated table.
     *
     * @param MabimsCountry $country Supported member state.
     */
    public function __construct(private readonly MabimsCountry $country) {}

    /**
     * Stable calendar key.
     *
     * @return string Always 'mabims'; the member state is the manifest authority.
     */
    public function key(): string
    {
        return 'mabims';
    }

    /**
     * Manifest for this member state's generated dataset.
     *
     * @return CalendarManifest Dataset identity, authority, digest and pin.
     */
    public function manifest(): CalendarManifest
    {
        return new CalendarManifest(
            sprintf('hijri.dataset.mabims.%s.v1', strtolower($this->country->value)),
            new CalendarProvenance(
                $this->key(),
                CalendarFamily::MABIMS,
                CalendarCoverage::GENERATED_TABLE,
                authority: $this->country->value,
                range: sprintf(
                    '%d-%02d..%d-%02d AH',
                    MabimsMonthStarts::FIRST_YEAR,
                    MabimsMonthStarts::FIRST_MONTH,
                    MabimsMonthStarts::LAST_YEAR,
                    MabimsMonthStarts::LAST_MONTH,
                ),
                digest: MabimsMonthStarts::digestFor($this->country),
                source: self::DATA_SOURCE,
                license: self::DATA_LICENSE,
            ),
        );
    }

    /**
     * First supported Hijri month of the table.
     *
     * @return HijriDate First year, Muharram, day 1.
     */
    public function hijriStart(): HijriDate
    {
        return new HijriDate(
            MabimsMonthStarts::FIRST_YEAR,
            MabimsMonthStarts::FIRST_MONTH,
            1,
        );
    }

    /**
     * Generated month starts plus the sentinel, as civil dates.
     *
     * @return non-empty-list<CivilDate> Starts in stored order, sentinel last.
     */
    public function starts(): array
    {
        return MonthStartData::civilDates(MabimsMonthStarts::forCountry($this->country));
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/GeneratedMonthStartTablesTest.php`
Expected: PASS (2 tests).

- [ ] **Step 5: Allow the inert data classes outside `Strategies/`**

`tests/ArchShapeTest.php::testContextPortsAreImplementedInStrategies()` requires
every context-port implementation to live in `Strategies/` or appear in
`PLACEMENT_EXCEPTIONS`. Both generated-table classes live in `Hijri\Data` by
design (Decision 7), so extend the allow-list and update its docblock:

```php
    /**
     * Driven ports implemented outside Strategies/ by design.
     *
     * `MeanSolarCalculator` is internal Astro engine wiring;
     * `EphemerisConjunctionSearch` is a Moon service that owns the conjunction
     * search; the two `Hijri\Data` tables are inert generated data, not
     * strategies. Every name is exact so a new exception needs an explicit
     * reason.
     *
     * @var array<class-string, class-string>
     */
    private const PLACEMENT_EXCEPTIONS = [
        'AlFalaq\\AlFalaq\\Astro\\Services\\MeanSolarCalculator'
            => 'AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine',
        'AlFalaq\\AlFalaq\\Moon\\Services\\EphemerisConjunctionSearch'
            => 'AlFalaq\\AlFalaq\\Moon\\Contracts\\ConjunctionSearch',
        'AlFalaq\\AlFalaq\\Hijri\\Data\\UmmAlQuraMonthStartTable'
            => 'AlFalaq\\AlFalaq\\Hijri\\Contracts\\MonthStartTable',
        'AlFalaq\\AlFalaq\\Hijri\\Data\\MabimsMonthStartTable'
            => 'AlFalaq\\AlFalaq\\Hijri\\Contracts\\MonthStartTable',
    ];
```

Update the `testContextPortsAreImplementedInStrategies()` docblock from "except
for the two exact, documented seams" to "except for the exact, documented
seams". `testPlacementAllowListsDoNotRot()` already asserts each entry exists
outside `Strategies/` and implements its port.

Run: `vendor/bin/phpunit --no-coverage --filter testContextPortsAreImplementedInStrategies tests/ArchShapeTest.php`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add src/Hijri/Data/MonthStartData.php src/Hijri/Data/UmmAlQuraMonthStartTable.php src/Hijri/Data/MabimsMonthStartTable.php tests/Hijri/GeneratedMonthStartTablesTest.php tests/ArchShapeTest.php
git commit -m "feat(hijri): give generated tables manifest identities"
```

---

## Task 6: `CalendarRegistry`

**Files:**
- Create: `src/Hijri/Services/CalendarRegistry.php`
- Test: `tests/Hijri/CalendarRegistryTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use PHPUnit\Framework\TestCase;

/**
 * Keyed calendar lookup: legacy keys, dataset identities, no silent authority.
 */
final class CalendarRegistryTest extends TestCase
{
    /**
     * Default registers the legacy keys and all five dataset identities.
     *
     * @return void
     */
    public function testDefaultRegistersLegacyKeysAndEveryDatasetIdentity(): void
    {
        $keys = CalendarRegistry::default()->keys();

        self::assertContains('tabular', $keys);
        self::assertContains('uqu', $keys);
        self::assertContains('hijri.dataset.umm_al_qura.none.v1', $keys);

        foreach (MabimsCountry::cases() as $country) {
            self::assertContains(
                sprintf('hijri.dataset.mabims.%s.v1', strtolower($country->value)),
                $keys,
            );
        }
    }

    /**
     * The generic MABIMS key cannot choose a member state.
     *
     * @return void
     */
    public function testGenericMabimsKeyIsNotRegistered(): void
    {
        $this->expectException(ValidationException::class);
        CalendarRegistry::default()->get('mabims');
    }

    /**
     * Legacy keys keep their shipped implementations.
     *
     * @return void
     */
    public function testLegacyKeysKeepTheirShippedCalendars(): void
    {
        $registry = CalendarRegistry::default();

        self::assertInstanceOf(TabularCalendar::class, $registry->get('tabular'));
        self::assertInstanceOf(UmmAlQuraCalendar::class, $registry->get('uqu'));
    }

    /**
     * A dataset id resolves to the manifest-backed adapter.
     *
     * @return void
     */
    public function testDatasetIdentityResolvesToTheManifestAdapter(): void
    {
        $calendar = CalendarRegistry::default()->get('hijri.dataset.umm_al_qura.none.v1');

        self::assertInstanceOf(MonthStartTableCalendar::class, $calendar);
        self::assertSame('uqu', $calendar->name());
        self::assertSame(
            '1446-09-01',
            $calendar->fromGregorian(CivilDate::fromYmd(2025, 3, 1))->isoformat(),
        );
    }

    /**
     * `with()` copies; the original registry is unchanged.
     *
     * @return void
     */
    public function testWithReturnsANewRegistry(): void
    {
        $registry = CalendarRegistry::default();
        $custom = new MabimsCalendar(MabimsCountry::MY);
        $copy = $registry->with('custom', $custom);

        self::assertSame($custom, $copy->get('custom'));
        self::assertNotContains('custom', $registry->keys());
    }

    /**
     * Unknown keys throw with the known keys in the message.
     *
     * @return void
     */
    public function testUnknownKeyThrows(): void
    {
        try {
            CalendarRegistry::default()->get('nope');
            self::fail('expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertStringContainsString('nope', $exception->getMessage());
            self::assertStringContainsString('tabular', $exception->getMessage());
        }
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/CalendarRegistryTest.php`
Expected: FAIL with `Class "AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry" not found`.

- [ ] **Step 3: Write the minimal implementation**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Services;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Keyed lookup of Hijri calendars by calendar key or immutable dataset id.
 *
 * The default registry keeps the shipped keys (`tabular`, `uqu`) and adds the
 * five generated-table dataset identities. It deliberately has no generic
 * `mabims` key: choosing a member state is an authority decision the library
 * must not make silently.
 */
final class CalendarRegistry
{
    /**
     * @param array<string, HijriCalendar> $calendars Calendars keyed by calendar key or dataset id.
     */
    private function __construct(private readonly array $calendars) {}

    /**
     * Built-in registry: legacy keys plus the five shipped dataset identities.
     *
     * @return self Default registry.
     */
    public static function default(): self
    {
        $calendars = [
            'tabular' => new TabularCalendar(),
            'uqu' => new UmmAlQuraCalendar(),
        ];

        foreach (self::defaultTables() as $table) {
            $calendars[$table->manifest()->datasetId] = new MonthStartTableCalendar($table);
        }

        return new self($calendars);
    }

    /**
     * Copy with one calendar registered or replaced.
     *
     * @param string $key Calendar key or dataset id.
     * @param HijriCalendar $calendar Calendar to register.
     * @return self New registry; this instance is unchanged.
     */
    public function with(string $key, HijriCalendar $calendar): self
    {
        $calendars = $this->calendars;
        $calendars[$key] = $calendar;

        return new self($calendars);
    }

    /**
     * Resolve a calendar key or dataset id.
     *
     * @param string $key Calendar key or dataset id.
     * @return HijriCalendar Registered calendar.
     */
    public function get(string $key): HijriCalendar
    {
        if (! isset($this->calendars[$key])) {
            throw new ValidationException(sprintf(
                "Unknown calendar key '%s'; known keys: %s.",
                $key,
                implode(', ', $this->keys()),
            ));
        }

        return $this->calendars[$key];
    }

    /**
     * Registered keys in registration order.
     *
     * @return list<string> Calendar keys and dataset ids.
     */
    public function keys(): array
    {
        return array_keys($this->calendars);
    }

    /**
     * Five shipped generated-table datasets.
     *
     * @return list<MonthStartTable> Umm al-Qura plus four MABIMS member states.
     */
    private static function defaultTables(): array
    {
        return [
            new UmmAlQuraMonthStartTable(),
            new MabimsMonthStartTable(MabimsCountry::MY),
            new MabimsMonthStartTable(MabimsCountry::ID),
            new MabimsMonthStartTable(MabimsCountry::SG),
            new MabimsMonthStartTable(MabimsCountry::BN),
        ];
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/CalendarRegistryTest.php`
Expected: PASS (6 tests).

- [ ] **Step 5: Commit**

```bash
git add src/Hijri/Services/CalendarRegistry.php tests/Hijri/CalendarRegistryTest.php
git commit -m "feat(hijri): add keyed calendar registry"
```

---

## Task 7: Equivalence and converter acceptance tests

**Files:**
- Create: `tests/Hijri/MonthStartTableEquivalenceTest.php`
- Create: `tests/Hijri/CalendarManifestConverterTest.php`

No production code changes: these tests prove the new identities reproduce shipped behavior and document the policy facts.

- [ ] **Step 1: Write the equivalence test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStarts;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The manifest-backed adapters reproduce the shipped calendars byte-for-byte.
 */
final class MonthStartTableEquivalenceTest extends TestCase
{
    /**
     * Umm al-Qura: same provenance, conversions and month lengths at every month start.
     *
     * @return void
     */
    public function testUmmAlQuraAdapterMatchesTheShippedCalendar(): void
    {
        $legacy = new UmmAlQuraCalendar();
        $adapter = new MonthStartTableCalendar(new UmmAlQuraMonthStartTable());

        self::assertSame($legacy->calendarProvenance()->toArray(), $adapter->calendarProvenance()->toArray());

        foreach (array_slice(UmmAlQuraMonthStarts::STARTS, 0, -1) as $iso) {
            self::assertSameDateMatches($legacy, $adapter, $iso);
        }
    }

    /**
     * MABIMS: same provenance, conversions and month lengths for every country.
     *
     * @return void
     */
    public function testMabimsAdapterMatchesTheShippedCalendar(): void
    {
        foreach (MabimsCountry::cases() as $country) {
            $legacy = new MabimsCalendar($country);
            $adapter = new MonthStartTableCalendar(new MabimsMonthStartTable($country));

            self::assertSame($legacy->calendarProvenance()->toArray(), $adapter->calendarProvenance()->toArray());

            foreach (array_slice(MabimsMonthStarts::forCountry($country), 0, -1) as $iso) {
                self::assertSameDateMatches($legacy, $adapter, $iso, $country->value);
            }
        }
    }

    /**
     * Assert both calendars agree at one stored month start.
     *
     * @param \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $legacy Shipped calendar.
     * @param \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $adapter Manifest adapter.
     * @param string $iso Stored Gregorian day.
     * @param string $label Failure label.
     * @return void
     */
    private static function assertSameDateMatches(
        \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $legacy,
        \AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar $adapter,
        string $iso,
        string $label = 'uqu',
    ): void {
        $date = CivilDate::fromDateTime(new DateTimeImmutable($iso, new DateTimeZone('UTC')));
        $hijri = $legacy->fromGregorian($date);

        self::assertTrue($adapter->fromGregorian($date)->equals($hijri), $label . ' ' . $iso);
        self::assertTrue($adapter->toGregorian($hijri)->equals($date), $label . ' ' . $iso);
        self::assertSame(
            $legacy->monthLength($hijri->year, $hijri->month),
            $adapter->monthLength($hijri->year, $hijri->month),
            $label . ' ' . $iso,
        );
    }
}
```

- [ ] **Step 2: Write the converter acceptance test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Hijri;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\OffsetStore;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\MabimsCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Converter behavior is identical for the shipped calendars and their adapters.
 */
final class CalendarManifestConverterTest extends TestCase
{
    /**
     * Sunset frame, offset precedence and metadata match the shipped calendar.
     *
     * @return void
     */
    public function testConverterMetadataMatchesForLegacyAndAdapterCalendars(): void
    {
        $instant = new DateTimeImmutable('2025-03-01 15:00:00', new DateTimeZone('UTC'));
        $coordinates = Coordinates::fromDegrees(21.4225, 39.8262);
        $parameters = CalculationMethod::UMM_AL_QURA->defaultParameters();
        $converter = GregorianToHijriConverter::default();
        $offsets = new class implements OffsetStore {
            public function offsetDaysFor(HijriDate $date, HijriCalendar $calendar): int
            {
                return 1;
            }
        };

        $pairs = [[new UmmAlQuraCalendar(), new MonthStartTableCalendar(new UmmAlQuraMonthStartTable())]];

        foreach (MabimsCountry::cases() as $country) {
            $pairs[] = [new MabimsCalendar($country), new MonthStartTableCalendar(new MabimsMonthStartTable($country))];
        }

        foreach ($pairs as [$legacy, $adapter]) {
            foreach ([false, true] as $changeAtSunset) {
                $expected = $converter->convertWithMetadata(
                    $instant,
                    $legacy,
                    $coordinates,
                    $parameters,
                    $changeAtSunset,
                    $offsets,
                )->toArray();
                $actual = $converter->convertWithMetadata(
                    $instant,
                    $adapter,
                    $coordinates,
                    $parameters,
                    $changeAtSunset,
                    $offsets,
                )->toArray();

                self::assertSame($expected, $actual);
            }
        }
    }

    /**
     * A caller offset applies after conversion, not before.
     *
     * @return void
     */
    public function testCallerOffsetAppliesAfterTheAdapterConversion(): void
    {
        $converter = GregorianToHijriConverter::default();
        $calendar = new MonthStartTableCalendar(new UmmAlQuraMonthStartTable());
        $instant = new DateTimeImmutable('2024-06-07 12:00:00', new DateTimeZone('UTC'));
        $offset = new class implements OffsetStore {
            public function offsetDaysFor(HijriDate $date, HijriCalendar $calendar): int
            {
                return 1;
            }
        };

        self::assertSame('1445-12-01', $converter->convert($instant, $calendar)->isoformat());
        self::assertSame('1445-12-02', $converter->convert($instant, $calendar, offsets: $offset)->isoformat());
    }

    /**
     * Rule-generated UQ and arithmetic tabular disagree by one day on a pinned
     * date. That is a documented policy fact about two different rules, not a
     * tolerance failure.
     *
     * @return void
     */
    public function testUmmAlQuraAndTabularDisagreeByOneDayAsADocumentedPolicyFact(): void
    {
        $date = CivilDate::fromYmd(2024, 6, 7);

        self::assertSame('1445-11-30', (new TabularCalendar())->fromGregorian($date)->isoformat());
        self::assertSame('1445-12-01', (new UmmAlQuraCalendar())->fromGregorian($date)->isoformat());
    }
}
```

- [ ] **Step 3: Run both tests**

Run: `vendor/bin/phpunit --no-coverage tests/Hijri/MonthStartTableEquivalenceTest.php tests/Hijri/CalendarManifestConverterTest.php`
Expected: PASS.

- [ ] **Step 4: Commit**

```bash
git add tests/Hijri/MonthStartTableEquivalenceTest.php tests/Hijri/CalendarManifestConverterTest.php
git commit -m "test(hijri): prove manifest adapters match shipped behavior"
```

---

## Task 8: Inventory flip, API reference, documentation and full gate

**Files:**
- Modify: `tools/generate_api_inventory.php`
- Regenerate: `docs/artifacts/public-api-inventory.json`
- Modify: `docs/user/api-reference.md`
- Modify: `docs/hijri.md`
- Modify: `docs/user/hijri-converter.md`
- Modify: `docs/user/errors.md`
- Modify: `docs/user/migration.md`
- Modify: `CHANGELOG.md`
- Regenerate: `docs/user/changelog.md`

- [ ] **Step 1: Flip this PR's reserved rows in the generator**

In `tools/generate_api_inventory.php`:

1. Add to `$shippedClasses`:

```php
        $shippedClasses = [
            'LocalDateContext' => 'v0.6.0',
            'LocalWallTime' => 'v0.6.0',
            'ResolvesIanaZone' => 'v0.6.0',
            'LocalTimeDisambiguation' => 'v0.6.0',
            'DayRollover' => 'v0.6.0',
            'CalendarManifest' => 'v0.6.0',
            'MonthStartTable' => 'v0.6.0',
            'MonthStartTableCalendar' => 'v0.6.0',
            'CalendarRegistry' => 'v0.6.0',
        ];
```

2. Replace the hard-coded shipped note with a map:

```php
        $shippedNotes = [
            'LocalDateContext' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'LocalWallTime' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'ResolvesIanaZone' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'LocalTimeDisambiguation' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'DayRollover' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'CalendarManifest' => 'Shipped by P1.3 (PR 3); immutable dataset descriptor.',
            'MonthStartTable' => 'Shipped by P1.3 (PR 3); inert data port.',
            'MonthStartTableCalendar' => 'Shipped by P1.3 (PR 3); validating table adapter.',
            'CalendarRegistry' => 'Shipped by P1.3 (PR 3); keyed calendar lookup.',
        ];

        foreach (array_keys($classOwners) as $class) {
            $shippedIn = $shippedClasses[$class] ?? null;
            $add(
                $class,
                'class',
                $shippedIn === null ? 'reserved' : 'shipped',
                'core',
                $classOwners[$class],
                $shippedIn ?? 'unreleased',
                $shippedIn === null
                    ? 'Reserved class; flips to shipped in its implementation commit.'
                    : ($shippedNotes[$class] ?? 'Shipped by its implementation commit; immutable additive core type.'),
            );
        }
```

3. Flip the five dataset identities:

```php
        foreach ([
            'hijri.dataset.umm_al_qura.none.v1',
            'hijri.dataset.mabims.my.v1',
            'hijri.dataset.mabims.id.v1',
            'hijri.dataset.mabims.sg.v1',
            'hijri.dataset.mabims.bn.v1',
        ] as $id) {
            $add(
                $id,
                'dataset_id',
                'shipped',
                'core',
                'P1 §6',
                'v1',
                'Generated-table dataset identity shipped by P1.3 (PR 3).',
                false,
                false,
                'v0.6.0',
            );
        }
```

Leave `alfalaq.hijri.calendar_manifest` and the three `manifest_key.*` rows `reserved`; PR 5 ships them.

- [ ] **Step 2: Regenerate the inventory and check it**

Run:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: `Wrote public API inventory: ...` then `Public API inventory is current: ...`.

- [ ] **Step 3: Update the API reference**

In the Hijri table of `docs/user/api-reference.md`, add:

```markdown
| `Hijri\ValueObjects\CalendarManifest` | `__construct(string $datasetId, CalendarProvenance $provenance, ?CivilDate $effectiveDate = null)`; dataset id grammar `hijri.dataset.<family>.<authority-or-none>.v<int>` validated against the provenance family and lowercased authority; `revision` is derived from the id; table-backed coverage only (official tables also need an effective date) |
| `Hijri\Contracts\MonthStartTable` | `key(): string`; `manifest(): CalendarManifest`; `hijriStart(): HijriDate` (first month of `starts()`, day 1); `starts(): list<CivilDate>` (month starts plus one sentinel; inert data only) |
| `Hijri\Strategies\MonthStartTableCalendar` | `__construct(MonthStartTable)`; validates ascending starts, 29/30-day months, canonical SHA-256 digest and a day-1 Hijri anchor; implements `HijriCalendar` and `DescribesCalendar`; no I/O |
| `Hijri\Services\CalendarRegistry` | `default(): self` (registers `tabular`, `uqu` and the five dataset ids); `with(string $key, HijriCalendar): self`; `get(string $key): HijriCalendar`; `keys(): list<string>`; the generic `mabims` key is not registered because it cannot choose a member state |
```

Update the existing `Hijri\Exceptions\HijriDataException` row to:

```markdown
| `Hijri\Exceptions\HijriDataException` | `forMonthStart(string $iso)`; `forEmptyTable(string $calendar)`; `forNonAscendingStarts(string $calendar, string $previous, string $next)`; `forInvalidMonthLength(string $calendar, int $days)`; `forDigestMismatch(string $calendar, string $expected, string $actual)`; `forInvalidHijriStart(string $calendar, string $iso)`; malformed table data (shipped or caller-supplied); extends `AlFalaqException` |
```

- [ ] **Step 4: Update contributor and user docs**

`docs/hijri.md` — add a section:

```markdown
## Calendar manifests and dataset identity

A table-backed calendar dataset is identified by
`hijri.dataset.<family>.<authority-or-none>.v<int>`. The family segment is the
provenance family value; the authority segment is the lowercased authority code
or `none`; the trailing revision is the only revision fact. A changed source,
range or rule requires a new revision, never a silent rewrite.

The shipped generated tables carry:

- `hijri.dataset.umm_al_qura.none.v1` (key `uqu`, still `generated_table`);
- `hijri.dataset.mabims.my.v1`, `.id.v1`, `.sg.v1`, `.bn.v1` (key `mabims`,
  authority is the uppercase member-state code).

`CalendarManifest` is a data-package descriptor; per-result identity is still
`CalendarProvenance`. `MonthStartTable` supplies inert data only: `key()`,
`manifest()`, `hijriStart()` and `starts()` (month starts plus a sentinel).
`MonthStartTableCalendar` validates the whole table at construction and throws
`HijriDataException` for malformed data. The canonical digest is
`sha256("\n".join(starts))` over every entry including the sentinel, with no
trailing newline.

The digest check is integrity against data supplied by the same package, not
authenticity: signing, release verification and rollback identity belong to the
P3 supply-chain workstream. `CalendarRegistry::default()` resolves `tabular`,
`uqu` and the five dataset ids; the generic `mabims` key is absent because it
cannot choose a member state.
```

`docs/user/hijri-converter.md` — add a short paragraph:

```markdown
### Choosing a dataset explicitly

`CalendarRegistry::default()` resolves the shipped calendar keys and the
immutable dataset ids `hijri.dataset.umm_al_qura.none.v1` and
`hijri.dataset.mabims.{my,id,sg,bn}.v1`. There is no generic `mabims` entry:
selecting a member state is the caller's authority decision. The `uqu` key is
unchanged and remains a generated table, not an official Saudi dataset.
```

`docs/user/errors.md` — replace the `HijriDataException` paragraph:

```markdown
**`HijriDataException` — "the table data is corrupt."** The table failed
construction-time validation: a month start did not round-trip `YYYY-MM-DD`
(for example `2023-02-30`, which PHP would otherwise normalize to March 2),
starts did not strictly ascend, a month was not 29 or 30 days, the digest
disagreed with the manifest, or the anchor was not day 1. Both shipped
generated tables and caller-supplied `MonthStartTable` packages are validated.
It extends `AlFalaqException` directly, not `ValidationException`, because
retrying with different input cannot fix the data — regenerate shipped tables
with `tools/gen_hijri.py`, or correct the data package.
```

`docs/user/migration.md` under `## 0.6.0 (Release B, in progress)` add:

```markdown
- P1.3 (PR 3) adds `CalendarManifest`, `MonthStartTable`,
  `MonthStartTableCalendar` and `CalendarRegistry`. Existing calendar keys,
  conversions, metadata and `HijriCalculationOutcome::toArray()` are unchanged;
  the new dataset ids are additive.
```

- [ ] **Step 5: Add the changelog entry and regenerate the published page**

Under `## [Unreleased]` → `### Added` in `CHANGELOG.md`:

```markdown
- P1.3 calendar manifest and generic table adapter (Release B, PR 3):
  `CalendarManifest`, the inert `MonthStartTable` port, the validating
  `MonthStartTableCalendar` adapter and `CalendarRegistry` in `Hijri`. The
  shipped generated tables gain the immutable identities
  `hijri.dataset.umm_al_qura.none.v1` and
  `hijri.dataset.mabims.{my,id,sg,bn}.v1`; `uqu` keeps its key and
  `generated_table` status. No conversion, metadata shape, warning code,
  status meaning, golden row or runtime dependency changed.
```

Then run:

```bash
composer changelog
composer changelog:check
```

Expected: the published page is regenerated and the check passes.

- [ ] **Step 6: Run the narrow gates**

```bash
composer lint
composer test-unit
composer cs
composer stan
composer arch
composer changelog:check
composer validate --strict
composer api-inventory:check
```

Expected: all green. If `composer cs` reports diffs, run `composer cs-fix` and re-run.

- [ ] **Step 7: Run the full gate**

```bash
composer ci
```

Expected: green with the 95% coverage ratchet intact. If the PR is labelled `release-readiness`, also run `composer mutation` (sharded by CI in the workflow; locally it is the full Infection gate).

- [ ] **Step 8: Commit**

```bash
git add tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md docs/hijri.md docs/user/hijri-converter.md docs/user/errors.md docs/user/migration.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs(hijri): document manifest identities and ship PR 3 inventory rows"
```

---

## Acceptance checklist

- [ ] `CalendarManifest` rejects malformed ids, family/authority mismatches, non-table coverage and official tables without an effective date; `revision` is derived only.
- [ ] `MonthStartTableCalendar` rejects empty tables, duplicates/non-ascending starts, 28/31-day months, digest mismatches and non-day-1 anchors with `HijriDataException`.
- [ ] The five dataset identities exist, are `shipped` in the inventory with `shipped_in = v0.6.0`, and their manifests carry the existing digests and source pins.
- [ ] `uqu` is still `uqu` / `generated_table`; no existing output, metadata shape or golden row changed.
- [ ] Adapter conversions, month lengths and converter metadata equal the shipped calendars at every stored month start, including sunset frame and caller offsets.
- [ ] A pinned one-day UQ-vs-tabular disagreement is recorded as a policy fact, not a tolerance failure.
- [ ] `CalendarRegistry` has no generic `mabims` key; unknown keys throw with the known keys listed.
- [ ] `tests/ArchShapeTest.php` lists both `Hijri\Data` table classes in `PLACEMENT_EXCEPTIONS`; the placement gate and its anti-rot check are green.
- [ ] `composer ci` is green; the reserved `alfalaq.hijri.calendar_manifest` schema id and `manifest_key.*` rows stay reserved for PR 5.

## Self-review

- **Spec coverage:** §6 types (4 classes), dataset ids (5), validation list (ascending, contiguous months, 29/30, duplicates, range, digest, version/revision), trust boundary, revision-as-one-fact, official-table separation, forward/reverse range, sunset frame, offset precedence, one-day disagreement, no output change, docs/API reference/migration/changelog and inventory flip are each mapped to a task.
- **Placeholders:** none; every production step carries full code and every test step carries runnable test code.
- **Type consistency:** `MonthStartTable` methods are `key`, `manifest`, `hijriStart`, `starts`; the adapter, both data classes, the fixture and the registry use exactly those names. `CalendarManifest` exposes `datasetId`, `provenance`, `effectiveDate`, `revision` consistently.
- **Arch gate:** every class-like and public/protected method in the `src/` snippets has a docblock summary, `@param` for each parameter and `@return` for each declared non-void return; `Hijri/Data/` is not exempt from `ArchDocsTest`. The two data classes are added to `ArchShapeTest::PLACEMENT_EXCEPTIONS` because they implement a driven port outside `Strategies/`; `testPlacementAllowListsDoNotRot()` proves the entries are real and still needed.
- **Known follow-up:** PR 5 will serialize `CalendarManifest` (including `dataset_id`, `effective_date`, `revision`) and ship `alfalaq.hijri.calendar_manifest`; this plan deliberately does not add `toArray()`.
