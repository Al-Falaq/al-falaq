# Releasing al-falaq

This is the authoritative runbook for cutting an al-falaq release. It is for
maintainers and coding agents, not library users: it is not published to the
docs site. `CONTRIBUTING.md` and `AGENTS.md` point here. If a detail here
conflicts with an older note in a design doc or a handoff, this file wins.

A release is deliberately boring: one version, one dated changelog section, one
docs snapshot, one tag, one published GitHub Release. Do not improvise steps,
and never snapshot or tag from an implementation PR.

## 1. Principles and constraints

- SemVer applies, and while the package is on `0.x` a minor release may change
  the public API. Readers must be able to consult `CHANGELOG.md`,
  `docs/user/migration.md` and `docs/user/compatibility.md` to upgrade safely.
- Payload contracts are versioned independently of the package version: wire
  keys and order (`PrayerSchedule::all()`, `QiblaResult`, `CrescentGeometry`,
  `HijriDate`), warning codes, status meanings and metadata schema `1.1` change
  only with an explicit version bump. Additive keys only — consumers ignore
  unknown keys.
- `CHANGELOG.md` is the single source of truth for release notes. The published
  changelog, the frozen per-version docs snapshot and the GitHub Release body
  are all generated from it. Never hand-edit a generated artifact.
- The runtime `require` stays `php`-only; no build step, no runtime Composer
  packages, no new warning codes, and no clock read or network I/O in `src/`.
- Never delete or repoint a published tag. Fix forward with a new patch release.

## 2. What to plan for a release

Budget work for these items before starting a release leg:

- **Version decision** — patch/minor per SemVer, and the matching
  `LibraryVersion::CURRENT` bump.
- **Release note draft** — user-visible changes should already be accumulating
  under `## [Unreleased]`; promote and edit them at freeze time (§5).
- **Verification window** — full CI matrix, benchmark tripwires, and the
  mutation gate whenever the release includes behavioural `src/` changes, even
  when they landed in PRs merged before the release PR (§4).
- **Docs freeze** — regenerate the published changelog, add the switcher
  entry, build and commit the generated version snapshot (§5–§6).
- **Publication** — tag, Windows gate, GitHub Release, Packagist pickup (§7).
- **Aftercare** — post-release verification, and a patch/hotfix path if a
  correction is needed (§8–§9).

## 3. Quick checklist

Copy this into the release PR or issue and tick it in order; every step links
to its detail section.

```text
[ ] 1. Choose X.Y.Z; bump LibraryVersion::CURRENT to exact X.Y.Z (no -dev)   (§4)
[ ] 2. composer ci green on all matrix legs; composer bench; mutation gate  (§4)
        whenever the release includes behavioural src/ changes — including
        changes merged into main before the release PR
[ ] 3. Convert ## [Unreleased] into a dated, structured release note         (§5)
[ ] 4. composer changelog; commit CHANGELOG.md + docs/user/changelog.md     (§5)
[ ] 5. composer release-notes -- X.Y.Z; review the exact GitHub body         (§5)
[ ] 6. Add vX.Y.Z to docs_site/versions.json; npm run build                 (§6)
[ ] 7. Commit snapshot + version JSON + versions.json; merge release PR      (§6)
        first, then tag the resulting main commit — also after a squash merge
[ ] 8. Push vX.Y.Z; pre-release.yml Windows gate, then publish the release  (§7)
[ ] 9. Verify switcher, published changelog, Packagist, install smoke test  (§8)
```

## 4. Pre-flight gates and version bump

1. Work from `main` with all intended PRs merged. There is no separate release
   branch; an implementation PR must not freeze docs or carry the tag.
2. Run `composer ci` locally: `lint`, `cs`, `stan`, `changelog:check`,
   `api-inventory:check`, `test` (95% coverage floor). The CI matrix runs
   lint/cs/stan once on PHP 8.4, then tests and bench on PHP 8.2/8.3/8.4 × UTC
   plus one `America/New_York` leg on 8.4. Every leg must be green.
3. Run `composer bench` — the enforced tripwires are loose (50 ms single-day,
   30,000 ms year); do not raise them in a release PR.
4. For a release that includes `src/` behaviour changes — whether in the
   release PR or in PRs merged into `main` before it — add the
   `release-readiness` label to the release PR so
   `.github/workflows/mutation.yml` runs its sharded Infection gate (MSI ≥ 85).
   Ordinary releases with no behavioural changes intentionally skip mutation.
