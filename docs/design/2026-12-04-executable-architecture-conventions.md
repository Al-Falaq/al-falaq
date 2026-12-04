# Executable Architecture Conventions — Design Spec

- **Status:** accepted for implementation.
- **Date:** 2026-12-04.
- **Source:** `docs/artifacts/2026-11-11-project-improvement-report.md`, P0.4
  ("Make architecture conventions executable"), and the C3 handoff's next-leg
  brief. The written conventions are in `AGENTS.md`, `ARCHITECTURE.md` and
  `CONTEXT.md`; the executable ones are `tests/Arch{Shape,Docs,Layering,ApiReference}Test.php`
  plus `tests/ArchSupport.php`.
- **Workstream:** P0.4 — the last small trust follow-up before P2.6 and an owner
  decision on formal Release A closure.
- **First executable unit:** the whole leg is one tests-and-docs slice; no `src/`
  change is permitted.

## 1. Problem

The architecture suite already enforces a substantial part of the written
conventions. The remaining work is an audit of written rules versus executable
checks — not a rewrite. Two reported gaps are real: strategy finality is never
checked, and the import-based layering scans cannot see an internal engine type
that appears in a **public method signature**. A third reported area —
placement of services and strategies — is only partially covered by the service
contract suffix test.

Any new check must be non-vacuous, must use the existing tokenizer/reflection
approach, and must not turn an existing intentional seam into a failure.

## 2. Gap table

The table is the contract of record for this leg. A row marked *no change* was
audited and found adequately covered; new assertions are added only where a
blind spot is real.

