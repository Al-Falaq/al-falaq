# Project Adoption and Governance Report

**Research and verification date:** 2026-12-26

**Decision update:** 2026-12-28 (first amendment: in-core recommendation,
superseded; second amendment: external model repositories; third amendment:
request-based API and shared numerical kernel — **recommendation pending
acceptance of the placement/extension ADR v2**)

**Purpose:** Define the next major milestones after the 2026-11-11
[project improvement report](2026-11-11-project-improvement-report.md), verified
against the shipped core, the first-party sibling repositories, and primary
external sources. This is a dated point-in-time report; it records what was
checked on 2026-12-26, not a promise that versions or findings remain current.

This report was first amended on 2026-12-28 to put WMM2025 before project
adoption and governance and to recommend an opt-in WMM2025 provider in the core.
The second amendment moved each model to its own repository while preserving
core's `php`-only, zero-runtime-dependency, model-free domain policy. The third
amendment proposes a request-based Geomagnetism contract, a shared numerical
kernel below the model packages, full field evaluation, and explicitly optional
model accuracy/compass assessments. It supersedes the second amendment's
additive port, schema 1.1, and Release E implementation instructions. The dated
model research below remains useful as a source checklist; any conflicting API
or release sequence is historical, not an implementation instruction. This is
a **recommendation, not an accepted policy decision**: the binding record
[magnetic-model-placement-and-extension-adr.md](../governance/magnetic-model-placement-and-extension-adr.md)
remains **proposed** until its named independent domain reviewer (person or
organization) and named al-falaq maintainer (person) accept it under the
[governance review rule](../governance/README.md), and it changes no `src/`,
schema, or repositories on its own.

## Executive recommendation

Subject to acceptance of ADR v2, make Release E an architecture and contract
workstream before publishing a model package. Establish the core request/result
API, the shared numerical kernel and the provider conformance suite; then admit
WMM2025 as the reference provider in its own repository. Keep WMMHR2025 and
IGRF-14 in independent repositories with their own evidence and releases.
Release F can use the stable model contract after the core and kernel have
stable tags and a passing compatibility matrix. This is not a production
release date commitment. Core never depends on a model or kernel package and
keeps its `require: php >=8.2`, offline domain policy.

The improvement report's large architecture and capability sequence landed
through Release D (`0.8.2`): provenance and applicability, independent
validation foundations, locale and civil-time contracts, registries and schemas,
exports and CLI, framework adapter, governance and release-attestation contract,
configurable astronomical models, rich Moon/Qibla outputs, and an ADR-backed
jurisprudence profile revision. Adding another layer of core abstractions would
repeat settled work.

Release F addresses the remaining operational and ecosystem-wide problem: make
it repeatable for communities to keep data current, inspect what they adopt,
contribute regional policy and translations, and ship the results through the
sibling packages.
Release F should have four coordinated tracks:

1. **Currentness and update operations** — dated upstream review, reproducible
   official-data refreshes, and visible stale/out-of-range states.
2. **Regional policy and community coverage** — governed, versioned profile,
   calendar, and locale packs with named maintainers and evidence, while
   preserving legitimate disagreement between authorities.
3. **Package adoption and compatibility** — one tested core-to-sibling version
   matrix, a copyable integrated starter, and demand-gated framework expansion.
4. **Public validation and release health** — dated per-context evidence,
   source-drift checks, signed release attestations, and an honest coverage
   surface.

Frozen constraints continue to apply: `require: php >=8.2` only, offline domain
with no clock or I/O in `src/`, metadata schema `1.1` (additive; consumers ignore
unknown keys), and **no new warning codes or status meanings**. WMM is an
implementation of an existing port; it does not alter the default true-north
Qibla calculation or metadata schema.

## Baseline: verified state on 2026-12-26

### Core (`al-falaq/al-falaq`, `v0.8.2`)

| Area | Shipped fact |
|---|---|
| Provenance / applicability | A1–A3 and B1–B3; schema `1.1`; `docs/provenance.md`, `docs/applicability.md`, `docs/user/calculation-metadata.md` |
| Validation | `tests/Goldens/validation-ledger.json`, offline harness, [validation contract](../validation.md); one accepted independent family (Qibla / GeographicLib), nine ADR-backed `documented_gaps` rows from Release D |
| Architecture / API | P0.4 executable gates, P2.6 generated `public-api-inventory.json`, `composer api-inventory:check` in `composer ci`, [compatibility policy](../user/compatibility.md) |
| Global edge | P1.2 civil-time types, P1.3 calendar manifest/registry, P1.1 formatter contract, P1.4 profile registry, P1.5 root facade, P1.6 canonical schemas/serializers |
| Advanced astronomy | P2.1 configurable models, P2.2 rich Moon outputs, P2.3 Qibla diagnostics + magnetic heading port, P2.4 `prayer.profile.authority.craag_algiers.v1` |
| Governance / supply chain | Eight-field policy ADR template + validator (`docs/governance/`), dated comparison (`docs/comparison.md`), benchmark artifact (`docs/artifacts/benchmark-report.json`), `alfalaq.release.attestation` schema + `tools/verify_release_manifest.php`. **Signed release attestations are not yet issued**; the core contract is integrity-only (digest ≠ authenticity). |

### First-party siblings

All seven sibling repositories now have `v0.1.0` tags and Packagist badges on
`origin/main`. Local checkouts of several repositories lag `origin/main`; the
status below uses the tagged/remote state, not just the local working tree.

