# Independent Reference Validation — Design Spec

- **Status:** Proposed for review. This document freezes the vocabulary, ledger
  shape and evidence policy before implementation; it is not yet an
  implementation plan.
- **Date:** 2026-12-01.
- **Source:** `docs/artifacts/2026-11-11-project-improvement-report.md`, P0.3
  ("Create a reference-validation program independent of one pinned port") and
  the roadmap's Release A exit gate ("every existing preset and calendar has
  provenance, applicability status, and reproducible serialized inputs; no
  existing output changes without an explicit golden and changelog entry").
- **Builds on:** A1–A3 provenance (`docs/design/2026-11-15-provenance-explainability-foundation.md`,
  shipped as `v0.3.0`) and B1–B3 applicability
  (`docs/design/2026-11-28-applicability-uncertainty-status.md`, shipped as
  `v0.4.0`).
- **Workstream:** C — the first slice of the report's independent validation
  programme. C1 builds the ledger and harness; C2 adds one independent
  reference family per public context; C3 publishes the programme and closes
  the Release A validation gap.
- **First executable unit:** C1 — validation vocabulary, checked-in ledger,
  provenance gate and categorized comparison harness.

## 1. Summary

`tests/Goldens/` contains 25 CSVs plus loaders and comparators. They are strong
regression protection, but most rows are parity vectors generated from the
pinned Python port (`py:a7baa8b…`) or local drift gates. A parity vector proves
we reproduce the reference implementation; it does not prove the reference
implementation is correct. The report explicitly requires at least one
independent reference family per public context, with source, licence, date,
tolerance and interpretation recorded beside every vector.

This slice adds a **checked-in validation ledger** and an **offline,
categorized comparison harness**. It does not change calculation code, numeric
output, existing golden CSVs, warning codes, status meanings or the public API.
New PHP types live under `tests/Goldens/`; new data and regeneration tooling
live under `tests/Goldens/validation/` and `tools/`. The core stays
zero-dependency and offline: normal tests read checked-in fixtures, and only a
documented maintainer command may fetch external material.

The output of a validation run is a categorized report: first failing field,
absolute and relative error, source category, tolerance, and whether the
disagreement is a known, documented policy difference. A single global
tolerance or aggregate pass rate is explicitly rejected.

## 2. Why C is next

A and B completed the explainability half of Release A: metadata, applicability
ranges, assumptions, decision kinds and the `0.4.0` release. The remaining
Release A trust item is independent evidence that the numbers are right, not
merely reproducible. P0.3 is the only workstream that closes that gap before
P1/P2 add more presets, calendars and models. Doing it now means:

- new P1/P2 vectors enter a ledger with declared provenance instead of
  multiplying unclassified golden rows;
- disagreements can be reported by category rather than hidden behind a
  comparator;
- later calendar datasets, profiles and model options inherit one evidence
  policy instead of inventing their own.

P0.4 (architecture gap audit) and P2.6 (compatibility/deprecation policy and
generated API inventory) remain smaller follow-ups that can close Release A
formally after C lands.

## 3. Scope

### In scope

- A frozen `ReferenceCategory` vocabulary and a checked-in ledger format with
  one row per reference family/vector set.
- Per-vector provenance: context, output field, source identity/title/URL or
  publication, version/date, access date, licence/redistribution status,
  location/date, input frame, expected unit, tolerance, interpretation, and an
  `independent_of_pin` flag.
- A comparison harness that reads only checked-in fixtures, reports per-field
  errors and categories, and distinguishes known policy differences from real
  failures.
- At least one independent reference family for each of Prayer, Qibla, Moon and
  Hijri, or an explicit, ADR-backed documented gap where no adequate source is
  available. Existing pin-parity CSVs stay untouched and remain a separate
  category.
- A documented maintainer regeneration command that may access the network;
  CI never does.
- Contributor validation appendix, user-facing summary, docs-map/sidebar
  wiring, ADR template, changelog and final gates.

### Out of scope (do not implement here)

- Changing any numeric result, golden CSV, comparator semantics used by
  existing goldens, warning code, status meaning, public enum, value object,
  method signature, schema version or package version.
- Claiming a source is independent without verifying its provenance, licence
  and derivation; manufacturing vectors when no adequate source exists.
- Fetching external data during `composer test`, `composer ci`, `composer arch`
  or any CI job.
