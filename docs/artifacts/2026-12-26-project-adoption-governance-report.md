# Project Adoption and Governance Report

**Research and verification date:** 2026-12-26  
**Purpose:** Define the next major milestones after the 2026-11-11
[project improvement report](2026-11-11-project-improvement-report.md), verified
against the shipped core, the first-party sibling repositories, and primary
external sources. This is a dated point-in-time report; it records what was
checked on 2026-12-26, not a promise that versions or findings remain current.

## Executive recommendation

Make the next milestone **Release E — Project Adoption and Governance**, followed
by the independent **Release F — Magnetic Declination Adoption**.

Release E and Release F have no dependency in either direction: no Release E
objective needs an admitted magnetic model, and Release F needs only core's
already-shipped `ProvidesMagneticDeclination` port. Splitting them keeps E
focused on operations and governance while giving magnetic declination its own
withdrawal, namespace, ownership, and admission decisions.

The improvement report's large architecture and capability sequence landed
through Release D (`0.8.2`): provenance and applicability, independent
validation foundations, locale and civil-time contracts, registries and schemas,
exports and CLI, framework adapter, governance and release-attestation contract,
configurable astronomical models, rich Moon/Qibla outputs, and an ADR-backed
jurisprudence profile revision. Adding another layer of core abstractions would
repeat settled work.

The remaining problem is operational and ecosystem-wide: make it repeatable for
communities to keep data current, inspect what they adopt, contribute regional
policy and translations, and ship the results through the sibling packages.
Release E should have four coordinated tracks:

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
unknown keys), and **no new warning codes or status meanings**. No new core
abstraction is required to deliver Release E.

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

| Repository | Verified state | Release E role |
|---|---|---|
| [`locale`](../../../locale/README.md) | Optional `FormatsLabels` + deterministic `en`/`ar`/`fa` seed labels; `ext-intl` optional. Community packs require source, MIT-compatible licence, effective date, named reviewer/maintainer. Urdu, Malay, Indonesian, Turkish, Bengali are community-pack-only. | First community-pack intake and review cycle with native reviewers and explicit script/regional variants. |
| [`hijri-data-saudi`](../../../hijri-data-saudi/README.md) | KACST Umm al-Qura 1446–1450 AH, CC BY 4.0, digest, Zenodo snapshot, `uqu_saudi` key, annual/pre-Ramadan review cadence. `composer regenerate` already rebuilds `SaudiStarts.php` offline from the pinned JSON snapshot. | Prove an end-to-end *official-source read* refresh rehearsal: diff, licence/provenance, new revision/digest/attestation, consumer compatibility, rollback identity. |
| [`magnetic-declination`](../../../magnetic-declination/README.md) | `v0.1.0` tagged as a **research preview**; `ExampleDeclinationProvider` uses synthetic `10.5°` constant values and must never be used for real headings. `docs/governance/model-admission-adr.md` has all eight admission fields unfilled. **Release F withdraws `v0.1.0` from Packagist and strips the GitHub tag**: this repo becomes the non-installable template and contract harness only. | F: ADR-backed withdrawal + template-only positioning; provide the harness (manifest verifier, no-I/O gate, ADR template, CI) for model repositories to copy. |
| `magnetic-wmm2025` *(new, Release F)* | Not yet created. Planned `AlFalaq\Magnetic\Wmm2025\...` implementing `ProvidesMagneticDeclination` over inert WMM2025 coefficients, with an admitted manifest and NOAA/NGA/BGS attribution. | F: first real, admitted magnetic provider; copy the harness, not the synthetic example. |
| [`cli`](../../../cli/README.md) | `calculate`, `timetable`, `explain` over complete reproducibility bundles; documented exit codes; optional `locale` and `hijri-data-saudi`. | Reproducible bug-report and data-update inspection tool; publish example bundles for agreed regional cases. |
| [`laravel`](../../../laravel/README.md) | `v0.1.0` released 2026-12-12, `v0.1.1` hotfix 2026-12-26 (CI/lock only); wraps all 16 aggregate methods behind five facades; `origin/main` prepares additive `0.2.0` SBOM/cache-key/coverage work. | Maintain tested core compatibility range and integration recipes for regional packs; no "first tag" work remains. |
| [`ics-export`](../../../ics-export/README.md) | Pure deterministic ICS writer; caller-owned `VTIMEZONE` bodies; UIDs = SHA-256 over coordinates bits, local date, Prayer, policy id. No `VALARM` support. | Verify DST/tzdb transition fixtures; document Ramadan/Jumu'ah examples without baking in religious date logic. |
| [`timetable-export`](../../../timetable-export/README.md) | Deterministic CSV/JSON over frozen core P1.6 schemas; machine columns locale-neutral; optional `summary` label column. | Public comparison artifacts and downstream import; maintain schema compatibility across core updates. |

