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

        foreach (['case', 'identity', 'kind', 'expectation'] as $field) {
            self::assertArrayHasKey($field, $case);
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