| Repository | Verified state | Release E/F role |
|---|---|---|
| [`locale`](../../../locale/README.md) | Optional `FormatsLabels` + deterministic `en`/`ar`/`fa` seed labels; `ext-intl` optional. Community packs require source, MIT-compatible licence, effective date, named reviewer/maintainer. Urdu, Malay, Indonesian, Turkish, Bengali are community-pack-only. | First community-pack intake and review cycle with native reviewers and explicit script/regional variants. |
| [`hijri-data-saudi`](../../../hijri-data-saudi/README.md) | KACST Umm al-Qura 1446–1450 AH, CC BY 4.0, digest, Zenodo snapshot, `uqu_saudi` key, annual/pre-Ramadan review cadence. `composer regenerate` already rebuilds `SaudiStarts.php` offline from the pinned JSON snapshot. | Prove an end-to-end *official-source read* refresh rehearsal: diff, licence/provenance, new revision/digest/attestation, consumer compatibility, rollback identity. |
| [`magnetic-declination`](../../../magnetic-declination/README.md) | `v0.1.0` tagged as a **research preview**; `ExampleDeclinationProvider` uses synthetic `10.5°` constant values and must never be used for real headings. `docs/governance/model-admission-adr.md` has all eight admission fields unfilled. | E: retire the preview from package discovery, preserve its Git tag/commit for audit, and point current docs to `al-falaq/magnetic-wmm2025`. Reserve one repository per model under `al-falaq`: `magnetic-wmm2025`, `magnetic-wmmhr2025`, `magnetic-igrf14`. |
| [`cli`](../../../cli/README.md) | `calculate`, `timetable`, `explain` over complete reproducibility bundles; documented exit codes; optional `locale` and `hijri-data-saudi`. | Reproducible bug-report and data-update inspection tool; publish example bundles for agreed regional cases. |
| [`laravel`](../../../laravel/README.md) | `v0.1.0` released 2026-12-12, `v0.1.1` hotfix 2026-12-26 (CI/lock only); wraps all 16 aggregate methods behind five facades; `origin/main` prepares additive `0.2.0` SBOM/cache-key/coverage work. | Maintain tested core compatibility range and integration recipes for regional packs; no "first tag" work remains. |
| [`ics-export`](../../../ics-export/README.md) | Pure deterministic ICS writer; caller-owned `VTIMEZONE` bodies; UIDs = SHA-256 over coordinates bits, local date, Prayer, policy id. No `VALARM` support. | Verify DST/tzdb transition fixtures; document Ramadan/Jumu'ah examples without baking in religious date logic. |
| [`timetable-export`](../../../timetable-export/README.md) | Deterministic CSV/JSON over frozen core P1.6 schemas; machine columns locale-neutral; optional `summary` label column. | Public comparison artifacts and downstream import; maintain schema compatibility across core updates. |

## Undelivered items from the 2026-11-11 report folded into Release F

The earlier report's P0–P3 items are not simply "all done". The following
specific deliverables remain open and belong naturally to adoption governance;
they are folded in rather than left orphaned:

| Improvement report item | Undelivered remainder | Where it lands |
|---|---|---|
| **3. Independent reference validation** | Acceptance criterion "at least one independent reference family exists for each public context" is unmet (only Qibla); `composer validate:references` verifies digests but has no `accessed_on` staleness check | F4 |
| **5. Locale and formatting** | Seed packs cover only `en`/`ar`/`fa`; Urdu, Malay, Indonesian, Turkish, Bengali remain community-pack-only | F2 |
| **7. Calendar data and policy** | Additional authority datasets (SE Asia, South Asia, Turkey, North Africa), signed/versioned table package lifecycle, and explicit "official announced date" vs computed result types beyond the shipped `MonthStartTableCalendar` seam | F2 (data packs); *out of scope* for new core result types |
| **12. PHP ecosystem adapters** | Laravel and CLI shipped; Symfony, WordPress, Slim/Mezzio/PSR-15, and serverless remain recipes only | F3 (demand-gated, one at a time) |
| **21. Discoverability / comparison** | `docs/comparison.md` is dated 2026-12-20 and pinned to core `0.6.0`; `docs/user/integration.md` still lists Laravel `0.2.0` and magnetic "tag pending core `v0.8.0`" | F3/F4 (dated refresh and docs sync) |
| **23. Religious/regional governance** | Eight-field ADR process and one named domain reviewer (CRAAG Algiers) exist, but no standing multi-region, multi-school reviewer roster/advisory pool | F0/F2 |
| **24. Supply-chain hardening** | Attestation schema, verifier, package-local digest checks, and dependency audits exist; signed release attestations and a complete package SBOM story are still pending across siblings | F1/F3 |

**Explicitly not folded in (closed or deferred with reason):** P0.4 executable
conventions, P1.5 facade, P1.6 schemas, P2.6 generated inventory and
`CalculationParameters::copyWith()` consolidation are delivered; ICS `VALARM`
(item 11) and eclipse calculations (item 15) have no committed demand or
validation budget; a new core "astronomical estimate / official announced date"
result type is deferred in favour of explicit dataset identity and policy
metadata already shipped.

## Verification log for the 2026-12-26 research draft

Every factual claim in the earlier draft was checked against the repository,
sibling repositories, or primary external sources on 2026-12-26.

