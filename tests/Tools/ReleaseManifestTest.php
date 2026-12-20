<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Tools;

use PHPUnit\Framework\TestCase;

final class ReleaseManifestTest extends TestCase
{
    public function testVerifierAcceptsAConsistentManifest(): void
    {
        $manifest = [
            'dataset_id' => 'hijri.dataset.umm_al_qura.saudi.v1',
            'revision' => 1,
            'source' => ['url' => 'https://example.invalid/source', 'access_date' => '2026-11-20', 'snapshot' => 'abc123'],
            'license' => 'CC BY 4.0',
            'effective_date' => '2024-07-07',
            'span' => '1446-01..1450-12',
            'generator' => ['command' => 'composer regenerate', 'pin' => 'e508b5fe8df3ec49b06add215530abc93db21233'],
            'digest' => hash('sha256', "2024-07-07\n2024-08-07"),
            'values' => ['2024-07-07', '2024-08-07'],
            'previous_revision' => null,
            'attestation' => 'package-release-v1',
        ];

        $result = shell_exec('php tools/verify_release_manifest.php --stdin ' . escapeshellarg(base64_encode(json_encode($manifest, JSON_THROW_ON_ERROR))) . ' 2>&1');

        self::assertStringContainsString('manifest OK', (string) $result);
    }

    public function testVerifierRejectsDigestMismatch(): void
    {
        $manifest = ['dataset_id' => 'hijri.dataset.example.none.v1', 'revision' => 1, 'digest' => str_repeat('0', 64), 'values' => ['2024-01-01'], 'source' => [], 'license' => 'MIT', 'span' => 'x', 'effective_date' => '2024-01-01', 'generator' => [], 'previous_revision' => null, 'attestation' => 'x'];

        $output = [];
        $status = 0;
        exec('php tools/verify_release_manifest.php --stdin ' . escapeshellarg(base64_encode(json_encode($manifest, JSON_THROW_ON_ERROR))) . ' 2>&1', $output, $status);

        self::assertSame(1, $status);
        self::assertStringContainsString('digest', implode("\n", $output));
        self::assertStringNotContainsString('manifest OK', implode("\n", $output));
    }

    public function testVerifierRejectsNonArrayValues(): void
    {
        $manifest = ['dataset_id' => 'hijri.dataset.example.none.v1', 'revision' => 1, 'digest' => str_repeat('0', 64), 'values' => 'not-an-array', 'source' => [], 'license' => 'MIT', 'span' => 'x', 'effective_date' => '2024-01-01', 'generator' => [], 'previous_revision' => null, 'attestation' => 'x'];

        $output = [];
        $status = 0;
        exec('php tools/verify_release_manifest.php --stdin ' . escapeshellarg(base64_encode(json_encode($manifest, JSON_THROW_ON_ERROR))) . ' 2>&1', $output, $status);

        self::assertSame(1, $status);
        self::assertStringContainsString('Invalid manifest field types', implode("\n", $output));
        self::assertStringNotContainsString('manifest OK', implode("\n", $output));
    }
}
