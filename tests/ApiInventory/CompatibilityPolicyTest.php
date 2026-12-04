<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\ApiInventory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Policy-contract tests for the generated inventory and published policy.
 *
 * The fixtures describe migration cases, not fake PHP classes: they assert
 * that the inventory records the fields the policy needs and that the policy
 * page states the corresponding rule.
 */
final class CompatibilityPolicyTest extends TestCase
{
    private const CLASS_FIELDS = [
        'fqcn', 'role', 'namespace', 'classification', 'deprecated_since',
        'migration_note', 'removal_target', 'adr', 'first_version', 'methods',
    ];

    private const METHOD_FIELDS = [
        'name', 'classification', 'deprecated_since', 'migration_note',
        'removal_target', 'adr',
    ];

    private const ROW_FIELDS = [
        'id', 'kind', 'status', 'scope', 'owner_spec', 'first_version', 'notes',
        'classification', 'deprecated_since', 'migration_note', 'removal_target',
        'adr', 'minor', 'unknown_key_tolerance',
    ];

    /**
     * The inventory records every field the migration fixtures compare.
     */
    public function testInventoryRecordsFixtureFields(): void
    {
        $root = dirname(__DIR__, 2);
        $inventory = self::loadJson($root . '/docs/artifacts/public-api-inventory.json');

        foreach (['schema_version', 'envelope_version', 'classes', 'schemas', 'reserved_identifiers'] as $key) {
            self::assertArrayHasKey($key, $inventory);
        }

        $classes = $inventory['classes'];
        self::assertIsArray($classes);
        self::assertNotEmpty($classes);
        $firstClass = $classes[0];
        self::assertIsArray($firstClass);

        foreach (self::CLASS_FIELDS as $field) {
            self::assertArrayHasKey($field, $firstClass);
        }

        $methods = $firstClass['methods'];
        self::assertIsArray($methods);
        self::assertNotEmpty($methods, 'The first public class must expose at least one method.');
        $firstMethod = $methods[0];
        self::assertIsArray($firstMethod);

        foreach (self::METHOD_FIELDS as $field) {
            self::assertArrayHasKey($field, $firstMethod);
        }

        $rows = $inventory['reserved_identifiers'];
        self::assertIsArray($rows);
        self::assertNotEmpty($rows);
        $additive = 0;
        $shippedNonClass = 0;

        foreach ($rows as $row) {
            self::assertIsArray($row);

            foreach (self::ROW_FIELDS as $field) {
                self::assertArrayHasKey($field, $row);
            }

            if ($row['minor'] === true && $row['unknown_key_tolerance'] === true) {
                $additive++;
            }

            if ($row['status'] === 'shipped' && $row['kind'] !== 'class') {
                $shippedNonClass++;
            }
        }

        self::assertGreaterThanOrEqual(1, $additive, 'No additive reserved row carries the minor/unknown-key fields.');
        self::assertGreaterThanOrEqual(1, $shippedNonClass, 'No shipped non-class row is seeded from the register.');
    }

    /**
     * Each migration fixture matches the published policy wording.
     *
     * @param string $fixture Fixture filename.
     * @param list<string> $needles Required phrases on the policy page.
     * @return void
     */
    #[DataProvider('migrationCases')]
    public function testFixtureMatchesPublishedPolicy(string $fixture, array $needles): void
    {
        $root = dirname(__DIR__, 2);
        $case = self::loadJson($root . '/tests/Fixtures/compatibility/' . $fixture);
        $policy = (string) file_get_contents($root . '/docs/user/compatibility.md');
        $inventory = self::loadJson($root . '/docs/artifacts/public-api-inventory.json');

        foreach (['case', 'identity', 'kind', 'expectation'] as $field) {
            self::assertArrayHasKey($field, $case);
        }

        $identity = $case['identity'];
        $kind = $case['kind'];
        self::assertIsString($identity);
        self::assertIsString($kind);

        $entry = self::findInventoryEntry($inventory, $identity, $kind);
        self::assertNotNull($entry, sprintf('%s names an identity absent from the inventory.', $fixture));

        if (($case['hypothetical'] ?? false) !== true) {
            foreach (['kind', 'status', 'classification', 'minor', 'unknown_key_tolerance', 'deprecated_since', 'migration_note', 'removal_target', 'adr'] as $field) {
                if (! array_key_exists($field, $case)) {
                    continue;
                }

                self::assertArrayHasKey($field, $entry, sprintf('%s: field %s is not recorded.', $fixture, $field));
                self::assertSame($case[$field], $entry[$field], sprintf('%s: field %s must match the inventory.', $fixture, $field));
            }
        }

        foreach ($needles as $needle) {
            self::assertStringContainsString($needle, $policy);
        }
    }