| Draft claim | Result | Resolution in this report |
|---|---|---|
| Core through Release D `0.8.2`; A1–A3, B1–B3, P0.3, P0.4, Release B/C/D landed; schema `1.1`; validation, governance, supply-chain, comparison and benchmark artifacts exist | **Accurate** (`AGENTS.md`, `docs/README.md`, git tags `v0.8.0`–`v0.8.2`) | Kept; clarified that "release attestation" means schema + verifier, not signed releases |
| Sibling roles: `locale` seeds and ownership rules; Saudi CC BY 4.0 1446–1450 AH; synthetic magnetic example; CLI 3 commands; ICS caller-owned zones; CSV/JSON neutral columns | **Accurate** (sibling READMEs) | Kept, with tag status updated |
| "Complete and maintain the public release" / "Release and document the approved Laravel package after its stated green release gate" | **Stale / inaccurate** — `v0.1.0` (2026-12-12) and `v0.1.1` (2026-12-26) are released and Packagist-listed; all seven siblings have `v0.1.0` tags | Replaced with compatibility-matrix, starter, and docs-sync deliverables; magnetic `0.1.0` marked research preview |
| "Add a reproducible refresh pipeline for the existing official Saudi calendar dataset" | **Partly redundant** — `composer regenerate` already rebuilds offline from the pinned snapshot | Reworded as a documented *official-source read* refresh rehearsal |
| "Establish a public, reviewable contribution template for authority profiles, calendars, and locale packs" | **Partly redundant** — `docs/governance/adr-template.md` (eight fields) + `tools/validate_governance_records.php` already govern all policy decisions | Reuse and extend the existing gate; no second template or harness |
| "Label each comparison as astronomical cross-check, third-party parity, authority published schedule, observational record, or policy comparison" | **Conflicts with frozen vocabulary** — `docs/validation.md` defines five `ReferenceCategory` values plus `pin_parity` | Map new evidence to the existing ledger categories; "policy comparison" stays a prose label outside the ledger |
| "Add a regression review gate requiring explicit explanation when an upstream or data refresh changes output" | **Imprecise** — golden corrections already require changelog/ADR; the concrete gap is `accessed_on` staleness and data-refresh diff review | Narrowed to stale-source detection + data-refresh diff gate |
| IANA tzdb `2026f`, 2026-10-27 (Cuba, Brazil, leap-second handling) | **Accurate** — IANA release page: Cuba stays `-04` through 2027-11-07; no more leap seconds and leap-second tables no longer expire; 1965/1966 Brazil data improved | Kept |
| Unicode CLDR 49, 2026-10-22; CLDR does not decide religious calendar policy | **Accurate** — CLDR 49 release note (49.1 also 2026-10-22); Islamic calendar types proposal separates religious/sighting from algorithmic calendars | Kept |
| IERS Earth-orientation products and IAU SOFA September 2025 availability notice | **Accurate as quoted**, but **not relevant** to active watch: the domain uses Meeus + Espenak ΔT (`2005..2050`), not IERS EOP or SOFA algorithms | Removed from watchlist; recorded once as out of scope |
| Umm al-Qura official reference; occasion dates may differ by a day depending on actual moon sighting | **Accurate** — verified in the site's English i18n strings (`HIJRI_CALENDAR.OCCASIONS.DESCRIPTION` and FAQ); wording refers to *religious occasion dates* | Kept, with corrected citation anchor |
| IAC 2026-12-21 imaging announcement: >900 observations 2007–2026, 203 selected (≤7° elongation), 126 successes / 77 failures, elongation + AOD scale, distinct from visual criteria, near-sunset caveat | **Accurate** — verified verbatim on the IAC article | Kept as evidence watch item |
| "Icarus listing shows DOI `10.1016/j.icarus.2026.117438` with displayed publication date 2027-04-14" | **Partially verified** — Crossref confirms DOI, title, author, *Icarus* vol. 466, `published-print` 2027-04; OpenAlex records `publication_date` 2026-12-20; ScienceDirect returned HTTP 403, so the exact day 2027-04-14 was not independently confirmed | Stated at verified month granularity; kept as research lead, not a reviewable primary paper |
| WMM2025 released 2024-12-17, valid through 2029-12-31, NGA + UK DGC produced, NCEI + BGS developed, WMMHR2025; IGRF-14 on 2024-11-19 | **Accurate** — NOAA NCEI WMM page and GFZ IGRF-14 notice | Kept; added public-domain software note, model-values citation DOI `10.25921/aqfd-sd83`, and the 2026 annual State of the Geomagnetic Field report |
| USNO API rise/set/transit/twilight/phase/circumpolar status; horizon/refraction definitions | **Accurate with precision note** — API v4.0.1 reports rise/set/transit, civil twilight, phase, and "continuously above or below the horizon" notes; `RST_defs` documents the 50′ refraction+semidiameter convention and high-latitude error | Kept with exact wording |
| Adhan JS documents methods and time zones; useful for differential testing but not an authority | **Accurate** — project README and `METHODS.md` | Kept |
| "Begin a language-port strategy only after core fixture/schema contracts..." | **Low value / speculative** — no port demand, and the pinned Python parity port already exists | Removed |
| **2026-12-26 maintenance decision:** delist the research preview and admit external model packages | Historical second-amendment recommendation: keep model repositories separate under al-falaq and keep AlFalaq\Magnetic\* external. The repository boundary remains proposed; the additive core extension is superseded by ADR v2. | Reserve names only after the v2 architecture is accepted; each model still needs its own admission record. |
| Magnetic model API and evaluator boundary | Proposed third amendment: a request-based Geomagnetism port, full field evaluation, typed optional accuracy/compass assessments, reproducible model/data identity, and a shared pure-PHP numerical kernel outside core. | Implement after a named domain reviewer (person or organization) and a named al-falaq reviewer (person) accept ADR v2; model-specific formulas and thresholds belong to admission records. |

## External signals worth acting on

### 1. Civil-time and locale upstreams

