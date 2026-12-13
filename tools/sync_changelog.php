<?php

declare(strict_types=1);

// Single-source the published changelog: CHANGELOG.md is canonical, the
// Starlight page is generated from its release sections. Usage:
//   php tools/sync_changelog.php          # write docs/user/changelog.md
//   php tools/sync_changelog.php --check  # fail if the page is stale
$root = dirname(__DIR__);
$sourcePath = $root . '/CHANGELOG.md';
$targetPath = $root . '/docs/user/changelog.md';
$argv = $argv ?? [];
$check = in_array('--check', $argv, true);

$source = file_get_contents($sourcePath);

if ($source === false) {
    fwrite(STDERR, "sync_changelog: cannot read {$sourcePath}.\n");
    exit(1);
}

$source = str_replace(["\r\n", "\r"], "\n", $source);
$releaseStart = strpos($source, '## [');

if ($releaseStart === false) {
    fwrite(STDERR, "sync_changelog: {$sourcePath} has no '## [' release heading.\n");
    exit(1);
}

$releases = rtrim(substr($source, $releaseStart));

// `## [1.0.0] - TBD` is a planning placeholder, not a published release.
// Keep Unreleased and every dated release; drop TBD sections.
$sections = preg_split('/(?=^## \[)/m', $releases, -1, PREG_SPLIT_NO_EMPTY);

if ($sections === false) {
    fwrite(STDERR, "sync_changelog: cannot split {$sourcePath} into release sections.\n");
    exit(1);
}

$sections = array_values(array_filter(
    $sections,
    static fn(string $section): bool => preg_match('/^## \[[^\]]+\] - TBD\b/', $section) !== 1,
));
$releases = implode('', $sections);

if (! str_contains($releases, '## [Unreleased]') || substr_count($releases, '## [') < 2) {
    fwrite(STDERR, "sync_changelog: {$sourcePath} must contain Unreleased plus at least one dated release.\n");
    exit(1);
}

// The published page must not contain HTML comments: starlight-versions
// re-parses every page as MDX when freezing a release, and remark-mdx rejects
// `<!-- -->` with a hard build error.
$frontmatter = <<<'MD'
---
title: Changelog
description: Release history for al-falaq — what shipped, what changed, what to do.
---

# Changelog

All notable changes to this project are documented here, following [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and [Semantic Versioning](https://semver.org/spec/v2.0.0.html). Dates are release dates; the `Unreleased` section tracks the main branch.

Versioned snapshots of the whole documentation site are kept per release — use the version switcher at the top of the page to read the docs as they were for any shipped version.
MD;

$footer = <<<'MD'
## How versioning works here

- **Payload contracts are versioned.** `PrayerSchedule::all()` keys and order, `QiblaResult` shape, `CrescentGeometry` fields, and `HijriDate` shape do not change without a minor bump.
- **Documentation is snapshotted per release.** When a version tag ships, the current user docs are frozen under `docs/user/vX.Y.Z/` with a `docs_site/src/content/versions/vX.Y.Z.json` sidebar snapshot, and `docs_site/versions.json` gains the entry. The `Latest` docs always track `main`.
- **Goldens move with code.** Every numeric behaviour is pinned against golden vectors; intentional divergence updates docs and goldens together, with provenance cited.

## See also

- [Migration](../migration/) — upgrade instructions per change
- [Citations](../citations/) — sources behind the numbers
MD;

$output = rtrim($frontmatter) . "\n\n" . rtrim($releases) . "\n\n" . $footer . "\n";

if ($check) {
    $existing = is_file($targetPath)
        ? str_replace(["\r\n", "\r"], "\n", (string) file_get_contents($targetPath))
        : '';

    if ($existing !== $output) {
        fwrite(STDERR, "sync_changelog: docs/user/changelog.md is stale; run `composer changelog`.\n");
        exit(1);
    }

    echo "sync_changelog: docs/user/changelog.md is in sync.\n";
    exit(0);
}

// Abort if the source changed while we were generating: an older run
// must not overwrite newer output derived from a later source revision.
$currentSource = file_get_contents($sourcePath);
if ($currentSource === false) {
    fwrite(STDERR, "sync_changelog: cannot re-read {$sourcePath}.\n");
    exit(1);
}
$currentSource = str_replace(["\r\n", "\r"], "\n", $currentSource);
if ($currentSource !== $source) {
    fwrite(STDERR, "sync_changelog: {$sourcePath} changed during generation; aborting to avoid overwriting newer output.\n");
    exit(1);
}

// Write to a temp file in the same directory, verify the complete byte
// count, then atomically rename over the target. A crash or disk-full
// mid-write can never leave a partially-written changelog behind.
$tmpPath = $targetPath . '.' . getmypid() . '.tmp';
if (($written = file_put_contents($tmpPath, $output)) === false || $written !== strlen($output)) {
    if ($written !== false) {
        @unlink($tmpPath);
    }
    fwrite(STDERR, "sync_changelog: cannot write {$targetPath}.\n");
    exit(1);
}

if (! rename($tmpPath, $targetPath)) {
    @unlink($tmpPath);
    fwrite(STDERR, "sync_changelog: cannot rename temp file to {$targetPath}.\n");
    exit(1);
}

echo "sync_changelog: wrote docs/user/changelog.md.\n";
