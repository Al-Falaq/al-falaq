<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Inline-docs rules: every class-like and member documents its contract.
 */
#[Group('arch')]
final class ArchDocsTest extends ArchSupport
{
    /**
     * Every class-like needs a docblock summary: DX starts at the FQCN.
     */
    public function testClassesHaveDocblocks(): void
    {
        $violations = [];

        foreach (self::srcClasses() as $class) {
            if (self::docSummary((new \ReflectionClass($class))->getDocComment()) === '') {
                $violations[] = $class . ': missing class-level docblock summary';
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * Every public/protected method needs a docblock: no undocumented API.
     */
    public function testPublicMethodsHaveDocblocks(): void
    {
        $violations = [];

        foreach (self::srcClasses() as $class) {
            foreach ((new \ReflectionClass($class))->getMethods() as $method) {
                if ($method->isInternal()
                    || (! $method->isPublic() && ! $method->isProtected())
                    || $method->getDeclaringClass()->getName() !== $class
                ) {
                    continue;
                }

                if (self::docSummary($method->getDocComment()) === '') {
                    $violations[] = $class . '::' . $method->getName() . ': missing method docblock';
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testDocblocksDocumentParams(): void
    {
        $violations = [];

        foreach (self::srcClasses() as $class) {
            foreach ((new \ReflectionClass($class))->getMethods() as $method) {
                if ($method->isInternal()
                    || (! $method->isPublic() && ! $method->isProtected())
                    || $method->getDeclaringClass()->getName() !== $class
                ) {
                    continue;
                }

                $documented = self::docParams($method->getDocComment());

                foreach ($method->getParameters() as $param) {
                    if (! in_array($param->getName(), $documented, true)) {
                        $violations[] = $class . '::' . $method->getName()
                            . ': missing @param $' . $param->getName();
                    }
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testDocParamsSkipsCallableInnerNames(): void
    {
        // Named parameters inside callable shapes belong to the shape, not
        // the documented parameter; @param-out never satisfies @param.
        // (Regression probes for the extractor.)
        $doc = "/**\n * @param callable(int \$value): void \$callback Probe.\n * @param-out string \$onlyOut.\n */";

        self::assertSame(['callback'], self::docParams($doc));
    }

    /**
     * Every declared non-void return type must have an @return tag.
     */
    public function testDocblocksDocumentReturn(): void
    {
        $violations = [];

        foreach (self::srcClasses() as $class) {
            foreach ((new \ReflectionClass($class))->getMethods() as $method) {
                if ($method->isInternal()
                    || (! $method->isPublic() && ! $method->isProtected())
                    || $method->getDeclaringClass()->getName() !== $class
                    || ! $method->hasReturnType()
                ) {
                    continue;
                }

                $type = $method->getReturnType();

                if ($type instanceof \ReflectionNamedType
                    && in_array($type->getName(), ['void', 'never'], true)
                ) {
                    continue;
                }

                if (preg_match('/@return\s+\S+/', (string) $method->getDocComment()) !== 1) {
                    $violations[] = $class . '::' . $method->getName() . ': missing @return tag';
                }
            }
        }

        self::assertSame([], $violations);
    }

    /**
     * Every `docs/*.md` path cited by the code exists.
     *
     * The error messages are why docs/ cannot be renamed freely:
     * InvalidCoordinatesException cites docs/prayer.md and
     * UndefinedScheduleException cites docs/polar.md.
     */
    public function testErrorMessagesCiteExistingDocs(): void
    {
        $references = [];

        foreach (self::srcPhpFiles() as $path) {
            preg_match_all('/docs\/[a-z0-9-]+\.md/', (string) file_get_contents($path), $matches);

            foreach ($matches[0] as $reference) {
                $references[$reference] = true;
            }
        }

        self::assertGreaterThanOrEqual(3, count($references), 'The docs-reference scan found too few citations.');

        foreach (array_keys($references) as $reference) {
            self::assertTrue(
                is_file(dirname(__DIR__) . '/' . $reference),
                sprintf('%s is cited by src/ but does not exist.', $reference),
            );
        }
    }

    /**
     * Every top-level contributor page is listed in the docs map.
     */
    public function testContributorDocsAreMapped(): void
    {
        $mapPath = dirname(__DIR__) . '/docs/README.md';
        self::assertFileExists($mapPath);
        $map = (string) file_get_contents($mapPath);
        $pages = glob(dirname(__DIR__) . '/docs/*.md') ?: [];
        $pages = array_values(array_filter(
            $pages,
            static fn(string $path): bool => basename($path) !== 'README.md',
        ));

        self::assertGreaterThanOrEqual(8, count($pages), 'The docs scan found too few contributor pages.');

        foreach ($pages as $path) {
            $file = basename($path);
            self::assertStringContainsString(
                '](' . $file . ')',
                $map,
                sprintf('docs/README.md does not map %s.', $file),
            );
        }
    }

    /**
     * Every relative Markdown link in the docs map resolves.
     */
    public function testDocsMapLinksResolve(): void
    {
        $mapPath = dirname(__DIR__) . '/docs/README.md';
        self::assertFileExists($mapPath);
        $map = (string) file_get_contents($mapPath);
        preg_match_all('/\]\(([^)#]+\.md)(?:#[^)]+)?\)/', $map, $matches);
        $targets = array_values(array_unique($matches[1]));

        self::assertGreaterThanOrEqual(8, count($targets), 'The docs map found too few links.');

        foreach ($targets as $target) {
            if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
                continue;
            }

            self::assertTrue(
                is_file(dirname(__DIR__) . '/docs/' . $target),
                sprintf('docs/README.md link target %s does not exist.', $target),
            );
        }
    }

    /**
     * Codename patterns for user-shipped surfaces.
     *
     * @var list<string>
     */
    private const CODENAME_PATTERNS = [
        '/\bRelease [A-Z]\b/',
        '/\bP\d+(?:\.\d+)?(?:\s*§\d+)?\b/',
        '/\(M[1-5]\)/',
        '/, M[1-5][).]/',
        '/\bM[1-5] (freeze|scope|design|landed|spike)\b/',
        '/\bM[1-5] [A-Za-z]/',
        '/\bPR\s*#?\d+\b/',
        '/docs\/(plans|design|handoffs|governance)\//',
        '/\]\(\.\.\/(artifacts|design|plans|handoffs|governance)\//',
    ];

    /**
     * Codename patterns for the generated inventory notes. The inventory is
     * a maintainer register that ships in the repository but not in the dist
     * archive (export-ignore); its owner_spec section labels are register
     * provenance and stay out of scope.
     *
     * @var list<string>
     */
    private const INVENTORY_PATTERNS = [
        '/\(M[1-5]\)/',
        '/, M[1-5][).]/',
        '/\bM[1-5] (freeze|scope|design|landed|spike)\b/',
        '/\bM[1-5] [A-Za-z]/',
        '/\bPR\s*#?\d+\b/',
        '/docs\/(plans|design|handoffs|governance)\//',
    ];

    /**
     * Probe: the codename patterns reject milestone heading/list labels and
     * hash-prefixed PR refs, while ordinary prose stays permitted.
     */
    public function testCodenamePatternsRejectMilestoneLabels(): void
    {
        foreach (['M1 prayer parity', '**M4 Hijri calendars**', 'see PR #123'] as $label) {
            $matched = false;
            foreach (self::CODENAME_PATTERNS as $pattern) {
                if (preg_match($pattern, $label) === 1) {
                    $matched = true;
                    break;
                }
            }
            self::assertTrue($matched, sprintf('Pattern set misses dev label: %s', $label));
        }

        foreach (['Prayer times for Muharram 1447', 'the PR department approved it', 'Phase 2 rollout'] as $prose) {
            foreach (self::CODENAME_PATTERNS as $pattern) {
                self::assertSame(0, preg_match($pattern, $prose), sprintf('Pattern set over-matches ordinary prose: %s', $prose));
            }
        }
    }

    /**
     * User-shipped surfaces carry no development codenames or plan pointers:
     * internal release/phase/milestone labels and links into the development
     * trees belong in contributor docs, not in README, src/ docblocks or the
     * published user guide. The changelog history and frozen version
     * snapshots are the dated record and stay out of scope.
     */
    public function testUserFacingSurfacesHaveNoDevelopmentCodenames(): void
    {
        $root = dirname(__DIR__);
        $files = [$root . '/README.md'];
        $files = array_merge($files, self::srcPhpFiles());

        $userPages = glob($root . '/docs/user/*.md') ?: [];
        self::assertGreaterThanOrEqual(
            10,
            count($userPages),
            'The user-docs scan found too few pages; the gate would pass vacuously.',
        );
        foreach ($userPages as $page) {
            if (basename($page) !== 'changelog.md') {
                $files[] = $page;
            }
        }

        $patterns = self::CODENAME_PATTERNS;
        $inventoryPatterns = self::INVENTORY_PATTERNS;

        $violations = [];
        foreach ($files as $path) {
            $lines = explode("\n", (string) file_get_contents($path));
            foreach ($lines as $index => $line) {
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $line) === 1) {
                        $violations[] = substr($path, strlen($root) + 1)
                            . ':' . ($index + 1) . ': ' . trim($line);
                        break;
                    }
                }

                // The generated public API inventory is a Tier-1 register
                // users may inspect; the exception applies per path, never
                // to a whole line that also names a development artifact.
                if (preg_match_all('/docs\/artifacts\/[^\s)\'"]+/', $line, $paths) > 0) {
                    foreach ($paths[0] as $artifactPath) {
                        if ($artifactPath !== 'docs/artifacts/public-api-inventory.json') {
                            $violations[] = substr($path, strlen($root) + 1)
                                . ':' . ($index + 1) . ': ' . trim($line);
                            break;
                        }
                    }
                }
            }
        }

        $inventoryPath = $root . '/docs/artifacts/public-api-inventory.json';
        $inventoryLines = explode("\n", (string) file_get_contents($inventoryPath));
        foreach ($inventoryLines as $index => $line) {
            foreach ($inventoryPatterns as $pattern) {
                if (preg_match($pattern, $line) === 1) {
                    $violations[] = 'docs/artifacts/public-api-inventory.json'
                        . ':' . ($index + 1) . ': ' . trim($line);
                    break;
                }
            }
        }

        self::assertSame([], $violations);
    }
}
