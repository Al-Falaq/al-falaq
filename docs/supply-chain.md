# Supply chain and release trust boundary (contributor contract)

The core library is deliberately integrity-only. It ships one reusable manifest
schema, a verifier command and this contract; it never reads a signature, a file
or the network. Signature checking, dependency audit and SBOM publication belong
to the optional first-party packages and their CI. The published summary is
[user/supply-chain.md](user/supply-chain.md) — this page is the maintainer and
contributor contract.

Governing decision: [P3 ecosystem delivery spec](design/2026-12-14-p3-ecosystem-delivery-and-adoption.md),
report item 24 (supply chain). Implementation:
[PR 9 plan](plans/2026-12-14-release-c-pr9-supply-chain.md). Decisions 1–5 below
are frozen by that plan.

> The package-side work is proposed in open PRs in those repositories. This
> page states the contract each repository owns; it does not claim that a
> signed release or SBOM already exists for any package.

## What the core ships

Two core artifacts are reusable by every optional package:

- [`alfalaq.release.attestation.schema.json`](schemas/alfalaq.release.attestation.schema.json)
  — the package-neutral manifest schema (id `alfalaq.release.attestation`,
  version `1.0`), with checked-in
  [valid](schemas/alfalaq.release.attestation.valid.json) and
  [invalid](schemas/alfalaq.release.attestation.invalid.json) fixtures.
- `tools/verify_release_manifest.php` — a command that accepts a manifest as an
  in-memory payload (`--stdin <base64-json>`), checks the required fields and
  compares the digest, then prints `manifest OK`. It reads no file, no network
  resource, no signature and no clock, and it lives outside `src/`.

`src/` is unchanged by this work. `Hijri\Strategies\MonthStartTableCalendar`
stays **integrity-only**: it validates the supplied table's digest at
construction and raises `HijriDataException` on mismatch, but it neither verifies
a publisher signature nor treats a digest match as proof of authority.

## Manifest fields (decision 1)

The schema is canonical; the list below is the human-readable contract. Required
fields:

| Field | Contract |
|---|---|
| `dataset_id` | Namespaced, versioned package identity (for example `hijri.dataset.umm_al_qura.saudi.v1` or `locale.seed.en-ar-fa.v1`). Immutable. |
| `revision` | Positive integer. A corrected dataset gets a **new** revision, never a silent rewrite. |
| `source` | Upstream identity: `url` and `access_date` are always recorded; `id`, `snapshot`, `kind` and `owner` are optional because project-authored packs have no external id or immutable snapshot. |
| `license` | SPDX-style licence id or licence label for the values. |
| `effective_date` | Date from which the values apply. |
| `span` | Coverage in the package's own notation (`1446-01..1450-12` for a Hijri table, a language/domain list for a label pack). |
| `generator` | Reproduction recipe: `command` and a 40-hex `pin` (the pinned upstream commit). |
| `digest` | Lowercase 64-hex SHA-256 of the canonical `values` (integrity only — see below). |
| `values` | Non-empty ordered list of canonical strings whose bytes the digest covers: ISO dates for a Hijri table, exact label-file lines for a locale pack. |
| `attestation` | Reference to the signed release attestation published by the package repository. |

Optional field: `previous_revision` — a nullable positive integer naming the
predecessor revision (`null` for the first revision). Unknown keys are additive
and consumers must ignore them, consistent with the
[compatibility policy](user/compatibility.md).

## Digest: integrity, not authenticity

The digest is `sha256(implode("\n", values))` — values newline-**joined**, with
**no trailing newline** — exactly as the data packages' regeneration tools
compute it. `hash_equals()` compares it to the manifest claim. This proves that
the bytes received are the bytes the manifest claims; it does **not** prove who
wrote the manifest, that the publisher is trustworthy, or that an upstream
source is authoritative.

Authenticity is verified elsewhere: by signature/publisher checks in package CI
or by the caller. Never describe a digest match as an authenticity or authority
check, and never infer a new warning code or status meaning from it.

## Trust boundary (decisions 2 and 4)

- The core adapter reads only the manifest payload it is handed. No signature
  read, no network call, no file read, no clock read, and no verification code in
  `src/`.
