# Release B — P1.2 civil time and rollover readiness

**Status:** Design-ready for PR 2; P1 remains deferred in the current `0.5.0`
project status until Release B is approved. This brief settles readiness only;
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

Narrow first: boundary tests for gap/fold/rollover/dateline, `composer lint`,
`composer test-unit`, `composer cs`, `composer stan`, `composer arch`,
`composer changelog:check`, `composer validate --strict`, and
`composer api-inventory:check` after flipping this PR's core-scope reserved
rows — `LocalDateContext`, `LocalWallTime`, `LocalTimeDisambiguation`,
`DayRollover`, plus the separately registered enum values
`day_rollover.midnight`, `day_rollover.sunset`, `day_rollover.fajr`,
`local_time_disambiguation.reject`, `local_time_disambiguation.earlier` and
`local_time_disambiguation.later` — to `shipped` with a `shipped_in` version in
`tools/generate_api_inventory.php` and regenerating
`docs/artifacts/public-api-inventory.json` in the same commit. The
`alfalaq.local_context` schema id stays `reserved` until PR 5 ships the
serializer. `composer arch` only asserts the documented↔discovered and
reserved-status rules. Then `composer ci` with the 95% coverage ratchet. Mutation when the new
disambiguation path is introduced.
No golden changes are expected; any drift needs a before/after comparison and
changelog entry.

## 7. Documentation and release work

Update the civil-time section of `docs/hijri.md` and the published
`docs/user/timezone.md` page, the API reference (adding the newly shipped types
in the same commit as the inventory flip), the migration note, `CHANGELOG.md`
and the generated published changelog via `composer changelog`. No new top-level
contributor page is needed unless the design spec is amended.

## Acceptance fixtures

DST gap rejected by default and resolved by `EARLIER`/`LATER`; fold resolved
deterministically; a sunset frame at the `GregorianToHijriConverter` boundary
requires explicit coordinates and parameters (this is the shipped
`convertWithMetadata()` rule, not a facade fixture); `FAJR` rollover requires
explicit today/tomorrow `PrayerSchedule`s through
`GregorianToHijriConverter::convertAtFajr()` — that entry point is **out of PR 2
scope** and belongs to the later Hijri-converter/facade workstream, which must
add it before this fixture can run; a zone is never inferred from
coordinates; `forZone()` provably does not recompute astronomy; all six fixture
families pass offline. The facade sunset/rollover fixture belongs to the
Release C facade workstream (P1.5), not to PR 2.
