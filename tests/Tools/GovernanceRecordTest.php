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
        $output = [];
        $status = 0;
        exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1', $output, $status);

        self::assertSame(1, $status);
        self::assertStringContainsString('Alternatives / dissent', implode("\n", $output));
    }

    public function testValidatorRejectsAFieldMentionedOnlyInProse(): void
    {
        $record = "# Sample decision\n\nIdentifier: prayer.profile.example.namespace.v1\nSource: primary\nInterpretation: dated\nScope: MY, 2026\nVectors: test id\nReviewers: domain + maintainer\nMigration: minor\nThe Alternatives / dissent section is omitted.\n";
        $output = [];
        $status = 0;
        exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1', $output, $status);

        self::assertSame(1, $status);
        self::assertStringContainsString('Alternatives / dissent', implode("\n", $output));
    }

    public function testProfileDecisionRecordCarriesAllEightFields(): void
    {
        $record = (string) file_get_contents(__DIR__ . '/../../docs/governance/profile-decision-record.md');

        foreach (['Identifier', 'Source', 'Interpretation', 'Scope', 'Alternatives / dissent', 'Vectors', 'Reviewers', 'Migration'] as $field) {
            self::assertStringContainsString($field, $record);
        }

        self::assertStringContainsString('prayer.profile.<namespace>.<name>.v<int>', $record);
        self::assertStringNotContainsString('CalculationMethod::', $record);
    }

    public function testShippedProfileDecisionRecordPassesTheValidator(): void
    {
        $encoded = base64_encode((string) file_get_contents(__DIR__ . '/../../docs/governance/profile-decision-record.md'));
        $output = [];
        $status = 0;
        exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg($encoded) . ' 2>&1', $output, $status);

        self::assertSame(0, $status);
        self::assertStringContainsString('governance record OK', implode("\n", $output));
    }

    public function testValidatorRejectsARecordMissingAReviewer(): void
    {
        $record = "# Sample\nIdentifier: prayer.profile.example.ns.v1\nSource: primary\nInterpretation: dated\nScope: MY, 2026\nAlternatives / dissent: none\nVectors: fixture id\nMigration: minor\n";
        $output = [];
        $status = 0;
        exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1', $output, $status);

        self::assertSame(1, $status);
        self::assertStringContainsString('Reviewers', implode("\n", $output));
    }

    public function testValidatorAcceptsACompleteFieldValueRecord(): void
    {
        $record = "# Sample decision\n\nIdentifier: prayer.profile.example.namespace.v1\nSource: primary\nInterpretation: dated\nScope: MY, 2026\nAlternatives / dissent: none recorded\nVectors: test id\nReviewers: domain + maintainer\nMigration: minor\n";
        $output = [];
        $status = 0;
        exec('php tools/validate_governance_records.php --stdin ' . escapeshellarg(base64_encode($record)) . ' 2>&1', $output, $status);

        self::assertSame(0, $status);
        self::assertStringContainsString('governance record OK', implode("\n", $output));
    }
}