## Undelivered items from the 2026-11-11 report folded into Release E

The earlier report's P0–P3 items are not simply "all done". The following
specific deliverables remain open and belong naturally to adoption governance;
they are folded in rather than left orphaned:

| Improvement report item | Undelivered remainder | Where it lands |
|---|---|---|
| **3. Independent reference validation** | Acceptance criterion "at least one independent reference family exists for each public context" is unmet (only Qibla); `composer validate:references` verifies digests but has no `accessed_on` staleness check | E4 |
| **5. Locale and formatting** | Seed packs cover only `en`/`ar`/`fa`; Urdu, Malay, Indonesian, Turkish, Bengali remain community-pack-only | E2 |
| **7. Calendar data and policy** | Additional authority datasets (SE Asia, South Asia, Turkey, North Africa), signed/versioned table package lifecycle, and explicit "official announced date" vs computed result types beyond the shipped `MonthStartTableCalendar` seam | E2 (data packs); *out of scope* for new core result types |
| **12. PHP ecosystem adapters** | Laravel and CLI shipped; Symfony, WordPress, Slim/Mezzio/PSR-15, and serverless remain recipes only | E3 (demand-gated, one at a time) |
| **21. Discoverability / comparison** | `docs/comparison.md` is dated 2026-12-20 and pinned to core `0.6.0`; `docs/user/integration.md` still lists Laravel `0.2.0` and magnetic "tag pending core `v0.8.0`" | E3/E4 (dated refresh and docs sync) |
| **23. Religious/regional governance** | Eight-field ADR process and one named domain reviewer (CRAAG Algiers) exist, but no standing multi-region, multi-school reviewer roster/advisory pool | E0/E2 |
| **24. Supply-chain hardening** | Attestation schema, verifier, package-local digest checks, and dependency audits exist; signed release attestations and a complete package SBOM story are still pending across siblings | E1/E3 |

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
| **2026-12-26 maintenance decision:** delist `al-falaq/magnetic-declination` from Packagist, strip `v0.1.0`, and create a separate `al-falaq/magnetic-wmm2025` model repo | **Endorsed with controls** — no in-repo Composer package requires the `v0.1.0` package (only docs/plans and frozen `docs/user/v0.*` snapshots reference it); core's `AlFalaq\Magnetic\*` is `reserved`/`external`, documentation-only in `public-api-inventory.json`, so a separate model namespace needs no core change | Folded into **Release F** (independent of E); withdrawal must be ADR-backed with changelog, migration note, and preserved commit SHA because tag deletion is a breaking event under `docs/user/compatibility.md` |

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

NOAA NCEI released WMM2025 on 2024-12-17; it expires 2029-12-31, includes
coefficients, software, test values and a technical report, and the WMM source
code is U.S. public domain (model values are cited as DOI
`10.25921/aqfd-sd83`). NCEI also publishes WMMHR2025 and an annual State of the
Geomagnetic Field report (December 2026). GFZ reports IGRF-14 released on
2024-11-19. None of these promises phone-compass accuracy under local magnetic
interference.

