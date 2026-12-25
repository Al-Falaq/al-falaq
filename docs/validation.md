# Independent reference validation (contributor contract)

C1 added the checked-in ledger (`tests/Goldens/validation-ledger.json`), the
frozen source/tolerance/vector vocabulary and the offline comparison harness
under `tests/Goldens/Validation/`. C2 adds the evidence: one reviewed
independent reference family, checked-in fixtures and explicit no-source
findings for the contexts where no adequate source was accepted. Neither C1 nor
C2 changes calculation code, numeric output, warning codes, status meanings or
the public API. The published user page is owned by C3 — this page is the
maintainer/contributor contract.

Governing decisions: [independent reference validation design spec](design/2026-12-01-independent-reference-validation.md).
Evidence decisions: [C2 reference evidence ADR](artifacts/2026-12-01-reference-evidence-adr.md),
[Release D validation evidence ADR](artifacts/2026-12-21-release-d-validation-evidence-adr.md).
Historical C1 gaps: [validation gaps ADR](artifacts/2026-12-01-validation-gaps-adr.md).
Implementation plans: [C1](plans/2026-12-01-reference-validation-c1-ledger.md),
[C2](plans/2026-12-01-reference-validation-c2-families.md).

## Why pin parity is not independent validation

The existing `tests/Goldens/*.csv` files pin the numbers of the Python port used
as a regression reference. They detect drift between that port and this library;
they cannot detect a mistake that both implementations share. A vector labelled
`pin_parity` is regression protection only: `ValidationVector::isIndependentEvidence()`
is always false for it, and a context backed only by parity plus no gap fails the
non-vacuity gate. Never relabel a parity vector as independent evidence.

## Reference categories

| `ReferenceCategory` | Wire value | What it can support |
|---|---|---|
| `PIN_PARITY` | `pin_parity` | Drift protection against the pinned port; never independent evidence. |
| `REFERENCE_IMPLEMENTATION` | `reference_implementation` | A separately authored implementation, with its own derivation. |
| `PUBLISHED_TIMETABLE` | `published_timetable` | A published timetable with a named edition and stated zone. |
| `OBSERVATION_REPORT` | `observation_report` | A documented sighting/report, interpreted under its stated convention. |
| `AUTHORITY_ANNOUNCEMENT` | `authority_announcement` | An authority's policy fact (e.g. month start), not an astronomical measurement. |

All non-parity categories count only when the source is independent of the pin.

## Source eligibility and evidence

Every source row records `id`, `title`, `locator`, `version_or_date`,
`accessed_on`, `license` and `independent_of_pin`. Eligibility requires a
reviewed primary publication, authority issue, independent implementation or
documented observation with a stable id, version/date and access date. Set
`independent_of_pin = true` only with evidence that the source was neither
generated from nor derived from the pinned Python port. Prefer permissive or
public-domain licences; record an SPDX id where known. Do not fabricate an
"independent" source, and re-review a source when its edition or stated
validity is superseded.

The accepted Qibla source records SPDX `CC0-1.0`, verified from its Zenodo
record, and repeats a SHA-256 digest in its maintainer-only `fetch` descriptor.
The digest is verified before any bytes are written and re-verified offline by
both `composer validate:references` and `python3 tools/reference_validation.py
check`; the latter also checks that every curated CSV row is verbatim source
data and validates the descriptor shape without a connection.

## Tolerance rules and per-field interpretation

A tolerance has a `unit` (`minute`, `degree`, `arcminute`, `day`, `raw`), at
least one finite bound (`absolute`, `relative`) and a `rule`:

| Rule | Passes when |
|---|---|
| `abs_le` | absolute error ≤ absolute bound |
| `rel_le` | relative error ≤ relative bound |
| `abs_or_rel` | either bound is satisfied |

Errors are computed from the raw values — `absolute = |actual - expected|`,
`relative = absolute / |expected|` (0 when both are zero, `INF` when only the
expectation is zero) — and never rounded before the tolerance decision.
Justify each bound from source precision, rounding convention and input frame;
widening a bound to make a vector pass needs a new ledger revision and an ADR.
The frozen vocabulary has no length unit, so a metre-valued field keeps
`expected_unit: metre` and an interpretation note while its tolerance uses the
`raw` unit with a metre-denominated absolute bound.

