# Release C PR 1 — Core Convenience Facade Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add the frozen P1.5 root facade `AlFalaq\AlFalaq\AlFalaq` that delegates to existing services, returns unchanged value objects, and never chooses an authority, zone or clock.

**Architecture:** A `final` composition surface with `default()`/`with(...)` factories, explicit constructor injection of the seven existing services plus the two registries. Every operation calls a shipped service once; the facade adds only profile/string-key resolution and boundary validation. The optional `LocalDateContext` is a display input: the facade validates rollover requirements but retains no state — callers pass the same context to `SchemaSerializer::wrap()` for the P1.6 `display` block.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 1 row; gate section; order `1 → 2 → {3,4,5} → 6 → {7,8,9} → 10`).
- Governing design: `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §8, §11, §15; `docs/design/2026-12-14-p3-ecosystem-delivery-and-adoption.md` §5.
- Existing services verified on `main`: `PrayerTimesCalculator::defaultFor()`/`::calculateWithMetadata()`, `TimetableService::monthly()`/`monthlyWithMetadata()`, `NextPrayerResolver::default()->resolve()`, `QiblaCalculator::default()->calculate()`/`calculateWithMetadata()`, `CrescentCalculator::default()->evaluate()`/`atSunsetWithMetadata()`/`evaluateWithMetadata()`, `GregorianToHijriConverter::default()->convert()`/`convertWithMetadata()`, `CalendarRegistry::default()->get()`, `ProfileRegistry::default()->get()`, `SchemaSerializer::default()->wrap($payload, ?LocalDateContext)`.
- **Repository:** `al-falaq/al-falaq` only. No external repo is touched by this plan. `al-falaq/laravel` adopts this facade later in PR 6.

**In scope:** one new root class, wiring tests, one executable `docs/integrations.md` recipe, API-reference section, inventory row flip (`AlFalaq\AlFalaq\AlFalaq`), changelog entry.

**Out of scope:** new warning codes/status meanings, changed service signatures/results/goldens/metadata schema/`toArray()` shapes, a container, a clock read, cache/batch code (PR 2), facade methods beyond P1 §8.

**Branch:** `impl/release-c-pr1-facade`, split from the documentation branch after the spec/plan docs land.

## Decisions this plan locks

1. The facade accepts `CalculationParameters|CalculationProfile` where P1 §8 names it; a profile contributes `->parameters` verbatim and never re-derives policy.
2. A string calendar key resolves through `CalendarRegistry`; an unknown key throws the registry's `ValidationException`. No key is invented.
3. `SUNSET` rollover requires explicit coordinates and parameters; `FAJR` throws `ValidationException`. The facade provides no Fajr path in 0.7.0 — `convertAtFajr()` is a separately gated future API (P1 §5/§8), not a callable entry point here.
4. The facade holds no display state. `SchemaSerializer::wrap()` — already shipped — owns the `display` block when a caller passes the same context.
5. Six opt-in metadata siblings return the frozen outcome envelopes unchanged.
6. The single-day delegate is derived per call via
   `PrayerTimesCalculator::defaultFor($parameters)` unless a calculator is
   injected explicitly through `with()`; the facade never silently falls back
   to the hardwired `default()` strategy set for non-default rules.

## File structure

Create:
- `src/AlFalaq.php`
- `tests/Wiring/FacadeTest.php`
- `docs/plans/2026-12-14-release-c-pr1-facade.md` (this plan)

Modify:
- `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated)
- `docs/user/api-reference.md`, `docs/integrations.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated)

---

## Task 1: Write the failing facade wiring test

**Files:** Create `tests/Wiring/FacadeTest.php`

- [ ] **Step 1: Add the test that asserts facade/service equality and boundary rejection**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Wiring;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\HighLatitudeRule;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

final class FacadeTest extends TestCase
{
    public function testFacadePrayerTimesEqualsDirectCalculator(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $parameters = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(
            PrayerTimesCalculator::defaultFor($parameters)->calculate($coordinates, $date, $parameters)->toArray(),
            AlFalaq::default()->prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function testFacadeUsesParametersDerivedStrategyForCustomRules(): void
    {
        // default() wiring (MiddleOfNight/NearestLatitude) must not silently
        // replace a caller-selected rule; the facade follows defaultFor().
        $coordinates = Coordinates::fromDegrees(60.0, 10.0);
        $date = CivilDate::fromYmd(2026, 2, 14);
        $parameters = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters()
            ->withHighLatitudeRule(HighLatitudeRule::SEVENTH_OF_NIGHT)
            ->withPolarCircleRule(PolarCircleRule::NEAREST_DAY);

        self::assertSame(
            PrayerTimesCalculator::defaultFor($parameters)->calculate($coordinates, $date, $parameters)->toArray(),
            AlFalaq::default()->prayerTimes($coordinates, $date, $parameters)->toArray(),
        );
    }

    public function testSunsetRolloverWithoutBoundaryInputsThrows(): void
    {
        $context = LocalDateContext::fromZone(
            'Asia/Kuala_Lumpur',
            CivilDate::fromYmd(2026, 12, 14),
            DayRollover::SUNSET,
        );

        $this->expectException(ValidationException::class);
        AlFalaq::default()->hijriDate(
            new \DateTimeImmutable('2026-12-14 12:00:00', new \DateTimeZone('UTC')),
            'tabular',
            null,
            null,
            $context,
        );
    }

    public function testFajrRolloverIsNotAFacadeOperation(): void
    {
        $context = LocalDateContext::fromZone(
            'Asia/Kuala_Lumpur',
            CivilDate::fromYmd(2026, 12, 14),
            DayRollover::FAJR,
        );

        $this->expectException(ValidationException::class);
        AlFalaq::default()->prayerTimes(
            Coordinates::fromDegrees(3.1390, 101.6869),
            CivilDate::fromYmd(2026, 12, 14),
            CalculationMethod::JAKIM->defaultParameters(),
            $context,
        );
    }

    public function testUnknownCalendarKeyThrows(): void
    {
        $this->expectException(ValidationException::class);
        AlFalaq::default()->hijriDate(
            new \DateTimeImmutable('2026-12-14 12:00:00', new \DateTimeZone('UTC')),
            'not-a-calendar',
        );
    }

    public function testConvertHijriUsesCalendarToGregorian(): void
    {
        $date = new \AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate(1448, 1, 1);
        $calendar = \AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry::default()->get('tabular');

        self::assertTrue($date->equals($calendar->fromGregorian(AlFalaq::default()->convertHijri($date, $calendar))));
    }

    public function testConvertWithMetadataReturnsUnchangedEnvelopeShape(): void
    {
        $outcome = AlFalaq::default()->hijriDateWithMetadata(
            new \DateTimeImmutable('2026-12-14 12:00:00', new \DateTimeZone('UTC')),
            'tabular',
        );

        self::assertSame(['result', 'metadata'], array_keys($outcome->toArray()));
        self::assertSame('1.1', $outcome->toArray()['metadata']['schema_version']);
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

```bash
vendor/bin/phpunit tests/Wiring/FacadeTest.php --no-coverage
```

Expected: FAIL — `Class "AlFalaq\AlFalaq\AlFalaq" not found`.

## Task 2: Implement the facade

**Files:** Create `src/AlFalaq.php`

- [ ] **Step 1: Add the class with all P1 §8 operations and metadata siblings**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\OffsetStore;
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriCalculationOutcome;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\Prayer\Services\NextPrayerResolver;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\Prayer\ValueObjects\NextPrayer;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaCalculationOutcome;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\Moon\ValueObjects\CrescentGeometryOutcome;
use AlFalaq\AlFalaq\Moon\ValueObjects\CrescentEvaluationOutcome;

/**
 * Thin composition facade over the shipped services (P1.5).
 *
 * It holds no state beyond its injected services, reads no clock, infers no
 * zone, profile or authority, and never imports Astro. Advanced operations stay
 * on the underlying services.
 */
final class AlFalaq
{
    /**
     * Bind the delegates used by every operation.
     *
     * A null single-day calculator means "derive it from each call's parameters"
     * via PrayerTimesCalculator::defaultFor(); with() can inject an explicit one.
     */
    private function __construct(
        private readonly ?PrayerTimesCalculator $prayerCalculator,
        private readonly TimetableService $timetable,
        private readonly NextPrayerResolver $nextPrayerResolver,
        private readonly QiblaCalculator $qiblaCalculator,
        private readonly CrescentCalculator $crescentCalculator,
        private readonly GregorianToHijriConverter $hijriConverter,
        private readonly CalendarRegistry $calendars,
        private readonly ProfileRegistry $profiles,
    ) {}

    /** Build the facade with the shipped default services. */
    public static function default(): self
    {
        return new self(
            null,
            TimetableService::default(),
            NextPrayerResolver::default(),
            QiblaCalculator::default(),
            CrescentCalculator::default(),
            GregorianToHijriConverter::default(),
            CalendarRegistry::default(),
            ProfileRegistry::default(),
        );
    }

    /** Return a copy with selected delegates replaced (explicit wiring only). */
    public function with(
        ?PrayerTimesCalculator $prayerCalculator = null,
        ?TimetableService $timetable = null,
        ?QiblaCalculator $qiblaCalculator = null,
        ?CrescentCalculator $crescentCalculator = null,
        ?GregorianToHijriConverter $hijriConverter = null,
        ?CalendarRegistry $calendars = null,
        ?ProfileRegistry $profiles = null,
    ): self {
        return new self(
            $prayerCalculator ?? $this->prayerCalculator,
            $timetable ?? $this->timetable,
            $this->nextPrayerResolver,
            $qiblaCalculator ?? $this->qiblaCalculator,
            $crescentCalculator ?? $this->crescentCalculator,
            $hijriConverter ?? $this->hijriConverter,
            $calendars ?? $this->calendars,
            $profiles ?? $this->profiles,
        );
    }

    /** One single-day prayer schedule. */
    public function prayerTimes(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): PrayerSchedule {
        $this->assertDisplayOnly($context);
        $resolved = self::params($parameters);

        return $this->prayerCalculator($resolved)->calculate($coordinates, $date, $resolved);
    }

    /** @return list<PrayerSchedule> One schedule per day, in order. */
    public function monthlyPrayerTimes(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): array {
        $this->assertDisplayOnly($context);

        return $this->timetable->monthly($coordinates, $year, $month, self::params($parameters));
    }

    /** Resolve the upcoming prayer from two explicit schedules. */
    public function nextPrayer(
        PrayerSchedule $today,
        PrayerSchedule $tomorrow,
        \DateTimeImmutable $nowUtc,
    ): NextPrayer {
        return $this->nextPrayerResolver->resolve($today, $tomorrow, $nowUtc);
    }

    /** True-north Qibla result. */
    public function qibla(Coordinates $coordinates): QiblaResult
    {
        return $this->qiblaCalculator->calculate($coordinates);
    }

    /** @return array{yallop: mixed, odeh: mixed, mabims1992: mixed, neomabims2021: mixed} Verdicts keyed by criterion. */
    public function crescentVisibility(
        Coordinates $coordinates,
        CivilDate $date,
        ?float $deltaTOverride = null,
    ): array {
        return $this->crescentCalculator->evaluate($coordinates, $date, $deltaTOverride);
    }

    /** Convert one instant to a Hijri date under an explicitly named calendar. */
    public function hijriDate(
        \DateTimeImmutable $instant,
        string|HijriCalendar $calendar,
        ?Coordinates $coordinates = null,
        ?CalculationParameters $parameters = null,
        ?LocalDateContext $context = null,
        ?OffsetStore $offsets = null,
    ): HijriDate {
        return $this->hijriConverter->convert(
            $instant,
            $this->calendar($calendar),
            self::sunsetCoordinates($context, $coordinates),
            self::sunsetParameters($context, $parameters),
            self::sunsetRequested($context),
            $offsets,
        );
    }

    /** Reverse conversion through the explicitly named calendar. */
    public function convertHijri(HijriDate $date, string|HijriCalendar $calendar): CivilDate
    {
        return $this->calendar($calendar)->toGregorian($date);
    }

    /** Single-day schedule plus frozen provenance. */
    public function prayerTimesWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): PrayerCalculationOutcome {
        $this->assertDisplayOnly($context);
        $resolved = self::params($parameters);

        return $this->prayerCalculator($resolved)->calculateWithMetadata($coordinates, $date, $resolved);
    }

    /** @return list<PrayerCalculationOutcome> One outcome per day. */
    public function monthlyPrayerTimesWithMetadata(
        Coordinates $coordinates,
        int $year,
        int $month,
        CalculationParameters|CalculationProfile $parameters,
        ?LocalDateContext $context = null,
    ): array {
        $this->assertDisplayOnly($context);

        return $this->timetable->monthlyWithMetadata($coordinates, $year, $month, self::params($parameters));
    }

    /** Qibla result plus provenance. */
    public function qiblaWithMetadata(Coordinates $coordinates): QiblaCalculationOutcome
    {
        return $this->qiblaCalculator->calculateWithMetadata($coordinates);
    }

    /** Sunset geometry plus provenance. */
    public function crescentGeometryWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        ?float $deltaTOverride = null,
    ): CrescentGeometryOutcome {
        return $this->crescentCalculator->atSunsetWithMetadata($coordinates, $date, $deltaTOverride);
    }

    /** Criterion verdicts plus provenance. */
    public function crescentEvaluationWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        ?float $deltaTOverride = null,
    ): CrescentEvaluationOutcome {
        return $this->crescentCalculator->evaluateWithMetadata($coordinates, $date, $deltaTOverride);
    }

    /** Hijri date plus provenance. */
    public function hijriDateWithMetadata(
        \DateTimeImmutable $instant,
        string|HijriCalendar $calendar,
        ?Coordinates $coordinates = null,
        ?CalculationParameters $parameters = null,
        ?LocalDateContext $context = null,
        ?OffsetStore $offsets = null,
    ): HijriCalculationOutcome {
        return $this->hijriConverter->convertWithMetadata(
            $instant,
            $this->calendar($calendar),
            self::sunsetCoordinates($context, $coordinates),
            self::sunsetParameters($context, $parameters),
            self::sunsetRequested($context),
            $offsets,
        );
    }

    /** Resolve a string key through the shipped registry; unknown keys throw. */
    private function calendar(string|HijriCalendar $calendar): HijriCalendar
    {
        return is_string($calendar) ? $this->calendars->get($calendar) : $calendar;
    }

    /** Profiles contribute their parameters verbatim. */
    private static function params(CalculationParameters|CalculationProfile $parameters): CalculationParameters
    {
        return $parameters instanceof CalculationProfile ? $parameters->parameters : $parameters;
    }

    /**
     * Select the single-day pipeline from the caller's parameters unless a
     * calculator was injected explicitly. This keeps facade output identical
     * to PrayerTimesCalculator::defaultFor($parameters) for non-default rules.
     */
    private function prayerCalculator(CalculationParameters $parameters): PrayerTimesCalculator
    {
        return $this->prayerCalculator ?? PrayerTimesCalculator::defaultFor($parameters);
    }

    /** FAJR is never a facade rollover. */
    private function assertDisplayOnly(?LocalDateContext $context): void
    {
        if ($context !== null && $context->rollover === DayRollover::FAJR) {
            throw new ValidationException('FAJR rollover is not a facade operation; Fajr rollover is not provided by the 0.7.0 facade.');
        }
    }

    private static function sunsetRequested(?LocalDateContext $context): bool
    {
        return $context !== null && $context->rollover === DayRollover::SUNSET;
    }

    private static function sunsetCoordinates(?LocalDateContext $context, ?Coordinates $coordinates): ?Coordinates
    {
        if (self::sunsetRequested($context) && $coordinates === null) {
            throw new ValidationException('SUNSET rollover requires explicit coordinates.');
        }

        return $coordinates;
    }

    private static function sunsetParameters(?LocalDateContext $context, ?CalculationParameters $parameters): ?CalculationParameters
    {
        if (self::sunsetRequested($context) && $parameters === null) {
            throw new ValidationException('SUNSET rollover requires explicit calculation parameters.');
        }

        return $parameters;
    }
}
```