- Adding a Composer runtime dependency, network client, I/O or clock read to
  `src/`.
- P0.4 architecture convention audit, P2.6 compatibility policy/generated API
  inventory, and all P1/P2/P3 workstreams.
- Turning an observed criterion score into probability language, or presenting
  a religious authority's announcement as an astronomical truth.

### Non-negotiable invariants

1. `tests/Goldens/*.csv` existing row values are byte-identical; no golden is
   re-pinned by C.
2. `src/` is untouched; no new public type or namespace is introduced. New PHP
   classes are test support under `tests/Goldens/`.
3. Everything needed by a normal test run is checked in; the network is used
   only by a documented maintainer command that produces reviewed artifacts.
4. Each ledger row carries an explicit category and tolerance; a row without
   source, licence, date, unit and interpretation is invalid.
5. A policy difference is a declared outcome with an ADR reference, not a
   silent pass, a tolerance widening or a deleted vector.
6. Non-vacuity: each public context must have at least one independent family
   or one explicit documented-gap entry; a harness that compares zero vectors
   fails.

## 4. Frozen vocabulary

All types are `final` test-support classes in
`AlFalaq\AlFalaq\Tests\Goldens\Validation` with `strict_types=1`, docblocks and
validation at construction. They are not part of the published API reference.

### 4.1 `ReferenceCategory` (string-backed enum)

| Case | Wire value | Meaning |
|---|---|---|
| `PIN_PARITY` | `pin_parity` | Existing parity vector against the pinned Python port or local drift gate. Regression protection only. |
| `REFERENCE_IMPLEMENTATION` | `reference_implementation` | Independent mathematical library, trusted ephemeris or published algorithm reference. |
| `PUBLISHED_TIMETABLE` | `published_timetable` | Published timetable from a named authority/source for a named place/date. |
| `OBSERVATION_REPORT` | `observation_report` | Observed or negative crescent report with provenance. |
| `AUTHORITY_ANNOUNCEMENT` | `authority_announcement` | Published Hijri month-start table or official announcement. |

Only the last four categories can satisfy the "independent family" requirement;
`PIN_PARITY` never does.

### 4.2 `SourceIdentity`

```php
final readonly class SourceIdentity
{
    public function __construct(
        public string $id,                 // [a-z0-9][a-z0-9._-]*
        public string $title,
        public string $locator,            // URL, publication + page, or archived citation
        public string $versionOrDate,      // edition/version/effective date
        public string $accessedOn,         // YYYY-MM-DD
        public string $license,            // SPDX id or explicit "proprietary-not-redistributable"
        public bool $independentOfPin,
    ) {}
}
```

`independentOfPin` is a reviewed fact: a source derived from the pinned Python
implementation must be `false`. The `id` is stable; a changed source, edition
or scope gets a new id, not a silent rewrite.

### 4.3 `Tolerance`

```php
final readonly class Tolerance
{
    public function __construct(
        public string $unit,               // minute|degree|arcminute|day|raw
        public ?float $absolute = null,
        public ?float $relative = null,
        public string $rule = 'abs_or_rel',
    ) {}
}
```

At least one of `absolute` / `relative` must be non-null and finite. `rule` is
`abs_le`, `rel_le` or `abs_or_rel`. Tolerances are per output field and are
never inferred from a generic comparator.

### 4.4 `ValidationVector`

```php
final readonly class ValidationVector
{
    public function __construct(
        public string $id,                 // [a-z0-9][a-z0-9._-]*, unique in ledger
        public string $context,            // prayer|qibla|moon|hijri
        public string $outputField,        // exact dotted field path, e.g. fajr, direction, yallop.zone
        public ReferenceCategory $category,
        public SourceIdentity $source,
        public string $location,           // coordinates or named place
        public string $observationDate,    // YYYY-MM-DD or range
        public string $inputFrame,         // UTC|civil|sunset_rollover|caller_geometry
        public string $expectedUnit,
        public Tolerance $tolerance,
        public string $interpretation,     // non-empty prose; not an identifier
        public string $fixturePath,        // checked-in CSV/JSON under tests/Goldens/validation/
        public ?string $policyDifferenceAdr = null,
    ) {}
}
```

A vector with `category = PIN_PARITY` and `independentOfPin = false` is valid
but cannot count toward the per-context independent-family requirement.

### 4.5 `ValidationFinding`

