# Magnetism PR 4 — WMM2025 Reference Provider and Admission Record Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Admit standard WMM2025 as the first reference provider in its reserved repository `al-falaq/magnetic-wmm2025`, implementing the core `GeomagneticModel` port via the shared numerical kernel, backed by a pinned coefficient source, digest, official vectors, independent cross-check and a signed eight-field admission record.

**Architecture:** `AlFalaq\Magnetic\Wmm2025\` lives outside core in its own repository. `Wmm2025Model implements AlFalaq\AlFalaq\Geomagnetism\Contracts\GeomagneticModel::evaluate(GeomagneticRequest): GeomagneticEvaluation`. It selects and interpolates the pinned WMM2025 coefficient set, calls the shared kernel primitives, validates its declared epoch and HAE interval, and constructs core `CalculationSource`, `DeclinationAccuracy` and `CompassZoneAssessment` facts. All model-specific formulas, thresholds and validity bounds are frozen solely in this package's admission record after review by the named domain reviewer; this plan invents none. `AlFalaq\Magnetic\*` stays `reserved`/`external` in core's inventory forever.

**Tech Stack:** PHP 8.2+, Composer (`require: php >=8.2`, `al-falaq/al-falaq: ^1.0.0`, `al-falaq/geomagnetic-kernel: ^1.0.0`), PER/PSR-12, PHPStan max + strict-rules, PHPUnit 11, pinned coefficient source + SHA-256 digest, package CI.

---

## Sources and scope

- Governing design: [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md) (§5, §6, §7 gates 2 and 5), [accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md) (§3, §6, Migration, risk table), [PR 1 API design review](2026-12-28-magnetism-pr1-api-design-review.md), [PR 2 core contract](2026-12-28-magnetism-pr2-core-contract-and-schemas.md), [PR 3 kernel](2026-12-28-magnetism-pr3-shared-kernel.md).
- Dependencies: PR 2 and PR 3 merged with passing CI. PR 4 validates against **commit-pinned checkout dependencies** for core `^1.0.0` and `al-falaq/geomagnetic-kernel` (exact PR 2 / PR 3 merge commit SHAs via CI-only path repositories); it does **not** require published `1.0.0` tags. Final admission and publication are deferred until after PR 5's compatibility matrix and the subsequent stable core/kernel tags.
- **Repository (primary, reserved empty):** [`Al-Falaq/magnetic-wmm2025`](https://github.com/Al-Falaq/magnetic-wmm2025), namespace `AlFalaq\Magnetic\Wmm2025\`.
- **Repository (docs-only spill, if needed):** `al-falaq/al-falaq` — package note only; no core `src/` or inventory flip.
- **Branch:** `impl/magnetism-pr4-wmm2025-provider`.
- **In scope:** `composer.json`, `phpunit.xml`, `phpstan.neon`, `.php-cs-fixer.php`, `src/`, `tests/`, `tools/` (coefficient compiler and verifier), `docs/` (eight-field admission record, licence/notice), `data/` (pinned `WMM.COF` source + SHA-256), `.github/workflows/test.yml`, `README.md`.
- **Out of scope:** `magnetic-wmmhr2025` and `magnetic-igrf14` (intentionally deferred, reserved empty placeholders); any core `src/` change; bundled coefficients or kernel code in core; runtime file read, network or clock read; publishing or tagging the model package before PR 5 and the stable core/kernel tags; inventing an accuracy formula or compass-zone threshold not accepted in the admission record.

## Decisions this plan locks

1. Model packages declare core `^1.0.0` and a stable kernel constraint; no model ships against the superseded `^0.9.0` additive contract. Because those tags do not exist yet at PR 4 time, CI resolves dependencies through CI-only path repositories pinned to the exact PR 2 and PR 3 merge commit SHAs, proving compatibility without waiting for tags; the committed `composer.json` keeps the normal `^1.0.0` constraints. The eight-field admission record is prepared and signed off in PR 4, but final admission/publication is gated by PR 5's compatibility matrix followed by the stable core/kernel `1.0.0` tags.
2. The admission record uses the eight P3 §10 fields: immutable identifier, source (exact `WMM.COF` file, access date, version, licence and required NOAA notice), dated written interpretation, geographic/effective/HAE scope + explicit non-scope, alternatives/dissent, vectors (official + independent), named domain reviewer **Civil Aviation Authority of Malaysia (CAAM) & Airlines** + named al-falaq reviewer **Azahari Zaman (azaharizaman@gmail.com), Core Maintainer**, migration classification + changelog/migration note. Every model-specific accuracy and compass-zone statement in that record requires the domain reviewer's ADR §6 sign-off.
3. Coefficients are compiled into PHP constants at development time by `tools/compile_coefficients.php` from the pinned `WMM.COF`, and `tools/verify_coefficients.php` verifies both the source SHA-256 and the generated table. Runtime code never `require`s, reads or fetches a coefficient file.
4. `Wmm2025Model` rejects requests outside its declared epoch and HAE interval with `ValidationException` and emits explicit `CalculationSource` values for evaluator and coefficient data (digest, range, version). Nullable `DeclinationAccuracy` and `CompassZoneAssessment` are populated only when their dated sources are accepted in the admission record; absent facts are `null`, never a `0.0` sentinel or invented claim.

---

## Task 0: Scaffold the package and bootstrap local dependencies

- [ ] **Step 0a: Scaffold `composer.json` in the empty placeholder repository** — before bootstrapping, create the committed `composer.json` (`name: al-falaq/magnetic-wmm2025`, `type: library`, `require: php >=8.2`, `al-falaq/al-falaq: ^1.0.0`, `al-falaq/geomagnetic-kernel: ^1.0.0`, PSR-4 `AlFalaq\Magnetic\Wmm2025\` → `src/Wmm2025/`, `require-dev` for PHPUnit 11, PHPStan max + strict-rules and php-cs-fixer `@PER`) plus `phpunit.xml`, `phpstan.neon`, `.php-cs-fixer.php` and `.gitignore`. Verify `composer validate --strict`. Do **not** add any path repository to this committed manifest.
- [ ] **Step 0b: Local dependency bootstrap (run before Tasks 1–3)** — `composer.json` declares core `^1.0.0` and a stable kernel constraint, but neither tag exists yet. Checkout `../al-falaq` at the PR 2 merge commit SHA and `../geomagnetic-kernel` at the PR 3 merge commit SHA, then install through a temporary Composer manifest so local PHPUnit/PHPStan resolve both pinned checkouts without modifying the committed `composer.json` or `composer.lock`:

```bash
cp composer.json composer.local.json
COMPOSER=composer.local.json composer config repositories.core \
  '{"type":"path","url":"../al-falaq","options":{"versions":{"al-falaq/al-falaq":"1.0.0"}}}'
