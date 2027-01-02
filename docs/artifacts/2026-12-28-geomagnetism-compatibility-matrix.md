# Geomagnetism compatibility matrix

- **Date:** 2027-01-02
- **Status:** internal release-readiness record. This matrix creates no tag
  and no GitHub Release; it is the evidence record that authorizes the
  separate release actions described below.
- **Authority:** [ADR v2](../governance/magnetic-model-placement-and-extension-adr.md)
  (`governance.adr.magnetic-model-placement-and-extension.v2`) and the
  [design spec](../design/2026-12-28-geomagnetism-contract-and-model-placement.md)
  §5-§8. Normative public API copy lives in
  [2026-12-28-geomagnetism-api-design-review.md](2026-12-28-geomagnetism-api-design-review.md);
  this matrix does not restate it.
- **User-facing summary:** [Compatibility and Deprecation Policy](../user/compatibility.md).
  Shared compatibility facts (PHP floor, deferred-repository status, retired
  preview pointer) live on that page; this internal record links to it, and
  no published `docs/user/` page links back to this artifact.

## Honesty rule

Section A records **only combinations that were actually executed**, with the
exact commit SHAs and CI runs that produced each row. A CI run or SHA is never
attributed to an untested combination. In particular, the kernel HEAD and the
six production siblings below were **not** all tested against the core `1.0.0`
release-candidate commit, and this matrix does not claim otherwise.

Section B is **reservation evidence only** (dated read-only `gh api`
observations). It is not tested compatibility.

## A. Tested compatibility evidence

### A.1 Core, kernel and WMM2025 release-candidate combinations