A comparison result, not a checked-in fact: `vector_id`, `status`
(`pass`, `fail`, `policy_difference`, `skipped_with_adr`), `firstFailingField`,
`absoluteError`, `relativeError`, `expected`, `actual`, `category`, and a
human-readable explanation. `skipped_with_adr` requires an ADR id and is
reported separately; it never counts as a pass.

## 5. Ledger format

The ledger is `tests/Goldens/validation-ledger.json`:

```json
{
  "schema_version": "1.0",
  "sources": [
    {
      "id": "example-authority-timetable",
      "title": "...",
      "locator": "...",
      "version_or_date": "2026-01",
      "accessed_on": "2026-12-01",
      "license": "CC-BY-4.0",
      "independent_of_pin": true
    }
  ],
  "vectors": [
    {
      "id": "prayer.example-authority.fajr",
      "context": "prayer",
      "output_field": "fajr",
      "category": "published_timetable",
      "source_id": "example-authority-timetable",
      "location": "3.1390,101.6869 KL",
      "observation_date": "2025-03-01",
      "input_frame": "civil",
      "expected_unit": "minute",
      "tolerance": {"unit": "minute", "absolute": 1.0, "rule": "abs_le"},
      "interpretation": "...",
      "fixture_path": "tests/Goldens/validation/prayer_example.csv",
      "policy_difference_adr": null
    }
  ],
  "documented_gaps": [
    {
      "context": "moon",
      "reason": "...",
      "adr": "docs/artifacts/YYYY-MM-DD-...md"
    }
  ]
}
```

JSON keys are snake_case; enums serialize to the wire values in §4.1. A
separate `composer validate:references` script checks schema shape, unique
ids, existing fixture paths, fixture digests, source references, licence
presence, non-empty interpretation, non-vacuity and per-context independent
coverage. This script is read-only and runs offline.

## 6. Source policy and evidence

1. **Eligibility.** A primary source, authority publication, independent
   implementation or documented observation record is eligible only when its
   title, locator, version/date, access date, licence status and derivation are
   recorded. `independent_of_pin = true` requires evidence that the source was
   not generated from, or derived from, the pinned Python port.
2. **No fabrication.** If no adequate source exists for a context, add a
   `documented_gaps` row with reason and ADR. Never invent a synthetic
   "independent" vector or relabel a parity vector.
3. **Licence.** Prefer permissively licensed or public-domain sources. A
   proprietary or redistribution-restricted source may be cited with a digest
   and derived tolerance, but its raw data must not be vendored without an
   explicit licence decision. Record SPDX ids where known.
4. **Regeneration.** `tools/reference_validation.py fetch` is the maintainer
   command that retrieves approved sources and writes reviewed fixture files
   under `tests/Goldens/validation/`. It records SHA-256 digests of downloaded
   material in the ledger/source record. CI never invokes it.
5. **Staleness.** `accessed_on` and `version_or_date` are reviewed on each
   data refresh. A source with an expired stated validity or a superseded
   edition must be re-reviewed, not silently reused.
6. **Tolerance discipline.** Tolerances are justified per output by source
   precision, rounding convention and input frame. Widening a tolerance to
   make a vector pass requires a new ledger revision and an ADR.
7. **Policy differences.** A legitimate disagreement (authority convention,
   local observation, different refraction assumption) is recorded with an ADR
   id and reported as `policy_difference`, never folded into tolerance.

## 7. Comparison and reporting

Existing goldens keep their `Comparator::minutesEqual()` semantics and CSVs.
The new harness, under `tests/Goldens/validation/`, compares checked-in
expected values with live library output:

- Prayer: UTC instants per marker, converted to minutes from the published
  wall-clock reading using the source's stated zone.
- Qibla: bearing in degrees and distance in km; near-antipodal cases report
  the published reference point without treating it as a navigation value.
- Moon: geometry fields (altitude, ARCV, ARCL, lag, age) and criterion
  category/zone; a criterion is never compared to an "observed" boolean.
- Hijri: converted date string per published month-start table; a one-day
  disagreement is classified by authority policy, not by tolerance widening.

Output rules:

- Report the **first failing field** with expected/actual, absolute and
  relative error, unit, category and tolerance.
- Report totals by category and context, plus policy-difference and
  documented-gap counts separately.
- A zero-vector run fails (`assertGreaterThan` floors per context/category),
  so an empty ledger cannot pass vacuously.
