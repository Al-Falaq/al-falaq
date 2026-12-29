# Magnetism PR 1 — API Design Review and Contract Freeze Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Settle and freeze the exact public type names, constructor invariants, evaluation and heading schema shapes, and `CalculationSource` identity rules required by ADR v2 §6 before any implementation begins, and record the named domain reviewer's sign-off on the six ADR §6 review items.

**Architecture:** Documentation-only PR in `al-falaq/al-falaq`. It converts the accepted design spec (`docs/design/2026-12-28-geomagnetism-contract-and-model-placement.md`, §3–§4) into the concrete signatures and JSON property shapes that PR 2 implements. It changes no `src/`, schema, inventory row, warning code or status meaning. The accepted ADR (`governance.adr.magnetic-model-placement-and-extension.v2`) and the design spec remain authoritative on policy; this record freezes the API detail the ADR explicitly delegated to the API design review.

**Tech Stack:** Markdown records, `composer arch`, `al-falaq-reviewer`.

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
3. Constructor invariants: all `final readonly`; non-finite values, `NaN`/degenerate `H = 0`, blank/invalid UTF-8 ids and malformed `CalculationSource` values raise the existing `ValidationException`; no new warning code, status, `unavailable` outcome or `applicability_status` key. Core enforces **finiteness only** on height — it never rejects negative or out-of-domain HAE, because each model declares and enforces its own supported HAE interval.
4. `CalculationSource` identity rules: lowercase `[a-z0-9][a-z0-9._-]*` ids and lowercase 64-hex SHA-256 digests; `algorithm()` for evaluator source (optional version/range), `generatedData()` or `officialData()` for coefficient dataset (digest, range, optional version); stable lowercase model-family id and immutable model revision on the evaluation. `evaluator_source.version` may be `null`, in which case the immutable model revision identifies the evaluator revision — no additional non-null constraint is implied. Package Composer version alone is never provenance.
5. Exact wire shapes frozen for PR 2 (nested keys and types included; `<Source>` means the fixed `CalculationSource::toArray()` shape `{id: string, kind: string, version: string|null, digest: string|null, range: string|null}`):
   - `alfalaq.geomagnetic_evaluation` `1.0`: `request` (`{coordinates: {latitude: number, longitude: number}, decimal_year: number, height_above_ellipsoid_km: number}`), `model_family: string`, `model_revision: string`, `evaluator_source: <Source>` (`kind: "algorithm"`), `coefficient_source: <Source>` (`kind: "generated_data"|"official_data"`, lowercase 64-hex `digest`, non-empty `range`), `field_ned_nt` (`{north: number, east: number, down: number}`), `declination_degrees: number`, `inclination_degrees: number`, `horizontal_intensity_nt: number`, `total_intensity_nt: number`, `declination_accuracy` (`null` or `{quantity: string, unit: string, metric_or_basis_id: string, value: number, source: <Source>}`), `compass_zone_assessment` (`null` or `{scheme_id: string, zone_id: string}`); no status keys.
   - `alfalaq.magnetic_heading` `2.0`: `heading_degrees: number`, `heading_reference: "magnetic"`, `derived_from: "qibla_true_north"`, `evaluation` (the full `alfalaq.geomagnetic_evaluation` `1.0` object above); no flat v1 model keys, no rounding, no status keys.

---

## Task 1: Write the API design review record

**Files:** `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` (new), `docs/README.md`

- [ ] **Step 1: Write the record** — include (a) status (`accepted as the PR 2 implementation gate`, dated 2026-12-28) and links to ADR v2 and the design spec; (b) the six ADR §6 review items with explicit sign-off by CAAM & Airlines and Azahari Zaman, noting that model-specific accuracy/zone statements are signed off per admission record (PR 4); (c) the frozen type table and constructor invariants from Decisions 2–3; (d) the `CalculationSource` identity rules from Decision 4; (e) the two exact JSON payload shapes from Decision 5; (f) the removed/replaced API list and the preserved `magneticHeading(mixed $declinationEast)` signature; (g) explicit statement that no model-specific formulas or thresholds are frozen here.
- [ ] **Step 2: Add the docs map row** — add `docs/artifacts/2026-12-28-geomagnetism-api-design-review.md` to the Artifacts table in `docs/README.md` in the same commit (required by the docs-map editing rule in `docs/README.md`: "New contributor note: add it under `docs/` and add a row to this map").
- [ ] **Step 3: Verify links and gates**

```bash
composer arch
composer changelog:check
```

## Task 2: Gates, commit and reviewer pass

- [ ] **Step 1: Check every review item and named sign-off individually** (this artifact is an API design review record, not an eight-field ADR, so `tools/validate_governance_records.php` does not apply; an OR-pattern `rg` would pass with only one item present):

```bash
for term in 'units' 'NED signs' 'geodetic conversion' 'height datum' 'epoch semantics' 'accuracy statements' \
            'Civil Aviation Authority of Malaysia (CAAM) & Airlines' 'Azahari Zaman'; do
  rg -qF "$term" docs/artifacts/2026-12-28-geomagnetism-api-design-review.md || { echo "MISSING: $term"; exit 1; }
done
```

- [ ] **Step 2: Commit before the reviewer pass** — `al-falaq-reviewer` reviews `origin/main...HEAD`, which excludes uncommitted work; follow the reviewer with a commit for any fixes.

```bash
git add docs/artifacts/2026-12-28-geomagnetism-api-design-review.md docs/README.md
git commit -m "docs(design): freeze geomagnetism API design and reviewer sign-off"
```

- [ ] **Step 3: Reviewer pass** — run the read-only `al-falaq-reviewer` over `origin/main...HEAD`; commit fixes for actionable findings, then re-run the reviewer against the updated range and re-run `composer arch`.

## Exit checks (fresh-eyes self-review)

- [ ] All six ADR §6 review items are explicitly signed off by the named domain reviewer (organization) and al-falaq reviewer (person).
- [ ] Every frozen name, constructor invariant, `CalculationSource` rule and JSON shape matches design spec §3–§4 and ADR v2 without contradiction.
- [ ] No model-specific formulas, thresholds or official vectors are invented or frozen.
- [ ] `composer arch` and `composer changelog:check` pass; no `src/`, schema, inventory or version change; no tag or GitHub Release.
