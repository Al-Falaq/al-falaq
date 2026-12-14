# Release C PR 9 — Supply-Chain Hardening Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Establish signed/hashed release manifests, schema/range/digest verification, inert-data guarantees, rollback identities and SBOM/audit ownership for the optional data and adapter packages, while keeping the core adapter integrity-only.

**Architecture:** Core ships a reusable manifest schema, a verifier command and documentation; it never reads a signature, a file or the network. The package repositories own their manifests, signatures and CI checks. The three existing first-party repos are named explicitly: `al-falaq/hijri-data-saudi`, `al-falaq/locale`, `al-falaq/laravel`.

**Tech Stack:** PHP 8.2, JSON Schema-style manifest validation, SHA-256, Composer audit, GitHub Actions, SBOM generation in package repos.

---

## Sources and scope

- Delivery plan: `docs/artifacts/2026-12-14-release-c-pr-plan.md` (PR 9 row; existing-first-party-repositories table).
- Governing design: P3 spec §11, §14; report item 24; P1 §6 trust-boundary note.
- **Repository (core):** `al-falaq/al-falaq` — manifest schema document, verifier tool, docs. No `src/` change.
- **Repository (primary spill):** `al-falaq/hijri-data-saudi` — signed release manifest for `hijri.dataset.umm_al_qura.saudi.v1` / `uqu_saudi`, rollback identity, CC BY 4.0 NOTICE unchanged.
- **Repository (spill):** `al-falaq/locale` — source/license/owner attestation for seed and community packs.
- **Repository (spill):** `al-falaq/laravel` — dependency audit, SBOM, and proof its cache key is unchanged.
- **In scope:** manifest schema + verifier, package manifests and CI checks, SBOM/audit wiring, docs.
- **Out of scope:** changing dataset ids, digests, spans, converter behavior, warning codes, status meanings, golden rows, or core `MonthStartTableCalendar` (it stays integrity-only).

**Branches:** `impl/release-c-pr9-core` in core; `impl/release-c-pr9-supply-chain` in each of `al-falaq/hijri-data-saudi`, `al-falaq/locale`, `al-falaq/laravel`.

## Decisions this plan locks

1. A manifest carries `dataset_id`, `revision`, source id/URL/access date/snapshot, licence, effective date, span, generator command + pin, SHA-256 digest, `previous_revision`, and a release attestation reference.
2. Core verification is digest/consistency only; authenticity is verified in package CI or by the caller, never in `src/`.
3. A corrected dataset gets a new revision id; the old revision stays resolvable for reproducible historical results.
4. Data packages remain inert `final readonly` arrays; no executable author code and no autoload side effects.
5. Each optional package owns `composer audit` (or equivalent), SBOM publication and its own release tag.

---

## Task 1 (Repository: `al-falaq/al-falaq`): Core manifest schema and verifier

**Files:** `docs/schemas/alfalaq.release-attestation.schema.json`, `tools/verify_release_manifest.php`, `tests/Tools/ReleaseManifestTest.php`

- [ ] **Step 1: Write the failing test**

```php
<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Tools;

use PHPUnit\Framework\TestCase;

final class ReleaseManifestTest extends TestCase
{
    public function testVerifierAcceptsAConsistentManifest(): void
    {
        $manifest = [
            'dataset_id' => 'hijri.dataset.umm_al_qura.saudi.v1',
            'revision' => 1,
            'source' => ['url' => 'https://example.invalid/source', 'access_date' => '2026-11-20', 'snapshot' => 'abc123'],
            'license' => 'CC BY 4.0',
            'effective_date' => '2024-07-07',
            'span' => '1446-01..1450-12',
            'generator' => ['command' => 'composer regenerate', 'pin' => 'e508b5fe8df3ec49b06add215530abc93db21233'],
            'digest' => hash('sha256', "2024-07-07\n2024-08-07"),
            'values' => ['2024-07-07', '2024-08-07'],
            'previous_revision' => null,
            'attestation' => 'package-release-v1',
        ];

        $result = shell_exec('php tools/verify_release_manifest.php --stdin ' . escapeshellarg(base64_encode(json_encode($manifest, JSON_THROW_ON_ERROR))) . ' 2>&1');

        self::assertStringContainsString('manifest OK', (string) $result);
    }

    public function testVerifierRejectsDigestMismatch(): void
    {
        $manifest = ['dataset_id' => 'hijri.dataset.example.none.v1', 'revision' => 1, 'digest' => str_repeat('0', 64), 'values' => ['2024-01-01'], 'source' => [], 'license' => 'MIT', 'span' => 'x', 'effective_date' => '2024-01-01', 'generator' => [], 'previous_revision' => null, 'attestation' => 'x'];

        $result = shell_exec('php tools/verify_release_manifest.php --stdin ' . escapeshellarg(base64_encode(json_encode($manifest, JSON_THROW_ON_ERROR))) . ' 2>&1');

        self::assertStringContainsString('digest', (string) $result);
    }
}
```