- [ ] **Step 2: Run the facade test and the architecture group**

```bash
vendor/bin/phpunit tests/Wiring/FacadeTest.php --no-coverage
composer arch
```

Expected: both green. `ArchDocsTest` requires the docblocks shown above; `ArchShapeTest` requires `final` and no `Astro\` import.

- [ ] **Step 3: Commit the implementation slice**

```bash
git add src/AlFalaq.php tests/Wiring/FacadeTest.php
git commit -m "feat(facade): add P1.5 root facade over shipped services"
```

## Task 3: Publish the facade recipe and inventory identity

**Files:** `docs/integrations.md`, `docs/user/api-reference.md`, `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `CHANGELOG.md`, `docs/user/changelog.md`

- [ ] **Step 1: Add the executable facade recipe to `docs/integrations.md`**

````markdown
## Convenience facade

For common workflows the root facade composes the shipped services. It never
reads a clock, infers a zone or selects an authority; ambiguous choices require
an explicit profile or parameter set. Display context is presentation only —
pass the same context to `SchemaSerializer::wrap()` to record the P1.6 `display`
block.

```php
use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2026, 12, 14);
$parameters = CalculationMethod::JAKIM->defaultParameters();

$schedule = AlFalaq::default()->prayerTimes($coordinates, $date, $parameters);
$outcome = AlFalaq::default()->prayerTimesWithMetadata($coordinates, $date, $parameters);
```
````

