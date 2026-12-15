<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;

/**
 * Public-API reference gate: the documented inventory must cover every
 * public class-like.
 *
 * The reference page is the map of the public surface; when a class is
 * added and the page is not updated, the page silently stops being a map.
 * This test makes the omission fail the build.
 *
 * Internal namespaces are exempt: the rest of Astro/ is the @internal engine
 * and Hijri/Data/ holds generated tables, neither of which is public API.
 * The two stable Astro wiring types — the `SolarDayEngine` port and its
 * `MeanSolarCalculator` adapter — are scanned and gate-enforced like any
 * other public class; all other Astro types stay excluded.
 */
#[Group('arch')]
final class ArchApiReferenceTest extends TestCase
{
    private const PREFIX = 'AlFalaq\\AlFalaq\\';
    private const INVENTORY_PATH = 'docs/artifacts/public-api-inventory.json';

    /**
     * Astro types that form the stable wiring seam, exempt from the @internal exclusion.
     *
     * @var list<string>
     */
    private const ASTRO_PUBLIC = [
        'Astro/Contracts/SolarDayEngine',
        'Astro/Services/MeanSolarCalculator',
    ];

    /**
     * Reserved identifiers carry the status their frozen register assigns.
     */
    public function testReservedIdentifiersFollowTheirRegisterStatus(): void
    {
        $inventory = self::inventory();
        $rawRows = $inventory['reserved_identifiers'];
        self::assertIsArray($rawRows);
        $rows = [];

        foreach ($rawRows as $rawRow) {
            self::assertIsArray($rawRow);
            $row = [];

            foreach ($rawRow as $key => $value) {
                self::assertIsString($key, 'Reserved row keys must be strings.');
                $row[$key] = $value;
            }

            $rows[] = $row;
        }

        self::assertGreaterThanOrEqual(
            80,
            count($rows),
            'The reserved-identifier scan found too few rows; the rule would pass vacuously.',
        );

        $reference = (string) file_get_contents(dirname(__DIR__) . '/docs/user/api-reference.md');
        self::assertReservedStatuses(
            $rows,
            self::publicClasses(),
            self::documentedClasses($reference),
            self::documentedIdentities($reference),
        );
    }

    /**
     * Probe: a class present in discovery but absent from the reference fails.
     */
    public function testReservedRuleDetectsPresentButUndocumentedClass(): void
    {
        $fqcn = self::PREFIX . 'Probe\\Undocumented';
        self::assertRuleFails(
            [self::reservedRow($fqcn, 'class', 'reserved', 'core')],
            [$fqcn],
            [],
        );
    }

    /**
     * Probe: a shipped row for an absent class fails.
     */
    public function testReservedRuleDetectsAbsentShippedClass(): void
    {
        self::assertRuleFails(
            [self::reservedRow(self::PREFIX . 'Probe\\Absent', 'class', 'shipped', 'core')],
            [],
            [],
        );
    }

    /**
     * Probe: a non-class id is checked against its register, not srcClasses().
     */
    public function testReservedRuleChecksNonClassKinds(): void
    {
        $unregistered = self::reservedRow('alfalaq.probe', 'schema_id', 'shipped', 'core');
        $unregistered['shipped_in'] = null;
        self::assertRuleFails([$unregistered], [], []);

        // A register-owned shipped fact must still pass without a src/ class.
        self::assertReservedStatuses(
            [self::reservedRow('alfalaq.metadata', 'schema_id', 'shipped', 'core')],
            [],
            [],
            ['alfalaq.metadata' => true],
        );
    }

    /**
     * Probe: a shipped non-class identity without a reference entry fails.
     */
    public function testReservedRuleDetectsUndocumentedShippedIdentity(): void
    {
        self::assertRuleFails(
            [self::reservedRow('alfalaq.probe.schema', 'schema_id', 'shipped', 'core')],
            [],
            [],
        );
    }

    /**
     * Probe: a short-name reservation flips only when discovered and documented.
     */
    public function testReservedRuleResolvesShortClassReservations(): void
    {
        $fqcn = self::PREFIX . 'Probe\\ShortName';
        $row = self::reservedRow('ShortName', 'class', 'shipped', 'core');

        // Undiscovered: the short id cannot resolve, so a shipped claim fails.
        self::assertRuleFails([$row], [], []);

        // Discovered but undocumented: the status is right, the reference is not.
        self::assertRuleFails([$row], [$fqcn], []);

        // Discovered and documented: the mandated flip is accepted.
        self::assertReservedStatuses([$row], [$fqcn], ['Probe\\ShortName' => true]);
    }

    /**
     * Probe: a root-level class without a namespace separator is documented
     * only when it resolves to a real public class-like.
     */
    public function testDocumentedClassesRecordsOnlyRealRootLevelClasses(): void
    {
        $reference = "| Class | Key members |\n| --- | --- |\n| `AlFalaq` | root facade |\n| `NotAClass` | not a class |\n";
        $documented = self::documentedClasses($reference);

        self::assertArrayHasKey('AlFalaq', $documented);
        self::assertArrayNotHasKey('NotAClass', $documented);
    }