    /**
     * Migration cases and the policy phrases they require.
     *
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function migrationCases(): array
    {
        return [
            'additive' => ['additive.json', ['additive minor', 'ignore unknown keys']],
            'deprecated' => ['deprecated.json', ['at least one minor release', 'migration note']],
            'breaking' => ['breaking.json', ['**major**', 'requires an ADR']],
        ];
    }

    /**
     * The wither surface already has one validated copy mechanism.
     *
     * No refactor is authorized by P2.6; this test records the shipped shape
     * so a future change cannot claim the report item was never delivered.
     */
    public function testValidatedCopyMechanismAlreadyShips(): void
    {
        $reflection = new \ReflectionClass(\AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters::class);
        $copyWith = $reflection->getMethod('copyWith');
        self::assertTrue($copyWith->isPrivate(), 'copyWith must stay a private validated copy mechanism.');

        $withers = 0;

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if (str_starts_with($method->getName(), 'with')) {
                $withers++;
            }
        }

        self::assertGreaterThanOrEqual(14, $withers);
    }

    /**
     * Find the inventory row or method a migration fixture describes.
     *
     * A `hypothetical` fixture still has to name a real identity; only its
     * forward-looking field values are exempt from the register comparison.
     *
     * @param array<string, mixed> $inventory Decoded artefact.
     * @param string $identity Reserved id or FQCN::method.
     * @param string $kind Fixture kind.
     * @return array<string, mixed>|null Matching inventory entry, or null.
     */
    private static function findInventoryEntry(array $inventory, string $identity, string $kind): ?array
    {
        if ($kind === 'method') {
            [$class, $method] = array_pad(explode('::', $identity, 2), 2, '');
            $classes = $inventory['classes'] ?? [];
            self::assertIsArray($classes);

            foreach ($classes as $classRow) {
                self::assertIsArray($classRow);

                if (($classRow['fqcn'] ?? null) !== $class) {
                    continue;
                }

                $methods = $classRow['methods'] ?? [];
                self::assertIsArray($methods);

                foreach ($methods as $methodRow) {
                    self::assertIsArray($methodRow);

                    if (($methodRow['name'] ?? null) === $method) {
                        return self::stringKeyed($methodRow);
                    }
                }
            }

            return null;
        }

        foreach (['reserved_identifiers', 'schemas'] as $section) {
            $rows = $inventory[$section] ?? [];
            self::assertIsArray($rows);

            foreach ($rows as $row) {
                self::assertIsArray($row);

                if (($row['id'] ?? null) === $identity) {
                    return self::stringKeyed($row);
                }
            }
        }

        return null;
    }

    /**
     * Rebuild an inventory entry with asserted string keys.
     *
     * @param array<mixed> $row Decoded row or method descriptor.
     * @return array<string, mixed> String-keyed descriptor.
     */
    private static function stringKeyed(array $row): array
    {
        $result = [];

        foreach ($row as $key => $value) {
            self::assertIsString($key, 'Inventory entry keys must be strings.');
            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Read a checked-in JSON fixture or artefact.
     *
     * @param string $path Absolute path.
     * @return array<string, mixed> Decoded object.
     */
    private static function loadJson(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded, sprintf('%s must decode to a JSON object.', $path));

        $result = [];

        foreach ($decoded as $key => $value) {
            self::assertIsString($key, 'JSON object keys must be strings.');
            $result[$key] = $value;
        }

        return $result;
    }
}
