# Release B — P1.6 canonical schemas and serializers readiness

**Status:** Design-ready for PR 5; P1 remains deferred in the current `0.5.0`
project status until Release B is approved. This brief settles readiness only;
it does not authorize code.
**Sequence:** PR 5 of 9 in
`docs/artifacts/2026-12-05-release-b-pr-plan.md`.
**Design:** §9, §11, §13 and §14 of
`docs/design/2026-12-04-p1-global-support-and-interoperability.md`.
**Decision record:** §3 of
`docs/artifacts/2026-12-05-release-b-design-gate-adr.md`.

## 1. User and policy problem

Consumers in other languages need a versioned, stable wire contract for every
public result, including status and warning encoding. A schema change must be
classifiable as additive or breaking without changing PHP semantics.

## 2. Current seam

`PrayerSchedule::toArray()` and the Release A outcome envelopes already have
stable shapes; the other public values are typed PHP-only. There is no schema
id, JSON Schema directory or cross-language contract test. Inventory every
public output before designing anything new.

## 3. Boundary and package decision

Core only: `SchemaId` in `SharedKernel\ValueObjects`, `SerializesToSchema` in
`SharedKernel\Contracts`, `SchemaSerializer` in `SharedKernel\Services`. JSON
Schema documents live under `docs/schemas/` with a `docs/README.md` map row.
No runtime dependency and no internal engine object serialized.

## 4. Compatibility plan

`toArray()` remains the canonical *payload* serializer; the wrapper is opt-in
and adds no payload key. Design-spec §9 fixes schema ids and first versions.
Wrapper `1.0`, payload versions (`1.0` for every §9 payload) and nested metadata
`1.1` are three independent namespaces; `alfalaq.metadata` `1.1` is the nested
metadata envelope, not a payload version. The wrapper id `alfalaq.schema-envelope`
(`1.0`) is itself a registered §9 id. Existing `toArray()` shapes — notably
the prayer shape in `docs/integrations.md` — stay byte-for-byte unchanged.
Additive key: minor bump; removal, rename, unit or meaning change: major bump
plus ADR.

## 5. Evidence plan

The evidence is the frozen identifier register in design-spec §9/§11 and the
P2.6 inventory artifact `docs/artifacts/public-api-inventory.json`, regenerated
with its prescribed command. No external source; schema documents and fixtures
are checked in and CI-checked offline.

## 6. Verification plan

Narrow first: JSON Schema validation of valid/invalid fixtures, round-trip
tests where lossless, a contract test executing `docs/integrations.md`
examples, `composer lint`, `composer test-unit`, `composer cs`, `composer
stan`, `composer arch`, `composer changelog:check`, `composer validate --strict`,
and `composer api-inventory:check` after flipping this PR's core-scope reserved
rows — `SchemaId`, `SerializesToSchema`, `SchemaSerializer`, every §9 schema id
(including `alfalaq.schema-envelope`, `alfalaq.local_context`, `alfalaq.profile`,
`alfalaq.formatted_labels` and `alfalaq.hijri.calendar_manifest`), the wrapper
keys `schema_key.envelope`, `schema_key.envelope_version`, `schema_key.schema`,
`schema_key.schema_version`, `schema_key.data`, `schema_key.display`, and the
manifest keys `manifest_key.dataset_id`, `manifest_key.effective_date`,
`manifest_key.revision` — to `shipped` with a `shipped_in` version in
`tools/generate_api_inventory.php` and regenerating
`docs/artifacts/public-api-inventory.json` in the same commit; `composer arch`
only asserts the documented↔discovered and reserved-status rules. This PR also
extends `ArchApiReferenceTest` to require API-reference coverage for **every**
shipped identity, including non-class rows, since `api-inventory:check` only
compares the generated artifact. Then `composer ci`. No golden changes expected.

## 7. Documentation and release work

Add the `docs/schemas/` files and their map row, update the API reference and
published integration page, write a migration note, update `CHANGELOG.md` and
regenerate the published changelog. A schema change always carries a
compatibility classification and changelog entry.

## Acceptance fixtures

All reserved schema ids from §9 — including the `alfalaq.schema-envelope` (`1.0`)
wrapper id — have documents and valid/invalid fixtures; ISO 8601 UTC strings,
explicit units, nullable fields present with `null`, locale-neutral enum keys and
no internal class names on the wire; the wrapper `display` block appears only
when a `LocalDateContext` was supplied, emits `zone`, `local_date` and `rollover`
together, and never appears inside a payload.
