# Independent reference validation (contributor contract)

C1 adds a checked-in ledger (`tests/Goldens/validation-ledger.json`) and an
offline comparison harness (`tests/Goldens/Validation/`). It establishes the
format and the gates; it does **not** certify an external source. The published
user page is owned by C3 — this page is the maintainer/contributor contract.

Governing decisions: [independent reference validation design spec](design/2026-12-01-independent-reference-validation.md).
Current evidence gaps: [validation gaps ADR](artifacts/2026-12-01-validation-gaps-adr.md).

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

Per-field interpretation follows the source, not a guessed convention:

- **Prayer:** UTC instants converted to wall-clock minutes using the source's
  stated zone; no IANA zone inferred from coordinates.
- **Qibla:** bearing in degrees and distance in km; a near-antipodal published
  reference point is reported as such, not used as a navigation value.
- **Moon:** geometry fields (altitude, ARCV, ARCL, lag, age) and criterion
  category/zone; a criterion is never compared to an "observed" boolean.
- **Hijri:** converted date strings against the published month-start table;
  a one-day disagreement is an authority policy fact, not a tolerance failure.

## Ledger JSON shape

Keys are snake_case; enums serialize to their wire values. `sources` and
`vectors` are empty in C1, with four ADR-backed gaps:

```json
{
  "schema_version": "1.0",
  "sources": [],
  "vectors": [],
  "documented_gaps": [
    { "context": "moon", "reason": "...", "adr": "docs/artifacts/2026-12-01-validation-gaps-adr.md" }
  ]
}
```

A source row carries the identity fields above plus an optional maintainer-only
`fetch` descriptor. A vector row carries `id`, `context`, `output_field`,
`category`, `source_id`, `location`, `observation_date`, `input_frame`,
`expected_unit`, `tolerance`, `interpretation`, `fixture_path` and an optional
`policy_difference_adr`. Each context needs at least one independent family or
one documented gap; a zero-vector run fails.

## Offline gates and maintainer commands

- `composer validate:references` — PHP shape, path, provenance and non-vacuity
  gate; read-only and offline.
- `python3 tools/reference_validation.py check` — verifies the schema version
  and that every fixture/ADR path exists. Standard library only, no PHP call,
  no network; safe in CI.
- `python3 tools/reference_validation.py help` — prints the command and fetch
  descriptor contract.
- `python3 tools/reference_validation.py fetch` — **maintainer command; never
  run it in CI.** With C1's empty `sources` list it prints `no configured
  sources` and exits 0 without a connection. A future source must declare a
  `fetch` descriptor with `url` (https), `sha256` (64 hex digits), `output`
  (under `tests/Goldens/validation/`) and `licence_checked_on` (YYYY-MM-DD) to
  permit a download; the digest is verified before any write. The tool never
  writes `tests/Goldens/*.csv`.

## ADR and policy-difference process

A legitimate disagreement — authority convention, local observation or a
different refraction assumption — is recorded with an ADR id and reported as
`policy_difference`, never folded into a tolerance. A `skipped_with_adr` finding
requires an ADR id. Widening a tolerance or accepting a new source also needs a
ledger revision and a decision record. The report prints deterministic counts
(`pass`, `fail`, `policy_difference`, `skipped_with_adr`), then one line per
finding with vector id, status, category, expected/actual, first failing field,
both errors and the explanation — no timestamps or host details.

## Honest C1 gaps

| Context | C1 status |
|---|---|
| Prayer | No independent published timetable reviewed; C2 must add one with source, licence and tolerance. |
| Qibla | The Karney inverse case is a candidate only; its source record has not been audited. |
| Moon | No observed/negative crescent report set accepted; C2 must add one or document why none is available. |
| Hijri | No published authority month-start table accepted; C2 must add one with source, licence and range. |

These gaps are recorded in the [validation gaps ADR](artifacts/2026-12-01-validation-gaps-adr.md)
and reported separately; none counts as a pass.
