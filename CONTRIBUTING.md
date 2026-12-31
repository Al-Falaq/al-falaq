# Contributing

Thanks for helping improve al-falaq. The library is offline, stateless, and has
no runtime dependencies beyond PHP 8.2+; contributions must keep that promise.

## Setup

```bash
composer install
composer ci
```

`composer.json` pins the platform to PHP 8.2.0 so the lock file stays
installable on PHP 8.2, 8.3, and 8.4. Do not resolve the lock on a newer PHP
without that pin. Run `composer validate --strict` before committing.

## Rules

- `composer ci` must be green: `lint + cs + stan + changelog:check +
  api-inventory:check + test` (95% coverage ratchet; never lower the floor).
- `composer arch` enforces architecture, inline docblocks, layering, API
  reference and docs-map rules (`#[Group('arch')]`). New pages under `docs/`
  need a `docs/README.md` map row in the same commit.
- `src/` uses `declare(strict_types=1)`, PER style, and PHPStan max + strict
  rules; one class per file, `final readonly` value objects, no `Util/`
  namespace, no `*Error` exception names, no clock read, no I/O, no network.
  `src/Astro/` is `@internal`; userland must not import it (the stable
  `SolarDayEngine` / `MeanSolarCalculator` wiring exception is documented).
  The runtime `require` stays `php`-only.
- Public API = `src/{SharedKernel,Prayer,Qibla,Geomagnetism,Moon,Hijri}/{Contracts,Enums,ValueObjects,Services}`
  + documented `*Exception`s. When adding a public class, schema, profile,
  source id or dataset id, flip its `reserved` row to `shipped` in
  `tools/generate_api_inventory.php` and regenerate
  `docs/artifacts/public-api-inventory.json` in the **same commit**;
  `composer api-inventory:check` must pass. External namespaces
  (`AlFalaq\Locale\*`, `AlFalaq\Magnetic\*`, etc.) stay `reserved`/`external`
  in the core inventory by design; `AlFalaq\Magnetic\*` never flips to `shipped`.
- Every numeric golden vector cites Meeus page+ed. or Takwim URL+date +
  `PYTHON_PIN`. Update `docs/prayer.md` + goldens when behavior intentionally
  diverges (code wins, doc follows).
- The independent validation ledger is `tests/Goldens/validation-ledger.json`
  (schema `1.0`), checked offline by `composer validate:references` and
  `python3 tools/reference_validation.py check`. Never relabel a `pin_parity`
  vector as independent evidence or widen a tolerance without a ledger
  revision and ADR; record ADR-backed no-source findings honestly.
- Adding a jurisprudence profile requires a filled eight-field record in
  `docs/governance/profile-decision-record.md` (primary source, dated
  interpretation, scope, alternatives/dissent, vectors, domain reviewer
  independent of al-falaq + maintainer, migration note). No new
  `CalculationMethod` case; caller adjustments always win. Validate with
  `php tools/validate_governance_records.php`.
- Generated pages (`docs/user/changelog.md`, `docs/user/vX.Y.Z/**`) are never
  hand-edited: regenerate `docs/user/changelog.md` with `composer changelog`,
  and freeze version snapshots with the docs-site build per `RELEASING.md` §6.
  `docs/` is the contributor tree and links to `docs/user/` rather than
  restating user-facing facts; do not link to unpublished `docs/governance/`
  pages from `docs/user/`.

## Mutation gate

Mutation testing is **label-gated in CI**, not a local prerequisite for every
PR. For a PR touching `src/`, `tests/`, `tools/`, `infection.json.dist`,
`phpunit.xml`, `composer.json`, or `composer.lock`, add the
`release-readiness` label after your reviewer pass. CI then runs sharded
Infection per `src/` context (`Astro`, `Geomagnetism`, `Hijri`, `Moon`,
`Prayer`, `Qibla`, `SharedKernel`) with an MSI ≥ 85 aggregate gate. Ordinary PRs get a skipped
mutation check; do not force-run `composer mutation` locally on ordinary PRs,
and do not add a `push` trigger or a second tag-triggered workflow.
`composer.json` sets `config.process-timeout: 0` so the script survives
Composer's 300-second default process timeout.

## Useful scripts

`composer ci` is the canonical gate. Individual commands: `composer lint`,
`composer cs` (`cs-fix` writes), `composer stan`, `composer test-unit`,
`composer test` (coverage ratchet), `composer arch`,
`composer api-inventory:check`, `composer validate:references`,
`python3 tools/reference_validation.py check`, `composer validate --strict`,
`composer changelog`, `composer changelog:check`, `composer bench --budget`,
`composer goldens`, and `composer release-notes -- X.Y.Z` (preview the GitHub
Release body).

## Review and CI

Every PR gets a read-only `al-falaq-reviewer` pass over `origin/main...HEAD`;
resolve actionable findings before merge. CI (`.github/workflows/test.yml`,
ubuntu-only) runs lint/cs/stan once on PHP 8.4, then tests and the benchmark
tripwire on PHP 8.2/8.3/8.4 × UTC plus one `America/New_York` leg on 8.4.
Docs-site dependencies are audit-gated in `.github/workflows/docs.yml`. GitHub
Actions are pinned to full commit SHAs with a `# vX.Y.Z` comment — keep the
comment when bumping by hand so Dependabot can track it.

The Windows gate and GitHub Release live in `.github/workflows/pre-release.yml`
(manual dispatch + `v*` tags); `release.yml` is gone by design — do not
reintroduce a second tag-triggered workflow.

## Releasing

Releases follow [`RELEASING.md`](RELEASING.md) — the authoritative runbook for
version bumps, curated notes, docs snapshots, tagging and publication. Follow
it in order: the tag is created only after the release PR merges, never on an
unmerged PR head; never hand-copy or hand-edit generated docs, and never edit,
delete or repoint a published tag or its snapshot (fix post-tag issues with a
new patch version per §9).