Per-field interpretation follows the source, not a guessed convention:

- **Prayer:** UTC instants converted to wall-clock minutes using the source's
  stated zone; no IANA zone inferred from coordinates.
- **Qibla:** bearing in degrees and geodesic distance (the published test set
  uses metres, the public result uses kilometres); units are carried per vector
  by `expected_unit`/`tolerance.unit`, never inferred from the field name.
- **Moon:** geometry fields (altitude, ARCV, ARCL, lag, age) and criterion
  category/zone; a criterion is never compared to an "observed" boolean.
- **Hijri:** converted date strings against the published month-start table;
  a one-day disagreement is an authority policy fact, not a tolerance failure.

## Accepted families (C2)

| Context | Family | Source | Fields / tolerances |
|---|---|---|---|
| Qibla | `reference_implementation` | GeographicLib *Test set for geodesics*, Karney 2010, DOI `10.5281/zenodo.32156`, SPDX `CC0-1.0`, SHA-256 `31d376e…521` | `direction` `abs_le 1e-9 degree`; `distance_m` `abs_le 0.001` (`raw`, metres by interpretation) |

The fixture `tests/Goldens/validation/qibla_geodtest_inverse.csv` copies the
first eight published inverse rows verbatim. `IndependentReferenceTest` loads
the ledger, calls `KarneyInverse::inverse()` with explicit point pairs, compares
every field through the C1 comparator and renders the categorized report. This
is a documented deviation from design §8's "public service methods" wording:
`QiblaCalculator` always targets Makkah, so arbitrary published point pairs
cannot be expressed through it; the call exercises the geodesic seam the
vendored algorithm exposes, not the user-facing service's strategy wiring or
self-distance clamp. No clock or network I/O is involved — the fixture is read
from disk. The raw downloaded source is checked in as
`tests/Goldens/validation/GeodTest-short.dat.gz` with its verified digest; the
evidence ADR records the derivation.

## No-source findings (C2)

| Context | C2 status |
|---|---|
| Prayer | No independently authored, licence-clear published timetable with stable place/date/zone and per-marker times was accepted. Proprietary or dynamic tables cannot be vendored or archived with verified values; deriving times from the library's own methods would be circular. |
| Moon | No licence-clear, provenance-complete, machine-readable observed/negative crescent report set was accepted. Observation and criterion categories are convention-dependent and are never compared to an "observed" boolean. |
| Hijri | No archived authority month-start table with exact starts, explicit range and a redistribution decision was accepted. A published algorithm description is not a table of dates; deriving dates with our own implementation would be circular. |

Each is an ADR-backed `documented_gaps` row, reported separately and never
counted as a pass. No synthetic vector was created and no pin-parity vector was
relabelled. Future replacements need reviewed evidence and a new ledger
revision — see the [C2 evidence ADR](artifacts/2026-12-01-reference-evidence-adr.md).

## Release D advanced outputs (PR 8)

The four advanced contexts `p2.1.models`, `p2.2.moon`, `p2.3.qibla.magnetic`
and `p2.4.profiles` each have either an accepted independent vector or an
ADR-backed `documented_gaps` row; every Moon payload (`sky_position`,
`conjunction`, `moonset_diagnostics`, `series`, `observation_report`) has its
own vector or gap row with a `payload` field. No new independent source was
accepted in PR 8, so GeographicLib remains the only independent family and all
four advanced contexts take the honest no-source path. The CRAAG 2024 Algiers
tables admitted by the PR 6 profile ADR are an official publication with no
stated open-data licence and are therefore not vendored as a P0.3 source
fixture; their dated comparisons stay in
`tests/Prayer/CalculationProfileRevisionTest.php`.

Each new vector carries `bindings` with `model_version`, `input_assumptions`
and `applicability_status`, asserted against the frozen output facts in
`tests/Goldens/validation/release-d-outputs.json` (never clock-derived).
`input_assumptions` are verbatim producer-emitted values re-verified on every
run by `ReleaseDProducerFactsTest`; `model_version` and `applicability_status`
are curated from shipped metadata source ids and documented no-status payloads.
Pure geometry Moon payloads and the magnetic heading sibling emit no status
block by design; their applicability fact is `none` with the reason recorded in
the [Release D evidence ADR](artifacts/2026-12-21-release-d-validation-evidence-adr.md).