5. Bump `LibraryVersion::CURRENT` in
   `src/SharedKernel/ValueObjects/LibraryVersion.php`. It is the only runtime
   version source: `X.Y.Z-dev` while work is in progress, exact `X.Y.Z` at the
   tag. No runtime Composer metadata is read. Include the bump in the release
   preparation, never in a feature PR.

## 5. Release notes: structure and preparation

### 5.1 Where notes live

`CHANGELOG.md` is canonical and follows
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and SemVer. Draft each
user-visible change in `## [Unreleased]` as it lands; never reconstruct a
release note from memory at tag time. At freeze, move those bullets into a new
`## [X.Y.Z] - TBD` section, then close it with the exact dated header (§5.3).
`docs/user/changelog.md` is generated by
`composer changelog`; the version snapshot and the GitHub Release body are
generated from that same section. Never hand-edit any generated page.

### 5.2 Required structure

```markdown
## [X.Y.Z] - YYYY-MM-DD

> **Headline — <kind>.** Who is affected, what changed, what to do. Link the
> issue/PR and credit reporters or contributors. Omit for routine releases.

### Added
- <user-visible outcome>. <what did not change>. ([#n](issue-url))
```

Copy only what applies. Optional categories follow in this exact order when
non-empty: `### Changed`, `### Deprecated`, `### Removed`, `### Fixed`,
`### Security`. Never copy placeholder text or inline notes into `CHANGELOG.md`
— a line like `### Changed # include only when non-empty` renders as a malformed
heading.

- The header must be a literal `## [X.Y.Z] - YYYY-MM-DD`; the date is the
  release date and matches the tag. `TBD` is a planning placeholder, never a
  shipped header. `## [Unreleased]` stays in place for the next cycle.
- Categories appear in the order above; omit empty ones. No other categories.
  `###` headings inside fenced code blocks are not categories. The extractor
  rejects a section whose only category-like heading is inside a code block,
  whose headings are unsupported or out of order, or whose version appears in
  more than one dated section.
- One coherent change per bullet, written as a user-visible outcome rather
  than an implementation detail. Link the issue or PR.
- New entries never use internal codenames as subjects (release letters,
  phase ids such as `P2.4`, milestone tags, or a PR number as the bullet's
  identity); name the shipped version and the user-visible outcome. A trailing
  PR link as provenance is fine.
- Every behaviour or API bullet ends with an explicit compatibility statement
  naming what did **not** change — signature, golden row, warning code, status
  meaning, metadata schema, `toArray()` shape, or runtime dependency. This is
  the established house style; readers rely on it to judge upgrade risk.
- A behaviour change, migration or milestone boundary gets the `> **Headline.**`
  blockquote: state the impact, give the exact upgrade recipe (for example the
  explicit `withFajrAngle(...)` alternative) or point to
  `docs/user/migration.md`, which is updated in the same PR. Credits go there
  with links.
- No HTML comments: `tools/sync_changelog.php` feeds the page to Starlight's
  MDX parser, which rejects `<!-- ... -->` at build time.

### 5.3 Preparation sequence

1. At freeze, create `## [X.Y.Z] - TBD`, move the `## [Unreleased]` bullets into
   it, then replace the placeholder with the exact dated header. Write the
   headline if needed, and audit every bullet for outcome wording, links,
   category placement, and the compatibility tail.
2. Run `composer changelog` to regenerate `docs/user/changelog.md`, then
   commit `CHANGELOG.md` and `docs/user/changelog.md` together **before**
   tagging. `composer changelog:check` and
   `php tools/sync_changelog.php --check` must pass.
3. Preview the exact GitHub body with `composer release-notes -- X.Y.Z` (or
   `php tools/release_notes.php X.Y.Z`). It extracts the dated section from
   `CHANGELOG.md` — including the headline and bullets — through the next
   `## [` heading. Verify it before the tag; after the tag, CI uses the same
   tool with `--notes-file`.
4. Remember that `docs/user/vX.Y.Z/changelog.md` will preserve this note in
   the frozen snapshot for that version.

## 6. Freezing the docs snapshot

The versioning plugin generates the snapshot — never copy `docs/user/*.md` by
hand. Hand-copied pages lack the `slug:` frontmatter the plugin injects, so
they build at the wrong route and the version switcher links 404.

