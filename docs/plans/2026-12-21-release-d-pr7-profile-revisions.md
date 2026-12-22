# Release D PR 7 — Profile Revisions Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Ship the concrete `CalculationProfile` revisions frozen by the PR 6 profile-research ADR: register them through `ProfileRegistry`, prove the before/after vectors and the no-silent-override rule, flip the pre-reserved profile inventory rows to `shipped` in `v0.8.0`, and update the user-facing method/migration documentation — without a new `CalculationMethod` case or any default-output change.

**Architecture:** A jurisprudence difference is a value in `CalculationProfile::create()` with an immutable id `prayer.profile.<namespace>.<name>.v<int>`, not an enum case. `ProfileRegistry::default()` keeps the 18 legacy aliases first, in enum declaration order, and appends the PR 6 revisions; `with()` still rejects a duplicate id instead of replacing a rule under the same identity. The facade resolves a profile's `parameters` verbatim, so a caller's own `with*()` adjustments remain authoritative. Inventory rows are flipped in the same commit that registers the classes/values; generated artifacts are never hand-edited.

**Tech Stack:** PHP 8.2, PHPUnit 11, PHPStan max, PER style, generated JSON inventory, Starlight docs, zero runtime dependencies.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-21-release-d-pr-plan.md` (PR 7 row; `6 → 7` dependency; `{…, 7} → 8 → 9` gate).
- Governing design: P2 spec §7 (P2.4 — additional jurisprudence profiles), §10 (reserved identifier register), §12 (verification), §13 (acceptance); Release D design spec (`docs/design/2026-12-21-release-d-advanced-astronomy.md`, profile-research evidence gate and `0.8.0` target).
- Evidence gate: the PR 6 governance ADR (plan `docs/plans/2026-12-21-release-d-pr6-profile-research-adr.md`) freezes the **concrete** revision ids, exact numeric rules, geographic/effective scope, alternatives/dissent, before/after vectors and independent reviewer. Read those ids and vectors from that record; never invent one here.
- **Repository:** `al-falaq/al-falaq` only. No external repository is edited; no optional magnetic package is involved in this PR.
- **In scope:** `src/Prayer/Services/ProfileRegistry.php`, its tests, a new profile-revision test with the PR 6 vectors, `tools/generate_api_inventory.php` + regenerated `docs/artifacts/public-api-inventory.json`, `docs/user/api-reference.md`, `docs/user/calculation-methods.md`, `docs/user/migration.md`, `CHANGELOG.md` + regenerated `docs/user/changelog.md`.
- **Out of scope:** a new `CalculationMethod` case (`method_case.new` stays reserved), any change to a legacy alias's parameters or to `default()` numeric output, a new warning code or `CalculationStatus` meaning, changes to metadata schema `1.1` or any `toArray()` key order, src/ clock or I/O, a version bump (PR 9 owns `LibraryVersion::CURRENT`), a tag or GitHub Release.
- Any new contributor or user page added by this PR gets its `docs/README.md` map row in the **same commit** as the target file (`ArchDocsTest::testDocsMapLinksResolve` resolves every map link).

**Branch:** `impl/release-d-pr7-profile-revisions`. Open with the `release-readiness` label after the reviewer pass (this PR touches `src/`, `tests/` and `tools/`).

## Decisions this plan locks

1. The concrete ids, numeric rules, scope, alternatives/dissent and before/after vectors come **only** from the PR 6 ADR. The grammar `prayer.profile.<namespace>.<name>.v<int>` is a placeholder here; an implementation that invents an id is a defect.
2. A revision is a `CalculationProfile` value; `method_case.new` remains `reserved`/forbidden and the 19-case enum surface is frozen.
3. `ProfileRegistry::default()` appends the revisions after all 18 legacy aliases, in the order fixed by PR 6; the aliases remain byte-for-byte identical and keep their leading positions; `with()` duplicate rejection is unchanged.
4. Selection is opt-in: a profile is applied only when a caller passes it. `params()` contributes its parameters verbatim, and a caller-adjusted profile (`$profile->parameters->withFajrAngle(...)`) is never silently re-resolved back to the revision's defaults.
5. This is an additive minor change: flip `profile_id.community` / `profile_id.authority` from `reserved` to `shipped` and seed one `profile_id` row per concrete revision with `shipped_in: v0.8.0`; no existing identity, schema version, golden row, warning, status or dependency changes.
6. Every changed numeric value is backed by the PR 6 before/after vectors and ADR id; a rule with no accepted source stays a documented extension recipe and is **not** registered.

---

## Task 1: Test-first the revision selection and precedence

**Files:** `tests/Prayer/CalculationProfileRevisionTest.php` (new), `tests/Prayer/ProfileRegistryTest.php` (update)

- [ ] **Step 1: Write the failing vector and precedence tests**

Using the **concrete ids and vectors from the PR 6 ADR**, add a test class that asserts: (a) each revision resolves from `ProfileRegistry::default()`; (b) its `parameters->toArray()` equals the ADR's frozen expected record; (c) feeding those parameters through `PrayerTimesCalculator::defaultFor()` yields the ADR's before/after marker vectors; (d) a caller-adjusted profile keeps the adjusted value **through `AlFalaq::prayerTimes()`**, so the facade's `params()` resolver is exercised, not just the service; (e) no `CalculationMethod` case was added (`count(CalculationMethod::cases()) === 19`). Sketch:

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use PHPUnit\Framework\TestCase;

final class CalculationProfileRevisionTest extends TestCase
{
    public function testConcreteRevisionResolvesWithAdrParameters(): void
    {
        // Replace the id/expected record with the PR 6 ADR values verbatim.
        $profile = ProfileRegistry::default()->get('prayer.profile.<namespace>.<name>.v<int>');

        self::assertSame(/* ADR parameter record */ [], $profile->parameters->toArray());
    }

    public function testCallerAdjustmentIsNotSilentlyOverridden(): void
    {
        $profile = ProfileRegistry::default()->get('prayer.profile.<namespace>.<name>.v<int>');
        // Use an angle clearly different from the revision's frozen default.
        $adjusted = $profile->parameters->withFajrAngle(12.0);
        $adjustedProfile = CalculationProfile::create(
            $profile->id,
            $adjusted,
            $profile->authority ?? 'test-authority',
            $profile->source ?? 'test-source',
            $profile->version ?? 'v1',
        );
        $c = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates::fromDegrees(3.1390, 101.6869);
        $d = \AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate::fromYmd(2026, 12, 14);

        // Exercise the facade resolver (AlFalaq::params), not just the service:
        // a resolver that restores profile defaults would produce the same Fajr.
        $facade = \AlFalaq\AlFalaq\AlFalaq::default();
        $profileResult = $facade->prayerTimes($c, $d, $profile);
        $adjustedResult = $facade->prayerTimes($c, $d, $adjustedProfile);

        // Direct calculation with the same adjusted parameters, for a case
        // where the 12° angle materially affects Fajr.
        $directAdjusted = \AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator::defaultFor($adjusted)
            ->calculate($c, $d);

        self::assertSame(12.0, $adjusted->fajrAngle);
        // Compare timestamps, not DateTimeImmutable object identity (two objects
        // for the same instant are not identical). A resolver that rewrites 12°
        // to 15° would differ from the 18° profile but fail this equality.
        self::assertSame($directAdjusted->fajr->getTimestamp(), $adjustedResult->fajr->getTimestamp());
        self::assertNotSame($profileResult->fajr->getTimestamp(), $adjustedResult->fajr->getTimestamp());
    }

    public function testNoNewCalculationMethodCase(): void
    {
        self::assertCount(19, CalculationMethod::cases());
    }
}
```

- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Prayer/CalculationProfileRevisionTest.php --no-coverage
```

Expected: FAIL — `ValidationException` for the unknown id (the revision is not registered yet).

- [ ] **Step 3: Update the registry-count test (red before implementation)**

`tests/Prayer/ProfileRegistryTest.php::testDefaultRegistersExactlyThe18LegacyAliasesInEnumOrder()` currently asserts `array_keys(self::aliases()) === ProfileRegistry::default()->keys()`. Change it to assert the 18 aliases are still the **first** keys in enum order, followed by the exact ordered list of concrete revision ids from PR 6, and add a test that each revision resolves and that re-registering one is rejected. Run it to confirm it fails:

```bash
vendor/bin/phpunit tests/Prayer/ProfileRegistryTest.php --no-coverage
```

## Task 2: Implement and register the concrete revisions

**Files:** `src/Prayer/Services/ProfileRegistry.php`

- [ ] **Step 1: Build each revision as a `CalculationProfile` value**

In `ProfileRegistry::default()`, after the legacy-alias loop, create each revision with `CalculationProfile::create(...)` using the id, parameters (built with the shipped `CalculationParameters::with*()` methods), authority, source, version, country, language and effective date fixed by the PR 6 ADR. Use a private static helper with a docblock; keep the long short-name imports unambiguous. Update the class and `default()` docblocks: "the 18 legacy aliases in enum declaration order, followed by the P2.4 revisions from PR 6". Do **not** change `with()`, `get()`, `keys()` behavior or the 18 aliases' construction.

- [ ] **Step 2: Go green**

```bash
vendor/bin/phpunit tests/Prayer/CalculationProfileRevisionTest.php tests/Prayer/ProfileRegistryTest.php --no-coverage
```

Expected: PASS — vectors match, aliases unchanged, precedence holds, 19 enum cases.

## Task 3: Flip and seed the inventory rows

**Files:** `tools/generate_api_inventory.php`, `docs/artifacts/public-api-inventory.json`, `docs/user/api-reference.md`

- [ ] **Step 1: Flip the pre-reserved profile rows**

Only when PR 6's ADR actually accepts and freezes concrete revisions: in `reserved()`, change the `profile_id.community` / `profile_id.authority` rows from `reserved` to `shipped` with `shipped_in` `v0.8.0` and notes naming P2 §7 / PR 6 / PR 7, and add one `profile_id` row per concrete revision id (`prayer.profile.<namespace>.<name>.v<int>` from PR 6), `shipped_in: v0.8.0`, `owner_spec: P2 §7 / PR 6`, note "Immutable jurisprudence revision; source/scope/vectors in the PR 6 ADR." If every PR 6 candidate remains research because no qualified source or independent reviewer was available, **skip PR 7** or keep both reservation rows `reserved` — never flip or document them as shipped without a registered revision. Keep `method_case.new` reserved and the eight warning codes / five statuses frozen.

- [ ] **Step 2: Document the shipped rows BEFORE running composer arch**

For every concrete revision actually accepted and registered by PR 6 — and, only then, both shipped reservation ids (`profile_id.community`, `profile_id.authority`) — add rows to the identity-register table in `docs/user/api-reference.md`. **Wrap each identity in backticks in the identity cell**, e.g. a row with cells `` `profile_id` ``, `` `<id>` ``, `PR 6 ADR revision, opt-in` and a reservation row with cells `` `profile_id` ``, `` `<id>` ``, `shipped reservation, opt-in`; `ArchApiReferenceTest` collects only backticked identities, so unbackticked examples make `composer arch` report shipped ids as undocumented. Add one row per revision to the profile table in `docs/user/calculation-methods.md` with its source, scope and before/after marker delta. If no revision was accepted, skip this PR and leave both reservation rows `reserved`. When revisions do ship, this documentation step must precede the check in Step 3. State explicitly that no `CalculationMethod` case changed and `default()`/`defaultParameters()` are byte-identical.

- [ ] **Step 3: Regenerate and assert**

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
php -r '$d=json_decode(file_get_contents("docs/artifacts/public-api-inventory.json"),true); $ids=array_column($d["reserved_identifiers"],"id"); if(count($ids)!==count(array_unique($ids))){fwrite(STDERR,"duplicate reserved ids\n");exit(1);} $want=[]; /* fill with the concrete ids from the PR 6 ADR */ foreach($want as $id){ $r=null; foreach($d["reserved_identifiers"] as $x){ if($x["id"]===$id){$r=$x;break;} } if($r===null||$r["kind"]!=="profile_id"||$r["scope"]!=="core"||$r["status"]!=="shipped"||($r["shipped_in"]??null)!=="v0.8.0"){fwrite(STDERR,"bad profile row: $id\n");exit(1);} echo "$id\t{$r["status"]}\t{$r["shipped_in"]}\n"; } echo "PR7 profile register complete\n";'
composer api-inventory:check && composer arch
```

