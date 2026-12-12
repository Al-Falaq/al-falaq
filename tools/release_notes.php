<?php

declare(strict_types=1);

// Extract one dated section from CHANGELOG.md so the published changelog,
// the frozen docs snapshot and the GitHub Release body share one curated
// source. Usage:
//   php tools/release_notes.php X.Y.Z              # stdout
//   php tools/release_notes.php X.Y.Z --out FILE  # file
//   composer release-notes -- X.Y.Z

/**
 * Report a fatal input or extraction problem.
 */
function fail(string $message): never
{
    fwrite(STDERR, "release-notes: {$message}\n");
    exit(1);
}

$root = dirname(__DIR__);
$sourcePath = $root . '/CHANGELOG.md';

$args = array_values(array_slice($_SERVER['argv'] ?? [], 1));
$version = null;
$out = null;

for ($i = 0, $count = count($args); $i < $count; $i++) {
    $arg = $args[$i];
    if ($arg === '--out') {
        $out = $args[++$i] ?? null;
        if ($out === null || $out === '' || str_starts_with($out, '--')) {
            fail('--out needs a file path.');
        }
        continue;
    }
    if (str_starts_with($arg, '-')) {
        fail("Unknown option: {$arg}.");
    }
    if ($version !== null) {
        fail('Only one version is accepted.');
    }
    $version = $arg;
}

if ($version === null || preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/', $version) !== 1) {
    fail('Expected a plain version such as 0.5.1.');
}

$source = file_get_contents($sourcePath);
if ($source === false) {
    fail("cannot read {$sourcePath}.");
}
$source = str_replace(["\r\n", "\r"], "\n", $source);

$quoted = preg_quote($version, '/');
$header = '/^## \[' . $quoted . '\] - ([0-9]{4}-[0-9]{2}-[0-9]{2})[ \t]*$/m';
if (preg_match($header, $source, $match, PREG_OFFSET_CAPTURE) !== 1) {
    $tbd = '/^## \[' . $quoted . '\] - TBD\b/m';
    fail(preg_match($tbd, $source) === 1
        ? "CHANGELOG.md has an undated {$version} placeholder; close the dated header first."
        : "CHANGELOG.md has no exact '## [{$version}] - YYYY-MM-DD' header.");
}

$date = $match[1][0];
if (preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $date, $parts) !== 1
    || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
    fail("The {$version} header has an invalid date: {$date}.");
}

$start = $match[0][1];
$afterHeader = $start + strlen($match[0][0]);
$next = preg_match('/^## \[/m', $source, $nextMatch, PREG_OFFSET_CAPTURE, $afterHeader);
$notes = $next === 1
    ? substr($source, $start, $nextMatch[0][1] - $start)
    : substr($source, $start);
$notes = rtrim($notes) . "\n";

$category = '/^### (Added|Changed|Deprecated|Removed|Fixed|Security)[ \t]*$/m';
if (preg_match($category, $notes) !== 1) {
    fail("The {$version} section has no Keep a Changelog category; add one before releasing.");
}
if (str_contains($notes, '<!--')) {
    fail("The {$version} section contains an HTML comment; MDX will reject it.");
}

if ($out === null) {
    fwrite(STDOUT, $notes);
    exit(0);
}
if (file_put_contents($out, $notes) === false) {
    fail("cannot write {$out}.");
}