COMPOSER=composer.local.json composer config repositories.kernel \
  '{"type":"path","url":"../geomagnetic-kernel","options":{"versions":{"al-falaq/geomagnetic-kernel":"1.0.0"}}}'
COMPOSER=composer.local.json composer install --no-interaction --no-progress
```

Add `composer.local.json`, `composer.local.lock` and `vendor/` to `.gitignore`; keep the normal stable constraints in `composer.json` for publication and delete the local override before tagging.

## Task 1: Pin source, compile coefficients and write the admission record

**Files:** `data/WMM.COF`, `data/source-manifest.json`, `tools/compile_coefficients.php`, `tools/verify_coefficients.php`, `docs/governance/wmm2025-admission-record.md`, `README.md`

- [ ] **Step 1: Pin and verify the official source** — check in the exact official `WMM.COF` file and record its SHA-256, source URL, access date, epoch, header, licence and required NOAA notice in `data/source-manifest.json`. Cite DOI and report identifiers only if verified against the primary source.
- [ ] **Step 2: Implement the compiler and verifier (TDD)** — write failing tests that (a) reject a mismatched source digest, (b) reject a generated table whose hash differs from compilation of the pinned source, (c) verify the compiled table covers exactly the declared degree/order; then implement atomic write-to-temp → close → rename for generated files and fail on truncated/dirty pin.
- [ ] **Step 3: Fill the eight-field admission record** — freeze the supported epoch and HAE interval, the algorithm and interpretation, alternatives/dissent, official + independent vector ids, named reviewer sign-offs (including the six ADR §6 items as they apply to WMM2025 accuracy statements), and migration/rollback identity. Do not invent or copy model-specific formulas or zone thresholds from superseded drafts without primary-source verification and sign-off.

```bash
php tools/verify_coefficients.php --manifest data/source-manifest.json
vendor/bin/phpunit tests/SourceTest.php --no-coverage
```

## Task 2: Implement `Wmm2025Model` against the core port (TDD)

**Files:** `src/Wmm2025/Wmm2025Model.php`, `src/Wmm2025/Coefficients.php`, `tests/Wmm2025ModelTest.php`

- [ ] **Step 1: Write failing tests** — assert (a) `Wmm2025Model` implements `GeomagneticModel::evaluate(GeomagneticRequest): GeomagneticEvaluation`; (b) official WMM2025 surface vectors at the published epochs and altitude vectors at declared heights match within the precision stated in the admission record (assert `assertEqualsWithDelta`, naming the measured quantity and tolerance); (c) derived declination, inclination, `H` and `F` agree with NED components; (d) exact `model_family`, immutable `model_revision`, coefficient digest and evaluator `CalculationSource` identity appear in `toArray()`; (e) epoch and HAE outside the declared interval throw `ValidationException`; (f) declared accuracy/compass assessments serialize with their sources, or `null` when absent; (g) no `status`, `applicability_status` or `unavailable` key appears.
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Wmm2025ModelTest.php --no-coverage
```

