# Validation evidence gaps (C1)

**Date:** 2026-12-01
**Status:** Accepted for C1 only; each gap must be resolved or restated in C2.

This ADR records why the C1 validation ledger contains four `documented_gaps`
entries and no vectors or sources. C1 establishes the ledger format, the
offline shape gate and the comparison harness; it does **not** certify any
external source as independent. The existing golden CSVs remain pin-parity
regression protection and are not counted as independent evidence.

Governing design: [Independent Reference Validation](../design/2026-12-01-independent-reference-validation.md).

## Prayer

No independent published timetable has been reviewed and accepted in C1; C2
must add one with source, licence and tolerance. A pin-parity vector cannot
close this gap.

## Qibla

The existing Karney inverse test is a candidate but its source record has not
been audited in C1; C2 must record or replace it with reviewed provenance
before counting it as an independent family.

## Moon

No observed/negative crescent report set has been accepted in C1; C2 must add
one or document why none is available. An observation must be recorded with
its provenance and interpretation, not converted into an astronomical truth.

## Hijri

No published authority month-start table has been accepted in C1; C2 must add
one with source, licence and range. Authority announcements are policy facts
and must be reported as such.

## Resolution rule

For every context above, C2 must replace the gap with a reviewed source and
checked-in vectors carrying source identity, licence, date, unit, tolerance
and interpretation — or record an explicit no-source finding with its own ADR.
A gap is reported separately and never counts as a pass.