1. Add the tag to `docs_site/versions.json` as
   `{ "slug": "vX.Y.Z", "label": "vX.Y.Z" }`.
2. Run `cd docs_site && npm run build`. The plugin copies the current docs into
   `docs/user/vX.Y.Z/`, injects the versioned `slug`, and writes
   `docs_site/src/content/versions/vX.Y.Z.json`.
3. Commit the generated snapshot, the version JSON and `versions.json` in the
   release PR. Merge that PR into `main` first, then tag the resulting `main`
   commit — never the unmerged PR head. The release gate refuses to publish if
   any generated file is missing or the tag is not an ancestor of `origin/main`.
4. To re-freeze an untagged version — after a review round, say — delete
   `docs/user/vX.Y.Z/` and `docs_site/src/content/versions/vX.Y.Z.json` and
   rebuild. The plugin skips any slug whose directory already exists. Never
   hand-edit a generated `docs/user/vX.Y.Z/` page: the next regeneration
   overwrites it.

## 7. Tag and publish

1. Merge the release PR into `main`, then create and push the `vX.Y.Z` tag on
   the resulting `main` commit — never on an unmerged release-PR head; after a
   squash merge, tag the new commit on `main`. The workflow can also be
   dispatched manually on that tag. The tag must carry the `v` prefix — an
   unprefixed tag never triggers the workflow — and suffixed tags are rejected
   by the version check.
2. `pre-release.yml` first runs the Windows gate: PHP 8.2/8.3/8.4 at UTC plus
   8.4 at `America/New_York`, `composer test`, `composer bench`, and a check
   that no runtime packages are locked. This proves PHP's bundled tzdata needs
   no OS tzdata.
3. Only after that gate passes does the `github-release` job run, and only on a
   tag. It validates, in order: the tag commit is an ancestor of `origin/main`;
   `php tools/sync_changelog.php --check`; the version is a plain `X.Y.Z`; the
   exact dated `## [X.Y.Z] - YYYY-MM-DD` header exists; the docs snapshot and
   version JSON exist; and `docs_site/versions.json` has the tag entry.
4. The job then extracts the curated section with
   `php tools/release_notes.php X.Y.Z --out "$RUNNER_TEMP/release-notes.md"`
   and creates the GitHub Release with `gh release create --verify-tag
   --notes-file ...`. The GitHub body is therefore the same structured note as
   the published changelog, not PR autogeneration. An existing release is
   left untouched.
5. Packagist picks up the tag automatically once the package is submitted
   (one-time setup); we ship no build artifact. Do not reintroduce a second
   tag-triggered workflow — `release.yml` is gone by design.

## 8. Post-release verification

- The version switcher lists `vX.Y.Z` and its pages load (the `slug:` frontmatter
  is present in the generated snapshot).
- `docs/user/changelog.md` shows the dated section with the headline and
  grouped bullets; `composer changelog:check` is green.
- The GitHub Release body matches `composer release-notes -- X.Y.Z` output.
- Packagist shows `X.Y.Z`, and a clean `composer require al-falaq/al-falaq:X.Y.Z`
  resolves with zero runtime dependencies.
- Announce the release with the headline and the migration note where relevant.

## 9. Hotfix and re-release

1. Branch from the published tag, cherry-pick the minimal fix, and add the
   change under `## [Unreleased]` using the same note structure.
2. Go through §4–§7 again for the new patch version; never edit, delete or
   repoint the old tag or its docs snapshot. The version switcher keeps every
   shipped version readable as it was.
3. If a release must be superseded, publish a newer patch that explains the
   correction in its headline. Do not remove the GitHub Release or the tag.

## 10. Cross-references

- Gates and CI layout: `AGENTS.md` (Development Workflow, Testing Instructions).
- Contribution rules: `CONTRIBUTING.md`.
- Changelog source and generator: `CHANGELOG.md`, `tools/sync_changelog.php`.
- Release-note extraction: `tools/release_notes.php`, `composer release-notes`.
- Publication gate: `.github/workflows/pre-release.yml`.
- Version semantics: `docs/user/compatibility.md`, `docs/user/migration.md`,
  `docs/design/2026-11-15-provenance-explainability-foundation.md` §11.4,
  `docs/design/2026-11-28-applicability-uncertainty-status.md` §12.3.
