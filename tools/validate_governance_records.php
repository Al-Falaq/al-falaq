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

// Base64 may arrive as the --stdin argument or piped on standard input.
// Piping avoids Windows' 8192-byte escapeshellarg() limit for long records.
$stdin = $argv[2] ?? stream_get_contents(STDIN);

if ($stdin === false || trim($stdin) === '') {
    fwrite(STDERR, "Provide a base64 governance record after --stdin or on standard input.\n");
    exit(1);
}
$record = base64_decode(trim($stdin), true);

if ($record === false) {
    fwrite(STDERR, "Invalid base64 input.\n");
    exit(1);
}

// A field counts only as a label in a supported record structure: a
// "Field: value" line or a template table row. A passing mention in prose
// (e.g. "The Field section is omitted") must not satisfy the requirement.
$missing = array_values(array_filter(
    $required,
    static function (string $field) use ($record): bool {
        $label = preg_quote($field, '~');

        return preg_match('~^\s*\|\s*' . $label . '\s*\||^\s*' . $label . '\s*:~m', $record) !== 1;
    },
));

if ($missing !== []) {
    fwrite(STDERR, 'Missing governance fields: ' . implode(', ', $missing) . "\n");
    exit(1);
}

echo "governance record OK\n";