| Combination actually tested | Exact commits | CI run | PHP legs | Result |
|---|---|---|---|---|
| Core alone | `al-falaq/al-falaq` `979c4b24b78bbda9bbd7c8265ceae01dd5386fdb` (main, PR 2 merge) | [`test` run 52975723121](https://github.com/Al-Falaq/al-falaq/actions/runs/52975723121) | 8.2 / 8.3 / 8.4 (UTC) plus 8.4 (America/New_York) | success |
| Kernel alone, commit pinned by the WMM2025 CI below | `al-falaq/geomagnetic-kernel` `faf469682c4fbbbfde43e2eed586589ab250d0ef` | [`test` run 53187829126](https://github.com/Al-Falaq/geomagnetic-kernel/actions/runs/53187829126) | 8.2 / 8.3 / 8.4 | success |
| Kernel alone, current main (doc-only delta `faf4696..9d276ec`: 159 insertions, 0 deletions, in `DESIGN.md`/`README.md` and docblocks) | `al-falaq/geomagnetic-kernel` `9d276ecccc0ffe17f7b96b7642d061389eeef8df` | [`test` run 53225141901](https://github.com/Al-Falaq/geomagnetic-kernel/actions/runs/53225141901) | 8.2 / 8.3 / 8.4 | success |
| WMM2025 provider with core and kernel pinned by CI-only path repositories (declared versions `1.0.0`/`1.0.0` in `.github/workflows/test.yml` at that commit) | `al-falaq/magnetic-wmm2025` `81cf1a475279e9bb9acfe832daac86d68e6df7a6` + core `979c4b24b78bbda9bbd7c8265ceae01dd5386fdb` + kernel `faf469682c4fbbbfde43e2eed586589ab250d0ef` | [`test` run 53220286258](https://github.com/Al-Falaq/magnetic-wmm2025/actions/runs/53220286258) | 8.2 / 8.3 / 8.4 | success |

Kernel `9d276ec` was **not** the kernel commit in the WMM2025 combination
above; the `faf4696..9d276ec` delta is insertion-only documentation and
docblocks, and `9d276ec` is recorded only as tested standalone in its own CI
run. No combination with kernel `9d276ec` inside `magnetic-wmm2025` is claimed.

Declared constraints verified by the rows above:

- Core `al-falaq/al-falaq` at `979c4b2`: runtime `require` is `php >=8.2`
  only. The `1.0.0` contract is the unreleased breaking contract from PR 2;
  no stable `1.0.0` tag exists yet at the date of this matrix.
- Kernel at `faf4696` and `9d276ec`: runtime `require` is `php >=8.2` only;
  `al-falaq/al-falaq` is a `require-dev` dependency declared as `^1.0.0` for
  the conformance suite.
- WMM2025 at `81cf1a4`: declares `al-falaq/al-falaq: ^1.0.0` and
  `al-falaq/geomagnetic-kernel: ^1.0.0`, resolved in CI only through the
  commit-pinned CI path repositories named above, because neither `1.0.0`
  tag exists yet.

### A.2 Six production siblings (still on the core `^0.8.0` line)

Each row is that package's own `main` HEAD, its declared core constraint in
`composer.json` at that HEAD, and the CI run executed for that HEAD. **None
of these six packages was tested against core candidate `979c4b2`**; they
remain on the `^0.8.0` line, and adopting core `^1.0.0` is a separate
post-tag follow-up in each package, outside this PR. Only `al-falaq/laravel`
commits a `composer.lock` at its listed HEAD (resolving `al-falaq/al-falaq` to
`v0.8.2`); the other five gitignore `/composer.lock`, so no committed lock
resolution is claimed for them — their rows evidence only the declared
constraint above and the cited CI run for that HEAD.

| Package | HEAD commit | Declared core constraint | CI run for that HEAD | Result |
|---|---|---|---|---|
| `al-falaq/laravel` | `1bb868ea50be38f75223c291366fe9da1b5b57cd` | `^0.8.0` | [`ci` run 52218202265](https://github.com/Al-Falaq/laravel/actions/runs/52218202265) | **failure** — all `Tests` jobs and coverage/mutation jobs succeeded; the `Quality gates` job failed. Recorded as observed, not as a green row. |
| `al-falaq/cli` | `28f9cc588d000d3ce584f236f333c3709b993165` | `^0.8.0 \|\| dev-main@dev` | [`ci` run 52070716278](https://github.com/Al-Falaq/cli/actions/runs/52070716278) | success |
| `al-falaq/locale` | `52abd8cbf35eed930e01b32863ec50e942d0842c` | `^0.8.0 \|\| dev-main@dev` | [`test` run 52070767352](https://github.com/Al-Falaq/locale/actions/runs/52070767352) | success |
| `al-falaq/hijri-data-saudi` | `edaec4bb300514ab083a8f6651054189fdad9df8` | `^0.8.0 \|\| dev-main@dev` | [`test` run 52070743813](https://github.com/Al-Falaq/hijri-data-saudi/actions/runs/52070743813) | success |
| `al-falaq/ics-export` | `50dcff3195b8b89b6da46f69fb1fc73fd9af494a` | `^0.8.0` | [`ci` run 52070797296](https://github.com/Al-Falaq/ics-export/actions/runs/52070797296) | success |
| `al-falaq/timetable-export` | `0cfee826b5848ed5b6c341973dbaa886a7c309c3` | `^0.8.0` | [`ci` run 52070811046](https://github.com/Al-Falaq/timetable-export/actions/runs/52070811046) | success |

### A.3 Retired preview (historical row, not a tested provider)

| Package | Commit / tag | Declared constraint | CI run | State |
|---|---|---|---|---|
| `al-falaq/magnetic-declination` | tag `v0.1.0` → `d6345da307accd4e93da538a7e39800b465f4d96`; main HEAD `a7b2c29aff8dc6ccf7232d40159d53bfe6f95518` (two docs commits after the tag) | `al-falaq/al-falaq: ^0.8.0` over the superseded v1 `ProvidesMagneticDeclination` seam | [`test` run 51908719891](https://github.com/Al-Falaq/magnetic-declination/actions/runs/51908719891) success at the tagged commit `d6345da`; [`test` run 51911666086](https://github.com/Al-Falaq/magnetic-declination/actions/runs/51911666086) success at HEAD `a7b2c29` | Retired research preview: abandoned/delisted in PR 5, synthetic example only, never a real provider. The `v0.1.0` tag and its commit remain immutable for audit. |

## B. Reserved-repository observations (2027-01-02, read-only `gh api`)

Reservation evidence only — **not** tested compatibility. Observed with
`gh api repos/Al-Falaq/<repo>`, `gh api repos/Al-Falaq/<repo>/contents` and
`gh api repos/Al-Falaq/<repo>/git/trees/main?recursive=1` on 2027-01-02.

| Repository | Observed `size` | Default branch | Content observed | Tags / releases |
|---|---|---|---|---|
| `Al-Falaq/magnetic-wmm2025` | `1124` | `main` | Full package tree (`composer.json`, `src/`, `data/`, `docs/`, `tests/`, `tools/`, workflows). HEAD `81cf1a475279e9bb9acfe832daac86d68e6df7a6`. | none (0 tags, 0 releases) |
| `Al-Falaq/magnetic-wmmhr2025` | `19` | `main` | **Reserved / intentionally deferred.** HEAD `b349b4cf60d7532987ec2b968a9efa7f3fecf1ec`. Entire recursive tree: `.codegraph/.gitignore`, `.entire/.gitignore`, `.entire/agent-guide.md`, `.entire/settings.json`, `.opencode/plugin/entire.ts`, `AGENTS.md`. No `composer.json`, `src/`, `data/`, `docs/`, `tests/`, `tools/`, admission record, vectors or release. | none (0 tags, 0 releases) |
| `Al-Falaq/magnetic-igrf14` | `19` | `main` | **Reserved / intentionally deferred.** HEAD `a4f03d78bad421d0071047dc43a0ea4f07e18e52`. Entire recursive tree: `.codegraph/.gitignore`, `.entire/.gitignore`, `.entire/agent-guide.md`, `.entire/settings.json`, `.opencode/plugin/entire.ts`, `AGENTS.md`. No `composer.json`, `src/`, `data/`, `docs/`, `tests/`, `tools/`, admission record, vectors or release. | none (0 tags, 0 releases) |

The plan originally expected `size: 0` for empty placeholders. Both deferred
repositories report `size: 19` because they were initialized with agent
workflow metadata (`.entire/agent-guide.md`, `.codegraph/.gitignore`,
`.opencode/plugin/entire.ts`, `AGENTS.md`). Verification above is therefore
content-based: the exact tree contents show only that pre-existing workflow
initialization, with no package, coefficients, admission record, vectors,
tag or release. The initialization commits were not reverted and no admission
was performed. Any future admission of `magnetic-wmmhr2025` or
`magnetic-igrf14` requires its own eight-field record and sign-off.

## Release gate statement

Tagging follows the tested evidence above, in a separate release action
outside PR 5: core `1.0.0` via [`RELEASING.md`](../../RELEASING.md), then
`al-falaq/geomagnetic-kernel` `1.0.0` and `al-falaq/magnetic-wmm2025` via
their own package release runbooks, and only then normal `^1.0.0` install
verification without path repositories. No tag or GitHub Release is created
by this matrix. Core `require` stays `php`-only and `AlFalaq\Magnetic\*`
stays `reserved`/`external`. See the
[user-facing compatibility summary](../user/compatibility.md).
