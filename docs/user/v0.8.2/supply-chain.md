---
title: Supply Chain
description: What a package digest proves, where signature verification happens,
  how corrected datasets roll back, and which optional package owns audit and
  SBOM.
slug: v0.8.2/supply-chain
---

# Supply Chain

al-falaq's core calculations run offline with no runtime dependencies. Some
add-ons are separate packages — an official Hijri dataset, presentation labels
and a framework bridge — and each carries its own release manifest. This page
explains what those manifests prove and who is responsible for the rest.

## A digest proves integrity, not authenticity

A release manifest records a SHA-256 digest of its package's canonical values.
The digest checks that the bytes you received are the bytes the manifest
claims; it does not prove who published them, that the publisher is trustworthy,
or that an upstream source is authoritative. The core library only checks this
byte-for-byte integrity, and it reads no signature, no network resource and no
file while doing so.

Signature and publisher verification happens in each package's own CI or in
your deployment pipeline — never inside the core. Do not treat a matching digest
as proof of authenticity.

## Corrections are new revisions

A corrected dataset gets a **new revision**, not a rewrite of the old one.
`previous_revision` names its predecessor, and earlier revisions stay
resolvable so a result stored years ago can be reproduced. Dataset ids and
calendar keys are not renamed to hide a correction; a change of rule, source or
range takes a new identity. See [Compatibility and Deprecation Policy](../compatibility/).

## Who owns what

Each optional package owns its release manifest, dependency audit
(`composer audit` or equivalent), SBOM and release tag. The signed
attestations and tags referenced by the manifests are package-owned and
pending until each package publishes them; a digest alone proves integrity,
not authenticity. The core does not centralize these checks.

| Package | Repository | Responsibility |
|---|---|---|
| Official Saudi Hijri data | [al-falaq/hijri-data-saudi](https://github.com/Al-Falaq/hijri-data-saudi) | Release manifest and rollback revisions for the KACST 1446–1450 AH dataset (`uqu_saudi`), its CC BY 4.0 attribution, audit and SBOM; signed release attestation pending package tag. |
| Presentation labels | [al-falaq/locale](https://github.com/Al-Falaq/locale) | Source, licence and owner attestation for the `en`/`ar`/`fa` seed labels and the community-pack acceptance fields, audit and SBOM. |
| Laravel bridge | [al-falaq/laravel](https://github.com/Al-Falaq/laravel) | Dependency audit and SBOM, and proof its cache key is unchanged. |

The core ships a reusable manifest schema and verifier that these packages use;
it keeps no copy of their signatures, SBOMs or release tags.

## Where to read more

* [Independent Validation](../validation/) — what al-falaq counts as evidence for
  calculations, and where the evidence runs out.
* [Applicability](../applicability/) — the validity ranges and states recorded
  next to a stored result.
* [Calculation Metadata](../calculation-metadata/) — provenance and source ids in
  a result.
* [Framework Integration](../integration/) — the optional package inventory and
  plain wiring recipes.