Expected: `PR7 profile register complete`; `composer arch` passes with every shipped row already documented in the API reference.

## Task 4: Migration note, changelog and docs map

**Files:** `docs/user/migration.md`, `CHANGELOG.md`, `docs/user/changelog.md` (generated), `docs/README.md` if a new page was added

- [ ] **Step 1: Add the `0.8.0` migration note** — a new top section following the `0.7.0` shape: "New named profile revisions are additive — no migration required." Callers opt in by resolving the id from `ProfileRegistry::default()`; legacy aliases, enum cases, defaults, goldens, warning codes, statuses, metadata schema and `toArray()` shapes are unchanged; a caller's own adjustments still win.
- [ ] **Step 2: Changelog** — add an `### Added` bullet under `## [Unreleased]` in `CHANGELOG.md`, naming the revisions and ending with the compatibility tail; run `composer changelog`. Add a `docs/README.md` map row **in the same commit** as any new page created in Tasks 3–4.
- [ ] **Step 3: Commit**

```bash
git add src/Prayer/Services/ProfileRegistry.php tests/Prayer/CalculationProfileRevisionTest.php tests/Prayer/ProfileRegistryTest.php tools/generate_api_inventory.php docs/artifacts/public-api-inventory.json docs/user/api-reference.md
git commit -m "feat(prayer): register PR 6 calculation-profile revisions"

git add docs/user/calculation-methods.md
git commit -m "docs(profiles): document PR 6 revisions in the method guide"

git add docs/user/migration.md CHANGELOG.md docs/user/changelog.md docs/README.md
git commit -m "docs(profiles): add 0.8.0 migration note and changelog"
```

