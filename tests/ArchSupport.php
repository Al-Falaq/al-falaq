<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Shared file-walk, tokenizer, and docblock helpers for the arch groups.
 */
abstract class ArchSupport extends TestCase
{
    protected static function srcClasses(): array
    {
        static $classes = null;

        if ($classes !== null) {
            return $classes;
        }

        // PSR-4 file path → FQCN, resolved through the composer autoloader.
        // No manual require_once: that depends on filesystem iteration order
        // for parent-before-child, while the autoloader resolves parents on demand.
        $root = dirname(__DIR__);
        $prefix = 'AlFalaq\\AlFalaq\\';
        $classes = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/src', \FilesystemIterator::SKIP_DOTS),
        );

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = substr($file->getPathname(), strlen($root . '/src/'), -4);
            $fqcn = $prefix . str_replace('/', '\\', $relative);

            if (str_starts_with($fqcn, $prefix . 'Tests\\')) {
                continue;
            }

            $isClassLike = class_exists($fqcn)
                || interface_exists($fqcn)
                || trait_exists($fqcn)
                || enum_exists($fqcn);

            self::assertTrue(
                $isClassLike,
                sprintf('Source file %s must declare %s.', $file->getPathname(), $fqcn),
            );

            $classes[] = $fqcn;
        }

        $classes = array_values(array_unique($classes));

        return $classes;
    }

    protected static function srcPhpFiles(): array
    {
        $root = dirname(__DIR__);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/src', \FilesystemIterator::SKIP_DOTS),
        );
        $files = [];

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    /**
     * Code with comments and string literals stripped (code tokens only).
     *
     * Layering scans match real code tokens: doc prose and string-literal
     * contents (e.g. an FQCN inside an example string) are invisible.
     *
     * @param string $path PHP file to read.
     * @return string Code with comment and string-literal tokens replaced by newlines.
     */
    protected static function codeWithoutCommentsAndStrings(string $path): string
    {
        $code = (string) file_get_contents($path);
        $out = '';

        foreach (token_get_all($code) as $token) {
            if (is_array($token)) {
                if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                    $out .= str_repeat("\n", substr_count($token[1], "\n"));

                    continue;
                }

                if ($token[0] === T_CONSTANT_ENCAPSED_STRING
                    || $token[0] === T_ENCAPSED_AND_WHITESPACE
                ) {
                    $out .= str_repeat("\n", substr_count($token[1], "\n"));

                    continue;
                }

                $out .= $token[1];
            } else {
                $out .= $token;
            }
        }

        return $out;
    }

    /**
     * Code with comments stripped (strings kept).
     *
     * Scans must ignore doc prose (e.g. a doc link or a "not DateTimeInterface"
     * sentence) but still catch runtime strings such as 'https://…'.
     *
     * @param string $path PHP file to read.
     * @return string Code with comment tokens replaced by newlines.
     */
    protected static function codeWithoutComments(string $path): string
    {
        $code = (string) file_get_contents($path);
        $out = '';

        foreach (token_get_all($code) as $token) {
            if (is_array($token)) {
                if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                    $out .= str_repeat("\n", substr_count($token[1], "\n"));

                    continue;
                }

                $out .= $token[1];
            } else {
                $out .= $token;
            }
        }

        return $out;
    }

    /**
     * Extract the one-line summary from a docblock (first non-empty line).
     *
     * @return string empty when the docblock is missing or blank.
     */
    protected static function docSummary(string|false $doc): string
    {
        if ($doc === false) {
            return '';
        }

        $body = trim(preg_replace(['/^\/\*\*/', '/\*\/$/'], '', $doc));

        foreach (explode("\n", $body) as $line) {
            $cleaned = trim(preg_replace('/^\s*\*\s?/', '', $line));

            if ($cleaned !== '' && ! str_starts_with($cleaned, '@')) {
                return $cleaned;
            }
        }

        return '';
    }

    /**
     * Every method parameter must have a matching @param $name tag.
     *
     * The name is the first $identifier at bracket depth zero, so named
     * parameters inside callable/array shapes (e.g. `callable(int $value)`)
     * are skipped in favour of the documented parameter itself.
     *
     * @return list<string> documented parameter names.
     */
    protected static function docParams(string|false $doc): array
    {
        if ($doc === false) {
            return [];
        }

        $names = [];

        foreach (explode("\n", $doc) as $line) {
            // Whitespace after the tag: @param-out must never satisfy @param.
            if (preg_match('/@param\s+(.*)$/', $line, $matches) !== 1) {
                continue;
            }

            $name = self::docParamName($matches[1]);

            if ($name !== null) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * First $identifier at bracket depth zero on one @param line.
     *
     * @param string $tail Line remainder after `@param`.
     * @return string|null Parameter name, null when the line names none.
     */
    protected static function docParamName(string $tail): ?string
    {
        $depth = 0;
        $length = strlen($tail);

        for ($i = 0; $i < $length; $i++) {
            $char = $tail[$i];

            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ')' || $char === ']' || $char === '}') {
                $depth = max(0, $depth - 1);
            } elseif ($char === '$' && $depth === 0) {
                if (preg_match('/\$(\w+)/', substr($tail, $i), $matches) === 1) {
                    return $matches[1];
                }
            }
        }

        return null;
    }

    /**
     * Count named class/interface/trait/enum declarations in one file.
     *
     * @param string $path PHP file to scan.
     * @return int Named class-like declarations in the file.
     */
    protected static function classLikeDeclarationCount(string $path): int
    {
        return self::countClassLikeDeclarations((string) file_get_contents($path));
    }

    /**
     * Count named class-like declarations in a code string.
     *
     * `T_CLASS` is emitted for declarations, anonymous classes (`new class`),
     * and `::class` constants. A declaration is the only form whose next
     * significant token is the declared name, so the following token decides.
     * The same rule covers `new #[Attr] class {}` and `readonly class`.
     *
     * @param string $code PHP source, including the opening tag.
     * @return int Named class-like declarations.
     */
    protected static function countClassLikeDeclarations(string $code): int
    {
        $significant = [];

        foreach (token_get_all($code) as $token) {
            if (is_array($token)) {
                if (in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                    continue;
                }

                $significant[] = $token[0];
            } else {
                $significant[] = $token;
            }
        }

        $count = 0;

        foreach ($significant as $index => $id) {
            if (! in_array($id, [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                continue;
            }

            if (($significant[$index + 1] ?? null) !== T_STRING) {
                continue;
            }

            $count++;
        }

        return $count;
    }

    /**
     * Implemented interface names that live in a Contracts/ namespace.
     *
     * @param \ReflectionClass<object> $reflection Class to inspect.
     * @return list<class-string> Sorted, unique interface names.
     */
    protected static function contractInterfaces(\ReflectionClass $reflection): array
    {
        $names = array_values(array_filter(
            $reflection->getInterfaceNames(),
            static fn(string $name): bool => str_contains($name, '\\Contracts\\'),
        ));
        sort($names);

        return $names;
    }

    /**
     * Class names that are not final.
     *
     * @param list<class-string> $classes Classes to inspect.
     * @return list<class-string> Non-final class names in input order.
     */
    protected static function nonFinalClasses(array $classes): array
    {
        return array_values(array_filter(
            $classes,
            static fn(string $class): bool => ! (new \ReflectionClass($class))->isFinal(),
        ));
    }

    /**
     * Astro-typed types in members declared by one non-Astro class.
     *
     * Only locally declared public properties and public/protected methods are
     * inspected: inherited/vendor members and docblock prose cannot satisfy or
     * trip this scan.
     *
     * @param \ReflectionClass<object> $reflection Class to inspect.
     * @return list<array{class: class-string, member: string, kind: string, name: string, type: class-string}> Sorted descriptors.
     */
    protected static function astroSignatureLeaks(\ReflectionClass $reflection): array
    {
        $owner = $reflection->getName();
        $leaks = [];

        foreach ($reflection->getProperties() as $property) {
            if (! $property->isPublic() || $property->getDeclaringClass()->getName() !== $owner) {
                continue;
            }

            foreach (self::namedTypes($property->getType()) as $type) {
                if (str_starts_with($type, 'AlFalaq\\AlFalaq\\Astro\\')) {
                    $leaks[] = [
                        'class' => $owner,
                        'member' => '$' . $property->getName(),
                        'kind' => 'property',
                        'name' => $property->getName(),
                        'type' => $type,
                    ];
                }
            }
        }

        foreach ($reflection->getMethods() as $method) {
            if ($method->isInternal()
                || (! $method->isPublic() && ! $method->isProtected())
                || $method->getDeclaringClass()->getName() !== $owner
            ) {
                continue;
            }

            foreach ($method->getParameters() as $parameter) {
                foreach (self::namedTypes($parameter->getType()) as $type) {
                    if (str_starts_with($type, 'AlFalaq\\AlFalaq\\Astro\\')) {
                        $leaks[] = [
                            'class' => $owner,
                            'member' => $method->getName(),
                            'kind' => 'param',
                            'name' => $parameter->getName(),
                            'type' => $type,
                        ];
                    }
                }
            }

            foreach (self::namedTypes($method->getReturnType()) as $type) {
                if (str_starts_with($type, 'AlFalaq\\AlFalaq\\Astro\\')) {
                    $leaks[] = [
                        'class' => $owner,
                        'member' => $method->getName(),
                        'kind' => 'return',
                        'name' => 'value',
                        'type' => $type,
                    ];
                }
            }
        }

        usort($leaks, static fn(array $a, array $b): int => strcmp(self::astroLeakKey($a), self::astroLeakKey($b)));

        return $leaks;
    }

    /**
     * Stable allow-list key for one Astro signature descriptor.
     *
     * @param array{class: string, member: string, kind: string, name: string, type: string} $leak One descriptor.
     * @return string Exact key: Class::member(kind:name:Type).
     */
    protected static function astroLeakKey(array $leak): string
    {
        return sprintf(
            '%s::%s(%s:%s:%s)',
            $leak['class'],
            $leak['member'],
            $leak['kind'],
            $leak['name'],
            $leak['type'],
        );
    }

    /**
     * Flatten a reflection type into named type names.
     *
     * @param \ReflectionType|null $type Type to flatten.
     * @return list<string> Named type names, empty when untyped.
     */
    private static function namedTypes(?\ReflectionType $type): array
    {
        if ($type instanceof \ReflectionNamedType) {
            return [$type->getName()];
        }

        if ($type instanceof \ReflectionUnionType || $type instanceof \ReflectionIntersectionType) {
            $names = [];

            foreach ($type->getTypes() as $inner) {
                $names = [...$names, ...self::namedTypes($inner)];
            }

            return $names;
        }

        return [];
    }
}