**Action (Release F, not E):** withdraw the synthetic `v0.1.0` research preview
and reposition `al-falaq/magnetic-declination` as the non-installable template
and contract harness. Copy its *harness* (manifest verifier, no-I/O gate, ADR
template, CI) — not `ExampleDeclinationProvider` or the `research-placeholder`
fixture — into a new `al-falaq/magnetic-wmm2025` repo under
`AlFalaq\Magnetic\Wmm2025\...`, with `status: admitted` from its first release.
Fill its eight-field model-admission ADR (primary source, named maintainer,
independent domain reviewer, dated vectors against `WMM2025_TestValues.txt`,
error and validity model, NOAA attribution/public-domain notice). Keep true-north
`QiblaResult::direction` distinct from `MagneticHeading`, carry model identity,
epoch, WGS84/ground altitude assumption, uncertainty, and validity status, and
schedule the 2030 replacement. Evaluate WMMHR only if its resolution and licence
are justified.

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

## Proposed Release E shape

### E0 — Readiness, ownership, and reviewer pool

- Publish a Release E scope ADR naming owners for core and the six production
  siblings, plus the dated upstream watchlist (tzdb, CLDR/ICU, authority calendar
  sources, WMM2025, IAC crescent research). WMM2025 admission itself is Release
  F; E only records its source and review date.
- Establish a standing, multi-region, multi-school reviewer roster and intake
  path using the existing eight-field `docs/governance/adr-template.md` and
  `tools/validate_governance_records.php` (closes improvement report item 23).
- Ratify the public promise already implied by `docs/user/why-al-falaq.md`:
  **astronomically reproducible and policy-transparent**, not "universally
  correct prayer or Hijri dates".

### E1 — Currentness and update operations

- Add a dated review-record format (upstream version/date, source/licence,
  affected package, output/fixture drift decision, evidence link, next due
  date) and a quarterly + pre-Ramadan review cadence; add `accessed_on`
  staleness detection to `tools/reference_validation.py` without changing the
  ledger schema or adding CI network access.
- Rehearse the Saudi dataset refresh from a pinned official-source read: source
  diff, licence/attribution check, new immutable revision and digest, attested
  release, consumer compatibility, and rollback by identity. Reuse
  `composer regenerate` rather than duplicating it.

### E2 — Regional profile, calendar, and locale coverage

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

### E3 — Package adoption and compatibility

- Publish one tested core-to-sibling version/release matrix covering core
  `0.8.x` and the six production siblings (`laravel`, `cli`, `locale`,
  `hijri-data-saudi`, `ics-export`, `timetable-export`), plus a row marking
  `magnetic-declination` as a template-only harness (withdrawn in F) and
  `magnetic-wmm2025` as planned in F. Fix the drifted rows in
  `docs/user/integration.md` now (Laravel `0.2.0` / stale magnetic "tag
  pending") without waiting for F; F updates the magnetic row to the admitted
  provider.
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

### E4 — Public validation and release health

- Extend the validation ledger with reviewed independent references and
  region-specific comparisons (including USNO solar-geometry cases where
  semantics match), using only the frozen `ReferenceCategory` values.
- Publish dated, parameter-matched per-output comparisons with source class,
  version/date, tolerance, policy caveat, and every discrepancy — never a
  single global accuracy score. Keep `documented_gaps` visible.
- Gate data/model refreshes that change checked-in output or fixtures with an
  explicit diff explanation, ledger/ADR revision, and changelog entry.

## Proposed Release F shape — Magnetic Declination Adoption

Release F is independent of E: it needs only core's shipped
`ProvidesMagneticDeclination` port, `MagneticDeclination`, and `MagneticHeading`
value objects. Core `src/`, warning codes, status meanings, and metadata schema
`1.1` remain unchanged; `AlFalaq\Magnetic\*` stays `reserved`/`external` in the
generated API inventory.

### F0 — Withdraw the synthetic release and fix the template's status

- Publish an ADR-backed withdrawal decision for `al-falaq/magnetic-declination`:
  delete the `v0.1.0` GitHub tag and GitHub Release, remove the package from
  Packagist, record the withdrawn commit SHA, and add a changelog entry and
  migration note. This is a deliberate breaking event under
  `docs/user/compatibility.md`, justified because `v0.1.0` shipped synthetic
  `10.5°` values that must never be used for real headings; no in-repo Composer
  package requires it.
- Reposition the repo's README, Packagist description (if any cached metadata
  remains), and `composer.json` (`"abandoned": true`) as **template and contract
  harness, no production model**. Keep the CI gates (`NoIoTest`, manifest
  verifier, style, PHPStan, audit) working so contributors can copy the harness.
