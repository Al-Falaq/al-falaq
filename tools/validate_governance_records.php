<?php

declare(strict_types=1);

// tools/validate_governance_records.php
$required = [
    'Identifier',
    'Source',
    'Interpretation',
    'Scope',
    'Alternatives / dissent',
    'Vectors',
    'Reviewers',
    'Migration',
];

$stdin = $argv[2] ?? '';
$record = base64_decode($stdin, true);

if ($record === false) {
    fwrite(STDERR, "Invalid base64 input.\n");
    exit(1);
}

$missing = array_values(array_filter($required, static fn(string $field): bool => ! str_contains($record, $field)));

if ($missing !== []) {
    fwrite(STDERR, 'Missing governance fields: ' . implode(', ', $missing) . "\n");
    exit(1);
}

echo "governance record OK\n";
