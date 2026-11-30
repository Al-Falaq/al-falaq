# Contributing

## Setup

```bash
composer install
composer ci
```

## Rules

- `composer ci` must be green (`lint + cs + stan + test`).
- Every numeric golden vector cites Meeus page+ed. or Takwim URL+date + `PYTHON_PIN`.
- Public API = `src/{SharedKernel,Prayer,Qibla,Moon,Hijri}/{Contracts,Enums,ValueObjects,Services}` + documented `*Exception`s. `Astro` is `@internal`.
- One class per file, `final readonly` VOs, no `Util/` namespace, no `*Error` names.
- Update `docs/prayer.md` + goldens when behavior intentionally diverges (code wins, doc follows).

## Mutation gate

`composer mutation` runs the full Infection suite (2,378 mutants, about 10
minutes on a developer laptop — hardware-dependent). The repository sets
`config.process-timeout: 0` in `composer.json` so the script is not killed by
Composer's default 300-second process timeout; CI sets the same value through
`COMPOSER_PROCESS_TIMEOUT`. Run it before opening a pull request that changes
`src/` behaviour.

## Useful scripts

`composer ci` is the canonical gate. Individual commands: `composer lint`,
`composer cs` (`cs-fix` writes), `composer stan`, `composer test-unit`,
`composer test` (coverage ratchet), `composer arch`, `composer bench`,
`composer goldens`, and `composer changelog`.

## Freezing docs for a release

The versioning plugin generates the snapshot — never copy `docs/user/*.md` by hand.
Hand-copied pages lack the `slug:` frontmatter the plugin injects, so they build at the
wrong route and the version switcher links 404.

1. Update `CHANGELOG.md` (including the exact dated `## [X.Y.Z] - YYYY-MM-DD`
   header), run `composer changelog`, and commit both files before tagging.
2. Add the tag to `docs_site/versions.json` (`{ "slug": "vX.Y.Z", "label": "vX.Y.Z" }`).
3. Run the build; the plugin copies the current docs into `docs/user/vX.Y.Z/`,
   injects the versioned `slug`, and writes `docs_site/src/content/versions/vX.Y.Z.json`:
   `cd docs_site && npm run build`.
4. Commit the generated snapshot, the version JSON, and `versions.json`, then tag.

The plugin only regenerates a version whose directory is *missing* (`checkForNewVersion`
skips any slug already present under `docs/user/`). So to re-freeze a version you have
not tagged yet — after a review round, say — delete `docs/user/vX.Y.Z/` and
`docs_site/src/content/versions/vX.Y.Z.json` and rebuild. Never hand-edit a generated
`docs/user/vX.Y.Z/` page: the next regeneration overwrites it, and its `slug:` frontmatter
is what routes the page under the version prefix.

`.github/workflows/pre-release.yml` refuses to publish a release whose docs snapshot,
version JSON, or `versions.json` entry is missing, and only runs after the Windows gate
passes, so the released docs always reach the version switcher.