IANA tzdb `2026f` (2026-10-27) changed Cuba's fall-back, improved 1965/1966
Brazil data, and removed further leap seconds (leap-second tables no longer
expire). Core calculations stay UTC-first, but display schedules, local-context
conversion, and caller-supplied `VTIMEZONE` definitions depend on consumer tzdb.
CLDR 49 / 49.1 (2026-10-22) adds locale and date/time conventions while
explicitly distinguishing religious sighting calendars from algorithmic ones.
Use CLDR/ICU where it improves formatting interoperability; keep calculation
methods, authority identities, and Hijri month-start data explicitly governed
outside CLDR.

**Action:** add tzdb and CLDR/ICU to a dated maintainer watchlist with quarterly
review and a pre-Ramadan readiness check. Record upstream version/date, affected
package, whether any fixture or output changed, drift decision, and next due
date. No automated update may silently change package behaviour. IERS EOP and
IAU SOFA are **not** watch items: no shipped model consumes them, and pinning the
exact edition/checksum of sources that *are* used (Meeus 2nd ed., Espenak ΔT,
KACST snapshot) is the relevant control — reinforced by the SOFA host's
September 2025 availability notice.

### 2. Authority calendars are a data and rights lifecycle

The Umm al-Qura site describes itself as Saudi Arabia's official Hijri reference
and states that religious occasion dates may differ by one day depending on
actual moon sighting. `hijri-data-saudi` already models the right separation: an
explicitly identified CC BY 4.0 KACST snapshot (`uqu_saudi`) coexists with the
core's generated `uqu` table, with its own span, digest, and update cadence.
CRAAG's 2024 Algiers tables show the opposite rights case: accepted as evidence
for a profile revision with an independent domain reviewer, but not
redistributed verbatim because no open-data licence is stated.

**Action:** every admitted authority pack must carry authority, jurisdiction,
semantics (calculated civil calendar vs observed/announced religious date),
span, source/attribution/licence, effective date, digest, revision policy, named
maintainer, and explicit out-of-range behaviour. Rehearse the Saudi refresh
end-to-end, then admit additional authorities only with clear redistribution
rights. Never collapse computed visibility, published civil calendar,
announced religious date, and caller correction into one "correct Hijri date".

### 3. Crescent imaging research: watch, do not adopt

The IAC's 2026-12-21 announcement describes >900 camera observations
(2007–2026), with 203 close-elongation (≤7°) cases: 126 successes and 77
failures, from which a four-category imaging scale combining elongation and
aerosol optical depth is proposed. The IAC explicitly cautions on near-sunset
cases, says Yallop/Ilyas/Odeh criteria were built for naked-eye, binocular, or
telescope observation, and warns that imaging success is not naked-eye sighting
or a month-start ruling. Crossref records the *Icarus* article
(`10.1016/j.icarus.2026.117438`, vol. 466) for print April 2027, while OpenAlex
records 2026-12-20 online; the full paper was not reviewable at this date.

**Action:** watch item in the crescent evidence ledger. Revisit only when the
paper and data access are reviewable for method, negative cases, normalization,
atmospheric covariates, licence, and reproducibility. Any future imaging
criterion would be optional and separate, never conflated with visual criteria.

### 4. Magnetic heading: concrete admission gap

NOAA NCEI announced WMM2025 on 2024-12-17; its WMM.COF header gives the
2025.0 coefficient epoch and 2024-11-13 release date, while NCEI's calculator
accepts dates through 2029-12-31. The product includes coefficients, software,
test values and a technical report. NCEI identifies the WMM source code as
public domain and requests a notice under 17 U.S.C. §403 when applicable; cite
the model values by DOI `10.25921/aqfd-sd83` and the technical report by DOI
`10.25923/prbc-s316`. NCEI also publishes WMMHR2025 and an annual State of the
Geomagnetic Field report (December 2026); its technical report says WMMHR is
expected to outperform WMM in most practical applications and recommends it
where systems can support the additional coefficients. GFZ reports IGRF-14
released on 2024-11-19. WMM represents the long-wavelength main field and does not account
for local magnetic interference or rapidly varying disturbance fields.

