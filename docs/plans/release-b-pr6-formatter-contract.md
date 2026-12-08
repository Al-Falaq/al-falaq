# Release B PR 6 — Formatter Contract and Locale Identity Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the core half of P1.1: `LocaleId` (a validated, restricted BCP 47 identity) and `FormatsLabels` (a key-based, locale-neutral presentation port) in `SharedKernel`, with no translated strings, no `intl` requirement and no change to any calculation output or wire payload.

**Architecture:** `LocaleId` parses a deliberately narrow BCP 47 subset and owns only normalised subtags plus strict parent truncation; fallback order is a formatter policy, not a value-object rule. `FormatsLabels` is a driven port keyed by frozen domain/key strings so `SharedKernel` never imports `Prayer`, `Hijri` or a locale package. The optional `al-falaq/locale` package supplies the actual formatters in a later PR; this PR freezes only the contract and its documented boundary.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer PER, no new runtime dependency.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-05-release-b-pr-plan.md` (PR 6 row, dependency order `1 → {2, 3, 6} → 4 → 5 → {7, 8} → 9`, per-PR gate).
- Readiness brief: `docs/plans/2026-12-05-release-b-locale-formatting-readiness.md`.
- Frozen design: `docs/design/2026-12-04-p1-global-support-and-interoperability.md` §4, §11, §13–§14.
- Design-gate ADR: `docs/artifacts/2026-12-05-release-b-design-gate-adr.md` §2.
- Existing seams: `SharedKernel\ValueObjects\LibraryVersion` (readonly VO + static factory + validation), `SharedKernel\ValueObjects\LocalDateContext` (edge type), `SharedKernel\Contracts\IdentifiesCalculationSource` (driven port shape), `tests/SharedKernel/LocalDateContextTest.php`, `tools/generate_api_inventory.php`, `docs/user/api-reference.md`.

**In scope:** two core classes, two unit test files, the inventory flip for `LocaleId`, `FormatsLabels` and the six label domains, API reference, contributor/user docs, docs-site sidebar entry, migration note, errors note, changelog.

**Out of scope:** the optional `al-falaq/locale` package and its seed labels/`intl` adapter (PR 7), JSON Schema documents and serializers (PR 5 — `alfalaq.formatted_labels` stays `reserved`), profile registry (PR 4), official datasets (PR 8), facade/exports/CLI (Release C), any translated string in `src/`, any `intl` requirement, any golden or numeric change.

**Naming note:** the accepted plan numbers the **core formatter contract as PR 6**; P1.6 canonical schemas remain PR 5. This plan implements PR 6 only, despite the branch name `impl/p1-6-formatter-contract`.

This plan is committed on `impl/p1-6-formatter-contract` before implementation; the commit steps below apply during implementation.

## Decisions this plan locks

1. **`LocaleId` exposes exactly six public operations**: `fromString`, `language`, `script`, `region`, `parent`, `__toString`. The §11 register freezes the class identity, not its method list; these are the minimum needed by PR 4 (`CalculationProfile::language: ?LocaleId`) and PR 7 (formatter construction).
2. **Normalisation is canonical BCP 47 casing** (language lowercase, script title case, region uppercase), and mixed-case input is accepted. Rejecting non-canonical input would contradict "accepts any well-formed tag in the supported subset".
3. **Region accepts two ASCII letters or three ASCII digits** (UN M49 numeric region); script is exactly four ASCII letters; variants, extensions, private use and grandfathered tags are rejected. The single regex is the whole grammar, so there is no second source of truth.
4. **`parent()` is strict BCP 47 truncation only**: drop region first, then script. `ar-EG → ar`, `ar-Latn-EG → ar-Latn → ar`, `ar → null`. The formatter's `ar-EG → ar → en` fallback is explicitly a separate policy and is not implemented here.
5. **`FormatsLabels` has no constants and no implementation in core**. Direction and domain/key strings are documented values, and an unknown key is returned unchanged by *implementors* (PR 7); the core does not implement the port, so no `ArchShapeTest` placement exception is needed (`SharedKernel\Contracts` is already excluded from that gate).
6. **Core validation uses the existing `ValidationException`**, with a message naming the rejected tag and pointing at the published Localization guide by title (not an unvalidated `docs/...` path); no new exception class, warning code or status.
7. **First version pin for all flipped reserved rows is `v0.6.0`**, matching the shipped P1.2/P1.3 rows; generation is identical before and after the tag.

## File structure

Create:

- `src/SharedKernel/ValueObjects/LocaleId.php`
- `src/SharedKernel/Contracts/FormatsLabels.php`
- `tests/SharedKernel/LocaleIdTest.php`
- `tests/SharedKernel/FormatsLabelsTest.php`
- `docs/user/localization.md`

Modify:

- `tools/generate_api_inventory.php` (flip this PR's reserved rows)
- `docs/artifacts/public-api-inventory.json` (regenerated by the generator, never hand-edited)
- `docs/user/api-reference.md`
- `ARCHITECTURE.md`
- `docs/README.md` (plan link + status line)
- `docs_site/astro.config.mjs` (sidebar entry)
- `docs/user/migration.md`
- `docs/user/errors.md`
- `CHANGELOG.md`
- `docs/user/changelog.md` (regenerated by `composer changelog`)

No file under `src/Prayer`, `src/Qibla`, `src/Moon`, `src/Hijri` or `src/Astro` changes. No golden row changes.

---

## Task 1: `LocaleId` value object

**Files:**
- Create: `src/SharedKernel/ValueObjects/LocaleId.php`
- Test: `tests/SharedKernel/LocaleIdTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use PHPUnit\Framework\TestCase;

