<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationLedger;

$ledger = ValidationLedger::load(dirname(__DIR__) . '/tests/Goldens/validation-ledger.json');
$ledger->assertValid();

echo "validation ledger: OK\n";
