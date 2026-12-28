# ADR — Magnetic model placement, additive altitude/zone extension, and model queue

**Status: proposed (draft, 2026-12-28).** Not accepted. This record changes no
`src/`, schema, warning code, status meaning, or repository until it is accepted
with named reviewers. On acceptance it supersedes the 2026-12-28 in-core
provider recommendation in
[the project adoption and governance report](../artifacts/2026-12-26-project-adoption-governance-report.md)
and preserves the Release D/P2.3 decision that core ships no geomagnetic model
and keeps `AlFalaq\Magnetic\*` `reserved`/`external`.

| Field | Value |
|---|---|
| Identifier | `governance.adr.magnetic-model-placement-and-extension.v1` (governance ADR; not a prayer profile id and not a `CalculationSource` id). Reserved repository identities: `al-falaq/magnetic-wmm2025`, `al-falaq/magnetic-wmmhr2025`, `al-falaq/magnetic-igrf14`. |
| Source | Core policy: `AGENTS.md` (`php`-only runtime `require`, no clock or I/O in `src/`, no new warning codes or status meanings), `docs/user/compatibility.md` (SemVer and independent schema versioning), `src/Qibla/Contracts/ProvidesMagneticDeclination.php` and `src/Qibla/ValueObjects/MagneticDeclination.php` (frozen port and value object), `docs/qibla.md`, `docs/user/qibla.md`, `docs/user/api-reference.md`, and `docs/artifacts/2026-12-26-project-adoption-governance-report.md` (2026-12-26 baseline, 2026-12-28 amendments). Primary external sources accessed 2026-12-28: NOAA NCEI [WMM2025](https://www.ncei.noaa.gov/products/world-magnetic-model) (`WMM.COF` epoch `2025.0`, header `11/13/2024`, `WMM2025_TEST_VALUES.txt`; model values DOI `10.25921/aqfd-sd83`, technical report DOI `10.25923/prbc-s316`), NOAA NCEI [WMMHR2025](https://www.ncei.noaa.gov/products/world-magnetic-model-high-resolution) (DOI `10.25921/qb1c-vn52`, same technical report), and IAGA/GFZ [IGRF-14](https://www.gfz.de/en/section/geomagnetism/overview/detailpage-section-news/igrf-14-released) (released 2024-11-19; NCEI `igrf14coeffs.txt`; Beggan et al., *Earth Planets Space* 78:127, 2026, DOI `10.1186/s40623-025-02360-0`). NCEI states WMM/WMMHR/Geomag 7.0 source code is public domain; the 17 U.S.C. §403 notice requirement is not itself the source of public-domain status and must be reproduced verbatim where applicable. |
| Interpretation | Dated 2026-12-28. **Altitude:** height is in **km above the WGS84 ellipsoid (HAE)**, never metres, terrain elevation, or mean sea level; EGM96 geoid conversion is out of scope. Default `0.0` reproduces the ellipsoid surface. **Zone:** `compass_zone` is a model-declared, nullable descriptive field (`'blackout'`, `'caution'`, `'normal'`, or `null` for `not_declared_by_model`), never a `status`, `applicability_status`, `unavailable` outcome, or new warning code. WMM2025/WMMHR2025 declare `H < 2000 nT` blackout and `2000 <= H < 6000 nT` caution; IGRF-14 declares `null` honestly. **Uncertainty:** stays model-declared on `MagneticDeclination::uncertaintyDegrees` — WMM2025 `sqrt(0.26^2 + (5417/H)^2)`°, WMMHR2025 `sqrt(0.25^2 + (5205/H)^2)`° (`H` in nT), IGRF-14 has no WMM error formula and requires a documented, finite, non-negative caller/model-declared value. **Time:** decimal-year propagation uses `year + (dayOfYear - 1) / 365.25`; WMM's `2025.0` coefficient epoch is distinct from its calendar window (`2024-11-13`…`2029-12-31`, inclusive bounds `2024 + 317/365.25` through `2029 + 364/365.25`). Providers reject out-of-range input with `ValidationException`, consistent with `MagneticDeclination`'s inclusive `[validFrom, validTo]`. |
| Scope | **Core:** keep `ProvidesMagneticDeclination::at(Coordinates, float): MagneticDeclination` byte-for-byte frozen; add an opt-in `atHeight()` default method, optional `heightAboveEllipsoidKm` (`0.0`) and nullable `compassZone` (`null`) fields on `MagneticDeclination`, and two additive keys on `alfalaq.magnetic_heading` **1.1**. **External:** three reserved first-party repositories, one model each, admitted in queue order WMM2025 → WMMHR2025 → IGRF-14, each depending on core `^0.9.0`. **Explicit non-scope:** no model coefficients or algorithms in core, no core runtime dependency, no `Wmm*` class in `AlFalaq\AlFalaq\Qibla\Strategies`, no flip of `AlFalaq\Magnetic\*` in the API inventory, no new warning code or status meaning, no `unavailable` success outcome, no clock/network/runtime file I/O in `src/`, no EGM96/AMSL conversion, no provider auto-discovery, no claim that IGRF-14 has WMM zones. |
| Alternatives / dissent | **In-core opt-in provider** (2026-12-28 earlier recommendation): rejected because bundling coefficient tables and model algorithms into core erodes the model-free `php`-only domain boundary and couples model updates to core releases. **One umbrella `magnetic-declination` package for all models:** rejected because it couples unrelated datasets and release cadences and conflicts with retiring the abandoned research preview. **Adding height to `at()` even as an optional third interface parameter:** rejected — PHP makes that signature-incompatible for every existing implementation (fatal error), a major breaking change under `docs/user/compatibility.md`. **Encoding zone as `status`:** rejected as violating the frozen no-new-status/warning-code constraint. **IGRF-14 first:** rejected; WMM2025 is the navigation-standard first model with official surface test values and H-based zones, WMMHR2025 is NCEI's recommended higher-resolution successor, and IGRF-14 follows with `compass_zone = null`. **Dissent recorded as policy fact:** NCEI expects WMMHR2025 to outperform standard WMM2025 and recommends it where coefficient support permits; admitting WMM2025 first is a validation-cost and scope decision, not a claim of superior accuracy. |
| Vectors | Core gates: `composer ci`, `composer api-inventory:check`, `tests/Qibla/MagneticDeclinationTest.php::testPortSignatureIsFrozen`, `tests/Qibla/MagneticHeadingTest.php` exact `toArray()` key order and absence of `status`, `tests/SharedKernel/SchemaDocumentsTest.php` (schema 1.1, valid/invalid fixtures, live payload), `tests/Goldens/Validation/ReleaseDProducerFactsTest.php` and `ReleaseDEvidenceTest.php`. Model gates: official `WMM2025_TEST_VALUES.txt` surface rows at `2025.0` and `2027.5` (three locations each; `240°` longitude mapped to core `-120°`) plus `100 km` rows via `atHeight()`; WMMHR2025 official coefficient bundle and test values; IGRF-14 `igrf14coeffs.txt` test values and independent cross-check against Geomag 7.0; pinned source SHA-256 digests per repository. |
| Reviewers | **Independent geomagnetism domain reviewer (independent of al-falaq): unnamed until acceptance.** **Al-Falaq core maintainer / owner: unnamed until acceptance.** **Independent implementation review:** `al-falaq-reviewer` at implementation PR. Per `docs/governance/README.md`, this record stays Proposed until the first two roles are filled with named people. |
| Migration | Core: **additive minor** (`0.9.0`); `at()` unchanged, new optional parameters with defaults, `alfalaq.magnetic_heading` bumped `1.0 → 1.1` (additive keys; consumers must ignore unknown keys), no major bump. Model repositories: new `0.1.0` packages requiring core `^0.9.0`; `al-falaq/magnetic-declination` `v0.1.0` marked abandoned/delisted from discovery with its immutable tag preserved for audit. When implemented, sync `CHANGELOG.md`, regenerate `docs/user/changelog.md`, update `docs/user/api-reference.md`, `docs/user/qibla.md`, `docs/user/integration.md`, `docs/applicability.md`, `docs/comparison.md`, `docs/README.md`, `AGENTS.md`, and the generated API inventory. |

## 1. Repository reservation under the `al-falaq` organization

Reserve the three names **before** public announcement so the queue cannot be
squatted or confused with the retired preview. Reservation means an empty,
clearly marked placeholder repository (or documented org-level reservation) with
no published package until its admission ADR is accepted. Core never adds these
packages to `require`; consumers install exactly one model package.

| Queue | Repository | Namespace | Model status | Core requirement |
|---|---|---|---|---|
| 1 | [`al-falaq/magnetic-wmm2025`](https://github.com/Al-Falaq/magnetic-wmm2025) | `AlFalaq\Magnetic\Wmm2025\` | Release E first admitted model (standard WMM2025, degree/order 12) | `^0.9.0` |
| 2 | [`al-falaq/magnetic-wmmhr2025`](https://github.com/Al-Falaq/magnetic-wmmhr2025) | `AlFalaq\Magnetic\WmmHr2025\` | Queued; own admission ADR after WMM2025 (degree 133, crustal field) | `^0.9.0` or later compatible minor |
| 3 | [`al-falaq/magnetic-igrf14`](https://github.com/Al-Falaq/magnetic-igrf14) | `AlFalaq\Magnetic\Igrf14\` | Queued; own admission ADR, `compass_zone = null`, documented uncertainty policy | `^0.9.0` or later compatible minor |

`al-falaq/magnetic-declination` (`v0.1.0`,
`AlFalaq\Magnetic\Example\ExampleDeclinationProvider`) remains a retired
research preview: synthetic `10.5°` constant, no concrete model admitted, all
eight admission fields unfilled, immutable tag preserved for audit. It must not
be installed as a real declination source.

## 2. Additive altitude contract (core `0.9.0`)

Core preserves the frozen port signature and adds an opt-in default method so
existing two-argument implementations remain valid:

```php
interface ProvidesMagneticDeclination
{
    public function at(Coordinates $coordinates, float $decimalYear): MagneticDeclination;

    public function atHeight(
        Coordinates $coordinates,
        float $decimalYear,
        float $heightAboveEllipsoidKm = 0.0,
    ): MagneticDeclination {
        // Default keeps non-zero requests honest instead of silently returning 0 km.
        if ($heightAboveEllipsoidKm !== 0.0) {
            throw new ValidationException('Provider does not support non-zero ellipsoid height.');
        }

        return $this->at($coordinates, $decimalYear);
    }
}
```

`MagneticDeclination` gains `public float $heightAboveEllipsoidKm = 0.0` with
`ValidatesFinite` and an explicit HAE range/decision documented per model; a
height-aware provider overrides `atHeight()` and supplies the actual height.
Never infer height from `Coordinates`, terrain, `elevationM` (metres used by
`Prayer`), or mean sea level.

## 3. Optional zone contract (`alfalaq.magnetic_heading` 1.1)

`MagneticDeclination` gains `public ?string $compassZone = null`, validated
against the closed vocabulary `blackout | caution | normal | null`.
`MagneticHeading::toArray()` appends exactly two deterministic keys after
`uncertainty_degrees`: `height_above_ellipsoid_km` (float, `>= 0`) and
`compass_zone` (`string | null`), with `required` updated and
`additionalProperties: false` retained. No `status`, `applicability_status`, or
`unavailable` key appears; the payload stays a magnetic compass heading derived
from `qibla_true_north`, with no rounding of the true-north bearing.

WMM2025 and WMMHR2025 declare `blackout` for `H < 2000 nT`, `caution` for
`2000 <= H < 6000 nT`, and `normal` otherwise; degenerate non-finite `H` throws
`ValidationException` rather than producing a zone. IGRF-14 leaves
`compass_zone = null` (`not_declared_by_model`) and documents the absence rather
than inventing NGA zone semantics.

## 4. Model queue and per-model admission gates

Each model repository passes its own eight-field admission record and CI before
joining the queue; no model turns core's `AlFalaq\Magnetic\*` reserved rows into
shipped core classes.

| Model | Pinned source & digest | Coefficients & radius | Declination uncertainty | Zone | Vectors / exit gate |
|---|---|---|---|---|---|
| WMM2025 | `WMM.COF` (epoch `2025.0`, header `11/13/2024`), SHA-256 under `tools/`; DOI `10.25921/aqfd-sd83`, report `10.25923/prbc-s316` | Degree/order 12, 90 rows, `a = 6371.2 km`, WGS84 geodetic→geocentric, SV propagation, Schmidt Legendre | `sqrt(0.26^2 + (5417/H)^2)`° | Declared (H thresholds) | All six official surface rows at `2025.0`/`2027.5` plus 100 km rows via `atHeight()`; cross-check vs official software |
| WMMHR2025 | `WMMHR.COF` (epoch `2025.0`), SHA-256; DOI `10.25921/qb1c-vn52` | Degree 133 main (18,210 non-zero, 4 decimals, 9044 rows), core/SV to 15, `a = 6371.2 km` | `sqrt(0.25^2 + (5205/H)^2)`° | Declared (H thresholds; verify in technical report before coding) | Official WMMHR2025 test values; cross-check vs WMMHR software; performance review for compiled PHP table |
| IGRF-14 | `igrf14coeffs.txt` / `IGRF14_*.COF`, SHA-256; IAGA V-MOD / Beggan et al. 2026 | Degree 13 main, SV to 8, `a = 6371.2 km`; piecewise DGRF/IGRF/predictive `1900.0–2030.0` | No WMM formula; caller/model-declared finite non-negative value with dated interpretation | `null` (`not_declared_by_model`) | Official IGRF-14 coefficients/test values; cross-check vs Geomag 7.0; explicit validity-epoch selection |

Every model compiles its coefficients into PHP constants at development time
and verifies the generated table against the pinned source; runtime code never
reads, requires, or fetches a coefficient file, reads the clock, or uses the
network. Model identities and validity ranges are immutable: a changed source,
range, or epoch receives a new immutable revision and `previous_revision`, never
a silent rewrite of an old result.

## 5. Boundary and dependency direction

```
al-falaq/al-falaq  (port + additive VO/schema extension; require: php >=8.2)
        ▲
        │ implements ProvidesMagneticDeclination (composer require ^0.9.0)
        │
al-falaq/magnetic-wmm2025  ─┐
al-falaq/magnetic-wmmhr2025 ┼── independent repos, manifests, digests, ADRs, CI
al-falaq/magnetic-igrf14   ─┘
```

Core owns the port, the heading arithmetic, the schema, and the documentation.
Each model repository owns its coefficients, algorithm, source manifest,
SHA-256 digest, admission ADR, test vectors, attribution notice, and release
cadence. Consumers opt in by installing one model package and constructing it
explicitly; core never discovers or auto-loads a provider.

## 6. Consequences and risks

**Positive:** core's `require` stays `php`-only and no geomagnetic data enters
`src/`; `at()` stays frozen (no breaking major release); WMMHR2025 and IGRF-14
slot into the same port without interface churn; each model can be updated or
retired independently; IGRF-14 can honestly omit zone state.

**Accepted costs:** one Composer install per selected model; a tested
core-to-model version matrix; coordination of core `0.9.0` with
`magnetic-wmm2025` `0.1.0`; annual source and compatibility review.

| Risk | Control |
|---|---|
| A non-zero height request silently returns `0 km` from a legacy provider | Interface default method throws `ValidationException` unless `0.0`; explicit HAE name and unit in every signature and schema description |
| Zone state mistaken for `status` / `unavailable` | Closed nullable vocabulary, no `status` key, schema tests and validation-evidence tests assert absence of `status` |
| IGRF-14 forced to claim WMM zones or WMM uncertainty | `compass_zone = null` is a first-class documented state; uncertainty stays model-declared |
| Model versions drift from core releases | Pinned source + SHA-256 per repo, immutable model revisions, tested compatibility matrix, annual NCEI State of the Geomagnetic Field review, WMM2030 admission before 2029-12-31 |
| The retired research preview is mistaken for WMM2025 | Abandoned/delisted status, preserved tag, docs point to `al-falaq/magnetic-wmm2025` |

## 7. Related records

- [Project adoption and governance report](../artifacts/2026-12-26-project-adoption-governance-report.md)
  — 2026-12-28 amendment and Release E/F gates.
- [Policy decision record template](adr-template.md) and
  [governance README](README.md) — eight-field gate and validator.
- Release D design (`docs/design/2026-12-21-release-d-advanced-astronomy.md`)
  and P2.3 plans (`docs/plans/2026-12-21-release-d-pr4-qibla-magnetic-heading.md`,
  `2026-12-21-release-d-pr5-magnetic-adapter.md`) — frozen port and
  external-only boundary that this ADR preserves.
