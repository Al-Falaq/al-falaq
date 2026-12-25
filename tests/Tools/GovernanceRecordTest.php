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
        [$status, $stdout, $stderr] = self::runValidatorWithPipedBase64($encoded);

        self::assertSame(0, $status, $stderr);
        self::assertStringContainsString('governance record OK', $stdout);
    }

    /**
     * Malformed base64 on standard input is rejected, so the piped path is not vacuous.
     */
    public function testValidatorRejectsMalformedBase64OnStdin(): void
    {
        [$status, , $stderr] = self::runValidatorWithPipedBase64('not-valid-base64!!!');

        self::assertSame(1, $status);
        self::assertStringContainsString('Invalid base64 input', $stderr);
    }

    /**
     * Pipe a base64 governance record to the validator without a shell argument.
     *
     * @param string $encoded Base64-encoded record.
     * @return array{0: int, 1: string, 2: string} Exit status, stdout and stderr.
     */
    private static function runValidatorWithPipedBase64(string $encoded): array
    {
        $pipes = [];
        $process = proc_open(
            ['php', 'tools/validate_governance_records.php', '--stdin'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        fwrite($pipes[0], $encoded);
        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $stdout, $stderr];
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