- A machine-readable report may be written to a path supplied by a maintainer;
  normal CI output is deterministic text with no timestamps or host details.

## 8. Internal seams and single-path rules

- Existing golden loaders/comparators stay in `tests/Goldens/`; the new harness
  is additive and imports them where useful. No calculation code is duplicated
  or reimplemented in the harness.
- Validation calls the same public service methods that users call
  (`calculate()`, `calculateWithMetadata()`, `calculate()`, `atSunset()`,
  `convert()` as appropriate) with explicit inputs. It never calls a private
  engine path and never reads a clock.
- A source's civil-time frame and zone are explicit in the vector input frame;
  no IANA zone is inferred from coordinates.
- Qibla's existing `tests/Astro/KarneyInverseTest.php` reference value is a
  candidate independent vector but must be audited and given a source record
  before it is counted; do not assume independence from its location in the
  test tree.
- **C2 implementation note (the audited candidate above, made concrete):** the
  accepted GeographicLib test set uses arbitrary point pairs, which cannot be
  expressed through `QiblaCalculator` because that service fixes its destination
  to Makkah. Its vectors therefore call the stable public
  `KarneyInverse::inverse()` seam with explicit inputs — the same seam
  `KarneyInverseTest` audits against independently documented GeographicLib
  values — with no clock read and no private engine path. This validates the
  published geodesic algorithm, not the user-facing service's strategy wiring
  or Makkah-self clamp; an end-to-end service vector needs a separate source
  whose endpoints include Makkah.

## 9. Compatibility and release policy

| Change | Classification | Note |
|---|---|---|
| New test-support classes and ledger | Additive, non-public | No `src/` change, no API reference row |
| New fixtures under `tests/Goldens/validation/` | Additive | Existing 25 CSVs byte-identical |
| New `composer validate:references` script | Additive | No runtime dependency; offline |
| Contributor/user docs | Documentation only | No wire change |
| No version bump | None | C is not a release by itself; next release decided after C3 |

The package version and `CalculationMetadata` schema stay at `0.4.0` / `1.1`
for this workstream. A later numeric or policy change driven by a C finding
requires its own spec, golden/changelog entry and release decision.

## 10. Testing and evidence

### 10.1 Gate order

Narrow first:

```bash
composer validate:references
vendor/bin/phpunit --no-coverage --filter ValidationLedgerTest
vendor/bin/phpunit --no-coverage --filter IndependentReferenceTest
vendor/bin/phpunit --group arch
```

Full gates:

```bash
composer validate --strict
composer lint
composer cs
composer stan
composer test-unit
composer test
composer arch
composer ci
composer mutation
composer bench
cd docs_site && npm run build
```

Coverage floor stays at 95%; MSI at 85%; benchmark tripwires at 50 ms /
30,000 ms. New test-support code does not weaken any gate, and no baseline is
added to Infection.

### 10.2 Required tests

- **Ledger shape:** enum values, id grammar, unique ids, required fields,
  finite tolerances, fixture existence and digest match, source reference
  integrity, non-empty interpretation.
- **Non-vacuity:** each context has one independent family or documented gap;
  zero-vector harness run fails.
- **Comparison:** one valid and one invalid numeric vector per tolerance rule;
  first-failing-field and error reporting; policy-difference classification;
  skipped-with-ADR classification.
- **Legacy equality:** all existing `tests/Goldens/*.csv` files byte-identical;
  `PrayerGoldensTest`, `QiblaGoldensTest`, `MoonGoldensTest`,
  `HijriGoldensTest` unchanged and green.
- **Offline:** no `curl_`, `file_get_contents('http…')`, shell fetch or clock
  call in the test path; `composer ci` works with network disabled.
- **Architecture:** docblocks complete for new test-support classes; no new
  `src/` file or public API reference change.

## 11. Documentation and release work

- **Create `docs/validation.md`** (contributor): source eligibility, ledger
  schema, categories, tolerance rules, regeneration command, policy-difference
  ADR process, and how to read a validation report. Link to the design spec.
- **Create `docs/user/validation.md`** (published): what independent validation
  means, why pin parity is not enough, what is validated per context, how to
  read a disagreement, and the honest limitations/gaps. Link to
  `docs/user/applicability.md` and `docs/user/citations.md`.