final class LocaleIdTest extends TestCase
{
    public function testParsesAndNormalisesSupportedSubsets(): void
    {
        foreach ([
            'ar' => 'ar',
            'ar-EG' => 'ar-EG',
            'ar-Arab-EG' => 'ar-Arab-EG',
            'EN-latn-us' => 'en-Latn-US',
            'en-LATN-us' => 'en-Latn-US',
            'ms-419' => 'ms-419',
            'fil-PH' => 'fil-PH',
        ] as $input => $expected) {
            self::assertSame($expected, (string) LocaleId::fromString($input));
        }
    }

    public function testExposesNormalisedSubtags(): void
    {
        $id = LocaleId::fromString('FA-IR');

        self::assertSame('fa', $id->language());
        self::assertNull($id->script());
        self::assertSame('IR', $id->region());
    }

    public function testParentUsesStrictBcp47Truncation(): void
    {
        self::assertNull(LocaleId::fromString('en')->parent());
        self::assertSame('ar', LocaleId::fromString('ar-EG')->parent()?->__toString());
        self::assertSame('ar-Latn', LocaleId::fromString('ar-Latn-EG')->parent()?->__toString());
        self::assertSame('ar', LocaleId::fromString('ar-Latn')->parent()?->__toString());
    }

    public function testRejectsTagsOutsideTheSupportedSubset(): void
    {
        foreach ([
            '',
            'e',
            'engl',
            '123',
            'en-Latnx',
            'en-U',
            'en-1',
            'en-ABC',
            'en--US',
            'en-US-',
            'en-US-u-ca-islamic',
            'en-US-x-private',
            'en-US-POSIX',
            'en-US-Latn',
            'en-Latn-US-EG',
        ] as $tag) {
            try {
                LocaleId::fromString($tag);
                self::fail(sprintf('Expected locale tag "%s" to be rejected.', $tag));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('Invalid locale tag', $exception->getMessage());
            }
        }
    }

