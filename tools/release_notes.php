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

/**
 * Blank fenced code lines while keeping every byte offset intact, so heading
 * scans see Markdown structure rather than example text inside a code block.
 * A fence opens only at 0-3 leading spaces (deeper indentation is an indented
 * code block, not a fence); the full marker is kept so a closing fence must
 * use the same character and be at least as long.
 */
function maskFencedCode(string $markdown): string
{
    $fence = '';
    $masked = '';
    $lines = explode("\n", $markdown);
    $last = count($lines) - 1;

    foreach ($lines as $index => $line) {
        $fenceLine = false;
        if ($fence === '' && preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $opening) === 1) {
            $fence = $opening[1];
            $fenceLine = true;
        } elseif ($fence !== ''
            && preg_match('/^[ \t]*' . preg_quote($fence[0], '/') . '{' . strlen($fence) . ',}[ \t]*$/', $line) === 1) {
            $fence = '';
            $fenceLine = true;
        }
        $masked .= ($fence !== '' || $fenceLine) ? str_repeat(' ', strlen($line)) : $line;
        if ($index < $last) {
            $masked .= "\n";
        }
    }

    return $masked;
}

/**
 * Write every byte to a stream, failing on a short write rather than
 * publishing a truncated release body.
 */
function writeAll($stream, string $data, string $target): void
{
    $length = strlen($data);
    $written = 0;

    while ($written < $length) {
        $chunk = fwrite($stream, substr($data, $written));
        if ($chunk === false || $chunk === 0) {
            fail("cannot write complete release notes to {$target}.");
        }
        $written += $chunk;
    }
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

$semver = '/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/';
if ($version === null || preg_match($semver, $version) !== 1) {
    fail('Expected a plain version such as 0.5.1.');
}

$source = file_get_contents($sourcePath);
if ($source === false) {
    fail("cannot read {$sourcePath}.");
}
$source = str_replace(["\r\n", "\r"], "\n", $source);
$maskedSource = maskFencedCode($source);

$quoted = preg_quote($version, '/');
$header = '/^## \[' . $quoted . '\] - ([0-9]{4}-[0-9]{2}-[0-9]{2})[ \t]*$/m';
$count = preg_match_all($header, $maskedSource, $matches, PREG_OFFSET_CAPTURE);
if ($count === 0) {
    $tbd = '/^## \[' . $quoted . '\] - TBD\b/m';
    fail(preg_match($tbd, $maskedSource) === 1
        ? "CHANGELOG.md has an undated {$version} placeholder; close the dated header first."
        : "CHANGELOG.md has no exact '## [{$version}] - YYYY-MM-DD' header.");
}
if ($count > 1) {
    fail("CHANGELOG.md has more than one dated {$version} section; remove the duplicate before releasing.");
}

$date = $matches[1][0][0];
if (preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $date, $parts) !== 1
    || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
    fail("The {$version} header has an invalid date: {$date}.");
}

$start = $matches[0][0][1];
$afterHeader = $start + strlen($matches[0][0][0]);
$next = preg_match('/^## \[/m', $maskedSource, $nextMatch, PREG_OFFSET_CAPTURE, $afterHeader);
$notes = $next === 1
    ? substr($source, $start, $nextMatch[0][1] - $start)
    : substr($source, $start);
$notes = rtrim($notes) . "\n";
$searchable = $next === 1
    ? substr($maskedSource, $start, $nextMatch[0][1] - $start)
    : substr($maskedSource, $start);

$order = [
    'Added' => 0,
    'Changed' => 1,
    'Deprecated' => 2,
    'Removed' => 3,
    'Fixed' => 4,
    'Security' => 5,
];
preg_match_all('/^### (.+?)[ \t]*$/m', $searchable, $headings);
$previous = -1;
foreach ($headings[1] as $heading) {
    if (!array_key_exists($heading, $order)) {
        fail("The {$version} section has an unsupported category heading: {$heading}.");
    }
    if ($order[$heading] <= $previous) {
        fail("The {$version} section has category headings out of order: {$heading}.");
    }
    $previous = $order[$heading];
}
if ($previous < 0) {
    fail("The {$version} section has no Keep a Changelog category; add one before releasing.");
}
if (str_contains($notes, '<!--')) {
    fail("The {$version} section contains an HTML comment; MDX will reject it.");
}

if ($out === null) {
    writeAll(STDOUT, $notes, 'stdout');
    exit(0);
}
$handle = fopen($out, 'wb');
if ($handle === false) {
    fail("cannot write {$out}.");
}
writeAll($handle, $notes, $out);
fclose($handle);
