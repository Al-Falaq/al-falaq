---
title: Compatibility and Deprecation Policy
description: What is public API, which changes are breaking, how schemas and data identities version, and how long deprecated APIs remain available.
---

# Compatibility and Deprecation Policy

al-falaq follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html) for
the Composer package. The rules below explain what that covers, which
identities version independently, and how a stored result can be reproduced
years later. The authoritative design decisions live in the frozen
[P1](https://github.com/Al-Falaq/al-falaq/blob/main/docs/design/2026-12-04-p1-global-support-and-interoperability.md)
and [P2](https://github.com/Al-Falaq/al-falaq/blob/main/docs/design/2026-12-04-p2-astronomical-capability-and-compatibility.md)
specifications; the checked-in
[public API inventory](https://github.com/Al-Falaq/al-falaq/blob/main/docs/artifacts/public-api-inventory.json)
is the machine-readable register.

## What is public API

Public API is the documented surface under `AlFalaq\AlFalaq\SharedKernel`,
`Prayer`, `Qibla`, `Geomagnetism`, `Moon`, and `Hijri`: class names, method signatures, enum
cases, exception guarantees, and documented calculation semantics. The API
reference page is the human-readable map; the generated inventory records every
public class and method automatically, and the arch gate rejects a public class
that is absent from the reference page.

`AlFalaq\AlFalaq\Astro\` is `@internal`. The stable wiring seam is the
`SolarDayEngine` port, its `SolarTime` return value, and the `MeanSolarCalculator`
adapter used for explicit wiring; a custom engine must return `SolarTime`.
No other `Astro` symbol is public. An `Astro` symbol can be promoted
only by a **major** release with an ADR explaining the source, stability, and
migration path. `Hijri\Data\` generated tables are internal data classes.

## SemVer rules

| Change | Classification |
|---|---|
| New class, method, enum case, optional parameter, or new wire key | **Minor** — additive; consumers must ignore unknown keys |
| Deprecation notice with a migration note, behaviour unchanged | **Minor** |
| Removal, signature incompatibility, renamed enum case or wire key, changed unit or meaning, preset default change | **Major** |
| Bug fix that changes numeric output | Compatible API, but requires evidence, changed golden review, and a changelog entry |

A public API is deprecated for **at least one minor release** and has a
migration note before removal. Deprecation never changes behaviour silently and
never opts a caller into an unspecified method or authority.

## Independent identities

Package version, wire schema version, profile id, dataset id, and model
revision are separate identities:

- `metadata.schema_version` is currently `1.1`. Additive payload keys bump the
  payload schema minor; removal, rename, unit, or meaning change bumps it major.
  The wrapper's `envelope_version` (`1.0`) and each payload's `schema_version`
  are different things and are never inferred from the Composer version.
- Profile ids (`prayer.profile.<namespace>.<name>.v<int>`) and dataset ids
  (`hijri.dataset.<family>.<authority-or-none>.v<int>`) are immutable. A changed
  rule, source, or range gets a **new** id or revision, never a silent rewrite.
  Legacy enum aliases (`prayer.profile.legacy.<enum value>`) keep their
  byte-for-byte default compatibility.
- Model and ΔT revisions are named, versioned, and carry their validity range.
  Generated data artifacts carry SHA-256 digests and a source manifest; a digest
  proves integrity against the package's own claim, not authenticity, so
  release signing and source verification belong to the supply-chain policy.
- Calendar key `uqu` stays `uqu` and remains a generated table. It is never
  renamed to imply official authority status.

## Forward declarations for planned work

The reserved ids in the API inventory are design-time facts. When they ship:

- New classes in reserved namespaces (`AlFalaq\Locale\*`,
  `AlFalaq\Data\Hijri\*`, `AlFalaq\Export\*`, `AlFalaq\Cli\*`,
  `AlFalaq\Bridge\*`), new schema ids, profile revisions, dataset revisions
  and the facade are **additive minor** changes. The P1
  local-context/locale types (`LocalDateContext`, `LocalWallTime`,
  `LocalTimeDisambiguation`, `LocaleId`) and the P1 formatter/data packages
  already shipped in `0.6.0`; they are no longer planned work.
- `AlFalaq\Magnetic\*` is **permanently external** and is deliberately excluded
  from the forward declarations above: it stays `reserved`/`external` in the
  core inventory forever and never flips to `shipped`. Geomagnetic models live
  in separately versioned packages behind `Geomagnetism\Contracts\GeomagneticModel`;
  the retired `al-falaq/magnetic-declination` preview is delisted.
- Consumers must ignore unknown keys and unknown statuses they do not
  understand; the library never invents a new warning code or status meaning
  without an ADR.
- Renaming or removing a reserved identity is **major** and requires an ADR.
  A reserved row flips from `reserved` to `shipped` in the same commit that adds
  its class or schema.
- A new `CalculationMethod` enum case is not the route to a regional rule: use a
  profile revision. A profile without a source or indistinguishable from an
  existing preset stays an extension recipe.

## PHP support and release discipline

The core supports PHP 8.2, 8.3, and 8.4. `composer.json` pins
`config.platform.php` to `8.2.0` so the lock stays installable across the whole
matrix. No runtime Composer dependency is permitted in the core; adapters,
formatters, data packages, and CLIs are separately versioned packages with
their own support policy.

Corrected goldens are announced in the changelog with the source decision and
an ADR when policy meaning changes. The published changelog page is generated
by `composer changelog` and checked by `composer changelog:check`; it is never
hand-edited.

## Verifying this contract

The inventory is generated by one command and checked in CI:

```bash
php tools/generate_api_inventory.php --out docs/artifacts/public-api-inventory.json
composer api-inventory:check
composer arch
```

The inventory records classes (including per-method classification fields),
versioned schema ids, and reserved identifiers with their register-assigned
status. The API reference page remains hand-authored for usage guidance and is
checked against the inventory for completeness.