- [ ] **Step 2: Implement the verifier**

```php
<?php

declare(strict_types=1);

// tools/verify_release_manifest.php
$raw = base64_decode($argv[2] ?? '', true);
$manifest = $raw === false ? null : json_decode($raw, true);

if (! is_array($manifest)) {
    fwrite(STDERR, "Invalid manifest JSON.\n");
    exit(1);
}

foreach (['dataset_id', 'revision', 'source', 'license', 'effective_date', 'span', 'generator', 'digest', 'values', 'attestation'] as $field) {
    if (! array_key_exists($field, $manifest)) {
        fwrite(STDERR, sprintf("Missing manifest field: %s\n", $field));
        exit(1);
    }
}

// Match hijri-data-saudi/tools/regenerate.php exactly: newline-JOINED values
// with NO trailing newline.
$canonical = implode("\n", $manifest['values']);
$actual = hash('sha256', $canonical);

if (! hash_equals((string) $manifest['digest'], $actual)) {
    fwrite(STDERR, sprintf("manifest digest mismatch: expected %s, computed %s\n", $manifest['digest'], $actual));
    exit(1);
}

echo "manifest OK\n";
```

- [ ] **Step 3: Run and commit**

```bash
vendor/bin/phpunit tests/Tools/ReleaseManifestTest.php --no-coverage
composer lint && composer stan
git add docs/schemas/alfalaq.release-attestation.schema.json tools/verify_release_manifest.php tests/Tools/ReleaseManifestTest.php
git commit -m "feat(supply-chain): add reusable release manifest verifier"
```

## Task 2 (Repository: `al-falaq/hijri-data-saudi`): Signed manifest and rollback identity

**Files:** `release-manifest.json`, `tools/regenerate.php`, `tools/verify_manifest.php` (create in this PR), `.github/workflows/ci.yml`, `NOTICE`

- [ ] **Step 1: Add the manifest** with the live facts: dataset id `hijri.dataset.umm_al_qura.saudi.v1`, `revision: 1`, digest `6503427365a108c823d3c024d2e5c7baf68d3ebf1432984b7543365dca58050b`, span `1446-01..1450-12`, effective `2024-07-07`, source KACST read `2026-11-20`, DOI snapshot `10.5281/zenodo.24380406`, upstream commit `e508b5fe8df3ec49b06add215530abc93db21233`, generator `composer regenerate`, licence CC BY 4.0, `previous_revision: null`, `attestation` referencing the signed GitHub Release tag. Include the required `values` array (all 61 ISO month starts in the same order as `src/Internal/SaudiStarts.php`) so the verifier can recompute the digest as `sha256(implode("\n", values))` — **no trailing newline**, matching `tools/regenerate.php`. Keep `NOTICE` attribution intact.
- [ ] **Step 2: Create the package-local verifier and wire verification into CI**

```yaml
- name: Verify release manifest
  run: php tools/verify_manifest.php release-manifest.json
```

Create `tools/verify_manifest.php` in this repo (it does not exist on `main`) with the same canonicalization as the core verifier:

```php
<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents($argv[1] ?? 'release-manifest.json'), true, 512, JSON_THROW_ON_ERROR);

foreach (['dataset_id', 'revision', 'source', 'license', 'effective_date', 'span', 'generator', 'digest', 'values', 'attestation'] as $field) {
    if (! array_key_exists($field, $manifest)) {
        fwrite(STDERR, sprintf("Missing manifest field: %s\n", $field));
        exit(1);
    }
}

$actual = hash('sha256', implode("\n", $manifest['values']));

if (! hash_equals((string) $manifest['digest'], $actual)) {
    fwrite(STDERR, sprintf("manifest digest mismatch: expected %s, computed %s\n", $manifest['digest'], $actual));
    exit(1);
}

echo "manifest OK\n";
```