## Ledger JSON shape

Keys are snake_case; enums serialize to their wire values. The shipped ledger
has one source, two vectors and twelve no-source gaps (schema stays `1.0`),
including four Release D context gaps and five per-payload Moon gaps:

```json
{
  "schema_version": "1.0",
  "sources": [
    {
      "id": "geographiclib-geodtest-2010",
      "title": "...",
      "locator": "...",
      "version_or_date": "v1, published 2010-09-12",
      "accessed_on": "2026-12-01",
      "license": "CC0-1.0",
      "independent_of_pin": true,
      "fetch": {
        "url": "https://…",
        "sha256": "64-hex digest",
        "output": "tests/Goldens/validation/GeodTest-short.dat.gz",
        "licence_checked_on": "2026-12-01"
      }
    }
  ],
  "vectors": [
    {
      "id": "qibla.geodtest.direction",
      "context": "qibla",
      "output_field": "direction",
      "category": "reference_implementation",
      "source_id": "geographiclib-geodtest-2010",
      "location": "…",
      "observation_date": "2010-09-12",
      "input_frame": "caller_geometry",
      "expected_unit": "degree",
      "tolerance": {"unit": "degree", "absolute": 1e-9, "rule": "abs_le"},
      "interpretation": "…",
      "fixture_path": "tests/Goldens/validation/qibla_geodtest_inverse.csv",
      "policy_difference_adr": null
    }
  ],
  "documented_gaps": [
    { "context": "moon", "reason": "…", "adr": "docs/artifacts/2026-12-01-reference-evidence-adr.md" }
  ]
}
```

A vector row carries `id`, `context`, `output_field`, `category`, `source_id`,
`location`, `observation_date`, `input_frame`, `expected_unit`, `tolerance`,
`interpretation`, `fixture_path`, an optional `policy_difference_adr` and an
optional `bindings` object (`model_version`, `input_assumptions`,
`applicability_status`, optional `payload`). A `documented_gaps` row carries
`context`, `reason`, `adr` and an optional `payload` for Moon payload gaps. Each
context needs at least one independent family or one documented gap; a
zero-vector run fails.

## Offline gates and maintainer commands

- `composer validate:references` — PHP shape, path, provenance and non-vacuity
  gate; read-only and offline.
- `python3 tools/reference_validation.py check` — verifies the schema version,
  that every fixture/ADR path exists, that every present `fetch` descriptor is
  well formed and its checked-in source bytes match SHA-256, and that each
  designated CSV vector matches its own source's column projection verbatim
  (rejecting a designated vector whose source lacks verifiable bytes or a known
  projection). Standard library only, no PHP call, no network; safe in CI.
- `python3 tools/reference_validation.py help` — prints the command and fetch
  descriptor contract.
- `python3 tools/reference_validation.py fetch` — **maintainer command; never
  run it in CI.** Reads only source rows with a `fetch` descriptor, sends an
  explicit `User-Agent`, verifies SHA-256 before any write and never writes
  `tests/Goldens/*.csv`. All three descriptor minors from C1 review are covered
  here: `check()` validates descriptors offline, `fetch()` identifies itself,
  and the fixtures directory itself is rejected as an `output` target.

## ADR and policy-difference process

A legitimate disagreement — authority convention, local observation or a
different refraction assumption — is recorded with an ADR id and reported as
`policy_difference`, never folded into a tolerance. A `skipped_with_adr` finding
requires an ADR id. Widening a tolerance or accepting a new source also needs a
ledger revision and a decision record. The report prints deterministic counts
(`pass`, `fail`, `policy_difference`, `skipped_with_adr`), then one line per
finding with vector id, status, category, expected/actual, first failing field,
both errors and the explanation — no timestamps or host details.

`ValidationReporter::report()` is the frozen C1 shape. For real vectors,
`reportWithBindings()` adds caller-supplied `unit` and `tolerance` columns
(keyed by vector id) without changing the finding shape or the counts; an
unbound id renders `unit=- tolerance=-`. `IndependentReferenceTest` builds its
bindings from the checked-in vectors, so the report cannot invent provenance.