    /**
     * Every public class-like appears in the API reference.
     */
    public function testEveryPublicClassIsDocumented(): void
    {
        $reference = (string) file_get_contents(dirname(__DIR__) . '/docs/user/api-reference.md');
        $prefix = 'AlFalaq\\AlFalaq\\';
        $missing = [];
        $classes = self::publicClasses();
        $documented = self::documentedClasses($reference);

        // Non-vacuity: a broken scan (wrong root, failed autoload, a skip that
        // swallows a whole context) would make every assertion below pass
        // trivially. The floor is well under today's 113 public class-likes and
        // above any single-context loss, so it only fires on real breakage.
        self::assertGreaterThanOrEqual(
            80,
            count($classes),
            'The public-class scan found too few entries; this gate would pass vacuously.',
        );

        foreach ($classes as $class) {
            $relative = substr($class, strlen($prefix));

            if (! isset($documented[$relative])) {
                $missing[] = $relative;
            }
        }

        self::assertSame([], $missing, sprintf(
            'Public classes missing from docs/user/api-reference.md: %s',
            implode(', ', $missing),
        ));
    }

    /**
     * Every class named in the reference resolves to a declared class-like.
     *
     * The forward gate catches an undocumented class; this one catches a
     * documented class that no longer exists (a deleted seam left in the
     * table). Checking the FQCN, not the file path, also catches a rename
     * whose old file survives. Both directions are needed for the page to be
     * a map.
     */
    public function testEveryDocumentedClassExists(): void
    {
        $reference = (string) file_get_contents(dirname(__DIR__) . '/docs/user/api-reference.md');
        $documented = self::documentedClasses($reference);
        $missing = [];

        foreach (array_keys($documented) as $name) {
            $fqcn = 'AlFalaq\\AlFalaq\\' . $name;

            if (! class_exists($fqcn) && ! interface_exists($fqcn) && ! trait_exists($fqcn)) {
                $missing[] = $name;
            }
        }

        self::assertGreaterThanOrEqual(
            80,
            count($documented),
            'The reference scan found too few entries; this gate would pass vacuously.',
        );

        self::assertSame([], $missing, sprintf(
            'docs/user/api-reference.md names classes that do not exist: %s',
            implode(', ', $missing),
        ));
    }

    /**
     * Class names documented in the first column of a reference table.
     *
     * Only the Class column counts: a name mentioned in prose, or in a
     * "Key members" cell, does not document the class. Each entry is the
     * exact backticked span, so a longer name can never stand in for a
     * shorter one (QiblaResultX does not document QiblaResult).
     *
     * @param string $reference Full text of the reference page.
     * @return array<string, true> Namespace-relative names as keys.
     */
    private static function documentedClasses(string $reference): array
    {
        $documented = [];
        $lines = preg_split('/\R/', $reference);

        if ($lines === false) {
            $lines = [];
        }

        foreach ($lines as $line) {
            if (! str_starts_with($line, '|')) {
                continue;
            }

            $cells = explode('|', $line);

            // | Class | Key members | — cells[0] is the empty edge, cells[1]
            // is the Class column itself.
            if (count($cells) < 3) {
                continue;
            }

            preg_match_all('/`([A-Za-z0-9_\\\\]+)`/', $cells[1], $matches);

            foreach ($matches[1] as $name) {
                if (str_contains($name, '\\')) {
                    $documented[$name] = true;
                    continue;
                }

                // Root-level classes have no namespace separator. Record only when the
                // name resolves to a real public class-like, preserving the exclusion of
                // dotted/underscored identity ids.
                $fqcn = self::PREFIX . $name;

                if (class_exists($fqcn) || interface_exists($fqcn) || trait_exists($fqcn) || enum_exists($fqcn)) {
                    $documented[$name] = true;
                }
            }
        }

        return $documented;
    }

    /**
     * Backticked identities in the reference, including non-class rows.
     *
     * @param string $reference Full text of the reference page.
     * @return array<string, true> Literal identities as keys.
     */
    private static function documentedIdentities(string $reference): array
    {
        preg_match_all('/`([^`\r\n]+)`/', $reference, $matches);
        $identities = [];

        foreach ($matches[1] as $identity) {
            $identities[$identity] = true;
        }

        return $identities;
    }

    /**
     * Public class-likes in src/, excluding the internal namespaces.
     *
     * @return list<class-string> Fully-qualified class names.
     */
    private static function publicClasses(): array
    {
        // Normalize separators: the Windows release gate runs this suite, and
        // a mismatch between the iterator's paths and the prefix would make
        // the internal-namespace skips silently stop matching.
        $root = str_replace('\\', '/', dirname(__DIR__));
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

            $pathname = str_replace('\\', '/', $file->getPathname());
            $relative = substr($pathname, strlen($root . '/src/'), -4);

            if (str_starts_with($relative, 'Hijri/Data/')
                || (str_starts_with($relative, 'Astro/') && ! in_array($relative, self::ASTRO_PUBLIC, true))) {
                continue;
            }

            $fqcn = $prefix . str_replace('/', '\\', $relative);

            if (class_exists($fqcn) || interface_exists($fqcn) || trait_exists($fqcn) || enum_exists($fqcn)) {
                $classes[] = $fqcn;
            }
        }