- Do **not** rewrite frozen `docs/user/v0.8.0/`, `v0.8.1/`, or `v0.8.2/`
  snapshots; document the withdrawal in current docs and the CHANGELOG only.

### F1 — New `al-falaq/magnetic-wmm2025` model repository

- Create `al-falaq/magnetic-wmm2025` in namespace
  `AlFalaq\Magnetic\Wmm2025\...`, copying the template's **harness**
  (`tools/verify_manifest.php`, `tests/NoIoTest.php`, manifest schema, ADR
  template, CI) but **not** `ExampleDeclinationProvider` or the
  `research-placeholder` fixture.
- Define the namespace rule: `AlFalaq\Magnetic\Example` belongs to the template;
  each first-party model repo owns one `<Model>` sub-namespace; community
  models implement core's `ProvidesMagneticDeclination` in their own vendor
  namespace. No core inventory change is required.
- Ship `status: admitted` from the first release, with a new immutable
  `dataset_id` (for example `magnetic.model.nga-ukdgc.wmm2025.v1`), all nine
  admission/attestation fields filled, a canonical SHA-256 over inert
  coefficient data, `previous_revision: null`, and a signed release attestation
  under the `alfalaq.release.attestation` schema.

### F2 — WMM2025 admission gate

- Fill all eight fields of the model-admission ADR: primary NOAA/NCEI source and
  access date, WMM2025 coefficient zip and technical report DOI
  `10.25923/prbc-s316`, model-values DOI `10.25921/aqfd-sd83`, U.S. government
  public-domain notice (17 U.S.C. 403), dated interpretation (east-positive
  declination, WGS84 ellipsoid/ground altitude, secular variation, error
  model `√(0.262 + (5417/H)²)°`), scope (2025.0–2030.0, Blackout Zone
  `H < 2000 nT`, Caution Zone `2000 ≤ H < 6000 nT`, local anomaly limits),
  alternatives/dissent (IGRF-14, WMMHR2025), dated vectors verified against
  `WMM2025_TestValues.txt`, an independent domain reviewer plus named
  maintainer, and migration/rollback identity.
- Implement degree/order-12 spherical harmonics and secular variation in pure
  PHP with **no I/O, clock, or network in `src/`**; encode `WMM.COF` as an inert
  PHP array literal that passes `assertInertDataFile()`. Keep true-north
  `QiblaResult::direction` distinct from `MagneticHeading`.
- Schedule the 2030 WMM replacement review and the annual State of the
  Geomagnetic Field check; evaluate WMMHR only if resolution and licence are
  justified.

### F3 — Adoption documentation

- Update `docs/user/integration.md`, `docs/user/api-reference.md`,
  `docs/user/qibla.md`, `docs/integrations.md`, and the compatibility matrix
  with the withdrawn template status and the admitted `al-falaq/magnetic-wmm2025`
  package; remove the stale "tag pending core `v0.8.0`" wording.
- Revisit the Release D validation evidence ADR's magnetic
  `documented_gaps` row (no accepted geomagnetic release), preserving the
  distinction between an external model provider and an independent P0.3
  reference family.

## Milestone order and exit gates

