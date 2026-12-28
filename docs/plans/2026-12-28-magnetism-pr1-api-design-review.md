# Magnetism PR 1 — API Design Review and Contract Freeze Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Settle and freeze the exact public type names, constructor invariants, evaluation and heading schema shapes, and `CalculationSource` identity rules required by ADR v2 §6 before any implementation begins, and record the named domain reviewer's sign-off on the six ADR §6 review items.

**Architecture:** Documentation-only PR in `al-falaq/al-falaq`. It converts the accepted design spec (`docs/design/2026-12-28-geomagnetism-contract-and-model-placement.md`, §3–§4) into the concrete signatures and JSON property shapes that PR 2 implements. It changes no `src/`, schema, inventory row, warning code or status meaning. The accepted ADR (`governance.adr.magnetic-model-placement-and-extension.v2`) and the design spec remain authoritative on policy; this record freezes the API detail the ADR explicitly delegated to the API design review.

**Tech Stack:** Markdown records, checked-in JSON schema examples, `composer arch`, `al-falaq-reviewer`.

---

## Sources and scope

- Governing design: [Geomagnetism Contract and Model Placement — Design Spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md) (§3, §4, §7 gate 1–2, §8, §9) and [accepted ADR v2](../governance/magnetic-model-placement-and-extension-adr.md) (§1, §6, Migration, Reviewers).
- Delivery sequence: PR 1 → PR 2 (core contract) → PR 3 (kernel) → PR 4 (WMM2025 provider) → PR 5 (compatibility matrix and preview retirement).
- **Repository:** `al-falaq/al-falaq` only.
- **Branch:** `impl/magnetism-pr1-api-design-review`.
- **In scope:** `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` (new), `docs/README.md` (artifacts map row).
- **Out of scope:** any `src/`, `tests/`, `tools/`, `docs/schemas/`, inventory, `CHANGELOG.md`, version bump or tag; reviewing or inventing model-specific accuracy formulas or compass-zone thresholds (those belong to PR 4's admission record); implementing any provider.

## Decisions this plan locks

1. The review record is signed off for the ADR §6 six review items — units, NED signs, geodetic conversion, height datum, epoch semantics and the review rule for every model-specific accuracy statement — by the accepted ADR's named domain reviewer **Civil Aviation Authority of Malaysia (CAAM) & Airlines** and al-falaq reviewer **Azahari Zaman (azaharizaman@gmail.com), Core Maintainer**, with `al-falaq-reviewer` at this PR.
2. Frozen core vocabulary (under `AlFalaq\AlFalaq\Geomagnetism\`):
   - `Contracts\GeomagneticModel::evaluate(GeomagneticRequest $request): GeomagneticEvaluation` (short-named driven port; one operation).
   - `ValueObjects\GeomagneticRequest(Coordinates $coordinates, GeomagneticEpoch $epoch, GeomagneticHeight $heightAboveEllipsoidKm)` — three required arguments, no implicit height default.
   - `ValueObjects\GeomagneticEpoch` — `fromDecimalYear(float)`, `fromCivilDate(CivilDate)` using `year + (dayOfYear - 1) / 365.25`, `decimalYear(): float`.
   - `ValueObjects\GeomagneticHeight` — `surface()`, `fromKilometres(float)`, `kilometres(): float`; finite HAE in km only.
   - `ValueObjects\GeomagneticEvaluation` — implements `SerializesToSchema`; `schemaId()` = `alfalaq.geomagnetic_evaluation` `1.0`; holds request, `modelFamily`, `modelRevision`, `evaluatorSource: CalculationSource`, `coefficientSource: CalculationSource`, `northNT`/`eastNT`/`downNT`, `?DeclinationAccuracy`, `?CompassZoneAssessment`; exposes core-derived `declinationDegrees()`, `inclinationDegrees()`, `horizontalIntensityNT()`, `totalIntensityNT()`.
   - `ValueObjects\DeclinationAccuracy` — measured quantity, unit, metric/basis id, numeric value and supporting `CalculationSource`.
   - `ValueObjects\CompassZoneAssessment` — scheme id and scheme-defined zone id (open vocabulary, not a status).
   - `Qibla\ValueObjects\QiblaResult::magneticHeadingFrom(GeomagneticEvaluation): MagneticHeading`; `Qibla\ValueObjects\MagneticHeading` carries `GeomagneticEvaluation` and publishes `alfalaq.magnetic_heading` `2.0`.
   - Preserved unchanged: `QiblaResult::magneticHeading(mixed $declinationEast): float`, `direction`, `toArray()`, true-north geodesy; removed: `ProvidesMagneticDeclination`, `MagneticDeclination`, `magneticHeadingWith()`.
3. Constructor invariants: all `final readonly`; non-finite values, negative or out-of-domain height, `NaN`/degenerate `H = 0`, blank/invalid UTF-8 ids and malformed `CalculationSource` values raise the existing `ValidationException`; no new warning code, status, `unavailable` outcome or `applicability_status` key.
4. `CalculationSource` identity rules: lowercase `[a-z0-9][a-z0-9._-]*` ids and lowercase 64-hex SHA-256 digests; `algorithm()` for evaluator source (version/range), `generatedData()` or `officialData()` for coefficient dataset (digest, range, optional version); stable lowercase model-family id and immutable model revision on the evaluation. Package Composer version alone is never provenance.
5. Exact wire shapes frozen for PR 2:
   - `alfalaq.geomagnetic_evaluation` `1.0`: `request` (`coordinates`, `decimal_year`, `height_above_ellipsoid_km`), `model_family`, `model_revision`, `evaluator_source`, `coefficient_source`, `field_ned_nt` (`north`, `east`, `down`), `declination_degrees`, `inclination_degrees`, `horizontal_intensity_nt`, `total_intensity_nt`, `declination_accuracy` (object|null), `compass_zone_assessment` (object|null); no status keys.
   - `alfalaq.magnetic_heading` `2.0`: `heading_degrees`, `heading_reference: "magnetic"`, `derived_from: "qibla_true_north"`, `evaluation` (the full `alfalaq.geomagnetic_evaluation` payload); no flat v1 model keys, no rounding, no status keys.

---

## Task 1: Write the API design review record

**Files:** `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` (new), `docs/README.md`

- [ ] **Step 1: Write the record** — include (a) status (`accepted as the PR 2 implementation gate`, dated 2026-12-28) and links to ADR v2 and the design spec; (b) the six ADR §6 review items with explicit sign-off by CAAM & Airlines and Azahari Zaman, noting that model-specific accuracy/zone statements are signed off per admission record (PR 4); (c) the frozen type table and constructor invariants from Decisions 2–3; (d) the `CalculationSource` identity rules from Decision 4; (e) the two exact JSON payload shapes from Decision 5; (f) the removed/replaced API list and the preserved `magneticHeading(mixed $declinationEast)` signature; (g) explicit statement that no model-specific formulas or thresholds are frozen here.
- [ ] **Step 2: Add the docs map row** — add `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` to the Artifacts table in `docs/README.md` in the same commit (required by `ArchDocsTest::testDocsMapLinksResolve` for map links and the docs-map convention).
- [ ] **Step 3: Verify links and gates**

```bash
composer arch
composer changelog:check
```

## Task 2: Gates, commit and reviewer pass

- [ ] **Step 1: Check the six review items and named sign-offs are present** (this artifact is an API design review record, not an eight-field ADR, so `tools/validate_governance_records.php` does not apply):

```bash
rg -n 'units|NED signs|geodetic conversion|height datum|epoch semantics|accuracy|CAAM|Azahari Zaman' docs/artifacts/2026-12-28-geomagnetism-api-design-review.md
```

- [ ] **Step 2: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; fix actionable findings, then re-run `composer arch`.

```bash
git add docs/artifacts/2026-12-28-geomagnetism-api-design-review.md docs/README.md
git commit -m "docs(design): freeze geomagnetism API design and reviewer sign-off"
```

## Exit checks (fresh-eyes self-review)

- [ ] All six ADR §6 review items are explicitly signed off by the named domain reviewer (organization) and al-falaq reviewer (person).
- [ ] Every frozen name, constructor invariant, `CalculationSource` rule and JSON shape matches design spec §3–§4 and ADR v2 without contradiction.
- [ ] No model-specific formulas, thresholds or official vectors are invented or frozen.
- [ ] `composer arch` and `composer changelog:check` pass; no `src/`, schema, inventory or version change; no tag or GitHub Release.