- Add both pages to `docs/README.md` page map and the user page to
  `docs_site/astro.config.mjs`.
- Add an ADR template under `docs/artifacts/` or `docs/design/` for source and
  policy-difference decisions; no ADR content is invented by C1.
- Update `docs/citations.md` / `docs/user/citations.md` only when a new cited
  source is actually accepted; do not edit frozen version snapshots.
- Add a changelog entry and regenerate `docs/user/changelog.md` when C lands;
  never hand-edit the generated page.

## 12. Implementation sequence

### C1 — Ledger, vocabulary and harness

**Creates:** `tests/Goldens/Validation/` support classes,
`tests/Goldens/validation-ledger.json` (schema `1.0`, initially with sources
and documented gaps but no invented vectors), `tests/Goldens/ValidationLedgerTest.php`,
`tools/reference_validation.py` (fetch/check commands), `composer validate:references`.

**Modifies:** `composer.json` scripts only; `docs/README.md` page map for the
contributor validation page if created here.

**Exit gate:** ledger shape and offline gates green; non-vacuity enforced; no
existing golden changed; no source claimed without evidence.

### C2 — Independent reference families

**Creates:** reviewed source records and checked-in fixtures plus vectors for
Prayer, Qibla, Moon and Hijri; ADRs for policy differences and honest gaps.

**Exit gate:** at least one independent family per context (or ADR-backed
documented gap), all tolerances justified, categorized report green, no
network in CI.

### C3 — Documentation and closure

**Creates/modifies:** `docs/validation.md`, `docs/user/validation.md`,
`docs/README.md`, `docs_site/astro.config.mjs`, citations as needed,
`CHANGELOG.md`, generated `docs/user/changelog.md`.

**Exit gate:** docs build and API-reference gate green, full CI/mutation/bench
green, Release A validation gap closed. P0.4 and P2.6 remain separate small
follow-ups before declaring Release A formally complete.

## 13. Acceptance-criteria mapping

| Report P0.3 requirement | Where this spec satisfies it | Slice |
|---|---|---|
| Checked-in validation ledger, one row per family/vector set | §5, C1 | C1 |
| Source URL/publication, access date, version, licence, location/date, tolerance, interpretation | §4.2–4.4, §6 | C1/C2 |
| Separate pin-parity, reference, timetable, observation and announcement families | §4.1, §7 | C1/C2 |
| Offline CI; external retrieval in documented maintainer command | §3, §6.4, §10.1 | C1/C2 |
| First failing field, absolute/relative error, source category, policy difference | §7, §10.2 | C1/C2 |
| At least one independent family per public context, or documented gap | §3, §4.5, §10.2 | C2 |
| No global tolerance or aggregate pass rate | §5, §7 | C1 |

## 14. Risks and trade-offs

| Risk | Mitigation |
|---|---|
| "Independent" source secretly derived from the pinned port | Evidence field, derivation note, reviewer sign-off in ADR; default `false` |
| Licence violation from vendored data | SPDX/licence field; cite-only option; no raw vendoring without decision |
| Stale source or superseded edition | `version_or_date`, `accessed_on`, refresh review in regeneration command |
| Harness becomes vacuous | Per-context non-vacuity floors; zero-vector failure |
| Policy difference hidden by tolerance | Explicit ADR id and `policy_difference` status |
| Scope creep into new calculations | No `src/` change; no numeric re-pin; later findings need their own spec |
| Network dependency in CI | Fetch command separate from test command; offline gate test |

## 15. Deferred decisions

- Which concrete sources qualify per context — decided in C2 with evidence and
  ADRs, not guessed here.
- Whether an independent family is genuinely available for every context —
  documented gaps are acceptable with reasons; fake vectors are not.
- P0.4 architecture gap audit, P2.6 compatibility/deprecation policy and
  generated API inventory.
- Any numeric or policy change that a validation disagreement reveals.
- Release versioning for C — decided after C3.

## 16. Next step

The C1 implementation plan is
[`docs/plans/2026-12-01-reference-validation-c1-ledger.md`](../plans/2026-12-01-reference-validation-c1-ledger.md).
It starts with a failing ledger-shape/non-vacuity
test, then the minimal harness and `composer validate:references` script, then
the docs/changelog updates, and finishes with `composer ci`, `composer arch`,
`composer mutation` and `composer bench` evidence. C2 and C3 plans follow after
C1 proves the ledger shape.