It also asserts no class-like declaration exists in `src/` beyond the inert
table/adapter and that no autoload side effect reads a file or network.
- [ ] **Step 3: Publish an SBOM in the release workflow** and record a named owner for the dataset.
- [ ] **Step 4: Verify and commit** — `composer ci`; manifest verifier green; rollback identity recorded; no dataset id or digest changed.

## Task 3 (Repository: `al-falaq/locale`): Pack attestation

**Files:** `release-manifest.json`, `README.md`, `tools/verify_manifest.php` (create in this PR), `.github/workflows/ci.yml`

- [ ] **Step 1: Add a manifest** covering the MIT seed labels `en`/`ar`/`fa`: source = project-authored, licence MIT, owner = Al-Falaq maintainers, revision `1`, `values` = the canonical label-file lines, digest `sha256(implode("\n", values))` with no trailing newline, `previous_revision: null`. Create `tools/verify_manifest.php` in this repo using the same code as the `al-falaq/hijri-data-saudi` step above (it does not exist on `main`).
- [ ] **Step 2: Document community packs** — each pack must name source, MIT-compatible licence, reviewer/maintainer and effective date before acceptance; a missing field means the pack stays community-only and is not shipped.
- [ ] **Step 3: Verify** — `composer ci` including the `php -n` no-intl smoke test; manifest verifier green; SBOM/audit in package CI.

## Task 4 (Repository: `al-falaq/laravel`): Audit, SBOM and no cache weakening

**Files:** `.github/workflows/ci.yml`, `composer.json`, `DESIGN.md`, `tests/CacheTest.php`

- [ ] **Step 1: Assert the cache key is unchanged** — add a test that the key record still includes coordinates, year/month, complete `CalculationParameters::toArray()`, `LibraryVersion::CURRENT`, `CalculationMethod::SOURCE_VERSION`, package version and discriminator; a change to any one produces a new key.
- [ ] **Step 2: Add dependency audit and SBOM** to the existing `composer ci` (which already runs `composer audit`); publish the SBOM with the `0.2.0` tag.
- [ ] **Step 3: Document the owner** (al-falaq core team) and the supply-chain boundary in DESIGN.md; no framework type or `Astro\` import.
- [ ] **Step 4: Verify** — all four CI legs green; no signature changed.

## Task 5 (Core): Document the trust boundary

**Files:** `docs/supply-chain.md`, `docs/user/supply-chain.md`, `docs/README.md`, `docs_site/astro.config.mjs`, `CHANGELOG.md`

- [ ] **Step 1: Add contributor and published pages** stating: digest = integrity, not authenticity; core adapter never reads signature/network/file; verification lives in packages and CI; rollback identity is a new revision; each optional package owns audit/SBOM. Name `al-falaq/hijri-data-saudi`, `al-falaq/locale` and `al-falaq/laravel` by repository.
- [ ] **Step 2: Add the docs-map row, wire changelog, and run gates**

In the **same commit** that creates `docs/supply-chain.md` and
`docs/user/supply-chain.md`, add this row to `docs/README.md`:

```markdown
| [supply-chain.md](supply-chain.md) | release manifest format, trust boundary, rollback identity and SBOM/audit ownership | [user/supply-chain.md](user/supply-chain.md) |
```

Do not add the row earlier: `ArchDocsTest::testDocsMapLinksResolve` fails while
the target file is absent. Then:

```bash
(cd docs_site && npm run build)
composer changelog && composer changelog:check
composer lint && composer cs && composer stan && composer arch && composer test-unit && composer ci
git add docs/supply-chain.md docs/user/supply-chain.md docs/README.md docs_site/astro.config.mjs CHANGELOG.md docs/user/changelog.md
git commit -m "docs(supply-chain): publish trust boundary and docs-map row"
```

`composer validate:references` checks golden-source digests, not documentation
links; do not use it as the docs gate here.

- [ ] **Step 3: Reviewer pass** — `al-falaq-reviewer` over each repository's `origin/main...HEAD`; fix actionable findings.

## Exit checks

- [ ] Core `src/` unchanged; `MonthStartTableCalendar` still integrity-only.
- [ ] `al-falaq/hijri-data-saudi` manifest carries the real digest/span/source and a rollback predecessor; no dataset id rewritten.
- [ ] `al-falaq/locale` attests seed ownership and community-pack requirements.
- [ ] `al-falaq/laravel` cache key unchanged; audit/SBOM present.
- [ ] No warning code, status meaning, golden row or wire shape changed; docs map and changelog agree.