    public function testPublicSurfaceIsFrozen(): void
    {
        $methods = array_map(
            static fn(\ReflectionMethod $method): string => $method->getName(),
            (new \ReflectionClass(LocaleId::class))->getMethods(\ReflectionMethod::IS_PUBLIC),
        );
        sort($methods);

        self::assertSame(['__toString', 'fromString', 'language', 'parent', 'region', 'script'], $methods);
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/phpunit --no-coverage tests/SharedKernel/LocaleIdTest.php`
Expected: FAIL with `Class "AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId" not found`.

- [ ] **Step 3: Write the minimal implementation**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Restricted BCP 47 locale identity for presentation-only formatting.
 *
 * The supported subset is a language of two or three ASCII letters, an
 * optional four-letter script and an optional region of two letters or three
 * digits. Variants, extensions, private-use subtags and grandfathered tags are
 * rejected. Subtags are normalised to BCP 47 casing: language lowercase,
 * script title case, region uppercase. This object never consults CLDR or ICU,
 * never reads the clock and never infers a locale from coordinates; fallback
 * order is a formatter policy documented in the published Localization guide.
 */
final readonly class LocaleId
{
    /** Supported grammar: language, optional script, optional region. */
    private const TAG_PATTERN = '/\A([A-Za-z]{2,3})(?:-([A-Za-z]{4}))?(?:-([A-Za-z]{2}|[0-9]{3}))?\z/';

    /**
     * Hold the normalised subtags.
     *
     * @param string $language Lowercase two- or three-letter language.
     * @param string|null $script Title-case four-letter script, or null.
     * @param string|null $region Uppercase two-letter or three-digit region, or null.
     */
    private function __construct(
        private string $language,
        private ?string $script,
        private ?string $region,
    ) {}

    /**
     * Parse a supported BCP 47 tag into a validated locale identity.
     *
     * @param string $tag A language tag in the supported subset.
     * @return self Normalised locale identity.
     */
    public static function fromString(string $tag): self
    {
        if (preg_match(self::TAG_PATTERN, $tag, $matches, PREG_UNMATCHED_AS_NULL) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid locale tag "%s": expected 2-3 letter language, optional 4-letter script, optional 2-letter or 3-digit region. See the Localization guide.',
                $tag,
            ));
        }

        $language = strtolower($matches[1]);
        $script = $matches[2] !== null ? ucfirst(strtolower($matches[2])) : null;
        $region = $matches[3] !== null ? strtoupper($matches[3]) : null;

        return new self($language, $script, $region);
    }

    /**
     * The lowercase language subtag.
     *
     * @return string Two- or three-letter language.
     */
    public function language(): string
    {
        return $this->language;
    }

    /**
     * The title-case script subtag, if supplied.
     *
     * @return string|null Four-letter script or null.
     */
    public function script(): ?string
    {
        return $this->script;
    }

    /**
     * The uppercase region subtag, if supplied.
     *
     * @return string|null Two-letter or three-digit region, or null.
     */
    public function region(): ?string
    {
        return $this->region;
    }

    /**
     * Strict BCP 47 parent: drop the most specific subtag, one step at a time.
     *
     * @return self|null Parent identity, or null for a bare language.
     */
    public function parent(): ?self
    {
        if ($this->region !== null) {
            return new self($this->language, $this->script, null);
        }

        if ($this->script !== null) {
            return new self($this->language, null, null);
        }

        return null;
    }

    /**
     * Canonical BCP 47 tag string.
     *
     * @return string Normalised language[-script][-region] tag.
     */
    public function __toString(): string
    {
        $parts = [$this->language];

        if ($this->script !== null) {
            $parts[] = $this->script;
        }

        if ($this->region !== null) {
            $parts[] = $this->region;
        }

        return implode('-', $parts);
    }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `vendor/bin/phpunit --no-coverage tests/SharedKernel/LocaleIdTest.php`
Expected: PASS (5 tests).

- [ ] **Step 5: Do not commit yet**

The PR plan requires the reserved-row flip, regenerated inventory and API-reference
row in the same commit as a newly discovered class. Leave these files uncommitted
and continue to Task 2; the single commit happens at Task 3 Step 6.

## Task 2: `FormatsLabels` driven port

**Files:**
- Create: `src/SharedKernel/Contracts/FormatsLabels.php`
- Test: `tests/SharedKernel/FormatsLabelsTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use PHPUnit\Framework\TestCase;

final class FormatsLabelsTest extends TestCase
{
    public function testPortDeclaresTheFourFrozenOperations(): void
    {
        $reflection = new \ReflectionClass(FormatsLabels::class);
        self::assertTrue($reflection->isInterface());

        $names = array_map(
            static fn(\ReflectionMethod $method): string => $method->getName(),
            $reflection->getMethods(),
        );
        sort($names);
        self::assertSame(['direction', 'label', 'locale', 'number'], $names);

        foreach (['locale' => LocaleId::class, 'direction' => 'string', 'label' => 'string', 'number' => 'string'] as $method => $expected) {
            $returnType = $reflection->getMethod($method)->getReturnType();
            self::assertInstanceOf(\ReflectionNamedType::class, $returnType);
            self::assertSame($expected, $returnType->getName());
        }
    }

    public function testNumberAcceptsIntOrFloatAndLabelUsesTwoStringKeys(): void
    {
        $reflection = new \ReflectionClass(FormatsLabels::class);

        $numberParameters = $reflection->getMethod('number')->getParameters();
        self::assertCount(1, $numberParameters);
        $numberParameter = $numberParameters[0] ?? null;
        self::assertInstanceOf(\ReflectionParameter::class, $numberParameter);
        self::assertSame('value', $numberParameter->getName());

        $numberType = $numberParameter->getType();
        self::assertInstanceOf(\ReflectionUnionType::class, $numberType);
        $parts = [];
        foreach ($numberType->getTypes() as $type) {
            self::assertInstanceOf(\ReflectionNamedType::class, $type);
            $parts[] = $type->getName();
        }
        sort($parts);
        self::assertSame(['float', 'int'], $parts);

        self::assertSame(
            ['domain', 'key'],
            array_map(
                static fn(\ReflectionParameter $parameter): string => $parameter->getName(),
                $reflection->getMethod('label')->getParameters(),
            ),
        );

        $labelTypes = [];
        foreach ($reflection->getMethod('label')->getParameters() as $parameter) {
            $type = $parameter->getType();
            self::assertInstanceOf(\ReflectionNamedType::class, $type);
            $labelTypes[] = $type->getName();
        }
        self::assertSame(['string', 'string'], $labelTypes);
    }
}
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `vendor/bin/phpunit --no-coverage tests/SharedKernel/FormatsLabelsTest.php`
Expected: ERROR with `ReflectionException: Class "AlFalaq\AlFalaq\SharedKernel\Contracts\FormatsLabels" does not exist`.

- [ ] **Step 3: Write the minimal implementation**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;

/**
 * Key-based presentation port for locale packages outside the calculation core.
 *
 * Frozen label domains are `prayer`, `hijri_month`, `criterion`, `warning`,
 * `status` and `method`; an implementation returns the key unchanged when it
 * has no translation. Formatted strings are presentation only: ISO dates,
 * enum values, units, machine statuses and calculation results stay
 * locale-neutral. This port never feeds astronomy and never reads the clock.
 */
interface FormatsLabels
{
    /**
     * Locale this formatter renders.
     *
     * @return LocaleId Validated presentation locale.
     */
    public function locale(): LocaleId;

    /**
     * Text direction for the rendered locale.
     *
     * @return string Either 'ltr' or 'rtl'.
     */
    public function direction(): string;

    /**
     * Render a number in the configured numbering system.
     *
     * The package defaults are `latn` for `en`, `arab` for `ar` and
     * `arabext` for `fa`; an implementor may override the system explicitly.
     *
     * @param int|float $value Finite numeric value.
     * @return string Localised digit string, never a numeric type.
     */
    public function number(int|float $value): string;

    /**
     * Translate one frozen domain/key pair, or return the key unchanged.
     *
     * @param string $domain One of the six frozen label domains.
     * @param string $key Key inside that domain; unknown keys are returned unchanged.
     * @return string Presentation label; machine identifiers are never rewritten.
     */
    public function label(string $domain, string $key): string;
}
```

- [ ] **Step 4: Run both new tests to verify they pass**

Run: `vendor/bin/phpunit --no-coverage tests/SharedKernel/LocaleIdTest.php tests/SharedKernel/FormatsLabelsTest.php`
Expected: PASS (7 tests).

- [ ] **Step 5: Do not commit yet**

As with `LocaleId`, the inventory and reference changes must be in the same
commit. Leave these files uncommitted and continue to Task 3.

## Task 3: Flip the reserved inventory rows and document the public surface

**Files:**
- Modify: `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json` (generated), `docs/user/api-reference.md`, `ARCHITECTURE.md`, `docs/README.md`, `CONTEXT.md`, `AGENTS.md`

- [ ] **Step 1: Flip this PR's reserved rows in the generator**

In `tools/generate_api_inventory.php`, extend `$shippedClasses` (currently lines 403–413) with:

```php
            'LocaleId' => 'v0.6.0',
            'FormatsLabels' => 'v0.6.0',
```

and extend `$shippedNotes` (currently lines 415–425) with:

```php
            'LocaleId' => 'Shipped by P1.1 (PR 6); restricted BCP 47 locale identity.',
            'FormatsLabels' => 'Shipped by P1.1 (PR 6); key-based presentation port.',
```

Then replace the label-domain loop (currently lines 456–458) with:

```php
        foreach (['prayer', 'hijri_month', 'criterion', 'warning', 'status', 'method'] as $domain) {
            $add('label_domain.' . $domain, 'label_domain', 'shipped', 'core', 'P1 §4', '1.0', 'Shipped by P1.1 (PR 6); formatter label domain; unknown keys must be ignored.', true, true, 'v0.6.0');
        }
```

`alfalaq.formatted_labels`, `AlFalaq\Locale\*`, `numbering_system.*` and every other reserved row stay untouched.

- [ ] **Step 2: Regenerate the inventory and check it**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
```

Expected: `Wrote public API inventory: docs/artifacts/public-api-inventory.json`, then `Public API inventory is current: docs/artifacts/public-api-inventory.json`. In the JSON, the two new class rows carry `first_version: "v0.6.0"` and the six `label_domain.*` rows carry `status: "shipped"`.

- [ ] **Step 3: Update the API reference**

Add this row after the `LocalWallTime` row in the SharedKernel table (`docs/user/api-reference.md`):

```markdown
| `SharedKernel\ValueObjects\LocaleId` | `fromString(string $tag): self` (restricted BCP 47: 2–3 letter language, optional 4-letter script, optional 2-letter or 3-digit region; canonical casing; invalid tags throw `ValidationException`); `language()`, `script()`, `region()`, `parent(): ?self` (strict BCP 47 truncation); `__toString()` |
```

Add this row after the `IdentifiesCalculationSource` row in the same table:

```markdown
| `SharedKernel\Contracts\FormatsLabels` | Key-based presentation port for the optional locale package: `locale(): LocaleId`, `direction(): string` (`ltr`/`rtl`), `number(int\|float $value): string`, `label(string $domain, string $key): string`; frozen domains `prayer`, `hijri_month`, `criterion`, `warning`, `status`, `method`; unknown keys return the key unchanged. Never called by calculation or serialization |
```

- [ ] **Step 4: Update the architecture and contributor map**

In `ARCHITECTURE.md`, replace the SharedKernel bullet (lines 118–125) with:

```markdown
- `src/SharedKernel/` — cross-context foundation. `ValueObjects/`
  (`Coordinates`, `CivilDate`, `Angle`, `Minutes`, `JulianDay`, `Kaaba`,
  `LocalDateContext`, `LocalWallTime`, `LocaleId`), `Enums/` (`DayRollover`,
  `LocalTimeDisambiguation`, …),
  `Exceptions/` (`AlFalaqException` base, `ValidationException`,
  `AstronomicalException`, `ConfigurationException`, …),
  `Contracts/` (`DomainException`, `IdentifiesCalculationSource`,
  `FormatsLabels` — the presentation port implemented by the optional locale
  package), `Traits/` (`HasWithersGuard`, `ResolvesCalculationSources`,
  `ValidatesFinite`, `ResolvesIanaZone`).
```

In `docs/README.md` line 48, make two sentence-level edits and change nothing else in the row:

1. After `P1.2 civil-time types and P1.3 calendar manifest/registry have landed on the \`0.6.0\` line;` insert exactly: `P1.1 core contract (\`LocaleId\`, \`FormatsLabels\`) has also landed.` The existing `the remaining P1 workstreams are pending.` clause then covers the formatter package.
2. Replace `Implementation: [P1.3 plan](plans/2026-12-07-release-b-pr3-calendar-manifest.md).` with `Implementation: [P1.3 plan](plans/2026-12-07-release-b-pr3-calendar-manifest.md), [P1.1 core plan](plans/release-b-pr6-formatter-contract.md).`

Keep the scope description, the `§11` sentence, and all five Release B readiness links unchanged.

- [ ] **Step 5: Update the project-status sentences**

In `CONTEXT.md`, replace lines 61–65 with:

```markdown
versioned as `0.5.0`**. On the `0.6.0` line P1.2 civil-time types, the P1.3
calendar manifest, `MonthStartTable` port, `MonthStartTableCalendar` adapter,
`CalendarRegistry`, and the P1.1 core contract (`LocaleId`, `FormatsLabels`)
have landed. Still deferred:
P1.1 edge formatter package, P1.6 JSON Schema, and
P2.x configurable models, observation reports, magnetic model and caches.
```

In `AGENTS.md`, replace the Release B sentence (lines 36–41) with:

```markdown
complete and versioned as `0.5.0`**. Release B is in progress: P1.2 added the
opt-in civil-time types (`LocalDateContext`, `LocalWallTime`, `DayRollover`,
`LocalTimeDisambiguation`), P1.3 added the calendar manifest, `MonthStartTable`
port, `MonthStartTableCalendar` adapter and `CalendarRegistry`, and P1.1 added
`LocaleId` and `FormatsLabels` on the `0.6.0` line; the rest of P1 and the
remaining P2 programme stay deferred. Canonical facts: `docs/applicability.md`; validation
contract: `docs/validation.md`.
```

- [ ] **Step 6: Commit the whole core slice, then check the gate at this commit**

```bash
git add src/SharedKernel/ValueObjects/LocaleId.php tests/SharedKernel/LocaleIdTest.php src/SharedKernel/Contracts/FormatsLabels.php tests/SharedKernel/FormatsLabelsTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md ARCHITECTURE.md docs/README.md CONTEXT.md AGENTS.md
git commit -m "feat(shared-kernel): add locale identity and formatter contract"
composer arch
```

Expected: `composer arch` is green at this commit — both new classes are
discovered, `shipped` in the inventory and documented in the API reference,
and the six `label_domain.*` rows are shipped. No earlier commit contains a
discovered-but-reserved new class.

## Task 4: Published localization page, docs-site wiring, migration and errors

**Files:**
- Create: `docs/user/localization.md`
- Modify: `docs_site/astro.config.mjs`, `docs/user/migration.md`, `docs/user/errors.md`

- [ ] **Step 1: Add the published localization page**

Create `docs/user/localization.md` with exactly this content:

```markdown
---
title: Localization
description: Locale identities and the formatter contract — localized labels stay out of calculation and wire payloads.
---

# Localization

al-falaq computes in UTC and returns typed values. Presentation labels are a
separate concern: the core provides a locale identity and a formatter contract,
while an optional `al-falaq/locale` package supplies the actual formatters.
No translation string, `intl` extension or CLDR/ICU data is part of the core
runtime.

## Locale identities

`LocaleId::fromString()` accepts a deliberately restricted BCP 47 subset: a
two- or three-letter language, an optional four-letter script and an optional
two-letter or three-digit region. Subtags are normalised to BCP 47 casing.

```php
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;

$locale = LocaleId::fromString('EN-latn-us'); // "en-Latn-US"
$locale->language();                          // "en"
$locale->script();                            // "Latn"
$locale->region();                            // "US"
(string) LocaleId::fromString('ar-EG')->parent(); // "ar"
```

Variants, extensions, private-use subtags and grandfathered tags are rejected
with a `ValidationException`. `parent()` is strict BCP 47 truncation only; it
does not choose a fallback locale and never reads the clock or infers a locale
from coordinates.

## Formatter contract

`FormatsLabels` is a key-based driven port. It declares four operations:
`locale(): LocaleId` (the validated locale), `direction(): string` (`ltr` or
`rtl`), `number(int|float $value): string` (localised digits) and
`label(string $domain, string $key): string` (returns the key unchanged when it
has no translation). Implementations live in the optional `al-falaq/locale`
package; do not redeclare the interface in application code.

The frozen domains are `prayer`, `hijri_month`, `criterion`, `warning`,
`status` and `method`. An implementation returns the key unchanged when it has
no translation; it never invents one. The key sets are fixed by the design
spec: prayer markers, Hijri months 1–12, the four criterion names, the eight
warning codes, the five statuses and the 19 method values.

## Fallback boundary

The formatter owns fallback, not `LocaleId`: `ar-EG → ar → en`, `fa-IR → fa → en`,
and `ms-MY → en` with machine keys unchanged for any label not supplied by a
community pack. Default numbering is `latn` for `en`, `arab` for `ar` and
`arabext` for `fa`, and an implementation may override it explicitly. Unknown
label keys return the key unchanged in every numbering system. The
deterministic seed pack covers `en`, `ar` and `fa`; Urdu,
Malay, Indonesian, Turkish, Bengali and other scripts are community-pack-only,
each with a declared MIT-compatible license and a named owner. The fallback
formatter works without `intl`; `IntlLabelFormatter` is opt-in.

Formatted strings are presentation output only. Outcome schemas keep ISO dates,
enum values, units and machine statuses locale-neutral, so a mixed
localized/ISO output is a formatter concern, not a schema change. No formatted
string is written into an astronomical value object.
```

- [ ] **Step 2: Wire the page into the docs site**

In `docs_site/astro.config.mjs`, insert this entry after the `Timezones & Display` block (lines 111–114) and before `Framework Integration`:

```js
        {
          label: 'Localization',
          link: '/localization/',
        },
```

Leave every historical `docs_site/src/content/versions/*.json` snapshot untouched; release snapshots are handled in the release-prep PR.

- [ ] **Step 3: Add the migration note**

In `docs/user/migration.md`, insert after the `Calendar dataset identities` section (line 29):

```markdown
### Locale identity and formatter contract — no migration required

`LocaleId` and `FormatsLabels` are opt-in additions in `SharedKernel`. They
carry a validated BCP 47 identity and a key-based presentation port; no
translated string, numbering system, `intl` requirement, calculation output,
`toArray()` shape or wire field changed. See [Localization](../localization/).
```

- [ ] **Step 4: Add the validation-error note**

In `docs/user/errors.md`, change the `ValidationException` paragraph (line 28) from `non-finite geometry. The message names the value and the valid range:` to `non-finite geometry, or a locale tag outside the restricted BCP 47 subset. For numeric inputs the message names the value and the valid range:`.

Then insert this sentence after the paragraph's code block closes at line 39:

```markdown
For an invalid locale tag, `LocaleId::fromString()` throws `ValidationException`
naming the tag and the supported grammar; see [Localization](../localization/).
```

- [ ] **Step 5: Commit**

```bash
git add docs/user/localization.md docs_site/astro.config.mjs docs/user/migration.md docs/user/errors.md
git commit -m "docs(formatting): publish the locale contract and fallback boundary"
```

## Task 5: Changelog and verification

**Files:**
- Modify: `CHANGELOG.md`, `docs/user/changelog.md` (generated)

- [ ] **Step 1: Add the changelog entry**

Insert this bullet under `## [Unreleased]` → `### Added`, after the P1.3 bullet (line 27):

```markdown
- P1.1 core formatter contract (Release B, PR 6): `LocaleId` and
  `FormatsLabels` in `SharedKernel`. `LocaleId` validates and normalises a
  restricted BCP 47 subset with strict parent truncation; `FormatsLabels` is a
  key-based presentation port with six frozen label domains. Formatting remains
  presentation-only, the optional locale package is a separate delivery, and
  no calculation, golden row, warning code, status meaning, metadata schema,
  `toArray()` shape or runtime dependency changed.
```

- [ ] **Step 2: Regenerate the published changelog**

```bash
composer changelog
composer changelog:check
```

Expected: the published page is regenerated and the check reports it is current.

- [ ] **Step 3: Run the narrow gates**

```bash
composer lint
composer cs
composer stan
composer arch
composer test-unit
composer changelog:check
composer validate --strict
composer api-inventory:check
```

Expected: all green, no coverage floor change, no baseline added, no golden drift. `composer arch` must report the reserved-identifier and documented-class gates green with `LocaleId` and `FormatsLabels` discovered and documented.

- [ ] **Step 4: Run the full gate**

```bash
composer ci
```

Expected: green with the 95% coverage ratchet intact. Label the PR `release-readiness` so CI runs the sharded mutation gate; CI groups runs by PR head commit, so a later push does not cancel an in-flight shard. No numeric drift means no before/after golden row explanation is required.

- [ ] **Step 5: Commit and hand off**

```bash
git add CHANGELOG.md docs/user/changelog.md
git commit -m "docs(formatting): record PR 6 in the changelog"
```

Definition of done for this PR: both classes are documented in the API reference, all reserved rows for this PR are shipped with `v0.6.0` pins in the same commit that created the classes, `alfalaq.formatted_labels` remains reserved for PR 5, no `src/` file outside `SharedKernel` changed, and `composer ci` evidence is attached to the PR.

---

## Exit checks (fresh-eyes self-review)

- [ ] Every §4 requirement is covered: restricted BCP 47 identity (Task 1), six frozen label domains and unknown-key rule (Task 2 contract doc + Task 4 page), presentation-only wire rule (Task 4 page), no `intl` in core (composer.json untouched), deterministic fallback documented but unimplemented (Task 4 page).
- [ ] The §11 identities are unchanged: only `LocaleId`, `FormatsLabels` and the six label-domain rows flip; class first versions pin `v0.6.0`.
- [ ] No placeholder text, no "similar to Task N", no undefined type: `LocaleId`, `FormatsLabels`, `ValidationException` and all commands are defined in this plan or already exist in the checkout.
- [ ] Type names are consistent across Tasks 1–5: `LocaleId::fromString`, `language()`, `script()`, `region()`, `parent()`, `__toString()`; interface methods `locale()`, `direction()`, `number()`, `label()`.
- [ ] The next PR (4, profile registry) can consume `CalculationProfile::language: ?LocaleId` without an undefined type, and PR 5 can freeze `alfalaq.formatted_labels` against a shipped contract.
