# Validation evidence decisions (C2)

**Date:** 2026-12-01
**Status:** Accepted for C2. This ADR records the first reviewed independent
source and the explicit no-source findings for the other three contexts.
**Governing design:** [Independent Reference Validation](../design/2026-12-01-independent-reference-validation.md),
especially §§4–8 and 14. **Supersedes for evidence:** [C1 validation gaps](2026-12-01-validation-gaps-adr.md),
which records only that no source had been accepted at C1.

This is evidence work, not vocabulary work: the ledger stays schema `1.0`, no
existing golden CSV is re-pinned, and no calculation result, warning code,
status meaning or public API changes. No synthetic vector was created and no
`pin_parity` vector was relabelled as independent evidence.

## Accepted source — Qibla (GeographicLib geodesic test set)

- **Identity:** *Test set for geodesics*, Charles F. F. Karney (SRI
  International), published 2010-09-12 as Zenodo v1, DOI
  `10.5281/zenodo.32156`. Algorithm reference: C. F. F. Karney, *Algorithms for
  geodesics*, J. Geodesy 87(1), 43–55 (2013), DOI
  `10.1007/s00190-012-0578-z`.
- **Locator and licence:** Zenodo record `https://zenodo.org/records/32156`
  states **Creative Commons Zero v1.0 Universal (SPDX `CC0-1.0`)**, so a
  reviewed subset may be vendored. The checked-in distribution is the
  SourceForge `GeodTest-short.dat.gz` linked from the GeographicLib geodesic
  documentation (`https://geographiclib.sourceforge.io/C++/doc/geodesic.html#testgeod`);
  licence was checked on 2026-12-01 and recorded in the source row's
  `fetch.licence_checked_on`.
- **Integrity:** the maintainer command `python3 tools/reference_validation.py
  fetch` downloaded the source, verified SHA-256
  `31d376e8158f7af26277d887d7a1e7726e14d172db5a848a1730dd4886ab6121` before
  writing `tests/Goldens/validation/GeodTest-short.dat.gz`, and did not touch
  any `tests/Goldens/*.csv`. The digest is repeated in the ledger's `fetch`
  descriptor and is re-verified offline by both `composer validate:references`
  and `python3 tools/reference_validation.py check` before either gate reports
  OK. The curated CSV is additionally checked to be verbatim source columns.
- **Independence (`independent_of_pin = true`):** the test set is authored by
  Karney/GeographicLib and published in 2010, years before the pinned Python
  port (`py:a7baa8b…`). The pin's own geodesy test used GeographicLib output as
  its oracle; the direction of derivation is therefore *source → pin*, never
  *pin → source*. The source is not generated from, or derived from, the pinned
  port. The existing `tests/Astro/KarneyInverseTest.php` documents the same
  provenance for its Makkah city cases.
- **Fixture derivation:** `tests/Goldens/validation/qibla_geodtest_inverse.csv`
  contains the first eight lines of the decompressed source, columns 1, 2, 3,
  4, 5 and 7 copied verbatim (`lat1,lon1,azi1,lat2,lon2,s12_m`). No value is
  recomputed or rounded. For an inverse vector, point 1 is `(lat1, lon1)`,
  point 2 is `(lat2, lon2)`, the expected direction is the published `azi1`
  (degrees clockwise from north at point 1), and the expected distance is the
  published shortest-path `s12` in metres.
- **Tolerances:** `direction` uses `abs_le 1e-9 degree` and `distance_m` uses
  `abs_le 0.001` in the frozen `raw` unit. Both cover double-precision
  reproduction of digits the source publishes to ~1e-12 deg and ~1e-4 m; they
  are not policy differences and were not widened to make a vector pass. The
  frozen tolerance vocabulary has no length unit, so the metre meaning is
  carried by `expected_unit: metre` and the vector interpretation while the
  tolerance's `unit` stays `raw`.
- **Call path:** the published point pairs have arbitrary endpoints, but the
  public `QiblaCalculator` fixes its destination to Makkah, so the vectors are
  exercised through the stable `KarneyInverse::inverse()` mathematical seam —
  the same seam `tests/Astro/KarneyInverseTest.php` already checks against
  independently documented GeographicLib values. No private engine path is
  read, no clock is read, and no I/O occurs in the comparison path.

**Decision:** close the C1 Qibla gap. The two vectors are `reference_implementation`
and count toward P0.3's per-context independent-family requirement.

## No-source finding — Prayer

No independent published timetable was accepted. Sources considered fell into
three groups, each failing eligibility:

1. Proprietary or redistribution-restricted timetable services publish times
   only behind dynamic pages or apps with no licence to vendor exact values;
   citing a digest without a stable archived value set cannot support a
   checked-in vector.
2. Authority calculation-method descriptions state angles and conventions but
   not a dated table of per-marker wall-clock times with a stated zone and
   location.
3. Deriving expected times from this library's own methods, or from the pinned
   port, would be circular and would relabel parity as independence.

**Decision:** keep an ADR-backed no-source gap with a clearer reason. No prayer
vector is fabricated and no golden parity row is reclassified.

## No-source finding — Moon

No observed or negative crescent report set was accepted. Observation reports
are observer-, weather- and convention-dependent; the sources located were
either narrative (no machine-readable geometry or criterion zone), restricted
raw data, or criterion descriptions without provenance-complete observation
records. The design forbids comparing a criterion category to an "observed"
boolean, so an observation report could only be compared on geometry fields
and criterion zone — none was available with all required facts (licence,
date, location, per-field precision, interpretation).

**Decision:** keep an ADR-backed no-source gap with a clearer reason. No
synthetic visibility vector is created.

## No-source finding — Hijri

No published authority month-start table was accepted. Tables located were
either current-month-only and dynamically rendered, tertiary summaries without
exact archived month-by-month starts, or lacked a redistribution decision and
an explicit validity range. A published algorithm description (for example a
tabular-calendar rule) is not a table of dates: deriving expected dates with a
fresh implementation would be circular, and a one-day disagreement with an
authority is a `policy_difference` requiring its own ADR rather than a
tolerance widening.

**Decision:** keep an ADR-backed no-source gap with a clearer reason. No
authority announcement is presented as an astronomical truth and no vector is
fabricated.

## Resolution rule

A no-source finding is reported separately and never counts as a pass. A later
leg may replace any of the three gaps only with reviewed evidence — source
identity, licence, version/date, access date, derivation note and a stable
locator — checked into a new ledger revision and recorded in a new or amended
ADR. Widening a tolerance or accepting a new source needs the same treatment.
