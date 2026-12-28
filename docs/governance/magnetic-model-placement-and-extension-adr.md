# ADR — Geomagnetic model API and package architecture

**Status: proposed, draft v2 (2026-12-28).** This revision replaces the earlier proposed additive-extension design. It changes no source code, schema, package, warning code, or status meaning until accepted through the governance review. The Release D decision remains in force: core ships no geomagnetic model, has a PHP-only runtime requirement, and keeps the AlFalaq\Magnetic\* model namespace external.

| Field | Value |
|---|---|
| Identifier | governance.adr.magnetic-model-placement-and-extension.v2. The v2 design supersedes the earlier proposed v1 record; it is not a calculation-source or profile id. Proposed model packages: al-falaq/magnetic-wmm2025, al-falaq/magnetic-wmmhr2025, and al-falaq/magnetic-igrf14. |
| Source | Core policy and current seam: AGENTS.md; docs/user/compatibility.md; docs/qibla.md; docs/user/qibla.md; src/Qibla/Contracts/ProvidesMagneticDeclination.php; src/Qibla/ValueObjects/MagneticDeclination.php; src/Qibla/ValueObjects/MagneticHeading.php. Candidate primary sources accessed 2026-12-28: [NOAA NCEI WMM2025](https://www.ncei.noaa.gov/products/world-magnetic-model), [NOAA NCEI WMMHR2025](https://www.ncei.noaa.gov/products/world-magnetic-model-high-resolution), and [GFZ IGRF-14 release](https://www.gfz.de/en/section/geomagnetism/overview/detailpage-section-news/igrf-14-released) with the NCEI IGRF-14 coefficient file. These identify the WMM2025/WMMHR2025 and IGRF-14 editions; each admission record must pin the exact file, digest, date range, official vectors and applicable license/notice. NCEI identifies WMM/WMMHR software as public domain; the model packages must reproduce required notices and verify coefficient-data terms separately. |
| Interpretation | Location is WGS84 geodetic latitude and longitude. Height is kilometres above the WGS84 ellipsoid (HAE), never terrain height or mean-sea-level height; geoid conversion is out of scope. Decimal-year conversion from a CivilDate uses year + (dayOfYear - 1) / 365.25 and is documented by the core value type. Core validates finite request values; each model validates its own supported height and epoch ranges. A field vector is expressed in the local geodetic north-east-down frame in nanoteslas. Declination is east-positive. Model-published accuracy and compass-zone assessments are optional, typed facts; their absence is represented explicitly and is not a status or warning. |
| Scope | Core adds a public Geomagnetism context with one request-based model port and immutable request/evaluation types. Model packages stay outside core, one repository per model. First-party model packages share a pure-PHP geomagnetic numerical kernel and a reusable provider conformance suite. The core evaluation carries field quantities, model/data identity, and optional model-declared accuracy and compass guidance. Qibla derives a magnetic heading from a complete evaluation. Explicit non-scope: coefficients or geomagnetic model policy in core; core runtime dependencies; core clock, I/O or network access; provider auto-discovery; model-specific classes under Qibla\Strategies; WMM-specific fields forced onto IGRF; status/unavailable meanings for model diagnostics; or caller-invented accuracy estimates. |
| Alternatives / dissent | A sibling SupportsEllipsoidHeight interface is rejected because it preserves two provider call paths and allows a type that supports height without proving it is a complete model provider. Duplicating the spherical-harmonic evaluator in each model repository is rejected because it creates several numerical bug surfaces. A single model umbrella repository is rejected because datasets, ownership and release cadence are independent. A model implementation in core is rejected because it violates the model-free PHP-only runtime boundary. A required numeric uncertainty is rejected because some models may have no published declination-accuracy estimate. Keeping the v1 port/schema unchanged for compatibility is rejected because this contract has not yet been used by an admitted production model and would make later extension more expensive. |
| Vectors | Core contract tests cover request units and invariants, NED sign conventions, field-derived declination/intensity consistency, exact model/data identity, and magnetic-heading derivation. The shared kernel suite covers coordinate conversion and spherical-harmonic evaluation across supported degree/order and secular-variation inputs. Each model admission record supplies pinned coefficient digests, official model vectors, independent cross-checks, coverage-boundary cases, and any sourced accuracy/zone policy. Schema examples cover an evaluation with accuracy and compass assessment, an evaluation with both absent, and a Qibla magnetic heading containing the evaluation evidence. |
| Reviewers | Independent geomagnetism domain reviewer: unnamed (a named person or a named organization such as NOAA NCEI or GFZ is acceptable). Al-Falaq core maintainer/owner (al-falaq reviewer): unnamed (must be a named person). Independent implementation reviewer: al-falaq-reviewer at the implementation PR. Per docs/governance/README.md, this record remains Proposed until the domain reviewer (person or organization) and the named al-falaq person accept it. |
| Migration | This is an intentional breaking API redesign. Replace ProvidesMagneticDeclination and the provenance-bearing MagneticDeclination result with GeomagneticModel::evaluate(GeomagneticRequest): GeomagneticEvaluation. Replace QiblaResult::magneticHeadingWith(MagneticDeclination) with an evaluation-based operation; keep the compact true-north bearing and scalar declination arithmetic clearly named. Publish the redesigned core contract in the next stable major core release, targeted as 1.0.0 after its readiness gates; model packages target core ^1.0.0 and a stable geomagnetic-kernel release. Version alfalaq.geomagnetic_evaluation as 1.0 and alfalaq.magnetic_heading as 2.0. Update API inventory, schemas and fixtures, compatibility/migration documentation, Qibla and integration guides, changelog, AGENTS.md and docs/README.md. Do not ship model packages against the superseded ^0.9.0 additive contract. |

## 1. Decision

Core owns the stable geomagnetic request/result contract in a new public Geomagnetism context. It does not own a geomagnetic model. Model packages implement one port:

~~~php
interface GeomagneticModel
{
    public function evaluate(GeomagneticRequest $request): GeomagneticEvaluation;
}
~~~

GeomagneticRequest contains validated coordinates, a typed decimal-year epoch, and an explicit typed ellipsoid height. The request has no implicit height parameter. A caller who wants the ellipsoid surface supplies the named surface value. Decimal-year construction and its civil-date conversion are owned by one core value type, not reimplemented in each provider.

GeomagneticEvaluation contains the request, a stable model-family id and immutable model revision, calculation sources for the evaluator and coefficient dataset, and the local geodetic north/east/down field components in nanoteslas. Core derives declination, inclination, horizontal intensity and total intensity from those components so packages cannot disagree about duplicated derived values. The evaluation also contains nullable typed DeclinationAccuracy and CompassZoneAssessment facts. Null means the model does not declare that fact.

A CompassZoneAssessment carries a scheme id and a scheme-defined zone id. It is not a status. The evaluation includes horizontal field intensity, so a consumer can inspect the measurement used by a zone scheme. The zone vocabulary is not a single closed core enum: new schemes can add their own stable zone ids without changing core status or warning vocabularies.

DeclinationAccuracy states the measured quantity, unit, metric/basis id, value and supporting calculation source. A model with no citable declination-accuracy estimate returns null. Zero remains an ordinary numeric value and never means unknown. The IGRF-14 provider can therefore be admitted without making up an uncertainty or borrowing WMM semantics.

Model identity distinguishes a stable family id from an immutable model revision. Serialized evaluations include the coefficient-data digest and evaluator source/version through CalculationSource values. A stored magnetic heading can then identify the model data and evaluator that produced it; package release history alone is not its provenance.

Qibla consumes GeomagneticEvaluation and uses its derived east-positive declination to produce MagneticHeading. The magnetic heading remains explicitly derived from the true-north Qibla bearing. Its schema v2.0 carries the evaluation evidence as a nested value. The new evaluation has its own schema id, alfalaq.geomagnetic_evaluation v1.0. Neither payload introduces status, applicability_status or unavailable fields.

## 2. Dependency and ownership boundaries

The dependency direction is:

~~~text
al-falaq/al-falaq
  public Geomagnetism request/result/port; Qibla heading arithmetic
  runtime require: php >= 8.2 only
           ▲
           │ implements GeomagneticModel; uses shared numerical kernel
           │
al-falaq/magnetic-wmm2025 ─┐
al-falaq/magnetic-wmmhr2025 ├── one model per repository
al-falaq/magnetic-igrf14 ───┘
           │
           ▼
al-falaq/geomagnetic-kernel
  pure numerical primitives; no model coefficients or policy
~~~

The shared kernel is a first-party pure-PHP package used by model packages, never by core. It owns reusable geodetic/geocentric conversion and spherical-harmonic field evaluation primitives, including the supported degree/order and coefficient normalization machinery. It owns no WMM or IGRF coefficients, model epochs, validity decisions, compass zones, uncertainty claims, model identities or wire schemas. Each provider selects/interpolates its model coefficient set and applies its model-specific coverage and declared assessment policy before creating the core evaluation.

The kernel repository also publishes reusable development-only conformance tooling. Third-party providers may implement the core port without depending on the Al-Falaq kernel, but they can run the same request/result contract suite. First-party provider repositories own their coefficient inputs, generated PHP tables, upstream attribution, source digests, admission records, official vectors, package releases and model-specific policy.

Core never loads a provider by discovery. Consumers install and construct the model they selected. There is no model package in core's runtime require.

## 3. Model package set and admission

Keep independent repositories for model data and release cadence, with a shared evaluator beneath them. Proposed first-party packages remain:

| Model | Proposed package | Admission responsibility |
|---|---|---|
| WMM2025 | al-falaq/magnetic-wmm2025 | Reference provider for the shared evaluator; official vectors, coefficient digest, supported date/height range, and sourced accuracy/zone descriptions |
| WMMHR2025 | al-falaq/magnetic-wmmhr2025 | Higher-degree coefficient support and performance evidence; own source, vectors, ranges and declared assessments |
| IGRF-14 | al-falaq/magnetic-igrf14 | Epoch-selection and interpolation evidence; own source and vectors; accuracy and compass assessment may be absent |

The queue is an evidence-work sequence, not a package dependency chain. WMM2025 can be the first reference provider for the port and kernel. WMMHR2025 and IGRF-14 are admitted when their own records and vectors pass; one package does not need another model package installed.

Every model record pins official source files and SHA-256 digests, declares its exact coverage, separates coefficient epoch from query epoch, documents its algorithm and source licence, and supplies official and independent comparison vectors. Model-specific formulas and thresholds belong in those admission records, where they can be independently reviewed; this architecture ADR does not freeze formula values from the earlier draft.

Reserve the proposed repository names before public admission. The retired al-falaq/magnetic-declination research preview remains distinct from the concrete model packages; preserve its immutable tag for audit and clearly mark it as not a real model provider.

## 4. Alternatives and trade-offs

The earlier additive design kept at(Coordinates, decimalYear) and added a sibling atHeight() interface. That avoids changing today's signature, but leaves a height-aware provider with two operations and makes input growth produce more capability interfaces. The sibling interface also needs a second rule to ensure it is a full GeomagneticModel. A single request-based port makes capabilities explicit in data and keeps provider dispatch stable as more model inputs are added.

A shared kernel adds a package and a versioned dependency among first-party model packages. That coordination cost is accepted to keep the precision-sensitive coordinate and harmonic math in one reviewed implementation. A conformance suite alone would test duplicated math but still leave independent recurrences and fixes in every provider. The shared kernel does not prevent third-party implementations from using their own evaluator.

One repository per model remains the package boundary because coefficients, upstream revisions and release cadence differ. Shared math is factored below the model packages rather than forcing unrelated model data into one umbrella package.

Accuracy and compass guidance are model facts, not universal properties of declination. Their typed optional representation lets core preserve honest absence and supports multiple assessment schemes. The complete field output makes any compass classification inspectable against its horizontal-intensity input.

## 5. Consequences and controls

**Benefits:** one stable input and output contract; explicit height and epoch semantics; no interface multiplication for future inputs; shared numerical code for first-party models; model-specific facts remain owned by the model package; stored results retain model and coefficient identity; core remains offline and free of model runtime dependencies.

**Costs:** an intentional public API and schema break; a new public core context; one additional first-party kernel package; version compatibility across core, kernel and model packages; independent scientific review for each model.

| Risk | Control |
|---|---|
| Model-specific logic leaks into the core result | Core holds only common field quantities and typed optional assessments; each assessment carries its own scheme or metric identity |
| Model data changes without a reproducible result | Evaluation serializes model family, immutable model revision, coefficient digest and evaluator source/version |
| Different providers diverge on units or field conventions | Typed request values, one NED convention, shared contract suite and official model vectors |
| Shared kernel becomes a hidden model policy layer | Kernel owns numerical primitives only; coefficient selection, epochs, validity, accuracy and zones remain in provider packages |
| IGRF-14 gets forced into a WMM accuracy or zone claim | Accuracy and compass assessment are nullable typed values; null is explicit absence |
| Kernel changes invalidate provider results | Kernel has independent semantic versioning, cross-model vectors and a tested core/kernel/model compatibility matrix |
| A nonzero height is silently ignored | Height is an explicit request value and the single model operation evaluates the full request; every provider declares and tests its own supported interval |

## 6. Acceptance and implementation gates

This record remains Proposed until a named domain reviewer (person or
organization) and a named al-falaq core reviewer (person) accept it. Before
implementation begins, the API design review must settle the public type names,
constructor invariants, exact evaluation and heading schema shapes, and the
source identity rules described here. The geomagnetism reviewer must review
units, NED signs, geodetic conversion, height datum, epoch semantics and every
model-specific accuracy statement.

The core implementation gate includes composer ci, composer arch and composer api-inventory:check; schema validation for both evaluation and magnetic-heading v2.0 fixtures; tests for the request/result invariants and Qibla derivation; and migration documentation for the removed provider/VO API. The kernel gate includes published official and independent numerical vectors at representative degree/order, epoch and height cases. Each model package has its own admission record, coefficient digest verification, official vectors, independent cross-check and provider conformance run.

Core 1.0.0 and kernel 1.0.0 are compatibility baselines, not a release date or a production-readiness claim. No model package is published until both interfaces have stable tags and a passing compatibility matrix.

## 7. Related records

- Project adoption and governance report: ../artifacts/2026-12-26-project-adoption-governance-report.md. Its previous additive Release E proposal is superseded by this proposed v2 design until acceptance.
- Policy decision record template and governance README: adr-template.md and README.md.
- Release D design and P2.3 plans: docs/design/2026-12-21-release-d-advanced-astronomy.md, docs/plans/2026-12-21-release-d-pr4-qibla-magnetic-heading.md, and docs/plans/2026-12-21-release-d-pr5-magnetic-adapter.md. This proposal preserves the external-only model boundary while replacing the earlier frozen-port extension plan.
