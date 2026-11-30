<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Offline guard: the validation harness and its gate never reach the network.
 */
final class OfflineGuardTest extends TestCase
{
    /**
     * Forbidden entry points, fragmented so this guard cannot trip on itself.
     *
     * @var list<string>
     */
    private const FORBIDDEN = [
        '~cur' . 'l_~',
        '~ex' . 'ec\(~',
        '~she' . 'll_exec\(~',
        '~file_get_' . 'contents\([\x27"]http~',
    ];

    /**
     * No scanned validation source may contain a network or process entry point.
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
        $files = (array) glob(__DIR__ . '/*.php');
        $files[] = dirname(__DIR__, 3) . '/tools/validate_references.php';

        foreach ($files as $file) {
            $path = (string) $file;
            yield basename($path) => [$path];
        }
    }
}
