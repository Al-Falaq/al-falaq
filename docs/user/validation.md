---
title: Independent Validation
description: How al-falaq checks its calculations against evidence outside the pinned implementation, and where the evidence runs out.
---

# Independent Validation

A golden test can tell you that this library still agrees with the Python port
it was derived from. It cannot tell you whether both are wrong in the same way.
Independent validation compares results against evidence authored outside that
lineage — a separately written implementation, a published table, an
observation report, or an authority's announcement. Pin parity is regression
protection, not independent evidence.

## What counts as evidence

Four kinds of source can carry independent evidence: a separately authored
reference implementation, a published timetable with a named edition and zone,
a documented observation report, and an authority announcement of a policy
fact. Each vector must state its source, licence, date, tolerance and how to
interpret it. A `pin_parity` vector never counts, however many rows it has.

## Accepted family: Qibla

The one accepted independent family compares our ellipsoidal Qibla geodesy with
Karney's published *Test set for geodesics* (Zenodo v1, 2010-09-12, DOI
`10.5281/zenodo.32156`, licence `CC0-1.0`). A reviewed subset is checked in with
a verified SHA-256 digest, and two inverse vectors compare direction to
1e-9 degree and distance to 0.001 m through the same geodesic seam the library
already uses. The test set predates the pinned port and the derivation runs
from the published source to the pin, never the other way around.

## Honest gaps

### Prayer

No independent published timetable was accepted. Timetables that were found are
either licence-restricted or dynamically rendered, method descriptions state
angles rather than dated per-marker times, and deriving expected times from our
own methods would be circular.

### Moon

No observation report was accepted. Sighting reports are observer-, weather-
and convention-dependent; the available sources were narrative, restricted, or
lacked the geometry and provenance needed to compare a criterion result.

### Hijri

No published authority month-start table was accepted. Sources were current-
month-only, tertiary summaries without archived month-by-month starts, or
lacked a redistribution decision and validity range. A one-day disagreement
with an authority is a policy difference, not a tolerance to widen.

## Why the gaps stay visible

A no-source finding is reported separately and never counts as a pass. A later
leg may replace a gap only with reviewed evidence — source identity, licence,
version and access date, derivation note and a stable locator — recorded in a
new ledger revision and ADR. Widening a tolerance needs the same treatment.

## Read more

- [Contributor validation contract](https://github.com/Al-Falaq/al-falaq/blob/main/docs/validation.md)
- [Checked-in validation ledger](https://github.com/Al-Falaq/al-falaq/blob/main/tests/Goldens/validation-ledger.json)
- [C2 reference evidence ADR](https://github.com/Al-Falaq/al-falaq/blob/main/docs/artifacts/2026-12-01-reference-evidence-adr.md)
- [C1 validation gaps ADR](https://github.com/Al-Falaq/al-falaq/blob/main/docs/artifacts/2026-12-01-validation-gaps-adr.md)
- [Independent validation design spec](https://github.com/Al-Falaq/al-falaq/blob/main/docs/design/2026-12-01-independent-reference-validation.md)
- [Citations](citations/)
