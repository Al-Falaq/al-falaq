<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Tools;

use PHPUnit\Framework\TestCase;

final class GovernanceRecordTest extends TestCase
{
    public function testTemplateContainsAllEightRequiredFields(): void
    {
        $template = (string) file_get_contents(__DIR__ . '/../../docs/governance/adr-template.md');

        foreach (['Identifier', 'Source', 'Interpretation', 'Scope', 'Alternatives / dissent', 'Vectors', 'Reviewers', 'Migration'] as $field) {
            self::assertStringContainsString($field, $template);
        }
    }

    public function testValidatorRejectsARecordMissingDissent(): void
    {
        $record = "# Sample decision\n\nIdentifier: prayer.profile.example.namespace.v1\nSource: primary\nInterpretation: dated\nScope: MY, 2026\nVectors: test id\nReviewers: domain + maintainer\nMigration: minor\n";
        $result = shell_exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1');

        self::assertStringContainsString('Alternatives / dissent', (string) $result);
    }
}
