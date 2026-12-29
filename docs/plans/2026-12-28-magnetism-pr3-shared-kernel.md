# Magnetism PR 3 — Shared Geomagnetic Numerical Kernel Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Create `al-falaq/geomagnetic-kernel` as a first-party pure-PHP package of reusable geodetic/geocentric and spherical-harmonic field-evaluation primitives, plus a development-only provider conformance suite verified against official and independent numerical vectors.

**Architecture:** The kernel sits **below** the model packages and is never imported by core. It owns numeric primitives only — WGS84 geodetic↔geocentric conversion, Schmidt-normalized spherical-harmonic basis evaluation, degree/order machinery and caller-supplied coefficient interpolation helpers. It owns no model coefficients, epochs, validity decisions, compass zones, accuracy claims, model identities or wire schemas. Model packages select and interpolate their own coefficient sets and apply their own coverage/assessment policy before constructing a core `GeomagneticEvaluation`. The conformance suite is development-only and reusable by third-party providers.

**Tech Stack:** PHP 8.2+, Composer (own SemVer, `require: php >=8.2` only), PER/PSR-12, PHPStan max + strict-rules, PHPUnit 11, GitHub Actions pinned to full commit SHAs with `# vX.Y.Z` comments.

---

## Sources and scope

- Governing design: [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md) (§5, §6, §7 gate 4), [accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md) (§2, §4, §6).
- Dependency: PR 1 and PR 2 merged; core `Geomagnetism` contract frozen. PR 4 (WMM2025) CI validates against a commit-pinned kernel checkout; publication depends on stable core/kernel tags after PR 5.
- **Repository (primary, NEW):** `al-falaq/geomagnetic-kernel` — create under the `Al-Falaq` GitHub organization; namespace `AlFalaq\GeomagneticKernel\`; independent semantic versioning, targeted `1.0.0` compatibility baseline (not a release date).
- **Repository (docs-only spill, if needed):** `al-falaq/al-falaq` — a single `docs/README.md` or `docs/integrations.md` note pointing at the kernel repository; no core `src/` change.
- **Branch:** `impl/magnetism-pr3-shared-kernel` in `al-falaq/geomagnetic-kernel`.
- **In scope:** `composer.json`, `src/`, `tests/`, `tools/` (conformance runner), `docs/` (kernel boundary, numeric conventions, conformance instructions), `.github/workflows/test.yml`, `README.md`.
- **Out of scope:** any WMM/IGRF coefficient file or compiled model table; model epochs, validity intervals, accuracy or compass-zone policies; core `src/` or inventory changes; runtime dependency on core or any third-party package; network/file/clock I/O at runtime; publishing a tagged release or GitHub Release in this PR.

## Decisions this plan locks

1. Kernel `composer.json` has `require: php >=8.2` only. Core may be a **dev-only** dependency (`require-dev: al-falaq/al-falaq: ^1.0.0`) solely for the conformance suite; CI adds a CI-only path repository pinned to the core checkout until core `v1.0.0` is published, mirroring the Release D PR 5 pattern. The committed `composer.json` keeps the normal `^1.0.0` constraint.
2. Kernel primitives accept caller-supplied coefficient arrays and numeric inputs; they never read coefficient files, fetch data or read the clock. Non-finite or otherwise invalid inputs throw **SPL `\InvalidArgumentException` consistently across every primitive** (the kernel has no runtime core dependency, so it does not import `ValidationException`); no `NaN` result is returned. Document that error contract in `DESIGN.md`.
3. Conformance suite is published under `tools/` or `tests/Conformance/` as development-only tooling: it checks core request/result invariants, NED sign conventions, field-derived declination/intensity consistency and exact model/data identity through a provider-side harness, without importing core at runtime. Third-party providers can run it with their own evaluator.
4. Kernel and core have independent semantic versioning; `1.0.0` is a compatibility baseline, not a production-readiness claim. No model package is published until core and kernel have stable tags and a passing compatibility matrix (PR 5).

---

## Task 1: Scaffold the kernel package and CI skeleton

**Files:** `composer.json`, `phpunit.xml`, `phpstan.neon`, `.php-cs-fixer.php`, `README.md`, `DESIGN.md`, `.github/workflows/test.yml`

- [ ] **Step 1: Scaffold** — `require: php >=8.2`; `require-dev` for PHPUnit 11, PHPStan max + strict-rules, php-cs-fixer `@PER`, and core `^1.0.0` for dev conformance only. Document the §6 boundary in `DESIGN.md` (no coefficients, no epochs, no validity, no zones, no accuracy, no model identity, no wire schemas).
- [ ] **Step 2: Add CI** — ubuntu, PHP 8.2/8.3/8.4 matrix, `composer validate --strict`, lint, cs, stan, PHPUnit, coefficient-free and no-I/O checks; actions pinned to full commit SHAs with `# vX.Y.Z` comments. Configure the core path repository **in CI only** when resolving dev conformance tools, pinned to the exact PR 2 merge commit SHA, never in the committed root `composer.json`:

```bash
composer config --json repositories.core '{"type":"path","url":"../al-falaq","options":{"versions":{"al-falaq/al-falaq":"1.0.0"}}}'
```

- [ ] **Step 3: Local dependency bootstrap (run before Tasks 2–4)** — core `^1.0.0` is declared in `require-dev` but not yet tagged. Clone/checkout `../al-falaq` at the PR 2 merge commit SHA, then install through a temporary Composer manifest so local PHPUnit/PHPStan can resolve the conformance dependency without modifying the committed `composer.json` or `composer.lock`:

```bash
cp composer.json composer.local.json
COMPOSER=composer.local.json composer config repositories.core \
  '{"type":"path","url":"../al-falaq","options":{"versions":{"al-falaq/al-falaq":"1.0.0"}}}'
COMPOSER=composer.local.json composer install --no-interaction --no-progress
```

Add `composer.local.json`, `composer.local.lock` and `vendor/` to `.gitignore`; keep the normal `^1.0.0` constraint in `composer.json` for publication and delete the local override before tagging.

## Task 2: Geodetic/geocentric conversion primitives (TDD)

**Files:** `tests/GeodesyTest.php` (new), `src/Geodesy/` (new)

- [ ] **Step 1: Write failing tests** — WGS84 geodetic↔geocentric round-trip at equator, mid-latitude, pole and negative altitude; non-finite latitude/longitude/height rejected; documented WGS84 semi-major axis `6378137.0 m` and flattening `1 / 298.257223563`; no terrain or mean-sea-level assumptions.
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/GeodesyTest.php --no-coverage
```

- [ ] **Step 3: Implement** — pure functions returning finite value objects or arrays; docblocks on all class-likes and public methods with `@param`/`@return`; no I/O.

```bash
vendor/bin/phpunit tests/GeodesyTest.php --no-coverage
```

## Task 3: Spherical-harmonic field evaluation primitives (TDD)

**Files:** `tests/HarmonicsTest.php` (new), `src/Harmonics/` (new), `tests/Vectors/` (new)

- [ ] **Step 1: Write failing tests** — (a) Schmidt semi-normalized associated Legendre functions at representative degree/order including `n = m`, `m = 0` and high degree; (b) NED field components `(N, E, D)` in nanoteslas from caller-supplied Gauss coefficients at representative degree/order, epoch and height; (c) east-positive sign convention and north/east/down orientation checked against official published numeric vectors and an independent cross-check (cite source file, access date, page/table and precision in each fixture); (d) polar and height cases; (e) non-finite coefficients or inputs throw `\InvalidArgumentException` (no `NaN` result).
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/HarmonicsTest.php --no-coverage
```

- [ ] **Step 3: Implement** — reusable basis and synthesis primitives over caller-supplied coefficient arrays; no model-specific coefficient table, model epoch or validity logic; digitize no official vector into runtime code.

```bash
vendor/bin/phpunit tests/HarmonicsTest.php --no-coverage
```

## Task 4: Development-only conformance suite and boundary checks (TDD)

**Files:** `tests/Conformance/` (new), `tools/conformance.php` (new), `tests/BoundaryTest.php` (new)

- [ ] **Step 1: Write failing tests** — (a) a provider conformance harness that validates core `GeomagneticRequest`/`GeomagneticEvaluation` invariants, NED signs, derived declination/intensity consistency and exact model/data identity, and fails on a deliberately broken synthetic provider; (b) a token-scan test (or PHPStan boundary rules) forbidding I/O, network and clock entry points under `src/`, using **word-boundary PCRE patterns rather than bare substrings** (e.g. `\bdate\(`, `\btime\(`, `\bnew\s+\\DateTime\b`) so legitimate identifiers such as `validate(` and `runtime(` do not produce false positives — covering `curl_`, `file_get_contents`, `fopen`, `exec`, `shell_exec`, `date(`, `gmdate(`, `time(`, `microtime(`, `hrtime(`, `new \DateTime`, `new \DateTimeImmutable`, `DateTimeImmutable::now` plus coefficient arrays, with any additional entry point added when the scan is implemented so the no-clock/no-I/O exit check is actually enforced; (c) a test asserting no `status`, `applicability_status` or `unavailable` key is emitted by the harness.
- [ ] **Step 2: Run to verify failure**

```bash
vendor/bin/phpunit tests/Conformance tests/BoundaryTest.php --no-coverage
```

- [ ] **Step 3: Implement and prove non-vacuity** — seed a violation, confirm failure, remove it, confirm pass. Document how first-party WMM2025 and third-party providers run the same suite.

```bash
php tools/conformance.php --help
vendor/bin/phpunit --no-coverage
```

## Task 5: Gates, commit and reviewer pass

- [ ] **Step 1: Full kernel gate**

```bash
composer validate --strict
composer lint && composer cs && composer stan
vendor/bin/phpunit --no-coverage
php tools/conformance.php --help
```

- [ ] **Step 2: Commit before the reviewer pass** — `al-falaq-reviewer` checks `origin/main...HEAD`, so commit before invoking it.

```bash
git add -A
git commit -m "feat(geomagnetic-kernel): add pure numerical primitives and conformance suite"
```

- [ ] **Step 3: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD` in `al-falaq/geomagnetic-kernel` (and any core docs-spill PR); commit fixes for actionable findings, then re-run the reviewer against the updated range and re-run the gates above.

- [ ] **Step 4: Core spill check** — if a docs note was added in `al-falaq/al-falaq`, run `composer arch` and `composer changelog:check` there; no core `src/`, inventory or `composer.json` change.

## Exit checks (fresh-eyes self-review)

- [ ] `al-falaq/geomagnetic-kernel` exists with `require: php >=8.2` only and no runtime core dependency; it is never imported by core.
- [ ] Official and independent field vectors pass across representative degree/order, epoch, height and polar cases, with cited sources and measured precision.
- [ ] Kernel contains no coefficients, model epochs, validity decisions, compass zones, accuracy claims, model identities or wire schemas; no I/O, network or clock read in `src/`.
- [ ] Conformance suite fails on a deliberately broken provider and passes on a compliant one; third-party providers can use it without depending on the kernel at runtime.
- [ ] No tag or GitHub Release created here; `1.0.0` is a compatibility baseline gated by the PR 5 compatibility matrix.
