<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Offline guard checking forbidden literal entry points in scanned sources.
 */
final class OfflineGuardTest extends TestCase
{
    /**
     * Forbidden literal entry points in scanned sources, fragmented so this
     * guard cannot trip on itself.
     *
     * @var list<string>
     */
    private const FORBIDDEN = [
        '~cur' . 'l_~',
        '~ex' . 'ec\(~',
        '~file_get_' . 'contents\([\x27"]http~',
    ];

    /**
     * The check covers only forbidden literal entry points in the scanned sources.
     *
     * @param string $path Absolute path to a scanned PHP file.
     */
    #[DataProvider('phpFileProvider')]
    public function testNoNetworkEntryPoints(string $path): void
    {
        $source = (string) file_get_contents($path);

        foreach (self::FORBIDDEN as $pattern) {
            self::assertSame(0, preg_match($pattern, $source), sprintf('Forbidden entry point in %s.', $path));
        }
    }

    /**
     * List the validation harness sources and the offline gate script.
     *
     * @return iterable<string, array{string}> Absolute paths keyed by file name.
     */
    public static function phpFileProvider(): iterable
    {
        $globbed = glob(__DIR__ . '/*.php');
        $files = $globbed === false ? [] : $globbed;
        self::assertNotEmpty($files, 'No validation sources found for the offline guard.');
        $files[] = dirname(__DIR__, 3) . '/tools/validate_references.php';

        foreach ($files as $path) {
            yield basename($path) => [$path];
        }
    }
}