- [ ] **Step 3: Implement** — `final` provider, explicit constructor injection (no hidden defaults/source), select and interpolate pinned coefficients, call shared kernel primitives, validate request against declared coverage, construct `GeomagneticEvaluation` with core `CalculationSource` values and optional typed assessments. No runtime I/O, clock or network.

```bash
vendor/bin/phpunit tests/Wmm2025ModelTest.php --no-coverage
```

## Task 3: Independent cross-check, conformance and package CI

**Files:** `tests/IndependentCrossCheckTest.php`, `tests/NoIoTest.php`, `.github/workflows/test.yml`, `DESIGN.md`

- [ ] **Step 1: Independent cross-check** — compare provider output against an independent published calculation or implementation source (category, access date, parameters and tolerance recorded in the admission record); record any disagreement honestly as a policy/evidence fact, never by widening a tolerance without an ADR.
- [ ] **Step 2: Conformance and boundary checks** — run the kernel's development-only conformance suite against `Wmm2025Model`; run a token-scan test (or PHPStan boundary rules) forbidding I/O, network and clock entry points under `src/` using the same word-boundary PCRE patterns and covered entry points as PR 3 Task 4 Step 1(b) (`\bdate\(`, `\btime\(`, `\bnew\s+\\DateTime\b`, `curl_`, `file_get_contents`, `fopen`, `exec`, `shell_exec`, `gmdate(`, `microtime(`, `hrtime(`, `new \DateTimeImmutable`, `DateTimeImmutable::now`, plus runtime coefficient-file reads) so legitimate identifiers such as `validate(` and `runtime(` are not flagged; test both inclusive coverage boundaries.
- [ ] **Step 3: Package CI** — ubuntu, PHP 8.2/8.3/8.4 matrix, `composer validate --strict`, lint, cs, stan, PHPUnit, source-digest and coefficient verifier, conformance run; CI-only path repositories pinning core and kernel to the exact PR 2 / PR 3 merge commit SHAs (not published tags). The normal `^1.0.0` install without path repositories is verified only in the post-matrix release action after core and kernel `1.0.0` tags exist. Actions pinned to full commit SHAs with `# vX.Y.Z` comments.

```bash
composer validate --strict
vendor/bin/phpunit --no-coverage
php tools/verify_coefficients.php --manifest data/source-manifest.json
```

## Task 4: Gates, commit and reviewer pass

- [ ] **Step 1: Commit before the reviewer pass** — `al-falaq-reviewer` checks `origin/main...HEAD`, so commit the provider and admission record first.

```bash
git add -A
git commit -m "feat(magnetic-wmm2025): admit WMM2025 reference provider"
```

- [ ] **Step 2: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD` in `al-falaq/magnetic-wmm2025` (and any core docs-spill PR); commit fixes for actionable findings, then re-run the reviewer against the updated range and all gates. Specifically check that no core `src/` or inventory row changed, `AlFalaq\Magnetic\*` remains `reserved`/`external`, and no accuracy/zone statement lacks a dated source and domain-reviewer sign-off.

## Exit checks (fresh-eyes self-review)

- [ ] `Wmm2025Model` implements `GeomagneticModel::evaluate()` exactly, declares core `^1.0.0` and a stable kernel constraint, and passes official, independent, boundary and conformance checks against the commit-pinned PR 2 / PR 3 checkouts.
- [ ] Eight-field admission record is prepared and complete with named domain reviewer (CAAM & Airlines) and al-falaq reviewer (Azahari Zaman); all model-specific accuracy and compass-zone statements are sourced and signed off; final admission remains conditional on PR 5 and stable core/kernel tags.
- [ ] Pinned `WMM.COF` digest and compiled PHP table verify; no runtime I/O, network or clock read; no coefficients or model policy in core.
- [ ] `magnetic-wmmhr2025` and `magnetic-igrf14` remain reserved empty placeholders with no admission records or releases in this PR.
- [ ] No tag or GitHub Release created here; publication waits for the PR 5 compatibility matrix and the subsequent core/kernel `1.0.0` tags.