## Verification

Narrow first:

```bash
vendor/bin/phpunit tests/Prayer/CalculationProfileRevisionTest.php tests/Prayer/ProfileRegistryTest.php --no-coverage
composer api-inventory:check && composer arch
composer changelog:check && composer validate --strict
```

Full gate (95% coverage ratchet; no golden change):

```bash
composer ci && composer bench
```

## Commit messages

- `feat(prayer): register PR 6 calculation-profile revisions`
- `docs(profiles): document PR 6 revisions in the method guide`
- `docs(profiles): add 0.8.0 migration note and changelog`

## Reviewer pass

Run `al-falaq-reviewer` over `origin/main...HEAD`; fix actionable findings (especially an invented id, a changed legacy alias, or a profile silently overriding caller adjustments), push and open with `release-readiness` — this PR touches `src/`, `tests/` and `tools/`, so the label-triggered sharded mutation gate applies normally. Do **not** force-run mutation or add it to `test.yml`. No tag, GitHub Release or docs-site publication in this PR.

## Exit checks (fresh-eyes self-review)

- [ ] Every concrete id, rule, scope and vector matches the PR 6 ADR; none invented.
- [ ] No new `CalculationMethod` case; `method_case.new` stays reserved; 19 cases intact.
- [ ] The 18 legacy aliases are byte-for-byte unchanged and remain the first `keys()` entries; `with()` duplicate rejection intact.
- [ ] A caller-adjusted profile keeps its adjustment; no default numeric output or golden row changed.
- [ ] Pre-reserved profile rows flipped and concrete ids seeded as `shipped` / `v0.8.0`; `composer api-inventory:check` and `composer arch` green.
- [ ] `docs/user/api-reference.md`, `docs/user/calculation-methods.md`, migration note, changelog and generated page agree; any new page's map row landed in the same commit.
- [ ] No warning code, status meaning, metadata schema, `toArray()` shape or runtime dependency changed; no version bump, tag or publication performed.
