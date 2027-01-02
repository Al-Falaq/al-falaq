# Development-Smell Cleaning Checklist (working hit list)

**Date:** 2027-01-03
**Status:** working checklist. Tick items off as the cleaning PRs land; do not rewrite
this file's findings in place — when a surface reaches zero, record the landing
commit in the section header instead.

**Progress 2027-01-03:** Tier U (`README.md`, `src/` docblocks,
`docs/user/*.md` current) and the Tier C files listed in the cleaning order
are cleaned in the working tree, `tools/generate_api_inventory.php` origins
are rewritten and the inventory regenerated, the changelog forward rule is
in `RELEASING.md` §5.2, and the zero-hit gate is
`ArchDocsTest::testUserFacingSurfacesHaveNoDevelopmentCodenames`. Still open
by design: historical changelog entries (FORWARD-ONLY), frozen snapshots
(FROZEN), Tier D trees (MOVE-LATER), golden-jargon REVIEW lines, and the
retained glossaries (`docs/README.md` map, `CONTEXT.md`/`AGENTS.md` history,
ledger `adr` fields).

**Source scan:** `P[0-9]` phase ids, `Release [A-Z]` codenames, `(Mn)` milestone tags,
`PR n` references, links/paths into `docs/{plans,design,artifacts,handoffs}`,
plan/spec wording, governance-ADR pointers, and golden-jargon. Excluded as noise:
ordinary paths such as `docs/user/` (branch-name pattern), the gitignored and
untracked `docs/superpowers/` tree, and untracked `.entire/tmp/` session dumps.

## Actions legend

- **DELETE** — tag carries no reader value; remove it, keep the sentence.
- **INLINE** — normative fact stays, rewritten in place; the plan/ADR/PR pointer goes.
- **INLINE-or-PROMOTE** — rewrite in place, or if ≥2 hits share one fact, write it once
  in the owning doc and link internally.
- **INLINE-origin** — replace the dev origin string in the generator so regenerated
  output stays clean.
- **REVIEW** — judgement call per line (often legitimate evidence language).
- **FORWARD-ONLY** — historical changelog text (≤1.0.0); frozen, no edit. Rule applies
  to new entries only.
- **FROZEN** — published docs snapshots `docs/user/vX.Y.Z/**`; immutable per
  `RELEASING.md` §9. Inventory only.
- **MOVE-LATER** — development trees; disposition after Tier U/C cleaning (previous
  governance report, tiering).

## Summary counts (matching lines)

| Section | S1-codename | S1-phase | S1-milestone | S1/S5-pr | S2-plan-path | S2-plan-word | S5-governance | S6-golden-jargon | Total |
|---|---|---|---|---|---|---|---|---|---|
| U-readme | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 2 |
| U-src | 0 | 4 | 33 | 3 | 0 | 0 | 1 | 8 | 49 |
| U-userdocs | 6 | 14 | 0 | 11 | 7 | 0 | 1 | 26 | 65 |
| U-changelog-frozen-history | 48 | 46 | 2 | 64 | 2 | 0 | 4 | 91 | 257 |
| F-snapshot | 137 | 200 | 11 | 149 | 38 | 0 | 15 | 498 | 1048 |
| C-contributor | 37 | 47 | 14 | 25 | 7 | 7 | 1 | 78 | 216 |
| D-trees | 272 | 556 | 5 | 383 | 210 | 128 | 14 | 471 | 2039 |
| D-governance | 3 | 6 | 0 | 8 | 4 | 0 | 1 | 5 | 27 |
| X-tools | 0 | 44 | 1 | 65 | 0 | 1 | 3 | 15 | 129 |
| X-tests | 12 | 5 | 2 | 7 | 26 | 0 | 3 | 120 | 175 |
| X-dotdirs | 0 | 0 | 0 | 0 | 0 | 3 | 0 | 9 | 12 |

## Tier U — README.md

### `README.md`

- [ ] **INLINE** S1-codename L16: hidden clock reads. Current release: **'1.0.0'** (geomagnetism contract; Release D complete as '0.8.0'–'0.8.2').
- [ ] **INLINE** S6-golden-jargon L215: criteria behind the presets), and numeric results are pinned by golden vectors

## Tier U — src/ docblocks (DELETE = remove the `(Mn)`/`Pn.n` tag only)

### `src/AlFalaq.php`

- [ ] **INLINE** S1-phase L34: * Thin composition facade over the shipped services (P1.5).

### `src/Astro/Services/CrescentEphemeris.php`

- [ ] **DELETE** S1-milestone L14: * Sun/moon ephemeris for crescent geometry (M3).

### `src/Astro/Services/DeltaTProvider.php`

- [ ] **DELETE** S1-milestone L10: * ΔT (TT − UT1) provider isolating polynomial-vs-table updates (M1).

### `src/Astro/Services/GeodesyEngine.php`

- [ ] **DELETE** S1-milestone L12: * Low-level geodesic engine shared by Qibla strategies (M2).
- [ ] **DELETE** S1-milestone L24: * Raw inverse between two points (M2).

### `src/Astro/Services/MeanSolarCalculator.php`

- [ ] **DELETE** S1-milestone L96: * Solar declination in degrees (M1).
- [ ] **DELETE** S1-milestone L130: * Equation of time in minutes (M1).

### `src/Astro/ValueObjects/SolarTime.php`

- [ ] **DELETE** S1-milestone L10: * Core solar day: transit, sunrise, sunset (UTC) driving prayer math (M1).

### `src/Hijri/Services/GregorianToHijriConverter.php`

- [ ] **DELETE** S1-milestone L36: * Gregorian→Hijri orchestration: civil-date frame, conversion, corrections (M4).

### `src/Moon/Services/CrescentCalculator.php`

- [ ] **DELETE** S1-milestone L42: * Moon-sighting entry point: geometry at local sunset + criterion verdicts (M3).
- [ ] **DELETE** S1-milestone L153: * Compute sun/moon geometry at sunset for one place and date (M3).

### `src/Moon/Strategies/Mabims1992Evaluator.php`

- [ ] **DELETE** S1-milestone L28: * Apply the 1992 OR-gate on age at moonset (M3).

### `src/Moon/Strategies/OdehEvaluator.php`

- [ ] **DELETE** S1-milestone L14: * Odeh (2006) V-criterion with visibility classes A/B/C/D (M3).
- [ ] **DELETE** S1-milestone L24: * Compute V = f(ARCV_topo, W) and map to Odeh classes (M3).

### `src/Moon/Strategies/YallopEvaluator.php`

- [ ] **DELETE** S1-milestone L14: * Yallop (1997) q-criterion with zones A–F (M3).
- [ ] **DELETE** S1-milestone L24: * Compute q = f(ARCV_geo, W) and map to Yallop zones A–F (M3).

### `src/Moon/ValueObjects/MoonsetDiagnostics.php`

- [ ] **INLINE** S1/S5-pr L21: * the PR 2 'ObservationConditions' seam.

### `src/Prayer/Contracts/NextPrayerResolverInterface.php`

- [ ] **DELETE** S1-milestone L13: * Pure function of schedules + explicit now; reads no clock (M1).

### `src/Prayer/Contracts/PrayerTimesCalculatorInterface.php`

- [ ] **DELETE** S1-milestone L13: * Single-day prayer-time pipeline (M1 freeze).

### `src/Prayer/Contracts/TimetableServiceInterface.php`

- [ ] **DELETE** S1-milestone L12: * Monthly timetable orchestration over the single-day calculator (M1).

### `src/Prayer/Enums/CalculationMethod.php`

- [ ] **DELETE** S1-milestone L18: * The M1 freeze (c151828) shipped 17 presets plus NONE; the Wave-2 UOIF
- [ ] **INLINE** S6-golden-jargon L460: // Oct 2025). Drift-gated golden (pin has no UOIF — never

### `src/Prayer/Services/BatchTimetableService.php`

- [ ] **INLINE** S1-phase L17: * Monthly batch over the single-day source of truth (P2.5).

### `src/Prayer/Services/NextPrayerResolver.php`

- [ ] **DELETE** S1-milestone L14: * Next-prayer badge logic; pure function of two schedules + explicit now (M1).

### `src/Prayer/Services/ProfileRegistry.php`

- [ ] **INLINE** S1-phase L18: * by the P2.4 revisions accepted by the PR 6 governance ADR. 'NONE' has no
- [ ] **INLINE** S1/S5-pr L18: * by the P2.4 revisions accepted by the PR 6 governance ADR. 'NONE' has no
- [ ] **INLINE** S5-governance L18: * by the P2.4 revisions accepted by the PR 6 governance ADR. 'NONE' has no
- [ ] **INLINE** S1-phase L34: * Built-in registry: the 18 legacy aliases, then the P2.4 ADR revisions.
- [ ] **INLINE** S1/S5-pr L58: * CRAAG / Algerian Ministry authority revision accepted by the PR 6 ADR.

### `src/Prayer/Services/SunnahCalculator.php`

- [ ] **DELETE** S1-milestone L16: * Sunnah night markers (middle of night, thirds) from two UTC schedules (M2).

### `src/Prayer/Services/TimetableService.php`

- [ ] **DELETE** S1-milestone L19: * Monthly timetable orchestration over the single-day calculator (M1).

### `src/Prayer/Strategies/MiddleOfNightCorrection.php`

- [ ] **DELETE** S1-milestone L23: * Split the night at its midpoint (M1).

### `src/Prayer/Strategies/SeventhOfNightCorrection.php`

- [ ] **DELETE** S1-milestone L13: * Seventh-of-night high-latitude correction (M1).
- [ ] **DELETE** S1-milestone L23: * Split the night at its seventh (M1).

### `src/Prayer/Strategies/TwilightAngleCorrection.php`

- [ ] **DELETE** S1-milestone L14: * Fixed-twilight-angle high-latitude correction (M1).
- [ ] **DELETE** S1-milestone L26: * Split the night at the configured twilight angle (M1).

### `src/Prayer/ValueObjects/NightPortions.php`

- [ ] **DELETE** S1-milestone L8: * High-latitude correction result: Fajr/Isha night fractions (M1).

### `src/Prayer/ValueObjects/SunnahTimes.php`

- [ ] **DELETE** S1-milestone L56: * Arbitrary night fraction between maghrib and fajr (M2).

### `src/Qibla/Contracts/GeodesyCalculator.php`

- [ ] **INLINE** S6-golden-jargon L20: * Kaaba latitude in degrees (pin Constants.py:8; goldens pin these digits).
- [ ] **INLINE** S6-golden-jargon L25: * Kaaba longitude in degrees (pin Constants.py:8; goldens pin these digits).

### `src/Qibla/Services/QiblaCalculator.php`

- [ ] **DELETE** S1-milestone L24: * Qibla entry point; geodesy injected, default = spherical (M2).
- [ ] **DELETE** S1-milestone L85: * Compute Qibla direction + distance for one location (M2).

### `src/Qibla/Strategies/SphericalCalculator.php`

- [ ] **DELETE** S1-milestone L30: * Solve the inverse on a sphere (M2).

### `src/Qibla/Strategies/Wgs84KarneyCalculator.php`

- [ ] **DELETE** S1-milestone L37: * Solve the inverse on the ellipsoid (M2).

### `src/SharedKernel/ValueObjects/CivilDate.php`

- [ ] **INLINE** S6-golden-jargon L10: * A validated Gregorian civil date (years 1900–2100, the golden-tested range).
- [ ] **INLINE** S6-golden-jargon L133: * Zero-padded YYYY-MM-DD (stable key for timetables and goldens).

### `src/SharedKernel/ValueObjects/Coordinates.php`

- [ ] **INLINE** S6-golden-jargon L82: * Compact "lat,lon" with 6 decimals for logs and golden keys.

### `src/SharedKernel/ValueObjects/Kaaba.php`

- [ ] **INLINE** S6-golden-jargon L19: * Kaaba latitude in degrees (pin Constants.py:8; goldens pin these digits).
- [ ] **INLINE** S6-golden-jargon L24: * Kaaba longitude in degrees (pin Constants.py:8; goldens pin these digits).

## Tier U — docs/user current (excluding changelog.md)

### `docs/user/api-reference.md`