| Stage | Deliverable | Exit gate |
|---|---|---|
| **E0: readiness and ownership** | Release E scope ADR; package/repository owners; multi-region reviewer roster; dated upstream watchlist; first-region selection criteria | Every proposed data/model source has an owner, licence/status, policy role, and review date; no ambiguous "global accuracy" claim remains |
| **E1: maintainable updates** | Saudi official-source refresh rehearsal; review-record format + staleness check | A maintainer can reproduce a data update offline from a pinned snapshot, inspect diffs, verify digest/licence, and roll back by identity |
| **E2: first community coverage** | One new locale pack and one regional policy/data candidate with named local reviewers | End-to-end selection, provenance, local review, release, docs, and consumer integration demonstrated through the existing governance gate |
| **E3: adoption release** | Dated compatibility matrix, signed attestations, starter example + CLI bundles, refreshed `docs/comparison.md` and `docs/user/integration.md` | A PHP application installs core plus optional packages, selects policy explicitly, calculates, explains, localizes, and exports from one documented path |
| **E4: public validation cycle** | Expanded ledger + dated currentness/comparison artifact | Every public comparison identifies source category, date/version, parameters, tolerance, policy caveat, and every discrepancy |
| **F0: template withdrawal** | ADR-backed `v0.1.0` Packagist/tag withdrawal; template-only README + `abandoned` flag | No installable package ships synthetic declination; commit SHA, changelog and migration note preserve historical reproducibility |
| **F1–F2: WMM2025 admission** | New `al-falaq/magnetic-wmm2025` repo; filled eight-field ADR; pure-PHP admitted provider + inert coefficients; signed attestation | All `WMM2025_TestValues.txt` vectors pass; no I/O in `src/`; model identity, epoch, altitude, uncertainty and Blackout/Caution Zone limits documented; 2030 review scheduled |
| **F3: adoption sync** | Current core docs + compatibility matrix updated | One production magnetic package (`magnetic-wmm2025`) is discoverable; template is documented as a contribution harness only |

## Governance decisions to ratify

1. **Authority of regional profiles:** who accepts or revises a named profile,
   calendar, or locale pack, and which evidence and local review are mandatory?
   Recommended baseline: the existing eight-field ADR plus a named independent
   domain reviewer and maintainer.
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
7. **Template vs model repositories (F):** confirm that
   `al-falaq/magnetic-declination` is a non-installable contract/template
   harness, each first-party model repo owns one `AlFalaq\Magnetic\<Model>`
   sub-namespace, and third-party models use their own vendor namespace
   implementing `ProvidesMagneticDeclination`.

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
| Withdrawing a tagged release breaks existing consumers or leaves stale Packagist caches | ADR-backed pre-1.0 withdrawal with changelog, migration note, preserved commit SHA, `abandoned` flag, and current-docs pointer to `magnetic-wmm2025` |
| Template and model harnesses drift across repos | Keep the copied verifier/no-I/O harness small, pin the source commit, and update both repos together on gate changes |

## Suggested first slice

Deliver the Release E scope ADR, the dated upstream watchlist, and one
end-to-end **current data** rehearsal: official Saudi source read → diff →
`composer regenerate` from the pinned snapshot → digest/licence/attestation
check → CLI reproducibility bundle → timetable export → compatibility-matrix
row, plus the IAC imaging watch item. Release F then executes the
ADR-backed `magnetic-declination` withdrawal and the `al-falaq/magnetic-wmm2025`
admission (WMM2025 active through 2029-12-31) as the next independent milestone.

Success is not "number of countries" or "number of methods": it is that a
community can identify its policy, inspect evidence and limitations, keep its
data current, localize the result, integrate it into a real PHP application, and
reproduce a report when results differ.

## Verified source list and access notes

Checked on 2026-12-26. Version/date fields must be refreshed before an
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
- NOAA NCEI, [World Magnetic Model](https://www.ncei.noaa.gov/products/world-magnetic-model)
  and [WMM coefficients](https://www.ncei.noaa.gov/products/world-magnetic-model/wmm-coefficients):
  WMM2025 released 2024-12-17, expires 2029-12-31; technical report DOI
  `10.25923/prbc-s316`; model values DOI `10.25921/aqfd-sd83`; December 2026
  State of the Geomagnetic Field report.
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