- [ ] **Step 2: Add the API-reference section and identity row**

In `docs/user/api-reference.md`, add a `## Root facade` section listing the seven operations and six metadata siblings, then add this row to the identity register:

```markdown
| class | `AlFalaq\AlFalaq\AlFalaq` | P1.5 facade; delegates only, no hidden defaults |
```

- [ ] **Step 3: Flip the inventory row and regenerate**

In `tools/generate_api_inventory.php`, add to `$shippedClasses`:

```php
            'AlFalaq\\AlFalaq\\AlFalaq' => 'v0.7.0',
```

and add the matching note to `$shippedNotes` (the generator throws
`LogicException('Missing shipped note for …')` without it):

```php
            'AlFalaq\\AlFalaq\\AlFalaq' => 'Shipped by P1.5 (PR 1); delegates to shipped services, no hidden defaults.',
```

Then:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: the facade class is `shipped`, `first_version: v0.7.0`, and its methods are discovered.

- [ ] **Step 4: Add the changelog entry and regenerate**

Add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md`: P1.5 facade with the frozen operation set, no calculation/warning/status/schema change. Then:

```bash
composer changelog
composer changelog:check
```

- [ ] **Step 5: Verify and commit**

```bash
composer lint
composer cs
composer stan
composer test-unit
composer arch
composer api-inventory:check
composer changelog:check
composer validate --strict
git add docs/integrations.md docs/user/api-reference.md tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json CHANGELOG.md docs/user/changelog.md
git commit -m "docs(facade): publish facade recipe, API reference and inventory"
```

## Task 4: Final gates and reviewer pass

- [ ] **Step 1: Run the full gate**

```bash
composer ci
```

Expected: green with the 95% coverage ratchet intact; no golden row changed.

- [ ] **Step 2: Reviewer pass**

Run the read-only `al-falaq-reviewer` subagent over `origin/main...HEAD`; fix actionable findings and re-run the narrow gates before pushing. Open the PR with the `release-readiness` label (this PR touches `src/` and `tests/`).

## Exit checks (fresh-eyes self-review)

- [ ] All seven operations and six metadata siblings exist and return unchanged value objects.
- [ ] `SUNSET` without both boundary inputs throws; `FAJR` always throws at the facade.
- [ ] Facade/service equality tests are green for preset and non-default rule sets; no `Astro\` import; no clock read; no hidden authority.
- [ ] Inventory row is `shipped` at `v0.7.0`; API reference and docs map agree.
- [ ] No warning code, status meaning, golden row, `toArray()` shape, metadata schema or runtime dependency changed.