**Historical action (second amendment, superseded by proposed ADR v2):**
implement WMM2025 in its own first-party repository `al-falaq/magnetic-wmm2025`
as an opt-in `ProvidesMagneticDeclination` provider, under the
[magnetic model placement and extension ADR](../governance/magnetic-model-placement-and-extension-adr.md).
Core adds only the additive `SupportsEllipsoidHeight` driven port (discovered
statically via `instanceof`, leaving `ProvidesMagneticDeclination::at()` frozen),
optional finite height-above-ellipsoid and model-declared compass-zone fields on
`MagneticDeclination`, and the `alfalaq.magnetic_heading` 1.1 payload schema
(independent of `alfalaq.metadata` 1.1), without adding a runtime dependency or
redefining `uncertaintyDegrees` meaning. Each model declares and enforces its
own HAE interval (NCEI's WMM2025 calculator accepts `-1 to 850 km` HAE); a
returned `0.0` HAE or `null` zone is not a capability claim. Use the existing core contract and
`MagneticDeclination` value object; keep `QiblaResult::direction` true-north
and preserve the existing magnetic-heading derivation. Core remains
`php`-only, offline, and free of clock or I/O calls in `src/`. The 2025.0
coefficient epoch is not the same fact as the official calendar-date window;
the ADR freezes the decimal-year conversion and rejects unsupported input
consistently with the core value object's inclusive range. For date-only
callers, reuse the core convention `year + (dayOfYear - 1) / 365.25`: the
inclusive bounds are `2024 + 317 / 365.25` through `2029 + 364 / 365.25`. Do
not call `2030.0` an inclusive calendar date endpoint.

### 5. Reference outputs: useful cross-checks, not authorities

USNO's Astronomical Applications API v4.0.1 returns Sun/Moon rise, set, transit,
civil twilight, phase, and continuously-above/below-horizon notes for documented
dates and locations; its rise/set definitions document the 50′ refraction plus
semidiameter convention and high-latitude limits. It is a good independent
cross-check for solar event geometry, but it does not define prayer methods or
local authority adjustments. Adhan JS provides method documentation and a
timezone-aware API (a demand signal and a possible differential-test subject),
not ground truth.

**Action:** expand `tests/Goldens/validation-ledger.json` using the existing
`ReferenceCategory` values only; keep `pin_parity` as regression protection and
disagreements as policy facts rather than widening tolerances.

## Historical Release E shape — superseded by proposed ADR v2

*(This section records the second-amendment research baseline. Its additive
provider and schema plan is superseded by the request-based contract, shared
kernel, and breaking schema plan in the proposed v2 ADR.)*

Keep the `ProvidesMagneticDeclination` contract frozen and the existing
`MagneticDeclination` and `MagneticHeading` value objects, extended only
additively for height above the WGS84 ellipsoid and optional model-declared
compass-zone state. Ship WMM2025 in its own first-party repository
`al-falaq/magnetic-wmm2025` (`AlFalaq\Magnetic\Wmm2025\`), with
`al-falaq/magnetic-wmmhr2025` and `al-falaq/magnetic-igrf14` proposed for the
next models in the queue. None of the three placeholder repositories exists on
2026-12-28; reserve all three before public announcement or admission (and
before E0 acceptance). The shared core remains dependency-free and offline,
and magnetic heading remains caller-selected. `AlFalaq\Magnetic\*` stays
`reserved`/`external` in the core API inventory forever.

| Placement | Benefit | Cost | Decision |
|---|---|---|---|
| Opt-in providers in core | One install; no sibling version matrix; core-owned API and conformance tests | Bundles model coefficients/algorithms into core; model updates ride core releases; erodes the model-free `php`-only domain boundary | **Superseded** on 2026-12-28 |
| One optional `magnetic-declination` package for all models | Keeps model code outside core while avoiding one repository per model | Couples unrelated models and coefficient sets to one version/release cadence; conflicts with retiring the abandoned research preview | Rejected |
| One repository/package per model | Preserves core's zero-runtime-dependency, model-free policy; narrow ownership, release cadence and admission ADR per model; isolated coefficient/digest review | Multiplies manifests, CI, compatibility ranges, and user install steps for a small model catalogue | **Recommended** for Release E, pending acceptance of the proposed ADR; revisit only if ownership, licensing or release cadence changes materially |

The current proposed design retains one repository per model and adds a
shared pure-PHP numerical kernel and reusable development-only conformance
suite. Core owns the request/result contract and Qibla integration while
remaining model-free and dependency-free at runtime. Model packages own their
coefficients, identity, coverage, and optional accuracy/compass assessments.
This v2 design intentionally replaces the additive HAE/zone proposal with a
breaking core contract and magnetic-heading schema 2.0. Do not publish model
packages until core and kernel have stable tags and a passing compatibility
matrix.

### Historical E0 — Additive core extension proposal (superseded)

- Accept the [placement and extension ADR](../governance/magnetic-model-placement-and-extension-adr.md)
  with named independent domain reviewer and maintainer: external
  one-repository-per-model placement preserving Release D's external-only
  boundary, proposed names `al-falaq/magnetic-wmm2025`,
  `al-falaq/magnetic-wmmhr2025` and `al-falaq/magnetic-igrf14`, eight admission
  fields, alternatives, compatibility, rollback identity, and review cadence.
  Explicitly scope the first model to standard WMM2025, not WMMHR2025, and
  explain why the smaller standard coefficient set is chosen first: NCEI says
  WMMHR is expected to outperform WMM and recommends it where the additional
  coefficients are supported. Do not label standard WMM2025 the
  highest-resolution or most accurate available option.
- Reserve the three placeholder repositories **before** public announcement or
  model admission (none exists as of 2026-12-28), then ship core `0.9.0` with
  only the additive `SupportsEllipsoidHeight` driven port and finite HAE /
  optional compass-zone fields on `MagneticDeclination`/`MagneticHeading`
  (`alfalaq.magnetic_heading` 1.1, independent of `alfalaq.metadata` 1.1), its
  schema fixtures, `tools/generate_api_inventory.php`,
  `tests/SharedKernel/SchemaDocumentsTest.php` version whitelist, Qibla tests,
  `docs/qibla.md`, `docs/integrations.md`, `docs/user/qibla.md`,
  `docs/user/integration.md`, source/rights notes and `CHANGELOG.md`; keep
  `ProvidesMagneticDeclination::at(Coordinates, float)` frozen and
  `uncertaintyDegrees` meaning unchanged. Core validates HAE finiteness only;
  each model declares and enforces its own HAE interval. Regenerate the
  published changelog and ensure `composer api-inventory:check` and the
  canonical core gate pass. Core `0.9.0` must be tagged before the model
  repository's `^0.9.0` CI can pass.
- Cite NCEI's WMM2025 coefficient bundle and test values, the technical report
  DOI `10.25923/prbc-s316`, and model-values DOI `10.25921/aqfd-sd83`. Include
  the exact NOAA notice for public-domain source material; 17 U.S.C. §403 is a
  notice requirement, not itself the source of public-domain status.
- Distinguish the coefficient epoch `2025.0` and decimal-year propagation
  interval from NCEI's calendar-date acceptance window (`2024-11-13` through
  `2029-12-31`). Freeze the conversion and inclusive bounds before coding; do
  not claim that a decimal-year `2030.0` is an inclusive calendar date.

### Historical E1 — WMM2025 against the additive contract (superseded)

- Implement `at(Coordinates $coordinates, float $decimalYear): MagneticDeclination`
  exactly as the frozen core port requires, and also implement the additive
  `SupportsEllipsoidHeight::atHeight()` port from core `0.9.0` (E0). Use geodetic
  latitude/longitude, the WMM 2025.0 Gauss coefficients and secular variation,
  degree/order 12, the WGS84 geodetic-to-geocentric conversion, and the WMM
  reference radius of `6371.2 km`. Compute east-positive declination from the
  north/east field components and use the core value object's declared range
  and uncertainty fields.
- Honour the additive height input in **km above the WGS84 ellipsoid (HAE)**,
  defaulting to `0 km`; never treat terrain elevation or mean-sea-level height
  as ellipsoid height. Core enforces finiteness only; this provider declares
  and enforces NCEI's documented `-1 to 850 km` HAE interval via
  `ValidationException`. Core does not ship an EGM96 geoid conversion.
- Check in the pinned official `WMM.COF` source and its digest under `tools/`.
  Generate a PHP coefficient constant at development time and verify the
  generated table against the pinned source. Runtime code must not `require`,
  read, or fetch that file: coefficients are compiled into PHP source so the
  no-I/O domain rule holds. Implement the Schmidt quasi-normalized Legendre
  recurrence, WGS84 field rotation, and explicit polar handling from the
  technical report rather than treating "degree/order 12" as a complete
  algorithm specification.
- Use the WMM declination uncertainty formula
  `sqrt(0.26^2 + (5417/H)^2)` degrees (`H` in nT). Guard non-finite and
  degenerate horizontal-field cases before constructing `MagneticDeclination`.
  NCEI's Blackout and Caution Zones are `H < 2000 nT` and
  `2000 <= H < 6000 nT`; declare the optional compass-zone field for this model
  only, without adding warning codes or `status`/`unavailable` meanings to core.
- Cover the official `WMM2025_TestValues.txt` surface-height rows at `2025.0`
  and `2027.5` (three locations each; map its `240°` longitude to core's
  equivalent `-120°`), plus the 100 km rows once the additive height path is
  wired. Compare declination at the published precision and independently
  cross-check the algorithm against the official software; these are
  model-conformance checks, not a new independent P0.3 reference family.
- Keep true-north `QiblaResult::direction` distinct from the opt-in
  `MagneticHeading`; preserve no-rounding behavior and test the east-positive
  subtraction/unwind through existing core behavior.

### Historical E2 — Preview retirement and model queue (sequencing superseded)

- Update the `magnetic-declination` repository to prominent abandoned/research
  status and remove it from package discovery if supported. Preserve its
  `v0.1.0` Git tag and commit for audit/reproducibility; do not delete an
  immutable tag. Keep the historical `ExampleDeclinationProvider` clearly
  labelled synthetic and never link to it as a real model.
- Admit models in queue order using the placeholder repositories reserved in
  E0, each in its own repository with its own admission ADR, pinned
  source/digest, compiled coefficients, official test vectors, named domain
  reviewer and maintainer: `al-falaq/magnetic-wmm2025` (E), then
  `al-falaq/magnetic-wmmhr2025`, then `al-falaq/magnetic-igrf14`. IGRF-14
  legitimately leaves the optional zone field `null` because NGA Blackout/
  Caution Zones are not part of IGRF. Its admission ADR and docs state the
  missing WMM error model out-of-band and document any finite non-negative
  numeric `uncertaintyDegrees` emitted with a dated source/interpretation,
  without redefining core's field meaning (no `0.0` sentinel) or accepting a
  caller-invented error bar.
- Schedule annual review against NCEI's State of the Geomagnetic Field report
  and a WMM2030 replacement review before the current model expires.

## Proposed Release F shape — Project Adoption and Governance

### F0 — Readiness, ownership, and reviewer pool

- Publish a Release F scope ADR naming owners for core and the six production
  siblings, plus the dated upstream watchlist (tzdb, CLDR/ICU, authority calendar
  sources, WMM2025, IAC crescent research). WMM2025 ships in Release E and is
  tracked here for currentness and compatibility.
- Establish a standing, multi-region, multi-school reviewer roster and intake
  path using the existing eight-field `docs/governance/adr-template.md` and
  `tools/validate_governance_records.php` (closes improvement report item 23).
- Ratify the public promise already implied by `docs/user/why-al-falaq.md`:
  **astronomically reproducible and policy-transparent**, not "universally
  correct prayer or Hijri dates".

### F1 — Currentness and update operations

- Add a dated review-record format (upstream version/date, source/licence,
  affected package, output/fixture drift decision, evidence link, next due
  date) and a quarterly + pre-Ramadan review cadence; add `accessed_on`
  staleness detection to `tools/reference_validation.py` without changing the
  ledger schema or adding CI network access.
- Rehearse the Saudi dataset refresh from a pinned official-source read: source
  diff, licence/attribution check, new immutable revision and digest, attested
  release, consumer compatibility, and rollback by identity. Reuse
  `composer regenerate` rather than duplicating it.

### F2 — Regional profile, calendar, and locale coverage

- Extend the existing governance gate (one template, one validator) with an
  explicit intake checklist for calendar and locale packs; record selection
  evidence for the first cohort based on demand, source access, rights, and
  local reviewer availability (Malaysia/Indonesia and South Asia as candidates,
  not assumptions).
- Require native-language review for religious terminology, script direction,
  transliteration, and regional labels; require complete frozen label domains
  (`prayer`, `hijri_month`, `criterion`, `warning`, `status`, `method`), a
  named owner, source, and MIT-compatible licence per pack.
- Publish a dated coverage table in `docs/` (languages, authorities, spans,
  rights class, known gaps) rather than a live dashboard implying universal
  endorsement.

### F3 — Package adoption and compatibility

- Publish one tested core-to-sibling version/release matrix for the stable core 1.x contract, the geomagnetic-kernel compatibility range, admitted model packages, and the six production siblings. Mark the retired magnetic-declination preview as research-only.
- Complete signed release attestations and SBOM publication using the existing
  `alfalaq.release.attestation` schema and verifier; keep `src/` integrity-only.
- Add a copyable starter example composing core + `locale` + `cli` + one export
  format + one explicit regional profile/dataset, and deterministic CLI bundles
  for ordinary, DST-transition, high-latitude, and Hijri policy-difference
  cases.
- Refresh `docs/comparison.md` from `0.6.0` to the current released line;
  keep `ics-export` and `timetable-export` aligned across tzdb/schema releases.
- Select the next framework adapter (Symfony, WordPress, PSR-15) from
  issue/download/maintainer demand, a named owner, and parity fixtures — never
  several wrappers before a support owner exists.

### F4 — Public validation and release health

- Extend the validation ledger with reviewed independent references and
  region-specific comparisons (including USNO solar-geometry cases where
  semantics match), using only the frozen `ReferenceCategory` values.
- Publish dated, parameter-matched per-output comparisons with source class,
  version/date, tolerance, policy caveat, and every discrepancy — never a
  single global accuracy score. Keep `documented_gaps` visible.
- Gate data/model refreshes that change checked-in output or fixtures with an
  explicit diff explanation, ledger/ADR revision, and changelog entry.

## Milestone order and exit gates

| Stage | Deliverable | Exit gate |
|---|---|---|
| **E0: architecture acceptance** | Accepted v2 ADR, named geomagnetism domain reviewer (person or organization) and named core maintainer (person), reserved model package names, settled public request/result and source-identity contracts | Dependency direction, field conventions, optional accuracy/zone semantics, kernel scope and breaking migration are explicit and independently reviewed |
| **E1: core contract** | Public Geomagnetism context, request-based model port, evaluation result, Qibla integration, evaluation schema and magnetic-heading schema 2.0 | composer ci, composer arch and API inventory pass; fixtures cover declared and absent model assessments; migration documentation is complete |
| **E2: shared kernel** | Pure-PHP numerical kernel and reusable development-only conformance suite | Official and independent field vectors pass across representative order, epoch, height and polar cases; kernel contains no model coefficients or model policies |
| **E3: reference model** | WMM2025 provider in al-falaq/magnetic-wmm2025 against stable core and kernel tags | Pinned coefficient digest, official vectors, independent cross-check, coverage boundaries and shared conformance suite pass |
| **E4: additional models** | Independent admission of WMMHR2025 and IGRF-14; research-preview retirement and upstream review schedule | Each package passes its own eight-field record, digest verification, official vectors, sourced optional assessments and compatibility matrix |
| **F0: readiness and ownership** | Release F scope ADR; package/repository owners; multi-region reviewer roster; dated upstream watchlist; first-region selection criteria | Every proposed data/model source has an owner, licence/status, policy role, and review date; no ambiguous global-accuracy claim remains |
| **F1: maintainable updates** | Saudi official-source refresh rehearsal; review-record format and staleness check | A maintainer can reproduce a data update offline from a pinned snapshot, inspect diffs, verify digest/licence, and roll back by identity |
| **F2: first community coverage** | One new locale pack and one regional policy/data candidate with named local reviewers | End-to-end selection, provenance, local review, release, docs, and consumer integration demonstrated through the existing governance gate |
| **F3: adoption release** | Dated compatibility matrix, signed attestations, starter example and CLI bundles, refreshed docs/comparison.md and docs/user/integration.md | A PHP application installs core plus optional packages, selects policy explicitly, calculates, explains, localizes, and exports from one documented path |
| **F4: public validation cycle** | Expanded ledger and dated currentness/comparison artifact | Every public comparison identifies source category, date/version, parameters, tolerance, policy caveat, and every discrepancy |

## Governance decisions to ratify

1. **Authority of regional profiles:** who accepts or revises a named profile,
   calendar, or locale pack, and which evidence and local review are mandatory?
   Recommended baseline: the existing eight-field ADR plus a named independent
   domain reviewer (person or organization) and a named al-falaq maintainer
   (person).
2. **Maintainer succession:** who owns each locale/calendar package after the
   initial maintainer moves on, and what makes a pack "unmaintained"?
3. **Staleness definition:** what counts as stale for upstream models and
   official datasets, and who publishes status when a source is inaccessible?
4. **Redistribution vs identity-only:** which authority sources permit
   redistribution (e.g. Saudi CC BY 4.0) versus evidence-only citation (e.g.
   CRAAG), and how consumers legally use non-redistributable values?
5. **Public promise:** ratify "astronomically reproducible and
   policy-transparent" over "universally correct prayer/Hijri dates".
6. **Support windows:** which sibling releases are production-stable and how
   long compatibility windows are maintained across core, Laravel, CLI, locale,
   data, and exports.
7. **Model placement (Release E ADR):** reserve placeholder repositories first
   (`magnetic-wmm2025`, `magnetic-wmmhr2025`, `magnetic-igrf14` — none reserved
   yet), then ratify the proposed v2 ADR with a named domain reviewer (person or
   organization) and a named al-falaq maintainer (person).
   Keep `AlFalaq\Magnetic\*` model packages external, core's `require`
   `php`-only, and model coefficients outside core. The proposed contract
   uses one GeomagneticModel request/result port and a shared numerical kernel
   for first-party providers; it intentionally replaces the additive HAE/zone
   extension. Revisit in-core model placement only through a new ADR.

## Risks and controls

| Risk | Control |
|---|---|
| Locale count mistaken for meaningful support | Require complete frozen domains, script/RTL checks, native reviewers, and an owner per pack |
| Published calendar confused with a sighting result | Represent authority, semantics, source, span, and policy in dataset identity and docs |
| Upstream data updates silently shift dates or headings | Pin snapshots, compare diffs, show changed rows, version revisions, preserve rollback identity, and gate output-changing refreshes |
| New research adopted before its limitations are understood | Keep the IAC imaging result as a watch item until the paper and data are reviewable |
| "More accurate" marketing overstates third-party comparisons | Publish dated, parameter-matched per-output evidence; no scalar ranking |
| First-party repos fragment across core versions | Maintain the tested compatibility matrix and coordinated release checklist |
| Framework expansion exceeds maintainer capacity | Gate new adapters on demand, owner, support policy, and parity fixtures |
| The research preview's synthetic value is mistaken for WMM output | Mark the package abandoned, remove it from normal package discovery, preserve its tag/commit for audit, and point current docs to `al-falaq/magnetic-wmm2025` |
| WMM model updates and compatible core versions drift | Pin source data and digest in each model repository, publish a tested core-to-model version matrix, review annually, and schedule the next model admission before the five-year validity window ends |

## Suggested first slice

Start Release E by completing the geomagnetism API and kernel design, reserving
the proposed package names, and obtaining the required independent and
maintainer reviews. Implement and validate the core contract and kernel before
publishing a model package. Use WMM2025 as the first reference provider, then
admit WMMHR2025 and IGRF-14 on their own evidence. Do not treat this sequence as
a production date commitment. Retire the research preview only after its
replacement documentation clearly distinguishes it from real model providers.
Release F follows with the dated upstream watchlist and Saudi refresh rehearsal,
then the broader adoption and governance tracks.

Success is not "number of countries" or "number of methods": it is that a
community can identify its policy, inspect evidence and limitations, keep its
data current, localize the result, integrate it into a real PHP application, and
reproduce a report when results differ.

## Verified source list and access notes

Baseline checked on 2026-12-26; WMM source and implementation facts were
rechecked on 2026-12-28. Version/date fields must be refreshed before an
implementation plan or release.

- IANA, [Time Zone Database Releases](https://www.iana.org/time-zones/releases):
  `2026f`, 2026-10-27 (Cuba, Brazil 1965/1966, leap-second handling).
- Unicode, [CLDR 49 release notes](https://cldr.unicode.org/downloads/cldr-49):
  49 and 49.1, 2026-10-22; [Islamic calendar types](https://cldr.unicode.org/development/development-process/design-proposals/islamic-calendar-types).
- Umm al-Qura, [official calendar description](https://ummulqura.org.sa/en/about-calendar)
  and English site strings (`/assets/i18n/en.json`, including the Hijri calendar
  occasion-date FAQ), plus [1448 AH annual reference](https://ummulqura.org.sa/en/annual-reference?year=1448).
- International Astronomical Center, [2026-12-21 imaging announcement](https://astronomycenter.net/articles/2026/12/21/paper2027?l=en);
  [Crossref record](https://api.crossref.org/works/10.1016/j.icarus.2026.117438)
  (DOI `10.1016/j.icarus.2026.117438`, print 2027-04) and
  [OpenAlex record](https://api.openalex.org/works/https://doi.org/10.1016/j.icarus.2026.117438)
  (2026-12-20 online). ScienceDirect returned HTTP 403, so the displayed day
  `2027-04-14` from the journal listing was not independently confirmed.
- NOAA NCEI, [World Magnetic Model](https://www.ncei.noaa.gov/products/world-magnetic-model),
  [WMM coefficients](https://www.ncei.noaa.gov/products/world-magnetic-model/wmm-coefficients),
  [accuracy and limitations](https://www.ncei.noaa.gov/products/world-magnetic-model/accuracy-limitations-error-model),
  and [WMM2025 test values](https://www.ncei.noaa.gov/sites/default/files/2025-02/WMM2025testvalues.pdf):
  announced 2024-12-17; WMM.COF epoch `2025.0`, header date 2024-11-13;
  NCEI calculator dates through 2029-12-31; technical report DOI
  `10.25923/prbc-s316`; model values DOI `10.25921/aqfd-sd83`; December 2026
  State of the Geomagnetic Field report; declination uncertainty
  `sqrt(0.26^2 + (5417/H)^2)` degrees. The WMM2025 technical report says
  WMMHR2025 is expected to outperform standard WMM in most practical
  applications and recommends it where coefficient support permits.
- GFZ, [IGRF-14 released](https://www.gfz.de/en/section/geomagnetism/overview/detailpage-section-news/igrf-14-released),
  2024-11-19.
- U.S. Naval Observatory, [API v4.0.1 documentation](https://aa.usno.navy.mil/data/api)
  and [rise/set/twilight definitions](https://aa.usno.navy.mil/faq/RST_defs).
- [Adhan JS](https://github.com/batoulapps/adhan-js) README and `METHODS.md` —
  cross-language API/method documentation, not an authority.
- IERS, [Data, Products & Tools](https://www.iers.org/iers/en/dataproducts/data),
  and IAU, [SOFA](https://www.iau.org/WG191/WG191/Home.aspx) (September 2025
  availability notice) — checked and explicitly excluded from the active
  watchlist because no shipped model consumes their data.
