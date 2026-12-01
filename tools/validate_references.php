<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationLedger;

$root = dirname(__DIR__);
$ledgerPath = $root . '/tests/Goldens/validation-ledger.json';

$ledger = ValidationLedger::load($ledgerPath);
$ledger->assertValid();

/**
 * @var array{sources?: list<array<string, mixed>>} $data
 */
$data = json_decode((string) file_get_contents($ledgerPath), true, 512, JSON_THROW_ON_ERROR);

foreach ($data['sources'] ?? [] as $source) {
    if (! isset($source['fetch'])) {
        continue;
    }

    $id = (string) $source['id'];
    $digest = strtolower((string) $source['fetch']['sha256']);
    $relative = (string) $source['fetch']['output'];
    $output = $root . '/' . $relative;

    if (! is_file($output)) {
        throw new ValidationException(sprintf('Validation source %s fetch output %s does not exist.', $id, $relative));
    }

    $actual = hash_file('sha256', $output);

    if ($actual === false || ! hash_equals($digest, $actual)) {
        throw new ValidationException(sprintf('Validation source %s fetch output digest does not match the ledger.', $id));
    }
}

echo "validation ledger: OK\n";