        sort($classes);

        return $classes;
    }

    /**
     * Read the checked-in inventory artefact.
     *
     * @return array<string, mixed> Decoded artefact.
     */
    private static function inventory(): array
    {
        $path = dirname(__DIR__) . '/' . self::INVENTORY_PATH;
        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded, 'The public API inventory must be a JSON object.');

        $result = [];

        foreach ($decoded as $key => $value) {
            self::assertIsString($key, 'Inventory keys must be strings.');
            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Assert that every reserved row carries its register's status.
     *
     * Class rows are checked against discovery and the API reference; every
     * other shipped core row must have its literal id documented in the
     * reference too, so a non-class identity cannot flip to shipped silently.
     * External-scope rows stay reserved. Discovery and documentation are
     * injectable so synthetic probes can exercise every branch.
     *
     * @param list<array<string, mixed>> $rows Reserved identifier rows.
     * @param list<string> $discovered Fully-qualified class names found by discovery.
     * @param array<string, true> $documented Namespace-relative documented class names.
     * @param array<string, true> $documentedIdentities Literal documented identities.
     * @return void
     */
    private static function assertReservedStatuses(
        array $rows,
        array $discovered,
        array $documented,
        array $documentedIdentities = [],
    ): void {
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $kind = $row['kind'] ?? null;
            $scope = $row['scope'] ?? null;
            $status = $row['status'] ?? null;
            $shippedIn = $row['shipped_in'] ?? null;
            self::assertIsString($id, 'Reserved rows need a string id.');
            self::assertIsString($kind, 'Reserved rows need a string kind.');
            self::assertIsString($scope, 'Reserved rows need a string scope.');
            self::assertIsString($status, 'Reserved rows need a string status.');
            self::assertTrue($shippedIn === null || is_string($shippedIn), 'Reserved rows need a string or null shipped_in.');

            $classId = $kind === 'class' ? self::resolveClassId($id, $discovered) : $id;

            $expected = match (true) {
                $scope === 'external' => 'reserved',
                $kind === 'class' => in_array($classId, $discovered, true) ? 'shipped' : 'reserved',
                default => $shippedIn !== null ? 'shipped' : 'reserved',
            };

            self::assertSame(
                $expected,
                $status,
                sprintf('Reserved identifier %s has status %s, expected %s.', $id, $status, $expected),
            );

            if ($kind === 'class' && $status === 'shipped') {
                self::assertArrayHasKey(
                    substr($classId, strlen(self::PREFIX)),
                    $documented,
                    sprintf('Shipped reserved class %s is missing from the API reference.', $classId),
                );
            } elseif ($status === 'shipped') {
                self::assertArrayHasKey(
                    $id,
                    $documentedIdentities,
                    sprintf('Shipped reserved identity %s is missing from the API reference.', $id),
                );
            }
        }
    }

    /**
     * Resolve a short class reservation to the FQCN discovery found for it.
     *
     * The frozen registers name several reserved classes by short id
     * (`LocaleId`, `DeltaTProvider`, `BatchRow`). Discovery is the only
     * in-tree evidence of their canonical namespace; an unresolved short id
     * stays as-is and cannot be mistaken for a shipped class.
     *
     * @param string $id Reserved identifier.
     * @param list<string> $discovered Fully-qualified class names from src/.
     * @return string FQCN when resolved, otherwise the original id.
     */
    private static function resolveClassId(string $id, array $discovered): string
    {
        if (str_starts_with($id, self::PREFIX)) {
            return $id;
        }

        foreach ($discovered as $fqcn) {
            $position = strrpos($fqcn, '\\');

            if ($position !== false && substr($fqcn, $position + 1) === $id) {
                return $fqcn;
            }
        }

        return $id;
    }

    /**
     * Build one reserved row for a probe.
     *
     * @param string $id Stable identifier.
     * @param string $kind Identifier kind.
     * @param string $status Seed status.
     * @param string $scope Core or external scope.
     * @return array<string, string|null> Probe row.
     */
    private static function reservedRow(string $id, string $kind, string $status, string $scope): array
    {
        return [
            'id' => $id,
            'kind' => $kind,
            'status' => $status,
            'scope' => $scope,
            'shipped_in' => $status === 'shipped' ? 'probe' : null,
            'notes' => 'synthetic probe',
        ];
    }

    /**
     * Assert that a probe row set is rejected by the reserved rule.
     *
     * @param list<array<string, mixed>> $rows Probe rows.
     * @param list<string> $discovered Injectable discovery result.
     * @param array<string, true> $documented Injectable reference result.
     * @return void
     */
    private static function assertRuleFails(array $rows, array $discovered, array $documented): void
    {
        try {
            self::assertReservedStatuses($rows, $discovered, $documented);
        } catch (AssertionFailedError) {
            return;
        }

        self::fail('The reserved-identifier rule accepted an invalid row.');
    }
}