| Convention | Current test | Known blind spot | Proposed assertion | False-positive risk |
|---|---|---|---|---|
| Value objects `final readonly`, validated ctor | `ArchShapeTest::testValueObjectsAreFinal`, `testValueObjectsAreReadonly` (floors ≥10/≥8) | None material; static holders are allowed via the property-free rule | No change | n/a |
| Services `final`, `default()` factory, documented exceptions | `testServicesAreFinal`, `testServicesExposeDefaultFactory`, `testConventionAllowListsDoNotRot` | None material; `NightResolver` and `SunnahCalculator` are exact allow-list entries | No change | n/a |
| Strategies `final` | Only `testServicesAreFinal` scans `\Services\` | 21 final strategies are unchecked; a non-final strategy would ship silently | New reflection check over every `*/Strategies/` class, with floor ≥21 and zero violations | A strategy might intentionally be extendable; that requires an explicit allow-list entry with a reason, not a silent pass |
| `Contracts/` holds interfaces only; service contracts use `*Interface` | `testContractsContainInterfacesOnly`, `testOnlyServiceContractsCarryTheInterfaceSuffix` | Placement of implementations is unchecked | New check: every service contract is implemented only in `Services/`; every context driven port is implemented only in `Strategies/`, with two documented exceptions (§4) | A service may legitimately implement an SPI; the two existing cases are allow-listed and stale entries fail a rot check. Reflection, not regex, so prose cannot satisfy it |
| One class-like per file | `testOneClassLikePerFile` + `testClassLikeCounterIgnoresAnonymousClassesAndClassConstants` | None material | No change | n/a |
| Public API docblocks, `@param`, `@return`, resolvable types | `ArchDocsTest`, PHPStan max + strict rules | None material | No change | n/a |
| `Astro/` stays internal; userland cannot import it | `ArchLayeringTest::testEngineImportsStayOutOfDomainAndMoonStrategies` | Import scans cannot see a public parameter/return/property typed with an `Astro` class; 9 such signatures exist today | New reflection check over non-`Astro` src classes: collect public/protected locally-declared types in the `AlFalaq\AlFalaq\Astro\` namespace and compare against an exact allow-list of the 9 current seams, each with a reason; assert the allow-list entries still exist and a synthetic probe is detected | A new engine-injection seam for a service would be flagged; that is the point. Inherited/vendor methods and docblock prose are excluded by requiring a local declaration in `src/` |
| Serializable public types in a reference/schema inventory | `ArchApiReferenceTest` bidirectional class inventory (floor 80) | No schema inventory exists yet; every public class is already documented, so a `toArray()` check would be vacuous | **Deferred to P1.6** (canonical schemas). Revisit when schema identifiers exist; do not invent an inventory to satisfy a gate | Adding it now would pass trivially and give false assurance |
| No framework types / no clock read in `src/` | `testOfflineOnly`, `testDateTimeImmutableOnly`, PER style, PHPStan | No dedicated rule; `checkdate()` and fixed-format `createFromFormat()` are legitimate | **Deferred**: a reliable clock-call rule needs AST-level call analysis; a regex would flag `checkdate()` or string literals. Not a reported P0.4 gap | High false-positive rate with tokenizer-only scanning |
| `Traits/` not `Concerns/`, traits stateless | `testTraitsExposeOnlyPrivateHelpers`, `testNoUtilNamespaceRegrowth` | None material | No change | n/a |

## 3. Scope

### In scope

- New reflection helpers in `tests/ArchSupport.php`.
- New arch assertions and synthetic regression probes in `tests/ArchShapeTest.php`
  and `tests/ArchLayeringTest.php`.
- Exact allow-lists with reasons for existing seams; rot checks for those lists.
- Design spec, implementation plan, docs map row, changelog entry and generated
  published changelog; tracking docs updated to say P0.4 landed.

### Out of scope

- Any change to `src/`, numeric output, golden, warning code, status meaning,
  envelope schema, package version or public API reference class inventory.
- New framework, clock, I/O or regex-only rules that would be vacuous or prone
  to false positives (§2).
- P2.6 compatibility policy, generated API inventory, and all P1/P2 workstreams.
- Declaring Release A formally complete or tagging/releasing.

## 4. Intentional exceptions (carried forward, never "fixed")

**Public integration contract.** `PrayerTimesCalculator::__construct($solar:
SolarDayEngine)` and `PrayerTimesCalculator::solar(): SolarDayEngine` are the
stable `SolarDayEngine` port + `MeanSolarCalculator` adapter used for explicit
Prayer wiring and test doubles (`docs/integrations.md`).

**Internal engine wiring in public constructors.** These are not promoted to a
public integration promise; they are existing seams that must stay source- and
behavior-compatible in this leg:

- `Prayer\Services\NightResolver::__construct($solar: SolarDayEngine)` and
  `resolve($day: SolarTime)` (internal step wired by `PrayerTimesCalculator::default()`).
- `Qibla\Strategies\SphericalCalculator::__construct($engine: GeodesyEngine)` and
  `Wgs84KarneyCalculator::__construct($engine: KarneyInverse)`.
- `Moon\Services\CrescentCalculator::__construct($solar: SolarDayEngine,
  $ephemeris: CrescentEphemeris)` and
  `EphemerisConjunctionSearch::__construct($ephemeris: CrescentEphemeris)`.

**Placement exceptions.** `Astro\Services\MeanSolarCalculator` implements the
internal `Astro\Contracts\SolarDayEngine` port, and
`Moon\Services\EphemerisConjunctionSearch` implements the `ConjunctionSearch`
driven port from `Services/`.

**Existing documented exceptions.** `NightResolver` / `SunnahCalculator`
factory exceptions, the two `CONTRACT_TRAITS`, `Astro/Services/` exemption from
the factory convention, and `Hijri/Data/` generated tables as internal.

## 5. Non-vacuity and probes

- Strategy finality: scan floor ≥21; a synthetic non-final fixture proves the
  reflection check is not silently disabled.
- Astro signature leakage: scan floor ≥9 leak descriptors; exact allow-list of
  9 entries; rot check that each entry is still observed; a fixture with an
  `Astro`-typed parameter, return and property must yield exactly three
  descriptors, proving params, returns and properties are all inspected.
- Placement: floor ≥21 context SPI implementations and ≥4 service-contract
  implementers; extractor probed against known real classes; allow-list rot
  checks for both placement exceptions.
- No floor is lowered; no `baseline` is added; no empty-directory or comment
  regex can satisfy a new rule.

## 6. Compatibility and release

All changes are additive test-support code and documentation. Package version
stays `0.4.1`, metadata schema `1.1`, ledger schema `1.0`. A new intentional
seam after this leg must be added to the relevant allow-list with a reason in
the same commit that introduces it.

## 7. Verification

Narrow first: `composer arch`, then `composer ci`, `composer changelog:check`,
`composer validate --strict`. Full gates are unchanged (coverage 95%, MSI 85%,
bench 50 ms / 30,000 ms). No tag or GitHub Release is part of this leg.

## 8. Acceptance criteria

1. Gap table exists before the first assertion; every added rule has a probe
   and a stated false-positive risk.
2. Intentional `Astro` wiring seams are documented and allow-listed, not
   silently removed or "fixed" by changing `src/`.
3. `composer arch` and `composer ci` green, floors intact, no `src/` change.
4. Design spec and plan committed before implementation; changelog and docs
   map synchronized.