- Optional data packages stay inert `final readonly` arrays: no executable
  author code and no autoload side effect that reads a file or the network. A
  package-local verifier performs the digest check; package CI wires it in.
- Callers who need authenticity verify the package's signed release attestation
  themselves or rely on their own deployment pipeline. The core cannot do this
  for them and does not claim to.

## Rollback identity (decision 3)

A corrected dataset receives a new `revision`; the old revision stays
resolvable so historical results remain reproducible. `previous_revision`
records the predecessor. Dataset ids (`hijri.dataset.umm_al_qura.saudi.v1`),
calendar keys (`uqu_saudi`) and published digests are never silently rewritten;
a correction is a new, separately attested revision.

## Ownership by repository (decision 5)

Each optional package owns its own `composer audit` (or equivalent), SBOM
publication and release tag. The core centralizes none of these.

| Repository | Owns |
|---|---|
| [`al-falaq/hijri-data-saudi`](https://github.com/Al-Falaq/hijri-data-saudi) | The release manifest and rollback identities (signed release attestation pending the package tag) for the KACST Umm al-Qura dataset (`hijri.dataset.umm_al_qura.saudi.v1`, calendar key `uqu_saudi`, span 1446–1450 AH), its package-local digest verifier and CI check, its named dataset owner, SBOM/audit, and the CC BY 4.0 `NOTICE` attribution (unchanged). |
| [`al-falaq/locale`](https://github.com/Al-Falaq/locale) | Source, licence and owner attestation for the MIT `en`/`ar`/`fa` seed packs, the community-pack acceptance fields (source, MIT-compatible licence, reviewer/maintainer, effective date), its package-local digest verifier and CI check, and its own SBOM/audit including the `php -n` no-`intl` smoke test. |
| [`al-falaq/laravel`](https://github.com/Al-Falaq/laravel) | Dependency audit and SBOM published with its own tag, a test that its cache key record is unchanged, and the bridge's supply-boundary documentation. It may depend on the core and a framework; no framework type or `Astro\` import crosses into core `src/`. |
| [`al-falaq/geomagnetic-kernel`](https://github.com/Al-Falaq/geomagnetic-kernel) | Its own audit, SBOM and `1.0.0` tag for the shared numerical kernel; it owns no coefficients, model identity or release attestation for any model. |
| [`al-falaq/magnetic-wmm2025`](https://github.com/Al-Falaq/magnetic-wmm2025) | Its own audit, SBOM and tag, the pinned coefficient source/digest verification (`composer verify-coefficients`), admission record and conformance run for the WMM2025 reference provider. |
| `Al-Falaq/magnetic-wmmhr2025`, `Al-Falaq/magnetic-igrf14` | Reserved and intentionally deferred: no package, manifest, attestation, SBOM or tag exists to own yet. Each future admission creates its own ownership row only with its eight-field record. |
| [`al-falaq/magnetic-declination`](https://github.com/Al-Falaq/magnetic-declination) | Retired preview: abandoned/delisted, superseded by `magnetic-wmm2025`. Its immutable `v0.1.0` tag and source manifest stay for audit only; no new attestation or SBOM is published for it. |

The core's shared schema and verifier are the only cross-package artifact; each
package keeps its own manifest, attestation and release tag.

## Geomagnetic compatibility evidence

Which exact core/kernel/model commit combinations were actually tested — and
which were not — is recorded in the dated
[geomagnetism compatibility matrix](artifacts/2026-12-28-geomagnetism-compatibility-matrix.md).
That internal record is the release gate for the separate stable-tag actions
(core `1.0.0` via `RELEASING.md`, kernel and model packages via their own
runbooks); the published summary in [user/compatibility.md](user/compatibility.md)
does not link back to it. A digest or CI run cited there never transfers to an
untested combination, and package ownership above is never read as evidence
that a combination was tested.

## Related contracts (links, not duplicates)

- [applicability.md](applicability.md) — validity ranges, extrapolation states
  and decision kinds for computed results.
- [validation.md](validation.md) — what counts as independent evidence and
  where it runs out (a source review, not a release-signature check).
- [user/compatibility.md](user/compatibility.md) — independent identities and
  versioning rules for package, schema, profile and dataset ids.
- [user/integration.md](user/integration.md) — the package inventory and plain
  wiring recipes.
