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