- [ ] **INLINE** S1-phase L14: 'AlFalaq\AlFalaq\AlFalaq' composes the shipped services for common workflows. It reads no clock, infers no zone and selects no authority; ambiguous ch
- [ ] **INLINE** S1/S5-pr L37: \| 'SharedKernel\ValueObjects\ObservationConditions' \| 'standard(): self' (1010 hPa, 10 °C, 0° dip, 'solar.refraction.standard', 16′ solar radius); i
- [ ] **INLINE-or-PROMOTE** S2-plan-path L37: \| 'SharedKernel\ValueObjects\ObservationConditions' \| 'standard(): self' (1010 hPa, 10 °C, 0° dip, 'solar.refraction.standard', 16′ solar radius); i
- [ ] **INLINE** S1/S5-pr L64: \| 'SharedKernel\Contracts\RefractionModel' \| Driven port: 'correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float' — a 
- [ ] **INLINE-or-PROMOTE** S2-plan-path L64: \| 'SharedKernel\Contracts\RefractionModel' \| Driven port: 'correctionDegrees(float $trueAltitudeDeg, ObservationConditions $conditions): float' — a 
- [ ] **INLINE** S1-phase L111: \| 'Prayer\Services\ProfileRegistry' \| 'default(): self' (registers the 18 legacy aliases in enum declaration order followed by accepted P2.4 revisio
- [ ] **INLINE-or-PROMOTE** S2-plan-path L174: \| 'Moon\Contracts\DeltaTProvider' \| Driven port supplying ΔT: 'forDecimalYear(float $decimalYear): DeltaTValue' — an injected provider reports its o
- [ ] **INLINE-or-PROMOTE** S2-plan-path L175: \| 'Moon\ValueObjects\DeltaTValue' \| 'exact(float $seconds, string $sourceId, int $validFrom, int $validThrough): self'; 'extrapolated(...)': same si
- [ ] **INLINE** S1-codename L230: Release C targets from the frozen delivery plan; the geomagnetic rows
- [ ] **INLINE** S1-phase L242: \| 'al-falaq/timetable-export' \| 'AlFalaq\Export\Tabular\*' \| 0.1.0 · Al-Falaq maintainers (MIT) \| Deterministic CSV/JSON timetable export over the
- [ ] **INLINE-or-PROMOTE** S2-plan-path L271: [model-inventory ADR](../artifacts/2026-12-21-release-d-model-inventory-adr.md)
- [ ] **INLINE** S1-phase L274: The five P2.2 Moon payload schemas declare an explicit fingerprint block
- [ ] **INLINE** S1-phase L291: \| class \| 'AlFalaq\AlFalaq\AlFalaq' \| P1.5 facade; delegates only, no hidden defaults \|
- [ ] **INLINE** S1-phase L292: \| class \| 'BatchRow' \| P2.5 batch row; success outcome or failure fact, no new status \|
- [ ] **INLINE** S1-phase L293: \| class \| 'BatchTimetableService' \| P2.5 per-day batch service \|
- [ ] **INLINE** S1-phase L294: \| class \| 'CacheKey' \| P2.5 deterministic key over a canonical record \|
- [ ] **INLINE** S1-phase L295: \| class \| 'CalculationCache' \| P2.5 caller-owned cache port \|
- [ ] **INLINE** S1/S5-pr L305: \| class \| 'CompassZoneAssessment' \| magnetism PR 2 optional scheme-defined compass-zone statement \|
- [ ] **INLINE** S1/S5-pr L306: \| class \| 'DeclinationAccuracy' \| magnetism PR 2 optional typed declination accuracy fact \|
- [ ] **INLINE** S1/S5-pr L307: \| class \| 'GeomagneticEvaluation' \| magnetism PR 2 NED field evaluation and 'alfalaq.geomagnetic_evaluation' 1.0 payload \|
- [ ] **INLINE** S1/S5-pr L308: \| class \| 'GeomagneticEpoch' \| magnetism PR 2 finite decimal-year epoch \|
- [ ] **INLINE** S1/S5-pr L309: \| class \| 'GeomagneticHeight' \| magnetism PR 2 finite HAE height in kilometres \|
- [ ] **INLINE** S1/S5-pr L310: \| class \| 'GeomagneticModel' \| magnetism PR 2 one-method driven port implemented by external model packages \|
- [ ] **INLINE** S1/S5-pr L311: \| class \| 'GeomagneticRequest' \| magnetism PR 2 coordinates/epoch/height request \|
- [ ] **INLINE** S1/S5-pr L312: \| class \| 'ValidatesGeomagneticPayloads' \| magnetism PR 2 stateless private guard trait \|
- [ ] **INLINE** S1/S5-pr L313: \| class \| 'MagneticHeading' \| magnetism PR 2 breaking 'alfalaq.magnetic_heading' 2.0 with nested evaluation evidence \|
- [ ] **INLINE** S1-phase L317: \| class \| 'QiblaDiagnostics' \| P2.3 additive diagnostics key on 'alfalaq.qibla.outcome' 1.1 \|

### `docs/user/calculation-methods.md`

- [ ] **REVIEW** S6-golden-jargon L59: - **Malaysia:** 'JAKIM' (18°/18°, the official convention adopted at the 116th MKI Muzakarah on 20–21 November 2019 and applied nationwide from Ramada
- [ ] **REVIEW** S6-golden-jargon L81: - **JAKIM (18°/18°)** follows the 116th MKI Muzakarah decision of 20–21 November 2019 (JAKIM news, 25 Nov 2019; Mufti WP Al-Kafi #1638, 3 Mar 2020), w
- [ ] **REVIEW** S6-golden-jargon L83: Every numeric behaviour is pinned against golden vectors with cited sources (Meeus page or official-table URL plus date). If a future official table c
- [ ] **INLINE** S1-phase L107: ships the first accepted P2.4 revision: the CRAAG / Algerian Ministry of

### `docs/user/citations.md`

- [ ] **REVIEW** S6-golden-jargon L27: shared golden vectors. These detect drift between the port and its sibling;
- [ ] **REVIEW** S6-golden-jargon L93: - **nexusnv/al-falak** — the Python sibling this PHP port keeps behavioural parity with, proven by shared golden vectors ('PYTHON_PIN', see 'CONTRIBUT

### `docs/user/compatibility.md`

- [ ] **INLINE-or-PROMOTE** S2-plan-path L12: [P1](https://github.com/Al-Falaq/al-falaq/blob/main/docs/design/2026-12-04-p1-global-support-and-interoperability.md)
- [ ] **INLINE-or-PROMOTE** S2-plan-path L13: and [P2](https://github.com/Al-Falaq/al-falaq/blob/main/docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md)
- [ ] **REVIEW** S6-golden-jargon L41: \| Bug fix that changes numeric output \| Compatible API, but requires evidence, changed golden review, and a changelog entry \|
- [ ] **REVIEW** S6-golden-jargon L135: Corrected goldens are announced in the changelog with the source decision and

### `docs/user/fundamentals.md`

- [ ] **REVIEW** S6-golden-jargon L21: uses arcminutes in some golden tolerances; lag, by contrast, is minutes of
- [ ] **REVIEW** S6-golden-jargon L167: Across the golden city grid the two differ by at most about 0.25° in bearing
- [ ] **REVIEW** S6-golden-jargon L204: "Behavioural parity" means the golden pins agree with the Python sibling —

### `docs/user/index.md`

- [ ] **REVIEW** S6-golden-jargon L10: If you have used the Python ['al-falak'](https://nexusnv.github.io/al-falak/) library, this will feel familiar: the PHP port keeps behavioural parity 

### `docs/user/migration.md`

- [ ] **INLINE** S1-codename L16: The 'Geomagnetism' context replaces the Release D scalar magnetic-declination
- [ ] **REVIEW** S6-golden-jargon L37: true-north 'direction', 'toArray()', all prayer/Moon/Hijri/Qibla geodesy goldens
- [ ] **REVIEW** S6-golden-jargon L53: calculation, signature, result, golden row, warning code, status meaning,
- [ ] **REVIEW** S6-golden-jargon L61: '0.8.1' fixes a Windows-only governance-record validation harness failure that blocked the 'v0.8.0' Windows release gate. No calculation, signature, r
- [ ] **INLINE** S1-codename L67: The Release D additions — 'ObservationConditions', 'RefractionModel',
- [ ] **REVIEW** S6-golden-jargon L71: default numeric output, golden row, warning code, status meaning, metadata
- [ ] **INLINE** S1-phase L97: 'AlFalaq\AlFalaq\AlFalaq' (the P1.5 root facade) and the P2.5 batch/cache
- [ ] **REVIEW** S6-golden-jargon L100: signatures, results, golden rows, warning codes, status meanings, metadata
- [ ] **REVIEW** S6-golden-jargon L108: The '0.7.0' upgrade needs no code change: no signature, result, golden row,
- [ ] **REVIEW** S6-golden-jargon L127: any existing signature, golden row, warning code, status meaning or metadata
- [ ] **INLINE** S1-codename L150: ### Calculation profiles are additive (Release B)
- [ ] **INLINE** S1-codename L160: ### Canonical schemas are additive (Release B)
- [ ] **INLINE** S1-codename L173: ### Release B packages are optional
- [ ] **REVIEW** S6-golden-jargon L176: existing signature, result, golden row, warning code, status meaning, metadata
- [ ] **REVIEW** S6-golden-jargon L202: 'CalculationMethod::SOURCE_VERSION = 'method-defaults-v2''. JAKIM's golden is

### `docs/user/moon-sighting.md`

- [ ] **REVIEW** S6-golden-jargon L126: The numeric vectors above come from the pinned crescent-evening golden
- [ ] **REVIEW** S6-golden-jargon L165: On the Ramadan-eve test evening (2025-02-28), Kuala Lumpur scores '(F, D, false, true)' and Makkah '(E, C, true, true)' — mixed verdicts that exercise

### `docs/user/prayer-times.md`

- [ ] **REVIEW** S6-golden-jargon L64: Sea-level goldens are unchanged by this; elevated observers gain minutes at both ends of the day, exactly as the almanac predicts.

### `docs/user/profiles.md`

- [ ] **INLINE** S1-phase L15: registry also appends accepted P2.4 revisions, currently
- [ ] **INLINE** S1-phase L22: declaration order, followed by accepted P2.4 revisions (currently
- [ ] **INLINE** S5-governance L69: religious or regional core profile must pass the eight-field governance gate

### `docs/user/qibla.md`

- [ ] **REVIEW** S6-golden-jargon L118: - **At the true antipode** (~21.42°S, 140.17°W), every bearing is equally short on a *sphere* — there are infinitely many great-circle paths to that p

### `docs/user/validation.md`

- [ ] **REVIEW** S6-golden-jargon L8: A golden test can tell you that this library still agrees with the Python port

### `docs/user/why-al-falaq.md`

- [ ] **REVIEW** S6-golden-jargon L18: \| al-falaq \| 'https://github.com/Al-Falaq/al-falaq' · '0.6.0' shipped ('0.7.0' in development) · accessed 2026-12-20 · basis: checked-in golden vect

## Tier U — changelog history (CHANGELOG.md + docs/user/changelog.md): FORWARD-ONLY, no edits to ≤1.0.0 entries

### `CHANGELOG.md`

- S1-codename L12: > **Geomagnetism becomes a typed evaluation contract — upgrade carefully.** If you used Release D's scalar magnetic heading ('magneticHeadingWith()', 
- S6-golden-jargon L12: > **Geomagnetism becomes a typed evaluation contract — upgrade carefully.** If you used Release D's scalar magnetic heading ('magneticHeadingWith()', 
- S1/S5-pr L16: - Public 'Geomagnetism' context ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): a request-based contract — 'GeomagneticModel::evaluate(Geo
- S1/S5-pr L17: - Two versioned geomagnetism schemas ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'alfalaq.geomagnetic_evaluation' '1.0' (full evaluati
- S1/S5-pr L18: - Geomagnetism release-readiness record ([PR #114](https://github.com/Al-Falaq/al-falaq/pull/114)): a dated internal compatibility matrix cites only a
- S1-codename L22: - Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'ProvidesMagneticDeclination', 'MagneticDeclination', 'Qi
- S1/S5-pr L22: - Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'ProvidesMagneticDeclination', 'MagneticDeclination', 'Qi
- S6-golden-jargon L22: - Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'ProvidesMagneticDeclination', 'MagneticDeclination', 'Qi
- S1/S5-pr L26: - Published user-guide accuracy (PR #109 follow-up, no 'src/' change): the integration guide now requires a strategy discriminator or separate cache n
- S1-codename L30: > **Release D — Patch for the 'v0.8.1' Windows release gate.** No calculation,
- S6-golden-jargon L31: > signature, golden row, warning code, status meaning, schema, public API or
- S1/S5-pr L37: - Windows-only Moon schema fixture comparison ([PR #108](https://github.com/Al-Falaq/al-falaq/pull/108)): 'tests/Moon/RichMoonValueObjectsTest.php' no
- S6-golden-jargon L37: - Windows-only Moon schema fixture comparison ([PR #108](https://github.com/Al-Falaq/al-falaq/pull/108)): 'tests/Moon/RichMoonValueObjectsTest.php' no
- S1-codename L41: > **Release D — Patch for the 'v0.8.0' Windows release gate.** No calculation,
- S6-golden-jargon L42: > signature, golden row, warning code, status meaning, schema, public API or
- S1/S5-pr L48: - Windows-only governance-record validation failure ([PR #106](https://github.com/Al-Falaq/al-falaq/pull/106)): 'tools/validate_governance_records.php
- S1-codename L52: > **Release D — Advanced astronomy (minor).** Callers can now opt into
- S6-golden-jargon L58: > opt-in: no signature, default output, golden row, warning code, status
- S1-codename L67: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S1-phase L67: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S1/S5-pr L67: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S2-plan-path L67: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S6-golden-jargon L67: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S1-codename L69: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S1-phase L69: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S1/S5-pr L69: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S5-governance L69: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S6-golden-jargon L69: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S1-codename L71: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S1-phase L71: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S1/S5-pr L71: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S5-governance L71: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S6-golden-jargon L71: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S1-codename L73: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S1-phase L73: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S1/S5-pr L73: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S6-golden-jargon L73: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S1-codename L75: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S1-phase L75: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S1/S5-pr L75: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S6-golden-jargon L75: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S1-codename L77: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S1-phase L77: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S1/S5-pr L77: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S6-golden-jargon L77: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S1-codename L79: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S1-phase L79: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S1/S5-pr L79: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S6-golden-jargon L79: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S1-codename L81: - P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
- S1-phase L81: - P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
- S1/S5-pr L81: - P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
- S6-golden-jargon L88: additive: no new warning code, status meaning, golden row, 'toArray()' key order, enum case or metadata schema '1.1' change; 'default()' and all numer
- S1-codename L96: > **Release C — Ecosystem delivery and adoption (minor).** A new PHP
- S6-golden-jargon L100: > result, golden row, warning code, status meaning, metadata schema, 'toArray()'
- S1-phase L108: - P1.5 root facade ([PR #84](https://github.com/Al-Falaq/al-falaq/pull/84)):
- S1/S5-pr L108: - P1.5 root facade ([PR #84](https://github.com/Al-Falaq/al-falaq/pull/84)):
- S1-phase L115: - P2.5 batch timetable and caller-owned cache ([PR #85](https://github.com/Al-Falaq/al-falaq/pull/85)):
- S1/S5-pr L115: - P2.5 batch timetable and caller-owned cache ([PR #85](https://github.com/Al-Falaq/al-falaq/pull/85)):
- S6-golden-jargon L120: code or status meaning, no golden row, no existing 'toArray()' change and no
- S1-phase L123: - P1.7 export and CLI packages
- S1/S5-pr L124: ([ics-export #1](https://github.com/Al-Falaq/ics-export/pull/1),
- S1/S5-pr L125: [timetable-export #1](https://github.com/Al-Falaq/timetable-export/pull/1),
- S1/S5-pr L126: [cli #1](https://github.com/Al-Falaq/cli/pull/1)): deterministic ICS events
- S1-phase L127: with stable UIDs, locale-neutral CSV/JSON columns over the P1.6 schemas, and
- S6-golden-jargon L130: stream. No core signature, result, golden row, warning code, status meaning,
- S1-phase L133: - P1.7 adapters ([PR #87](https://github.com/Al-Falaq/al-falaq/pull/87),
- S1/S5-pr L133: - P1.7 adapters ([PR #87](https://github.com/Al-Falaq/al-falaq/pull/87),
- S1/S5-pr L134: [laravel #6](https://github.com/Al-Falaq/laravel/pull/6)): 'al-falaq/laravel'
- S1/S5-pr L140: - P3.21–P3.24 ([PR #88](https://github.com/Al-Falaq/al-falaq/pull/88),
- S1/S5-pr L141: [PR #89](https://github.com/Al-Falaq/al-falaq/pull/89),
- S1/S5-pr L142: [PR #90](https://github.com/Al-Falaq/al-falaq/pull/90),
- S1/S5-pr L143: [hijri-data-saudi #2](https://github.com/Al-Falaq/hijri-data-saudi/pull/2),
- S1/S5-pr L144: [locale #1](https://github.com/Al-Falaq/locale/pull/1)): a reproducible
- S6-golden-jargon L149: stay with the packages. No calculation, dataset id or digest, golden row,
- S1-codename L156: records the Release C documentation schema ids and external package namespace
- S6-golden-jargon L159: golden row, wire shape or runtime dependency changed.
- S1-codename L162: > **Release B — Global edge support and interoperability (minor).** Callers can
- S1-codename L173: - P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in 'LocalDateContext',
- S1-phase L173: - P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in 'LocalDateContext',
- S1/S5-pr L173: - P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in 'LocalDateContext',
- S6-golden-jargon L178: UTC choices. No signature, result, golden row, warning code, status meaning,
- S1-codename L181: - P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
- S1-phase L181: - P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
- S1/S5-pr L181: - P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
- S6-golden-jargon L188: status meaning, golden row or runtime dependency changed.
- S1-codename L190: - P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): 'LocaleId' and
- S1-phase L190: - P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): 'LocaleId' and
- S1/S5-pr L190: - P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): 'LocaleId' and
- S6-golden-jargon L196: presentation-only, and no calculation, golden row, warning code, status
- S1-codename L199: - P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
- S1-phase L199: - P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
- S1/S5-pr L199: - P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
- S6-golden-jargon L207: golden row, warning code, status meaning, metadata schema, 'toArray()'
- S1-codename L210: - P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): 'SchemaId',
- S1-phase L210: - P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): 'SchemaId',
- S1/S5-pr L210: - P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): 'SchemaId',
- S6-golden-jargon L218: golden row, 'toArray()' shape or runtime dependency changed.
- S1-codename L220: - Optional packages and external identities (Release B, [locale package commit](https://github.com/Al-Falaq/locale/commit/c9e84d21d184645c4e477856d450
- S6-golden-jargon L225: table, calculation results, golden rows, warning codes, status meanings,
- S1-phase L230: - P1.3 PR review follow-up: dataset ids match the provenance family as an
- S1-phase L236: - P1.3 review closure: 'CalendarRegistry::default()' now resolves shipped
- S6-golden-jargon L243: conversion, metadata shape, golden row or runtime dependency changed.
- S1-codename L247: > **Release A — Trust foundation, complete.** All six roadmap items are
- S6-golden-jargon L253: > version constant to '0.5.0'. No calculation, golden, warning code, status
- S6-golden-jargon L262: source pointers. No calculation, criterion, calendar table, golden, warning
- S1-codename L264: - Formal Release A closure: all six trust-foundation items are recorded as
- S1-phase L266: - Executable architecture conventions (P0.4): architecture gap table and new
- S6-golden-jargon L271: golden, schema, warning, status or public API changed.
- S1-phase L272: - Public API inventory and compatibility policy (P2.6): a generated, CI-checked
- S6-golden-jargon L276: policy with forward declarations for reserved ids. No calculation, golden,
- S6-golden-jargon L290: > JAKIM golden is no longer a Python parity vector: it is an official e-Solat
- S6-golden-jargon L298: > reference points, and reviewed the merged golden.
- S6-golden-jargon L305: result, golden vector or public API changed.
- S6-golden-jargon L312: golden vector, warning code, status meaning or public API changed.
- S1-phase L313: - Independent reference validation closure (C3): a published user guide summarising the accepted Qibla family and the ADR-backed no-source findings fo
- S6-golden-jargon L313: - Independent reference validation closure (C3): a published user guide summarising the accepted Qibla family and the ADR-backed no-source findings fo
- S6-golden-jargon L317: - JAKIM now uses the official 18° Subuh angle adopted at the 116th MKI Muzakarah (20–21 November 2019) instead of the obsolete 20°, moving Subuh about
- S6-golden-jargon L470: is unchanged (all 5,133 golden rows stay green); the redundant work was
- S6-golden-jargon L476: - Golden coverage: Turkey, Kemenag, MUIS and Brunei move from 2 golden rows
- S1-milestone L586: cases. The M1 freeze shipped 17 presets plus 'NONE' (11 pin cells and six
- S6-golden-jargon L637: compromise never landed. Drift-gated golden
- S6-golden-jargon L638: ('tests/Goldens/prayer_uoif.csv' via 'tools/gen_self_prayer_goldens.php';
- S6-golden-jargon L666: branches) + 'TimetableService' + 'NextPrayerResolver'; goldens 100%
- S6-golden-jargon L689: - M2 qibla goldens: 'tests/Goldens/qibla_wgs84.csv' (23 cities, 6-dp
- S6-golden-jargon L754: tolerance constants) — the live golden story is minute equality; the coverage
- S6-golden-jargon L767: golden suites (Qibla/Moon/Hijri/Prayer 'checkFile' included); city grids
- S6-golden-jargon L769: 'composer goldens' lists/delegates generator targets.

### `docs/user/changelog.md`

- S1-codename L16: > **Geomagnetism becomes a typed evaluation contract — upgrade carefully.** If you used Release D's scalar magnetic heading ('magneticHeadingWith()', 
- S6-golden-jargon L16: > **Geomagnetism becomes a typed evaluation contract — upgrade carefully.** If you used Release D's scalar magnetic heading ('magneticHeadingWith()', 
- S1/S5-pr L20: - Public 'Geomagnetism' context ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): a request-based contract — 'GeomagneticModel::evaluate(Geo
- S1/S5-pr L21: - Two versioned geomagnetism schemas ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'alfalaq.geomagnetic_evaluation' '1.0' (full evaluati
- S1/S5-pr L22: - Geomagnetism release-readiness record ([PR #114](https://github.com/Al-Falaq/al-falaq/pull/114)): a dated internal compatibility matrix cites only a
- S1-codename L26: - Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'ProvidesMagneticDeclination', 'MagneticDeclination', 'Qi
- S1/S5-pr L26: - Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'ProvidesMagneticDeclination', 'MagneticDeclination', 'Qi
- S6-golden-jargon L26: - Release D scalar magnetic seam ([PR #113](https://github.com/Al-Falaq/al-falaq/pull/113)): 'ProvidesMagneticDeclination', 'MagneticDeclination', 'Qi
- S1/S5-pr L30: - Published user-guide accuracy (PR #109 follow-up, no 'src/' change): the integration guide now requires a strategy discriminator or separate cache n
- S1-codename L34: > **Release D — Patch for the 'v0.8.1' Windows release gate.** No calculation,
- S6-golden-jargon L35: > signature, golden row, warning code, status meaning, schema, public API or
- S1/S5-pr L41: - Windows-only Moon schema fixture comparison ([PR #108](https://github.com/Al-Falaq/al-falaq/pull/108)): 'tests/Moon/RichMoonValueObjectsTest.php' no
- S6-golden-jargon L41: - Windows-only Moon schema fixture comparison ([PR #108](https://github.com/Al-Falaq/al-falaq/pull/108)): 'tests/Moon/RichMoonValueObjectsTest.php' no
- S1-codename L45: > **Release D — Patch for the 'v0.8.0' Windows release gate.** No calculation,
- S6-golden-jargon L46: > signature, golden row, warning code, status meaning, schema, public API or
- S1/S5-pr L52: - Windows-only governance-record validation failure ([PR #106](https://github.com/Al-Falaq/al-falaq/pull/106)): 'tools/validate_governance_records.php
- S1-codename L56: > **Release D — Advanced astronomy (minor).** Callers can now opt into
- S6-golden-jargon L62: > opt-in: no signature, default output, golden row, warning code, status
- S1-codename L71: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S1-phase L71: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S1/S5-pr L71: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S2-plan-path L71: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S6-golden-jargon L71: - Release D validation evidence closure ([Release D, PR 8](https://github.com/Al-Falaq/al-falaq/pull/104)): the P0.3 ledger stays at schema '1.0' and 
- S1-codename L73: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S1-phase L73: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S1/S5-pr L73: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S5-governance L73: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S6-golden-jargon L73: - P2.4 CRAAG Algiers authority profile revision ([Release D, PR 7](https://github.com/Al-Falaq/al-falaq/pull/103)): 'ProfileRegistry::default()' appen
- S1-codename L75: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S1-phase L75: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S1/S5-pr L75: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S5-governance L75: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S6-golden-jargon L75: - P2.4 jurisprudence profile research and governance gate ([Release D, PR 6](https://github.com/Al-Falaq/al-falaq/pull/102)): 'docs/governance/profile
- S1-codename L77: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S1-phase L77: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S1/S5-pr L77: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S6-golden-jargon L77: - P2.3 optional magnetic declination adapter recipe ([Release D, PR 5](https://github.com/Al-Falaq/al-falaq/pull/101)): the separately versioned 'al-f
- S1-codename L79: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S1-phase L79: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S1/S5-pr L79: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S6-golden-jargon L79: - P2.3 Qibla diagnostics ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'QiblaDiagnostics' ships as an additive trailing 'diagnost
- S1-codename L81: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S1-phase L81: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S1/S5-pr L81: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S6-golden-jargon L81: - P2.3 magnetic heading with provenance ([Release D, PR 4](https://github.com/Al-Falaq/al-falaq/pull/99)): 'MagneticDeclination', 'MagneticHeading' ('
- S1-codename L83: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S1-phase L83: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S1/S5-pr L83: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S6-golden-jargon L83: - P2.2 rich Moon payloads and services ([Release D, PR 3](https://github.com/Al-Falaq/al-falaq/pull/95)): 'SkyPosition', 'ConjunctionEvent', 'MoonsetD
- S1-codename L85: - P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
- S1-phase L85: - P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
- S1/S5-pr L85: - P2.1 configurable model seams ([Release D, PR 2](https://github.com/Al-Falaq/al-falaq/pull/94)): opt-in
- S6-golden-jargon L92: additive: no new warning code, status meaning, golden row, 'toArray()' key order, enum case or metadata schema '1.1' change; 'default()' and all numer
- S1-codename L100: > **Release C — Ecosystem delivery and adoption (minor).** A new PHP
- S6-golden-jargon L104: > result, golden row, warning code, status meaning, metadata schema, 'toArray()'
- S1-phase L112: - P1.5 root facade ([PR #84](https://github.com/Al-Falaq/al-falaq/pull/84)):
- S1/S5-pr L112: - P1.5 root facade ([PR #84](https://github.com/Al-Falaq/al-falaq/pull/84)):
- S1-phase L119: - P2.5 batch timetable and caller-owned cache ([PR #85](https://github.com/Al-Falaq/al-falaq/pull/85)):
- S1/S5-pr L119: - P2.5 batch timetable and caller-owned cache ([PR #85](https://github.com/Al-Falaq/al-falaq/pull/85)):
- S6-golden-jargon L124: code or status meaning, no golden row, no existing 'toArray()' change and no
- S1-phase L127: - P1.7 export and CLI packages
- S1/S5-pr L128: ([ics-export #1](https://github.com/Al-Falaq/ics-export/pull/1),
- S1/S5-pr L129: [timetable-export #1](https://github.com/Al-Falaq/timetable-export/pull/1),
- S1/S5-pr L130: [cli #1](https://github.com/Al-Falaq/cli/pull/1)): deterministic ICS events
- S1-phase L131: with stable UIDs, locale-neutral CSV/JSON columns over the P1.6 schemas, and
- S6-golden-jargon L134: stream. No core signature, result, golden row, warning code, status meaning,
- S1-phase L137: - P1.7 adapters ([PR #87](https://github.com/Al-Falaq/al-falaq/pull/87),
- S1/S5-pr L137: - P1.7 adapters ([PR #87](https://github.com/Al-Falaq/al-falaq/pull/87),
- S1/S5-pr L138: [laravel #6](https://github.com/Al-Falaq/laravel/pull/6)): 'al-falaq/laravel'
- S1/S5-pr L144: - P3.21–P3.24 ([PR #88](https://github.com/Al-Falaq/al-falaq/pull/88),
- S1/S5-pr L145: [PR #89](https://github.com/Al-Falaq/al-falaq/pull/89),
- S1/S5-pr L146: [PR #90](https://github.com/Al-Falaq/al-falaq/pull/90),
- S1/S5-pr L147: [hijri-data-saudi #2](https://github.com/Al-Falaq/hijri-data-saudi/pull/2),
- S1/S5-pr L148: [locale #1](https://github.com/Al-Falaq/locale/pull/1)): a reproducible
- S6-golden-jargon L153: stay with the packages. No calculation, dataset id or digest, golden row,
- S1-codename L160: records the Release C documentation schema ids and external package namespace
- S6-golden-jargon L163: golden row, wire shape or runtime dependency changed.
- S1-codename L166: > **Release B — Global edge support and interoperability (minor).** Callers can
- S1-codename L177: - P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in 'LocalDateContext',
- S1-phase L177: - P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in 'LocalDateContext',
- S1/S5-pr L177: - P1.2 civil-time boundary (Release B, [PR #70](https://github.com/Al-Falaq/al-falaq/pull/70)): opt-in 'LocalDateContext',
- S6-golden-jargon L182: UTC choices. No signature, result, golden row, warning code, status meaning,
- S1-codename L185: - P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
- S1-phase L185: - P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
- S1/S5-pr L185: - P1.3 calendar manifest and generic table adapter (Release B, [PR #71](https://github.com/Al-Falaq/al-falaq/pull/71)):
- S6-golden-jargon L192: status meaning, golden row or runtime dependency changed.
- S1-codename L194: - P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): 'LocaleId' and
- S1-phase L194: - P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): 'LocaleId' and
- S1/S5-pr L194: - P1.1 core formatter contract (Release B, [PR #72](https://github.com/Al-Falaq/al-falaq/pull/72)): 'LocaleId' and
- S6-golden-jargon L200: presentation-only, and no calculation, golden row, warning code, status
- S1-codename L203: - P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
- S1-phase L203: - P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
- S1/S5-pr L203: - P1.4 profile registry and legacy aliases (Release B, [PR #76](https://github.com/Al-Falaq/al-falaq/pull/76)): immutable
- S6-golden-jargon L211: golden row, warning code, status meaning, metadata schema, 'toArray()'
- S1-codename L214: - P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): 'SchemaId',
- S1-phase L214: - P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): 'SchemaId',
- S1/S5-pr L214: - P1.6 canonical schemas and serializers (Release B, [PR #79](https://github.com/Al-Falaq/al-falaq/pull/79)): 'SchemaId',
- S6-golden-jargon L222: golden row, 'toArray()' shape or runtime dependency changed.
- S1-codename L224: - Optional packages and external identities (Release B, [locale package commit](https://github.com/Al-Falaq/locale/commit/c9e84d21d184645c4e477856d450
- S6-golden-jargon L229: table, calculation results, golden rows, warning codes, status meanings,
- S1-phase L234: - P1.3 PR review follow-up: dataset ids match the provenance family as an
- S1-phase L240: - P1.3 review closure: 'CalendarRegistry::default()' now resolves shipped
- S6-golden-jargon L247: conversion, metadata shape, golden row or runtime dependency changed.
- S1-codename L251: > **Release A — Trust foundation, complete.** All six roadmap items are
- S6-golden-jargon L257: > version constant to '0.5.0'. No calculation, golden, warning code, status
- S6-golden-jargon L266: source pointers. No calculation, criterion, calendar table, golden, warning
- S1-codename L268: - Formal Release A closure: all six trust-foundation items are recorded as
- S1-phase L270: - Executable architecture conventions (P0.4): architecture gap table and new
- S6-golden-jargon L275: golden, schema, warning, status or public API changed.
- S1-phase L276: - Public API inventory and compatibility policy (P2.6): a generated, CI-checked
- S6-golden-jargon L280: policy with forward declarations for reserved ids. No calculation, golden,
- S6-golden-jargon L294: > JAKIM golden is no longer a Python parity vector: it is an official e-Solat
- S6-golden-jargon L302: > reference points, and reviewed the merged golden.
- S6-golden-jargon L309: result, golden vector or public API changed.
- S6-golden-jargon L316: golden vector, warning code, status meaning or public API changed.
- S1-phase L317: - Independent reference validation closure (C3): a published user guide summarising the accepted Qibla family and the ADR-backed no-source findings fo
- S6-golden-jargon L317: - Independent reference validation closure (C3): a published user guide summarising the accepted Qibla family and the ADR-backed no-source findings fo
- S6-golden-jargon L321: - JAKIM now uses the official 18° Subuh angle adopted at the 116th MKI Muzakarah (20–21 November 2019) instead of the obsolete 20°, moving Subuh about
- S6-golden-jargon L474: is unchanged (all 5,133 golden rows stay green); the redundant work was
- S6-golden-jargon L480: - Golden coverage: Turkey, Kemenag, MUIS and Brunei move from 2 golden rows
- S1-milestone L590: cases. The M1 freeze shipped 17 presets plus 'NONE' (11 pin cells and six
- S6-golden-jargon L641: compromise never landed. Drift-gated golden
- S6-golden-jargon L642: ('tests/Goldens/prayer_uoif.csv' via 'tools/gen_self_prayer_goldens.php';
- S6-golden-jargon L670: branches) + 'TimetableService' + 'NextPrayerResolver'; goldens 100%
- S6-golden-jargon L693: - M2 qibla goldens: 'tests/Goldens/qibla_wgs84.csv' (23 cities, 6-dp
- S6-golden-jargon L758: tolerance constants) — the live golden story is minute equality; the coverage
- S6-golden-jargon L771: golden suites (Qibla/Moon/Hijri/Prayer 'checkFile' included); city grids
- S6-golden-jargon L773: 'composer goldens' lists/delegates generator targets.
- S6-golden-jargon L798: - **Goldens move with code.** Every numeric behaviour is pinned against golden vectors; intentional divergence updates docs and goldens together, with

## Tier C — contributor docs and root files

### `AGENTS.md`

- [ ] **INLINE** S1-milestone L8: The shipped code, its golden tests, and the open issues are the contract of record. Status: **M5 landed** — 'SharedKernel' value
- [ ] **REVIEW** S6-golden-jargon L8: The shipped code, its golden tests, and the open issues are the contract of record. Status: **M5 landed** — 'SharedKernel' value
- [ ] **INLINE** S1-phase L29: 'require'. P0.3 landed via C1–C3 (validation ledger, one independent Qibla
- [ ] **INLINE** S1-codename L30: family, three ADR-backed gaps and the published guide), closing the Release A
- [ ] **INLINE** S1-phase L31: validation gap. P0.4 landed via executable strategy/placement/'Astro'-signature
- [ ] **INLINE** S1-phase L32: gates with exact documented exceptions. P2.6 landed: a generated public API
- [ ] **INLINE** S1-codename L35: canonical gate. With P0.1–P0.4 and P2.6 delivered, **Release A is formally
- [ ] **INLINE** S1-phase L35: canonical gate. With P0.1–P0.4 and P2.6 delivered, **Release A is formally
- [ ] **INLINE** S1-codename L36: complete and versioned as '0.5.0'**. Release B is complete and versioned as
- [ ] **INLINE** S1-phase L37: '0.6.0': P1.2 civil-time types, P1.3 calendar manifest/registry, P1.1 core
- [ ] **INLINE** S1-phase L38: formatter contract and optional locale package, P1.4 profile registry, and
- [ ] **INLINE** S1-phase L39: P1.6 canonical schemas and serializers; the optional official Saudi Hijri
- [ ] **INLINE** S1-codename L40: dataset package is integrated by identity only. **Release C is complete and
- [ ] **INLINE** S1-phase L41: versioned as '0.7.0'**: the P1.5 root facade, P2.5 batch timetable and
- [ ] **INLINE** S1-phase L42: caller-owned cache, P1.7 export/CLI packages and framework adapters, and the
- [ ] **INLINE** S1-codename L44: and signed releases pending their tags. **Release D is complete and versioned
- [ ] **INLINE** S1-phase L45: as '0.8.0' (current patch '0.8.2')**: P2.1 configurable observation/refraction and ΔT models, P2.2 rich
- [ ] **INLINE** S1-phase L46: Moon/observation outputs, P2.3 Qibla diagnostics and magnetic heading with the
- [ ] **INLINE** S1-phase L47: optional external 'al-falaq/magnetic-declination' adapter, and P2.4 ADR-backed
- [ ] **INLINE** S1/S5-pr L53: 'alfalaq.magnetic_heading' 2.0 shipped in PR 2; the shared kernel and
- [ ] **INLINE** S1/S5-pr L54: 'magnetic-wmm2025' reference provider shipped in PRs 3–4, and PR 5 published
- [ ] **INLINE-or-PROMOTE** S2-plan-path L61: 'docs/artifacts/2026-12-28-geomagnetism-api-design-review.md'.
- [ ] **REVIEW** S6-golden-jargon L126: 'Wiring', 'Prayer', 'Astro', 'Goldens'); 'tests/Goldens/' holds pinned-Python parity vectors +
- [ ] **REVIEW** S6-golden-jargon L135: - Every numeric golden vector must cite Meeus page+ed. or Takwim URL+date +
- [ ] **REVIEW** S6-golden-jargon L194: - Update 'docs/prayer.md' + goldens when behavior intentionally
- [ ] **REVIEW** S6-golden-jargon L200: - Golden generators: full inventory + contracts in 'ARCHITECTURE.md'
- [ ] **REVIEW** S6-golden-jargon L201: ('composer goldens' lists them); 'tools/golden_cities.py' shares the
- [ ] **INLINE-or-PROMOTE** S2-plan-path L242: 'docs/artifacts/2026-12-28-geomagnetism-api-design-review.md' §3.4.

### `ARCHITECTURE.md`

- [ ] **INLINE** S1-phase L132: 'ProfileRegistry' resolves the 18 legacy aliases, accepted P2.4 revisions
- [ ] **REVIEW** S6-golden-jargon L173: 'Goldens/' (pinned-Python parity vectors, 25 CSVs;
- [ ] **REVIEW** S6-golden-jargon L182: '--pin/--path/--out'), 'gen_hijri.py' (month-start tables + goldens,
- [ ] **REVIEW** S6-golden-jargon L184: (drift-gated Tehran/Morocco/UOIF goldens, regenerate + diff-review in place),
- [ ] **REVIEW** S6-golden-jargon L187: 'gen_jakim_esolat_goldens.php' (JAKIM golden from the public e-Solat API;
- [ ] **REVIEW** S6-golden-jargon L192: characterization goldens, regenerate + diff-review),
- [ ] **REVIEW** S6-golden-jargon L194: 'goldens.py' (single entrypoint: '--list' contracts, delegating regen per
- [ ] **REVIEW** S6-golden-jargon L195: target including 'prayer-jakim'; 'composer goldens'),
- [ ] **REVIEW** S6-golden-jargon L445: - **Parity by golden vectors.** Every numeric behaviour is pinned against
- [ ] **REVIEW** S6-golden-jargon L447: 'tests/Goldens/'. Each vector cites its source (Meeus page/edition or
- [ ] **REVIEW** S6-golden-jargon L448: Takwim URL + date). Intentional divergence updates docs and goldens
- [ ] **REVIEW** S6-golden-jargon L490: tool, update provenance, and pin new golden vectors.
- [ ] **REVIEW** S6-golden-jargon L500: GOLD["Golden CSVs + provenance docs"]
- [ ] **INLINE-or-PROMOTE** S2-plan-path L627: ['docs/design/2026-11-15-provenance-explainability-foundation.md'](docs/design/2026-11-15-provenance-explainability-foundation.md);
- [ ] **REVIEW** S6-golden-jargon L681: WIN["Windows gate (manual + v* tags)<br/>same UTC goldens"]
- [ ] **REVIEW** S6-golden-jargon L701: golden-regen verification instead — strict max flags only working
- [ ] **INLINE** S1/S5-pr L705: 'src/': their namespace rows stay 'reserved' in the core inventory, and PR 9
- [ ] **INLINE** S1-codename L710: Release C keeps the core a single zero-dependency package; adoption and
- [ ] **INLINE** S1-codename L724: Release D is complete as '0.8.0' (current patch '0.8.2'); no further P2 work is deferred. The core

### `CONTEXT.md`

- [ ] **REVIEW** S6-golden-jargon L16: implementation, proven by golden vectors.
- [ ] **INLINE** S1-codename L18: ## Current status (M5 landed; provenance A1 + A2 + A3; applicability B1 + B2 + B3; Release C '0.7.0'; Release D '0.8.2'; Magnetism '1.0.0')
- [ ] **INLINE** S1-milestone L18: ## Current status (M5 landed; provenance A1 + A2 + A3; applicability B1 + B2 + B3; Release C '0.7.0'; Release D '0.8.2'; Magnetism '1.0.0')
- [ ] **REVIEW** S6-golden-jargon L25: (tabular, Umm al-Qura, per-country MABIMS + Gregorian bridge), parity goldens
- [ ] **REVIEW** S6-golden-jargon L26: ('tests/Goldens/', 25 CSVs), arch groups (shape/docs/layering rules), coverage-ratchet gate
- [ ] **INLINE** S1-phase L30: Provenance A1, A2, and A3 (P0.1 slices) landed: the shared 'SharedKernel'
- [ ] **INLINE** S1-codename L48: Release A. P0.3 (independent reference validation) landed via C1–C3: the
- [ ] **INLINE** S1-phase L48: Release A. P0.3 (independent reference validation) landed via C1–C3: the
- [ ] **INLINE** S1-codename L51: Release A validation gap is closed. The JAKIM correction and the validation
- [ ] **INLINE** S1-phase L52: closure ship in patch release 'v0.4.1'. P0.4 (executable architecture gap
- [ ] **INLINE** S1-phase L53: audit) landed. P2.6 landed: 'docs/artifacts/public-api-inventory.json' is
- [ ] **INLINE** S1-codename L58: All six Release A roadmap items (metadata and warnings, applicability and
- [ ] **INLINE** S1-codename L60: compatibility policy) are delivered, so **Release A is formally complete and
- [ ] **INLINE** S1-codename L61: versioned as '0.5.0'**. Release B is complete and versioned as '0.6.0':
- [ ] **INLINE** S1-codename L64: official Saudi Hijri dataset package. **Release C is complete and versioned
- [ ] **INLINE** S1-phase L65: as '0.7.0'**: the P1.5 root facade, P2.5 batch timetable and caller-owned
- [ ] **INLINE** S1-phase L66: cache, P1.7 export/CLI packages and framework adapters, and the P3 benchmark
- [ ] **INLINE** S1-codename L68: and signed releases pending their tags. **Release D is complete and versioned
- [ ] **INLINE** S1-phase L69: as '0.8.0' (current patch '0.8.2')**: P2.1 configurable models, P2.2 rich Moon/observation outputs,
- [ ] **INLINE** S1-phase L70: P2.3 Qibla diagnostics and magnetic heading with the optional external
- [ ] **INLINE** S1-phase L71: 'al-falaq/magnetic-declination' adapter, and P2.4 ADR-backed jurisprudence
- [ ] **INLINE** S1/S5-pr L72: profile revisions all landed; no further P2 work is deferred. **Magnetism PR 2
- [ ] **INLINE-or-PROMOTE** S2-plan-path L80: 'docs/artifacts/2026-12-28-geomagnetism-api-design-review.md' (normative
- [ ] **REVIEW** S6-golden-jargon L97: - 'tests/' — 'SharedKernel/', 'Sweep/', 'Wiring/', 'Goldens/',
- [ ] **REVIEW** S6-golden-jargon L101: ('composer goldens' lists the generator contracts).
- [ ] **INLINE** S1-milestone L106: 'UQ_PROVENANCE.md' (M4).

### `CONTRIBUTING.md`

- [ ] **REVIEW** S6-golden-jargon L38: - Every numeric golden vector cites Meeus page+ed. or Takwim URL+date +
- [ ] **REVIEW** S6-golden-jargon L39: 'PYTHON_PIN'. Update 'docs/prayer.md' + goldens when behavior intentionally
- [ ] **REVIEW** S6-golden-jargon L41: - The independent validation ledger is 'tests/Goldens/validation-ledger.json'
- [ ] **REVIEW** S6-golden-jargon L80: 'composer goldens', and 'composer release-notes -- X.Y.Z' (preview the GitHub

### `RELEASING.md`

- [ ] **REVIEW** S6-golden-jargon L129: naming what did **not** change — signature, golden row, warning code, status
- [ ] **INLINE-or-PROMOTE** S2-plan-path L235: 'docs/design/2026-11-15-provenance-explainability-foundation.md' §11.4,
- [ ] **INLINE-or-PROMOTE** S2-plan-path L236: 'docs/design/2026-11-28-applicability-uncertainty-status.md' §12.3.

### `UQ_PROVENANCE.md`

- [ ] **INLINE** S1-milestone L1: # Umm al-Qura & MABIMS Provenance (M4)
- [ ] **REVIEW** S6-golden-jargon L57: php vendor/bin/phpunit --no-coverage tests/Goldens/HijriGoldensTest.php

### `composer.json`

- [ ] **REVIEW** S6-golden-jargon L56: "goldens": "python3 tools/goldens.py",

### `docs/README.md`

- [ ] **INLINE** S1-phase L37: \| [governance/profile-decision-record.md](governance/profile-decision-record.md) \| P2.4 jurisprudence profile research record: eight-field governanc
- [ ] **INLINE** S5-governance L37: \| [governance/profile-decision-record.md](governance/profile-decision-record.md) \| P2.4 jurisprudence profile research record: eight-field governanc
- [ ] **INLINE** S1/S5-pr L38: \| [governance/authority-reviewer-amendment-adr.md](governance/authority-reviewer-amendment-adr.md) \| P3 §10 / PR 6 decision 3 clarification: reviewe
- [ ] **INLINE** S1-phase L42: \| — \| P2.6 compatibility and deprecation policy (published only) \| [user/compatibility.md](user/compatibility.md) \|
- [ ] **INLINE** S1-phase L52: \| [2026-11-15-provenance-explainability-foundation.md](design/2026-11-15-provenance-explainability-foundation.md) \| P0.1 provenance/explainability v
- [ ] **INLINE** S1-codename L53: \| [2026-11-28-applicability-uncertainty-status.md](design/2026-11-28-applicability-uncertainty-status.md) \| P0.2 applicability matrix, calibrated/ex
- [ ] **INLINE** S1-phase L53: \| [2026-11-28-applicability-uncertainty-status.md](design/2026-11-28-applicability-uncertainty-status.md) \| P0.2 applicability matrix, calibrated/ex
- [ ] **INLINE** S1-phase L54: \| [2026-12-01-independent-reference-validation.md](design/2026-12-01-independent-reference-validation.md) \| P0.3 independent reference-validation pr
- [ ] **INLINE** S1-phase L55: \| [2026-12-04-executable-architecture-conventions.md](design/2026-12-04-executable-architecture-conventions.md) \| P0.4 gap table and executable conv
- [ ] **INLINE** S1-codename L56: \| [2026-12-04-p1-global-support-and-interoperability.md](design/2026-12-04-p1-global-support-and-interoperability.md) \| P1 global edge and interoper
- [ ] **INLINE** S1-phase L56: \| [2026-12-04-p1-global-support-and-interoperability.md](design/2026-12-04-p1-global-support-and-interoperability.md) \| P1 global edge and interoper
- [ ] **INLINE** S1/S5-pr L56: \| [2026-12-04-p1-global-support-and-interoperability.md](design/2026-12-04-p1-global-support-and-interoperability.md) \| P1 global edge and interoper
- [ ] **INLINE** S1-phase L57: \| [2026-12-04-p2-astronomical-capability-and-compatibility.md](design/2026-12-04-p2-astronomical-capability-and-compatibility.md) \| P2 model options
- [ ] **INLINE** S1-codename L58: \| [2026-12-14-p3-ecosystem-delivery-and-adoption.md](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md) \| P3 — Ecosystem Delivery and Adoption
- [ ] **INLINE** S1-phase L58: \| [2026-12-14-p3-ecosystem-delivery-and-adoption.md](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md) \| P3 — Ecosystem Delivery and Adoption
- [ ] **INLINE** S1/S5-pr L58: \| [2026-12-14-p3-ecosystem-delivery-and-adoption.md](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md) \| P3 — Ecosystem Delivery and Adoption
- [ ] **INLINE** S2-plan-word L58: \| [2026-12-14-p3-ecosystem-delivery-and-adoption.md](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md) \| P3 — Ecosystem Delivery and Adoption
- [ ] **INLINE** S1-codename L59: \| [2026-12-21-release-d-advanced-astronomy.md](design/2026-12-21-release-d-advanced-astronomy.md) \| Release D — Advanced Astronomy: consumes the fro
- [ ] **INLINE** S1-phase L59: \| [2026-12-21-release-d-advanced-astronomy.md](design/2026-12-21-release-d-advanced-astronomy.md) \| Release D — Advanced Astronomy: consumes the fro
- [ ] **INLINE** S2-plan-word L59: \| [2026-12-21-release-d-advanced-astronomy.md](design/2026-12-21-release-d-advanced-astronomy.md) \| Release D — Advanced Astronomy: consumes the fro
- [ ] **INLINE** S1/S5-pr L60: \| [2026-12-28-geomagnetism-contract-and-model-placement.md](design/2026-12-28-geomagnetism-contract-and-model-placement.md) \| Accepted ADR v2 conver
- [ ] **INLINE** S2-plan-word L65: They point at the current tree state, the frozen design spec, and the exact
- [ ] **INLINE** S1-phase L70: \| [2026-11-28-p0-2-applicability-handoff.md](handoffs/2026-11-28-p0-2-applicability-handoff.md) \| P0.2 applicability/uncertainty/status after the 'v
- [ ] **INLINE** S2-plan-word L84: \| [2026-11-28-provenance-a1-a3-delivery-audit.md](artifacts/2026-11-28-provenance-a1-a3-delivery-audit.md) \| Read-only delivery audit of A1–A3 again
- [ ] **INLINE** S1-codename L87: \| [2026-12-05-release-b-pr-plan.md](artifacts/2026-12-05-release-b-pr-plan.md) \| Agreed 9-PR decomposition of Release B, dependency order, per-PR ga
- [ ] **INLINE** S1/S5-pr L88: \| [2026-12-05-release-b-design-gate-adr.md](artifacts/2026-12-05-release-b-design-gate-adr.md) \| PR 1 readiness decisions for civil time, formatter 
- [ ] **INLINE** S1-codename L89: \| [2026-12-14-release-c-pr-plan.md](artifacts/2026-12-14-release-c-pr-plan.md) \| 10-PR Release C decomposition (facade, batch/cache, exports, CLI, a
- [ ] **INLINE** S1-codename L90: \| [2026-12-21-release-d-pr-plan.md](artifacts/2026-12-21-release-d-pr-plan.md) \| 9-PR Release D decomposition (model-inventory ADR, configurable mod
- [ ] **INLINE** S1-codename L91: \| [2026-12-21-release-d-model-inventory-adr.md](artifacts/2026-12-21-release-d-model-inventory-adr.md) \| Release D ADR: model constants/units/validi
- [ ] **INLINE** S1/S5-pr L91: \| [2026-12-21-release-d-model-inventory-adr.md](artifacts/2026-12-21-release-d-model-inventory-adr.md) \| Release D ADR: model constants/units/validi
- [ ] **INLINE** S1-codename L92: \| [2026-12-21-release-d-validation-evidence-adr.md](artifacts/2026-12-21-release-d-validation-evidence-adr.md) \| Release D validation evidence ADR: 
- [ ] **INLINE** S1-phase L92: \| [2026-12-21-release-d-validation-evidence-adr.md](artifacts/2026-12-21-release-d-validation-evidence-adr.md) \| Release D validation evidence ADR: 
- [ ] **INLINE** S1/S5-pr L92: \| [2026-12-21-release-d-validation-evidence-adr.md](artifacts/2026-12-21-release-d-validation-evidence-adr.md) \| Release D validation evidence ADR: 
- [ ] **INLINE** S1-codename L93: \| [2026-12-26-project-adoption-governance-report.md](artifacts/2026-12-26-project-adoption-governance-report.md) \| Post-Release D report, amended 20
- [ ] **INLINE** S1/S5-pr L94: \| [2026-12-28-geomagnetism-api-design-review.md](artifacts/2026-12-28-geomagnetism-api-design-review.md) \| Accepted PR 1 API design review: ADR §6 s
- [ ] **INLINE** S1/S5-pr L95: \| [2026-12-28-geomagnetism-compatibility-matrix.md](artifacts/2026-12-28-geomagnetism-compatibility-matrix.md) \| Magnetism PR 5 dated compatibility 
- [ ] **INLINE** S2-plan-word L104: - New design spec: add it under 'docs/design/' and add a row to this map. Link
- [ ] **INLINE** S2-plan-word L105: the implementation plan to it once written.

### `docs/applicability.md`

- [ ] **INLINE** S1-phase L150: - Magnetic declination provider — P2.3 (external package); near-antipodal diagnostics ship in the additive diagnostics key.
- [ ] **INLINE** S1-phase L151: - Configurable refraction/pressure/temperature (atmospheric) models — P2.1.
- [ ] **INLINE** S1-phase L152: - Official calendar datasets and calendar manifest/adapter — P1.3.
- [ ] **INLINE** S1-phase L153: - Locale formatting, civil-time context and DST gap/fold policy — P1.1/P1.2.
- [ ] **INLINE** S1-phase L154: - JSON Schema documents and cross-language contract tests — P1.6.

### `docs/benchmarks.md`

- [ ] **INLINE** S1-codename L3: Release C PR 7 adds a deterministic benchmark report over the shipped public
- [ ] **INLINE** S1/S5-pr L3: Release C PR 7 adds a deterministic benchmark report over the shipped public
- [ ] **REVIEW** S6-golden-jargon L8: 'src/' reads a clock or performs I/O. No calculation, golden row, warning code,
- [ ] **INLINE** S1/S5-pr L14: [PR 7 plan](plans/2026-12-14-release-c-pr7-benchmark-dashboard.md). Published
- [ ] **REVIEW** S6-golden-jargon L143: 'composer validate:references' is a golden-source digest check, not a docs or

### `docs/comparison.md`

- [ ] **INLINE** S1/S5-pr L8: [PR 8 plan](plans/2026-12-14-release-c-pr8-discoverability-governance.md).
- [ ] **REVIEW** S6-golden-jargon L21: \| 'al-falaq/al-falaq' \| 'https://github.com/Al-Falaq/al-falaq' \| 2026-12-20 \| '0.6.0' shipped; '0.7.0' in development \| Checked-in golden vectors

### `docs/hijri.md`

- [ ] **INLINE** S1-milestone L1: # Hijri conversion (M4)
- [ ] **REVIEW** S6-golden-jargon L214: php vendor/bin/phpunit --no-coverage tests/Goldens/HijriGoldensTest.php
- [ ] **REVIEW** S6-golden-jargon L219: CSVs are its output — if parity fails, fix the calendar, never the golden.
- [ ] **INLINE** S1-codename L251: The [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)

### `docs/migration.md`

- [ ] **INLINE** S1-milestone L1: # Architecture migration (M1-M5)
- [ ] **INLINE** S1-milestone L8: ## 0.1.0 — architecture deepening (M1-M5)
- [ ] **REVIEW** S6-golden-jargon L60: golden story).

### `docs/moon.md`

- [ ] **INLINE** S1-milestone L3: M3 scope: crescent geometry at local sunset + Yallop/Odeh/MABIMS evaluators.
- [ ] **REVIEW** S6-golden-jargon L6: ## Characterization goldens (regression, not geometric truth)
- [ ] **REVIEW** S6-golden-jargon L9: implementation exists: the golden is the committed pipeline recorded live
- [ ] **REVIEW** S6-golden-jargon L14: - 'tests/Goldens/moon_crescent.csv' — 24 cities, crescent evening 2025-02-28
- [ ] **REVIEW** S6-golden-jargon L16: - 'tests/Goldens/moon_eclipse.csv' — solar-eclipse new moon 2025-03-29
- [ ] **REVIEW** S6-golden-jargon L34: polynomial (quote 'used_delta_t_s' with any copied golden).
- [ ] **REVIEW** S6-golden-jargon L55: ## Degenerate contract (invariants only, never geometry goldens)
- [ ] **INLINE** S1-codename L141: The [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)
- [ ] **INLINE** S1-phase L157: ## Rich Moon payload fingerprints (P2.2)
- [ ] **INLINE** S1-phase L159: The six P2.2 payload value objects publish explicit scalar fingerprints from
- [ ] **INLINE** S1-codename L195: See the [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)

### `docs/polar.md`

- [ ] **INLINE** S1-milestone L1: # polar — polar-circle fallback reference (M1)

### `docs/prayer.md`

- [ ] **INLINE** S1-milestone L1: # prayer (M1-M5)
- [ ] **INLINE** S1-milestone L3: ## Algorithm appendix (M1 — mirrors shipped code)
- [ ] **INLINE** S1-milestone L48: - **Method-default freeze state (M1):** 17 presets at freeze (18 enum cases
- [ ] **REVIEW** S6-golden-jargon L52: amended to the official 18° Subuh decision and its golden now comes from the
- [ ] **REVIEW** S6-golden-jargon L62: angle and golden are no longer pin-derived; DUBAI
- [ ] **REVIEW** S6-golden-jargon L69: Geophysics as of 2026-10-11 — NO preset change; drift-gated golden CSVs
- [ ] **REVIEW** S6-golden-jargon L81: 'tools/gen_self_prayer_goldens.php' ('tests/Goldens/prayer_uoif.csv';
- [ ] **REVIEW** S6-golden-jargon L83: - **Emptied golden cells (Wave-2 verdict: documented no-fit):** a few cells
- [ ] **REVIEW** S6-golden-jargon L84: ship empty where no integer preset fits both golden rows — Turkey Dec
- [ ] **INLINE** S1-codename L158: The [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)

### `docs/provenance.md`

- [ ] **INLINE** S1-phase L246: ### Calculation profiles (P1.4)
- [ ] **INLINE** S1/S5-pr L259: (PR 5), never keys in 'CalculationMetadata::toArray()'.
- [ ] **INLINE** S1-phase L330: ### Rich Moon payloads (P2.2)
- [ ] **INLINE** S1-phase L332: The P2.2 payloads add four additive scalar fingerprint keys —
- [ ] **INLINE** S1/S5-pr L335: 'pressure_hpa', and 'temperature_c' are reused from PR 2 verbatim and never

### `docs/qibla.md`

- [ ] **INLINE** S1-milestone L3: Both geodesies shipped (M2): 'QiblaCalculator::default()' is the spherical
- [ ] **REVIEW** S6-golden-jargon L5: the 'QiblaCalculator' strategies + 'tests/Goldens/qibla_*.csv'.
- [ ] **REVIEW** S6-golden-jargon L11: Canonical precision is 4 dp ('21.4225, 39.8262', ~11 m); goldens are tied to
- [ ] **REVIEW** S6-golden-jargon L21: - Goldens: 'tests/Goldens/qibla_spherical.csv' (23 cities, 6-dp bearings
- [ ] **REVIEW** S6-golden-jargon L23: The generator writes CSV goldens to stdout (byte-identical to the committed
- [ ] **REVIEW** S6-golden-jargon L27: then 'diff tests/Goldens/qibla_spherical.csv /tmp/qibla_regen.csv'.
- [ ] **REVIEW** S6-golden-jargon L28: 'tests/Goldens/QiblaGoldensTest.php' gates CSV structure (header, 23 rows,
- [ ] **REVIEW** S6-golden-jargon L80: - Goldens: 'tests/Goldens/qibla_wgs84.csv' (23 cities, 6-dp bearings /
- [ ] **REVIEW** S6-golden-jargon L84: then 'diff tests/Goldens/qibla_wgs84.csv /tmp/qibla_wgs84_regen.csv'; the
- [ ] **REVIEW** S6-golden-jargon L85: committed file is byte-identical). CSV goldens go to stdout, diagnostics
- [ ] **REVIEW** S6-golden-jargon L88: bearing goldens — and are pinned as invariants in
- [ ] **REVIEW** S6-golden-jargon L92: 'tests/Goldens/QiblaGoldensTest.php'.
- [ ] **REVIEW** S6-golden-jargon L93: - Spherical-vs-WGS84 divergence, **measured** over the 23 golden cities (diff
- [ ] **REVIEW** S6-golden-jargon L106: ## Degenerate contract (invariants only, never bearing goldens)
- [ ] **REVIEW** S6-golden-jargon L110: the independent order yields '0.0' — both equally valid, exclude from goldens.
- [ ] **REVIEW** S6-golden-jargon L112: no raise, no NaN; spherical distance golden '≈ πR ≈ 20015.114 km'
- [ ] **REVIEW** S6-golden-jargon L119: initial azimuth is non-unique; it is a reference point, not a bearing golden.
- [ ] **REVIEW** S6-golden-jargon L120: - No golden within ~1° of the antipode (hyper-sensitive bearings); test
- [ ] **REVIEW** S6-golden-jargon L123: Tromsø '69.65N' is an ordinary golden.
- [ ] **REVIEW** S6-golden-jargon L124: - 'magneticHeading(declinationEast)' feeds true-north goldens as
- [ ] **INLINE** S1-phase L156: ## P2.3 diagnostics and magnetic heading

### `docs/sunnah.md`

- [ ] **INLINE** S1-milestone L3: M2 scope: night markers from two UTC schedules.

### `docs/supply-chain.md`

- [ ] **INLINE** S1/S5-pr L12: [PR 9 plan](plans/2026-12-14-release-c-pr9-supply-chain.md). Decisions 1–5 below

### `docs/validation.md`

- [ ] **REVIEW** S6-golden-jargon L3: C1 added the checked-in ledger ('tests/Goldens/validation-ledger.json'), the
- [ ] **REVIEW** S6-golden-jargon L5: under 'tests/Goldens/Validation/'. C2 adds the evidence: one reviewed
- [ ] **INLINE** S2-plan-word L12: Governing decisions: [independent reference validation design spec](design/2026-12-01-independent-reference-validation.md).
- [ ] **INLINE** S1-codename L14: [Release D validation evidence ADR](artifacts/2026-12-21-release-d-validation-evidence-adr.md).
- [ ] **REVIEW** S6-golden-jargon L21: The existing 'tests/Goldens/*.csv' files pin the numbers of the Python port used
- [ ] **REVIEW** S6-golden-jargon L97: The fixture 'tests/Goldens/validation/qibla_geodtest_inverse.csv' copies the
- [ ] **REVIEW** S6-golden-jargon L107: 'tests/Goldens/validation/GeodTest-short.dat.gz' with its verified digest; the
- [ ] **INLINE** S1-codename L123: ## Release D advanced outputs (PR 8)
- [ ] **INLINE** S1/S5-pr L123: ## Release D advanced outputs (PR 8)
- [ ] **INLINE** S1/S5-pr L130: accepted in PR 8, so GeographicLib remains the only independent family and all
- [ ] **INLINE** S1/S5-pr L132: tables admitted by the PR 6 profile ADR are an official publication with no
- [ ] **INLINE** S1-phase L133: stated open-data licence and are therefore not vendored as a P0.3 source
- [ ] **REVIEW** S6-golden-jargon L139: 'tests/Goldens/validation/release-d-outputs.json' (never clock-derived).
- [ ] **INLINE** S1-codename L145: the [Release D evidence ADR](artifacts/2026-12-21-release-d-validation-evidence-adr.md).
- [ ] **INLINE** S1-codename L151: including four Release D context gaps and five per-payload Moon gaps:
- [ ] **REVIEW** S6-golden-jargon L168: "output": "tests/Goldens/validation/GeodTest-short.dat.gz",
- [ ] **REVIEW** S6-golden-jargon L186: "fixture_path": "tests/Goldens/validation/qibla_geodtest_inverse.csv",
- [ ] **INLINE-or-PROMOTE** S2-plan-path L191: { "context": "moon", "reason": "…", "adr": "docs/artifacts/2026-12-01-reference-evidence-adr.md" }
- [ ] **REVIEW** S6-golden-jargon L220: 'tests/Goldens/*.csv'. All three descriptor minors from C1 review are covered

### `opencode.json`

- [ ] **INLINE** S1-codename L22: "description": "Release C PR 3 package: deterministic ICS prayer-event export for al-falaq timetables. Stable UIDs, caller-supplied VTIMEZONE, label f
- [ ] **INLINE** S1/S5-pr L22: "description": "Release C PR 3 package: deterministic ICS prayer-event export for al-falaq timetables. Stable UIDs, caller-supplied VTIMEZONE, label f
- [ ] **INLINE** S1-codename L27: "description": "Release C PR 4 package: deterministic CSV/JSON timetable export over al-falaq P1.6 schemas. Machine-neutral columns, core envelope ver
- [ ] **INLINE** S1-phase L27: "description": "Release C PR 4 package: deterministic CSV/JSON timetable export over al-falaq P1.6 schemas. Machine-neutral columns, core envelope ver
- [ ] **INLINE** S1/S5-pr L27: "description": "Release C PR 4 package: deterministic CSV/JSON timetable export over al-falaq P1.6 schemas. Machine-neutral columns, core envelope ver
- [ ] **INLINE** S1-codename L32: "description": "Release C PR 5 package: deterministic al-falaq CLI with a reproducibility bundle. Explicit profile/dataset selection, documented exit 
- [ ] **INLINE** S1/S5-pr L32: "description": "Release C PR 5 package: deterministic al-falaq CLI with a reproducibility bundle. Explicit profile/dataset selection, documented exit 

## Tier X — tools/ (dist-excluded; fix here so generated output stays clean)

### `tools/gen_jakim_esolat_goldens.php`

- [ ] **REVIEW** S6-golden-jargon L6: * Regenerate the JAKIM prayer golden from JAKIM's public e-Solat timetable.
- [ ] **REVIEW** S6-golden-jargon L10: *     python3 tools/goldens.py prayer-jakim
- [ ] **REVIEW** S6-golden-jargon L187: throw new RuntimeException(sprintf('Expected 48 golden rows, got %d.', count($rows)));
- [ ] **REVIEW** S6-golden-jargon L190: $path = __DIR__ . '/../tests/Goldens/prayer_jakim.csv';

### `tools/gen_self_prayer_goldens.php`

- [ ] **REVIEW** S6-golden-jargon L6: * Regenerate drift-gated M2 prayer goldens for TEHRAN + MOROCCO + UOIF.
- [ ] **INLINE-origin** S1-milestone L8: * Official-table arbitration was inconclusive (see the M2 design spec and
- [ ] **REVIEW** S2-plan-word L8: * Official-table arbitration was inconclusive (see the M2 design spec and
- [ ] **REVIEW** S6-golden-jargon L47: $path = __DIR__ . '/../tests/Goldens/prayer_' . $method->value . '.csv';
- [ ] **REVIEW** S6-golden-jargon L79: // empty the marker cells with a per-row reason; the golden

### `tools/gen_t2_drift_goldens.php`

- [ ] **REVIEW** S6-golden-jargon L6: * Regenerate the drift-gated rows of the three T2 prayer goldens that have
- [ ] **REVIEW** S6-golden-jargon L61: $path = __DIR__ . '/../tests/Goldens/prayer_' . $method->value . '.csv';
- [ ] **REVIEW** S6-golden-jargon L66: throw new RuntimeException('Empty golden file ' . $path);
- [ ] **REVIEW** S6-golden-jargon L77: throw new RuntimeException('Empty golden file ' . $path);
- [ ] **REVIEW** S6-golden-jargon L164: // replace a shipped golden. Same guard as gen_self_prayer_goldens.php.

### `tools/generate_api_inventory.php`

- [ ] **INLINE-origin** S1/S5-pr L376: ['alfalaq.geomagnetic_evaluation', '1.0', 'shipped', 'PR 2 / ADR v2'],
- [ ] **INLINE-origin** S1/S5-pr L377: ['alfalaq.magnetic_heading', '2.0', 'shipped', 'PR 2 / ADR v2'],
- [ ] **INLINE-origin** S1/S5-pr L463: 'MagneticHeading' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L464: 'GeomagneticModel' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L465: 'GeomagneticEpoch' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L466: 'GeomagneticHeight' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L467: 'GeomagneticRequest' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L468: 'DeclinationAccuracy' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L469: 'CompassZoneAssessment' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L470: 'GeomagneticEvaluation' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1/S5-pr L471: 'ValidatesGeomagneticPayloads' => 'PR 2 / ADR v2',
- [ ] **INLINE-origin** S1-phase L525: 'LocaleId' => 'Shipped by P1.1 (PR 6); restricted BCP 47 locale identity.',
- [ ] **INLINE-origin** S1/S5-pr L525: 'LocaleId' => 'Shipped by P1.1 (PR 6); restricted BCP 47 locale identity.',
- [ ] **INLINE-origin** S1-phase L526: 'FormatsLabels' => 'Shipped by P1.1 (PR 6); key-based presentation port.',
- [ ] **INLINE-origin** S1/S5-pr L526: 'FormatsLabels' => 'Shipped by P1.1 (PR 6); key-based presentation port.',
- [ ] **INLINE-origin** S1-phase L527: 'LocalDateContext' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1/S5-pr L527: 'LocalDateContext' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1-phase L528: 'LocalWallTime' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1/S5-pr L528: 'LocalWallTime' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1-phase L529: 'ResolvesIanaZone' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1/S5-pr L529: 'ResolvesIanaZone' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1-phase L530: 'LocalTimeDisambiguation' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1/S5-pr L530: 'LocalTimeDisambiguation' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1-phase L531: 'DayRollover' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1/S5-pr L531: 'DayRollover' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
- [ ] **INLINE-origin** S1-phase L532: 'CalendarManifest' => 'Shipped by P1.3 (PR 3); immutable dataset descriptor.',
- [ ] **INLINE-origin** S1/S5-pr L532: 'CalendarManifest' => 'Shipped by P1.3 (PR 3); immutable dataset descriptor.',
- [ ] **INLINE-origin** S1-phase L533: 'MonthStartTable' => 'Shipped by P1.3 (PR 3); inert data port.',
- [ ] **INLINE-origin** S1/S5-pr L533: 'MonthStartTable' => 'Shipped by P1.3 (PR 3); inert data port.',
- [ ] **INLINE-origin** S1-phase L534: 'MonthStartTableCalendar' => 'Shipped by P1.3 (PR 3); validating table adapter.',
- [ ] **INLINE-origin** S1/S5-pr L534: 'MonthStartTableCalendar' => 'Shipped by P1.3 (PR 3); validating table adapter.',
- [ ] **INLINE-origin** S1-phase L535: 'CalendarRegistry' => 'Shipped by P1.3 (PR 3); keyed calendar lookup.',
- [ ] **INLINE-origin** S1/S5-pr L535: 'CalendarRegistry' => 'Shipped by P1.3 (PR 3); keyed calendar lookup.',
- [ ] **INLINE-origin** S1-phase L536: 'CalculationProfile' => 'Shipped by P1.4 (PR 4); immutable named policy identity over CalculationParameters.',
- [ ] **INLINE-origin** S1/S5-pr L536: 'CalculationProfile' => 'Shipped by P1.4 (PR 4); immutable named policy identity over CalculationParameters.',
- [ ] **INLINE-origin** S1-phase L537: 'ProfileRegistry' => 'Shipped by P1.4 (PR 4); keyed lookup of the 18 legacy profile aliases.',
- [ ] **INLINE-origin** S1/S5-pr L537: 'ProfileRegistry' => 'Shipped by P1.4 (PR 4); keyed lookup of the 18 legacy profile aliases.',
- [ ] **INLINE-origin** S1-phase L538: 'AlFalaq\\AlFalaq\\AlFalaq' => 'Shipped by P1.5 (PR 1); delegates to shipped services, no hidden defaults.',
- [ ] **INLINE-origin** S1/S5-pr L538: 'AlFalaq\\AlFalaq\\AlFalaq' => 'Shipped by P1.5 (PR 1); delegates to shipped services, no hidden defaults.',
- [ ] **INLINE-origin** S1-phase L539: 'ObservationConditions' => 'Shipped by P2.1 (PR 2); validated scalar atmosphere/horizon inputs, default reproduces current behavior.',
- [ ] **INLINE-origin** S1/S5-pr L539: 'ObservationConditions' => 'Shipped by P2.1 (PR 2); validated scalar atmosphere/horizon inputs, default reproduces current behavior.',
- [ ] **INLINE-origin** S1-phase L540: 'RefractionModel' => 'Shipped by P2.1 (PR 2); driven port resolving a horizon refraction correction in degrees.',
- [ ] **INLINE-origin** S1/S5-pr L540: 'RefractionModel' => 'Shipped by P2.1 (PR 2); driven port resolving a horizon refraction correction in degrees.',
- [ ] **INLINE-origin** S1-phase L541: 'DeltaTProvider' => 'Shipped by P2.1 (PR 2); driven port resolving ΔT seconds and revision identity for a decimal year.',
- [ ] **INLINE-origin** S1/S5-pr L541: 'DeltaTProvider' => 'Shipped by P2.1 (PR 2); driven port resolving ΔT seconds and revision identity for a decimal year.',
- [ ] **INLINE-origin** S1-phase L542: 'DeltaTValue' => 'Shipped by P2.1 (PR 2); validated ΔT seconds, revision identity, calibrated range and applicability.',
- [ ] **INLINE-origin** S1/S5-pr L542: 'DeltaTValue' => 'Shipped by P2.1 (PR 2); validated ΔT seconds, revision identity, calibrated range and applicability.',
- [ ] **INLINE-origin** S1-phase L543: 'CacheKey' => 'Shipped by P2.5 (PR 2); deterministic hash over a canonical key record.',
- [ ] **INLINE-origin** S1/S5-pr L543: 'CacheKey' => 'Shipped by P2.5 (PR 2); deterministic hash over a canonical key record.',
- [ ] **INLINE-origin** S1-phase L544: 'CalculationCache' => 'Shipped by P2.5 (PR 2); caller-owned driven port, no core implementation.',
- [ ] **INLINE-origin** S1/S5-pr L544: 'CalculationCache' => 'Shipped by P2.5 (PR 2); caller-owned driven port, no core implementation.',
- [ ] **INLINE-origin** S1-phase L545: 'BatchTimetableService' => 'Shipped by P2.5 (PR 2); per-day delegate with partial-failure rows.',
- [ ] **INLINE-origin** S1/S5-pr L545: 'BatchTimetableService' => 'Shipped by P2.5 (PR 2); per-day delegate with partial-failure rows.',
- [ ] **INLINE-origin** S1-phase L546: 'BatchRow' => 'Shipped by P2.5 (PR 2); success outcome or documented failure fact, no new status.',
- [ ] **INLINE-origin** S1/S5-pr L546: 'BatchRow' => 'Shipped by P2.5 (PR 2); success outcome or documented failure fact, no new status.',
- [ ] **INLINE-origin** S1-phase L547: 'SchemaId' => 'Shipped by P1.6 (PR 5); versioned canonical schema identity.',
- [ ] **INLINE-origin** S1/S5-pr L547: 'SchemaId' => 'Shipped by P1.6 (PR 5); versioned canonical schema identity.',
- [ ] **INLINE-origin** S1-phase L548: 'SerializesToSchema' => 'Shipped by P1.6 (PR 5); driven payload-serialization capability.',
- [ ] **INLINE-origin** S1/S5-pr L548: 'SerializesToSchema' => 'Shipped by P1.6 (PR 5); driven payload-serialization capability.',
- [ ] **INLINE-origin** S1-phase L549: 'SchemaSerializer' => 'Shipped by P1.6 (PR 5); opt-in canonical envelope wrapper.',
- [ ] **INLINE-origin** S1/S5-pr L549: 'SchemaSerializer' => 'Shipped by P1.6 (PR 5); opt-in canonical envelope wrapper.',
- [ ] **INLINE-origin** S1-phase L550: 'SkyPosition' => 'Shipped by P2.2 (PR 3); topocentric lunar position payload with explicit fingerprint.',
- [ ] **INLINE-origin** S1/S5-pr L550: 'SkyPosition' => 'Shipped by P2.2 (PR 3); topocentric lunar position payload with explicit fingerprint.',
- [ ] **INLINE-origin** S1-phase L551: 'ConjunctionEvent' => 'Shipped by P2.2 (PR 3); apparent geocentric conjunction window payload with explicit null behavior.',
- [ ] **INLINE-origin** S1/S5-pr L551: 'ConjunctionEvent' => 'Shipped by P2.2 (PR 3); apparent geocentric conjunction window payload with explicit null behavior.',
- [ ] **INLINE-origin** S1-phase L552: 'MoonsetDiagnostics' => 'Shipped by P2.2 (PR 3); apparent geocentric moonset diagnostics payload with explicit null behavior.',
- [ ] **INLINE-origin** S1/S5-pr L552: 'MoonsetDiagnostics' => 'Shipped by P2.2 (PR 3); apparent geocentric moonset diagnostics payload with explicit null behavior.',
- [ ] **INLINE-origin** S1-phase L553: 'IlluminationSample' => 'Shipped by P2.2 (PR 3); single apparent geocentric elongation/illumination sample.',
- [ ] **INLINE-origin** S1/S5-pr L553: 'IlluminationSample' => 'Shipped by P2.2 (PR 3); single apparent geocentric elongation/illumination sample.',
- [ ] **INLINE-origin** S1-phase L554: 'MoonSeries' => 'Shipped by P2.2 (PR 3); regularly sampled apparent geocentric illumination series.',
- [ ] **INLINE-origin** S1/S5-pr L554: 'MoonSeries' => 'Shipped by P2.2 (PR 3); regularly sampled apparent geocentric illumination series.',
- [ ] **INLINE-origin** S1-phase L555: 'ObservationReport' => 'Shipped by P2.2 (PR 3); caller-supplied sighting evidence, never an authority announcement.',
- [ ] **INLINE-origin** S1/S5-pr L555: 'ObservationReport' => 'Shipped by P2.2 (PR 3); caller-supplied sighting evidence, never an authority announcement.',
- [ ] **INLINE-origin** S1-phase L556: 'TopocentricPositionCalculator' => 'Shipped by P2.2 (PR 3); topocentric lunar position service over the injected ΔT provider and conditions.',
- [ ] **INLINE-origin** S1/S5-pr L556: 'TopocentricPositionCalculator' => 'Shipped by P2.2 (PR 3); topocentric lunar position service over the injected ΔT provider and conditions.',
- [ ] **INLINE-origin** S1-phase L557: 'MoonsetDiagnosticsCalculator' => 'Shipped by P2.2 (PR 3); moonset diagnostics service with documented undefined_no_moonset null behavior.',
- [ ] **INLINE-origin** S1/S5-pr L557: 'MoonsetDiagnosticsCalculator' => 'Shipped by P2.2 (PR 3); moonset diagnostics service with documented undefined_no_moonset null behavior.',
- [ ] **INLINE-origin** S1-phase L558: 'SeriesCalculator' => 'Shipped by P2.2 (PR 3); bounded regular geocentric illumination series service.',
- [ ] **INLINE-origin** S1/S5-pr L558: 'SeriesCalculator' => 'Shipped by P2.2 (PR 3); bounded regular geocentric illumination series service.',
- [ ] **INLINE-origin** S1-phase L559: 'ConjunctionCalculator' => 'Shipped by P2.2 (PR 3); capped-window geocentric conjunction search with documented no_conjunction_in_window null behavior
- [ ] **INLINE-origin** S1/S5-pr L559: 'ConjunctionCalculator' => 'Shipped by P2.2 (PR 3); capped-window geocentric conjunction search with documented no_conjunction_in_window null behavior
- [ ] **INLINE-origin** S1-phase L560: 'ResolvesUtcJulianDay' => 'Shipped by P2.2 (PR 3); stateless private UTC/Julian-day and decimal-year helper trait for the rich Moon services.',
- [ ] **INLINE-origin** S1/S5-pr L560: 'ResolvesUtcJulianDay' => 'Shipped by P2.2 (PR 3); stateless private UTC/Julian-day and decimal-year helper trait for the rich Moon services.',
- [ ] **INLINE-origin** S1-phase L561: 'ValidatesMoonPayloads' => 'Shipped by P2.2 (PR 3); stateless private UTC instant and non-blank text helper trait for the rich Moon payloads.',
- [ ] **INLINE-origin** S1/S5-pr L561: 'ValidatesMoonPayloads' => 'Shipped by P2.2 (PR 3); stateless private UTC instant and non-blank text helper trait for the rich Moon payloads.',
- [ ] **INLINE-origin** S1-phase L562: 'QiblaDiagnostics' => 'Shipped by P2.3 (PR 4); additive diagnostics key on alfalaq.qibla.outcome 1.1.',
- [ ] **INLINE-origin** S1/S5-pr L562: 'QiblaDiagnostics' => 'Shipped by P2.3 (PR 4); additive diagnostics key on alfalaq.qibla.outcome 1.1.',
- [ ] **INLINE-origin** S1/S5-pr L563: 'MagneticHeading' => 'Shipped by magnetism PR 2 (breaking v1.0.0); alfalaq.magnetic_heading 2.0 with nested evaluation evidence.',
- [ ] **INLINE-origin** S1/S5-pr L564: 'GeomagneticModel' => 'Shipped by magnetism PR 2 (v1.0.0); one-method driven port implemented by external model packages.',
- [ ] **INLINE-origin** S1/S5-pr L565: 'GeomagneticEpoch' => 'Shipped by magnetism PR 2 (v1.0.0); finite decimal-year epoch with CivilDate conversion.',
- [ ] **INLINE-origin** S1/S5-pr L566: 'GeomagneticHeight' => 'Shipped by magnetism PR 2 (v1.0.0); finite HAE height in kilometres with named surface.',
- [ ] **INLINE-origin** S1/S5-pr L567: 'GeomagneticRequest' => 'Shipped by magnetism PR 2 (v1.0.0); required coordinates, epoch and HAE height.',
- [ ] **INLINE-origin** S1/S5-pr L568: 'DeclinationAccuracy' => 'Shipped by magnetism PR 2 (v1.0.0); optional typed accuracy statement with supporting source.',
- [ ] **INLINE-origin** S1/S5-pr L569: 'CompassZoneAssessment' => 'Shipped by magnetism PR 2 (v1.0.0); optional scheme-defined compass-zone statement with supporting source.',
- [ ] **INLINE-origin** S1/S5-pr L570: 'GeomagneticEvaluation' => 'Shipped by magnetism PR 2 (v1.0.0); NED field evaluation, derived quantities and alfalaq.geomagnetic_evaluation 1.0 payloa
- [ ] **INLINE-origin** S1/S5-pr L571: 'ValidatesGeomagneticPayloads' => 'Shipped by magnetism PR 2 (v1.0.0); stateless private UTF-8 text and nested-source guard trait for the Geomagnetism
- [ ] **INLINE-origin** S1-phase L592: $add('day_rollover.' . $value, 'enum_value', 'shipped', 'core', 'P1 §5', '1.0', 'Frozen DayRollover value; shipped by P1.2.', true, true, 'v0.6.0');
- [ ] **INLINE-origin** S1-phase L596: $add('local_time_disambiguation.' . $value, 'enum_value', 'shipped', 'core', 'P1 §5', '1.0', 'Frozen LocalTimeDisambiguation value; shipped by P1.2.',
- [ ] **INLINE-origin** S1-phase L604: $add('label_domain.' . $domain, 'label_domain', 'shipped', 'core', 'P1 §4', '1.0', 'Shipped by P1.1 (PR 6); formatter label domain; unknown keys must 
- [ ] **INLINE-origin** S1/S5-pr L604: $add('label_domain.' . $domain, 'label_domain', 'shipped', 'core', 'P1 §4', '1.0', 'Shipped by P1.1 (PR 6); formatter label domain; unknown keys must 
- [ ] **INLINE-origin** S1-phase L626: 'Generated-table dataset identity shipped by P1.3 (PR 3).',
- [ ] **INLINE-origin** S1/S5-pr L626: 'Generated-table dataset identity shipped by P1.3 (PR 3).',
- [ ] **INLINE-origin** S1/S5-pr L638: 'P1 §6 / PR 8',
- [ ] **INLINE-origin** S1/S5-pr L647: $add($id, 'profile_id', 'shipped', 'core', 'P1 §7 / P2 §7 / PR 6 / PR 7', 'v1', 'Immutable profile identity namespace; flipped by PR 7 after the PR 6 
- [ ] **INLINE-origin** S5-governance L647: $add($id, 'profile_id', 'shipped', 'core', 'P1 §7 / P2 §7 / PR 6 / PR 7', 'v1', 'Immutable profile identity namespace; flipped by PR 7 after the PR 6 
- [ ] **INLINE-origin** S1/S5-pr L654: 'P2 §7 / PR 7',
- [ ] **INLINE-origin** S1/S5-pr L656: 'CRAAG / Algerian Ministry 2024 Algiers timetable revision (18° Fajr, 17° Isha, Maghrib +3 min), accepted by the PR 6 ADR.',
- [ ] **INLINE-origin** S1/S5-pr L669: $add('uqu_saudi', 'calendar_key', 'shipped', 'core', 'P1 §6 / PR 8', 'package-0.1.0', 'Official KACST dataset key from al-falaq/hijri-data-saudi; neve
- [ ] **INLINE-origin** S1-phase L691: $add('compatibility_inventory', 'artifact', 'shipped', 'core', 'P2 §9', 'unreleased', 'Generated inventory artefact delivered by P2.6.');
- [ ] **INLINE-origin** S1-phase L692: $add('compatibility_policy_page', 'artifact', 'shipped', 'core', 'P2 §9', 'unreleased', 'Published policy page delivered by P2.6.');

### `tools/sync_changelog.php`

- [ ] **REVIEW** S6-golden-jargon L73: - **Goldens move with code.** Every numeric behaviour is pinned against golden vectors; intentional divergence updates docs and goldens together, with

### `tools/validate_governance_records.php`

- [ ] **INLINE-origin** S5-governance L22: fwrite(STDERR, "Provide a base64 governance record after --stdin or on standard input.\n");
- [ ] **INLINE-origin** S5-governance L49: echo "governance record OK\n";

### `tools/validate_references.php`

- [ ] **REVIEW** S6-golden-jargon L8: use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationLedger;
- [ ] **REVIEW** S6-golden-jargon L11: $ledgerPath = $root . '/tests/Goldens/validation-ledger.json';

## Tier X — tests/ (dist-excluded, low priority; per-file summary only)

| File | Lines | Patterns |
|---|---:|---|
| `tests/ApiInventory/CompatibilityPolicyTest.php` | 1 | S1-phase |
| `tests/ArchLayeringTest.php` | 1 | S1-milestone |
| `tests/Astro/CrescentEphemerisTest.php` | 2 | S6-golden-jargon |
| `tests/Astro/GeodesyEngineTest.php` | 1 | S6-golden-jargon |
| `tests/Astro/KarneyInverseTest.php` | 1 | S6-golden-jargon |
| `tests/Geomagnetism/AssessmentTest.php` | 1 | S1/S5-pr |
| `tests/Geomagnetism/GeomagneticEvaluationTest.php` | 1 | S1/S5-pr |
| `tests/Geomagnetism/GeomagneticRequestTest.php` | 1 | S1/S5-pr |
| `tests/Goldens/Comparator.php` | 1 | S6-golden-jargon |
| `tests/Goldens/GoldenAsserts.php` | 3 | S6-golden-jargon |
| `tests/Goldens/GoldenLoader.php` | 9 | S6-golden-jargon |
| `tests/Goldens/HijriGoldensTest.php` | 17 | S6-golden-jargon |
| `tests/Goldens/MoonGoldensTest.php` | 2 | S6-golden-jargon |
| `tests/Goldens/PrayerGoldensTest.php` | 34 | S6-golden-jargon |
| `tests/Goldens/QiblaGoldensTest.php` | 6 | S6-golden-jargon |
| `tests/Goldens/Validation/IndependentReferenceTest.php` | 7 | S6-golden-jargon |
| `tests/Goldens/Validation/LedgerTest.php` | 10 | S1-codename, S2-plan-path, S6-golden-jargon |
| `tests/Goldens/Validation/OfflineGuardTest.php` | 1 | S6-golden-jargon |
| `tests/Goldens/Validation/ReferenceCategory.php` | 2 | S1-phase, S6-golden-jargon |
| `tests/Goldens/Validation/ReleaseDEvidenceTest.php` | 3 | S1-codename, S2-plan-path, S6-golden-jargon |
| `tests/Goldens/Validation/ReleaseDProducerFactsTest.php` | 2 | S1-codename, S6-golden-jargon |
| `tests/Goldens/Validation/SourceIdentity.php` | 1 | S6-golden-jargon |
| `tests/Goldens/Validation/Tolerance.php` | 1 | S6-golden-jargon |
| `tests/Goldens/Validation/ValidationComparator.php` | 1 | S6-golden-jargon |
| `tests/Goldens/Validation/ValidationFinding.php` | 1 | S6-golden-jargon |
| `tests/Goldens/Validation/ValidationHarnessTest.php` | 11 | S2-plan-path, S6-golden-jargon |
| `tests/Goldens/Validation/ValidationLedger.php` | 1 | S6-golden-jargon |
| `tests/Goldens/Validation/ValidationReporter.php` | 2 | S1-phase, S6-golden-jargon |
| `tests/Goldens/Validation/ValidationVector.php` | 2 | S1-phase, S6-golden-jargon |
| `tests/Goldens/Validation/VocabularyTest.php` | 3 | S6-golden-jargon |
| `tests/Goldens/validation-ledger.json` | 35 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S6-golden-jargon |
| `tests/Moon/CrescentCalculatorTest.php` | 1 | S6-golden-jargon |
| `tests/Prayer/CalculationParametersTest.php` | 1 | S1-milestone |
| `tests/Prayer/CalculationProfileRevisionTest.php` | 1 | S1/S5-pr |
| `tests/Prayer/PrayerTimesCalculatorTest.php` | 2 | S6-golden-jargon |
| `tests/Prayer/ProfileRegistryTest.php` | 1 | S1/S5-pr |
| `tests/Qibla/MagneticHeadingTest.php` | 1 | S1/S5-pr |
| `tests/Qibla/QiblaCalculatorTest.php` | 1 | S6-golden-jargon |
| `tests/Tools/GovernanceRecordTest.php` | 3 | S5-governance |

## Tier D — docs/governance (ADR tier; per-file summary only)

| File | Lines | Patterns |
|---|---:|---|
| `docs/governance/README.md` | 4 | S1-phase, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/governance/adr-template.md` | 1 | S6-golden-jargon |
| `docs/governance/authority-reviewer-amendment-adr.md` | 9 | S1-phase, S1/S5-pr, S2-plan-path, S6-golden-jargon |
| `docs/governance/magnetic-model-placement-and-extension-adr.md` | 6 | S1-codename, S1-phase, S2-plan-path |
| `docs/governance/profile-decision-record.md` | 7 | S1-phase, S1/S5-pr, S6-golden-jargon |

## Tier D — development trees (per-file summary only; MOVE-LATER)

| File | Lines | Patterns |
|---|---:|---|
| `docs/artifacts/2026-10-22-repo-hygiene-report.md` | 12 | S1/S5-pr, S6-golden-jargon |
| `docs/artifacts/2026-11-11-project-improvement-report.md` | 38 | S1-codename, S1-phase, S6-golden-jargon |
| `docs/artifacts/2026-11-28-provenance-a1-a3-delivery-audit.md` | 26 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/artifacts/2026-12-01-reference-evidence-adr.md` | 7 | S1-phase, S2-plan-path, S6-golden-jargon |
| `docs/artifacts/2026-12-01-validation-gaps-adr.md` | 2 | S2-plan-path, S6-golden-jargon |
| `docs/artifacts/2026-12-05-release-b-design-gate-adr.md` | 39 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/artifacts/2026-12-05-release-b-pr-plan.md` | 51 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/artifacts/2026-12-14-release-c-pr-plan.md` | 45 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/artifacts/2026-12-21-release-d-model-inventory-adr.md` | 13 | S1-codename, S1-phase, S1/S5-pr, S6-golden-jargon |
| `docs/artifacts/2026-12-21-release-d-pr-plan.md` | 66 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/artifacts/2026-12-21-release-d-validation-evidence-adr.md` | 24 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/artifacts/2026-12-26-project-adoption-governance-report.md` | 34 | S1-codename, S1-phase, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` | 11 | S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/artifacts/2026-12-28-geomagnetism-compatibility-matrix.md` | 6 | S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/artifacts/2027-01-02-post-1.0-maintenance-governance-report.md` | 1 | S6-golden-jargon |
| `docs/design/2026-11-15-provenance-explainability-foundation.md` | 35 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-11-28-applicability-uncertainty-status.md` | 45 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-12-01-independent-reference-validation.md` | 48 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-12-02-jakim-esolat-golden-design.md` | 25 | S6-golden-jargon |
| `docs/design/2026-12-02-reference-validation-c3-docs-design.md` | 25 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-12-04-executable-architecture-conventions.md` | 13 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-12-04-p1-global-support-and-interoperability.md` | 58 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md` | 65 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/design/2026-12-14-p3-ecosystem-delivery-and-adoption.md` | 48 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/design/2026-12-21-release-d-advanced-astronomy.md` | 98 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/design/2026-12-28-geomagnetism-contract-and-model-placement.md` | 30 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/handoffs/2026-11-28-p0-2-applicability-handoff.md` | 25 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/handoffs/2026-12-01-reference-validation-c2-handoff.md` | 26 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S6-golden-jargon |
| `docs/plans/2026-10-22-tier1-hygiene.md` | 45 | S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-10-25-tier2-hygiene.md` | 6 | S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-10-31-tier3-hygiene.md` | 10 | S1-milestone, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-11-16-provenance-a1-prayer.md` | 4 | S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-11-17-provenance-a2-qibla-moon.md` | 4 | S1-milestone, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-11-24-provenance-a3-hijri.md` | 10 | S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-11-28-applicability-b1-shared.md` | 11 | S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-11-28-applicability-b2-contexts.md` | 10 | S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-11-30-applicability-b3-matrix-release.md` | 13 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-01-reference-validation-c1-ledger.md` | 75 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-01-reference-validation-c2-families.md` | 43 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-02-jakim-esolat-golden.md` | 50 | S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-02-reference-validation-c3-docs.md` | 28 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-04-executable-architecture-conventions.md` | 11 | S1-codename, S1-phase, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-04-p2-6-compatibility-inventory.md` | 21 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-05-release-b-calendar-data-readiness.md` | 13 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S6-golden-jargon |
| `docs/plans/2026-12-05-release-b-canonical-schemas-readiness.md` | 11 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S6-golden-jargon |
| `docs/plans/2026-12-05-release-b-civil-time-readiness.md` | 14 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-05-release-b-locale-formatting-readiness.md` | 10 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-05-release-b-profile-registry-readiness.md` | 15 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S6-golden-jargon |
| `docs/plans/2026-12-07-release-b-pr3-calendar-manifest.md` | 44 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-09-release-b-pr4-profile-registry.md` | 49 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-12-release-b-pr5-canonical-schemas.md` | 47 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-13-release-b-pr9-integration.md` | 66 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-14-release-c-pr1-facade.md` | 21 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-14-release-c-pr10-integration.md` | 26 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-14-release-c-pr2-batch-cache.md` | 20 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-14-release-c-pr3-ics-export.md` | 8 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-14-release-c-pr4-timetable-export.md` | 13 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-14-release-c-pr5-cli.md` | 11 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-14-release-c-pr6-ecosystem-adapters.md` | 6 | S1-codename, S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-14-release-c-pr7-benchmark-dashboard.md` | 7 | S1-codename, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-14-release-c-pr8-discoverability-governance.md` | 10 | S1-codename, S1/S5-pr, S2-plan-path, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/plans/2026-12-14-release-c-pr9-supply-chain.md` | 8 | S1-codename, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr1-model-inventory-adr.md` | 26 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-21-release-d-pr2-models.md` | 34 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr3-rich-moon.md` | 23 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr4-qibla-magnetic-heading.md` | 20 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr5-magnetic-adapter.md` | 12 | S1-codename, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr6-profile-research-adr.md` | 20 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr7-profile-revisions.md` | 37 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S5-governance, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr8-validation-evidence.md` | 46 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-21-release-d-pr9-integration.md` | 43 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-28-magnetism-pr1-api-design-review.md` | 20 | S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-28-magnetism-pr2-core-contract-and-schemas.md` | 20 | S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |
| `docs/plans/2026-12-28-magnetism-pr3-shared-kernel.md` | 11 | S1-codename, S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-28-magnetism-pr4-wmm2025-provider.md` | 14 | S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/2026-12-28-magnetism-pr5-compatibility-and-preview-retirement.md` | 11 | S1/S5-pr, S2-plan-path, S2-plan-word |
| `docs/plans/release-b-pr6-formatter-contract.md` | 46 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path, S2-plan-word, S6-golden-jargon |

## Tier F — frozen snapshots docs/user/vX.Y.Z/** (per-file summary only; FROZEN)

| File | Lines | Patterns |
|---|---:|---|
| `docs/user/v0.1.0/calculation-methods.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.0/changelog.md` | 2 | S6-golden-jargon |
| `docs/user/v0.1.0/citations.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.0/moon-sighting.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.1/calculation-methods.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.1/changelog.md` | 2 | S6-golden-jargon |
| `docs/user/v0.1.1/citations.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.1/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.1/moon-sighting.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.1/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.1.1/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.2.0/calculation-methods.md` | 1 | S6-golden-jargon |
| `docs/user/v0.2.0/changelog.md` | 11 | S1-milestone, S6-golden-jargon |
| `docs/user/v0.2.0/citations.md` | 1 | S6-golden-jargon |
| `docs/user/v0.2.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.2.0/moon-sighting.md` | 1 | S6-golden-jargon |
| `docs/user/v0.2.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.2.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.3.0/calculation-metadata.md` | 1 | S1-phase |
| `docs/user/v0.3.0/calculation-methods.md` | 1 | S6-golden-jargon |
| `docs/user/v0.3.0/changelog.md` | 11 | S1-milestone, S6-golden-jargon |
| `docs/user/v0.3.0/citations.md` | 1 | S6-golden-jargon |
| `docs/user/v0.3.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.3.0/moon-sighting.md` | 1 | S6-golden-jargon |
| `docs/user/v0.3.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.3.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.0/calculation-metadata.md` | 1 | S1-phase |
| `docs/user/v0.4.0/calculation-methods.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.0/changelog.md` | 11 | S1-milestone, S6-golden-jargon |
| `docs/user/v0.4.0/citations.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.0/moon-sighting.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/calculation-metadata.md` | 1 | S1-phase |
| `docs/user/v0.4.1/calculation-methods.md` | 3 | S6-golden-jargon |
| `docs/user/v0.4.1/changelog.md` | 18 | S1-milestone, S1-phase, S6-golden-jargon |
| `docs/user/v0.4.1/citations.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/migration.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/moon-sighting.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.4.1/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.5.0/calculation-metadata.md` | 1 | S1-phase |
| `docs/user/v0.5.0/calculation-methods.md` | 3 | S6-golden-jargon |
| `docs/user/v0.5.0/changelog.md` | 26 | S1-codename, S1-milestone, S1-phase, S6-golden-jargon |
| `docs/user/v0.5.0/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v0.5.0/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v0.5.0/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v0.5.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.5.0/migration.md` | 1 | S6-golden-jargon |
| `docs/user/v0.5.0/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v0.5.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.5.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.5.0/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.6.0/calculation-metadata.md` | 1 | S1-phase |
| `docs/user/v0.6.0/calculation-methods.md` | 3 | S6-golden-jargon |
| `docs/user/v0.6.0/changelog.md` | 52 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S6-golden-jargon |
| `docs/user/v0.6.0/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v0.6.0/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v0.6.0/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v0.6.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.6.0/migration.md` | 6 | S1-codename, S6-golden-jargon |
| `docs/user/v0.6.0/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v0.6.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.6.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.6.0/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.7.0/api-reference.md` | 8 | S1-codename, S1-phase |
| `docs/user/v0.7.0/calculation-metadata.md` | 1 | S1-phase |
| `docs/user/v0.7.0/calculation-methods.md` | 3 | S6-golden-jargon |
| `docs/user/v0.7.0/changelog.md` | 76 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S6-golden-jargon |
| `docs/user/v0.7.0/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v0.7.0/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v0.7.0/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v0.7.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.7.0/migration.md` | 9 | S1-codename, S1-phase, S6-golden-jargon |
| `docs/user/v0.7.0/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v0.7.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.7.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.7.0/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.7.0/why-al-falaq.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.0/api-reference.md` | 21 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path |
| `docs/user/v0.8.0/calculation-methods.md` | 4 | S1-phase, S6-golden-jargon |
| `docs/user/v0.8.0/changelog.md` | 113 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/user/v0.8.0/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v0.8.0/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v0.8.0/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v0.8.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.0/integration.md` | 1 | S5-governance |
| `docs/user/v0.8.0/migration.md` | 11 | S1-codename, S1-phase, S6-golden-jargon |
| `docs/user/v0.8.0/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v0.8.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.0/profiles.md` | 3 | S1-phase, S5-governance |
| `docs/user/v0.8.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.0/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.0/why-al-falaq.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.1/api-reference.md` | 21 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path |
| `docs/user/v0.8.1/calculation-methods.md` | 4 | S1-phase, S6-golden-jargon |
| `docs/user/v0.8.1/changelog.md` | 116 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/user/v0.8.1/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v0.8.1/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v0.8.1/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v0.8.1/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.1/integration.md` | 1 | S5-governance |
| `docs/user/v0.8.1/migration.md` | 12 | S1-codename, S1-phase, S6-golden-jargon |
| `docs/user/v0.8.1/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v0.8.1/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.1/profiles.md` | 3 | S1-phase, S5-governance |
| `docs/user/v0.8.1/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.1/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.1/why-al-falaq.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.2/api-reference.md` | 21 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path |
| `docs/user/v0.8.2/calculation-methods.md` | 4 | S1-phase, S6-golden-jargon |
| `docs/user/v0.8.2/changelog.md` | 120 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/user/v0.8.2/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v0.8.2/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v0.8.2/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v0.8.2/index.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.2/integration.md` | 1 | S5-governance |
| `docs/user/v0.8.2/migration.md` | 13 | S1-codename, S1-phase, S6-golden-jargon |
| `docs/user/v0.8.2/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v0.8.2/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.2/profiles.md` | 3 | S1-phase, S5-governance |
| `docs/user/v0.8.2/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.2/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v0.8.2/why-al-falaq.md` | 1 | S6-golden-jargon |
| `docs/user/v1.0.0/api-reference.md` | 27 | S1-codename, S1-phase, S1/S5-pr, S2-plan-path |
| `docs/user/v1.0.0/calculation-methods.md` | 4 | S1-phase, S6-golden-jargon |
| `docs/user/v1.0.0/changelog.md` | 129 | S1-codename, S1-milestone, S1-phase, S1/S5-pr, S2-plan-path, S5-governance, S6-golden-jargon |
| `docs/user/v1.0.0/citations.md` | 2 | S6-golden-jargon |
| `docs/user/v1.0.0/compatibility.md` | 4 | S2-plan-path, S6-golden-jargon |
| `docs/user/v1.0.0/fundamentals.md` | 3 | S6-golden-jargon |
| `docs/user/v1.0.0/index.md` | 1 | S6-golden-jargon |
| `docs/user/v1.0.0/migration.md` | 15 | S1-codename, S1-phase, S6-golden-jargon |
| `docs/user/v1.0.0/moon-sighting.md` | 2 | S6-golden-jargon |
| `docs/user/v1.0.0/prayer-times.md` | 1 | S6-golden-jargon |
| `docs/user/v1.0.0/profiles.md` | 3 | S1-phase, S5-governance |
| `docs/user/v1.0.0/qibla.md` | 1 | S6-golden-jargon |
| `docs/user/v1.0.0/validation.md` | 1 | S6-golden-jargon |
| `docs/user/v1.0.0/why-al-falaq.md` | 1 | S6-golden-jargon |

## Tier X — dot-directories (per-file summary only)

| File | Lines | Patterns |
|---|---:|---|
| `.github/pull_request_template.md` | 1 | S6-golden-jargon |
| `.opencode/agents/al-falaq-reviewer.md` | 11 | S2-plan-word, S6-golden-jargon |

## Cleaning order and acceptance gate

1. Tier U src + README (DELETE-heavy, one PR).
2. Tier U docs/user current + `tools/generate_api_inventory.php` origins (INLINE/PROMOTE).
3. Changelog forward rule recorded in `RELEASING.md` §5.2 (no codename/phase subjects in new entries).
4. Tier C contributor docs (headings, plan links, status narratives).
5. Add the gate: arch test asserting zero DELETE/INLINE hits in Tier U current files
   (`README.md`, `src/`, `docs/user/*.md` excluding `changelog.md` history), with this
   checklist as the baseline. Tier X/D/F sections are out of gate scope.
6. Only then decide Tier D disposition and `export-ignore` entries; re-run the scan and
   require Tier U counts at zero.
