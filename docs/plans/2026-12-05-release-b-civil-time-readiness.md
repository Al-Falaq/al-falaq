# Release B — P1.2 civil time and rollover readiness

**Status:** Ready for implementation PR 2. This brief settles readiness only;
it does not authorize code.
**Sequence:** PR 2 of 9 in
`docs/artifacts/2026-12-05-release-b-pr-plan.md`.
**Design:** §5, §11, §13 and §14 of
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`.
**Decision record:** §1 of
`docs/artifacts/2026-12-05-release-b-design-gate-adr.md`.

## 1. User and policy problem

Host applications need safe local civil dates across DST gaps and folds,
dateline crossings and non-hour zones, plus an explicit Hijri day-rollover
policy. Midnight, sunset and Fajr rollover are three legitimate answers; the
caller chooses through `DayRollover`, never the library.

## 2. Current seam

`PrayerSchedule` stores UTC and `PrayerSchedule::forZone()` renders a zone;
`GregorianToHijriConverter` already accepts a caller-zone civil date and an
explicit `changeAtSunset` frame using the Maghrib path. Trace these before
adding anything: the work is an edge value-object layer over the existing UTC
discipline, not a new astronomy path.

## 3. Boundary and package decision

Zero-dependency core: `SharedKernel\ValueObjects` (`LocalDateContext`,
`LocalWallTime`), `SharedKernel\Enums` (`DayRollover`,
`LocalTimeDisambiguation`). No tzdb data, no I/O, no clock read, no zone inferred
from `Coordinates`. `forZone()` stays representation-only.

## 4. Compatibility plan

All additions are opt-in and additive; reserved ids come from design-spec §11.
`CivilDate` stays 1900–2100. No signature, return type, exception, warning code,
status meaning, golden row, `toArray()` key or metadata schema `1.1` changes.
Default `MIDNIGHT` rollover preserves current behavior; default disambiguation
is `REJECT`.

## 5. Evidence plan

IANA zone behavior through `DateTimeZone`, checked in as offline fixtures: New
York spring/fall DST, Lord Howe (half-hour), Kathmandu (quarter-hour),
UTC+14/UTC−12 dateline, a historical offset change, and the 1900/2100 edges. No
external retrieval in tests.

## 6. Verification plan

Narrow first: boundary tests for gap/fold/rollover/dateline, `composer arch`
(new public types in the generated inventory), `composer test-unit`, `composer
cs`, `composer stan`, `composer changelog:check`; then `composer ci` with the
95% coverage ratchet. Mutation when the new disambiguation path is introduced.
No golden changes are expected; any drift needs a before/after comparison and
changelog entry.

## 7. Documentation and release work

Update the contributor civil-time note and the published integration page, the
API reference, the migration note, `CHANGELOG.md` and the generated published
changelog via `composer changelog`. No new top-level contributor page is needed
unless the design spec is amended.

## Acceptance fixtures

DST gap rejected by default and resolved by `EARLIER`/`LATER`; fold resolved
deterministically; sunset and Fajr rollover require explicit inputs; a zone is
never inferred from coordinates; `forZone()` provably does not recompute
astronomy; all six fixture families pass offline.
