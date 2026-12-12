<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use PHPUnit\Framework\TestCase;

/**
 * Checked-in JSON Schema documents and their valid/invalid fixtures.
 */
final class SchemaDocumentsTest extends TestCase
{
    /**
     * Every shipped §9 schema id has a document and both fixtures.
     *
     * @return void
     */
    public function testEveryShippedSchemaIdHasADocumentAndFixtures(): void
    {
        foreach (self::shippedIds() as $id) {
            foreach (['schema', 'valid', 'invalid'] as $suffix) {
                self::assertFileExists(self::path($id, $suffix), sprintf('Missing %s fixture for %s.', $suffix, $id));
            }

            $document = self::decode($id, 'schema');
            self::assertSame('https://json-schema.org/draft/2020-12/schema', $document['$schema'] ?? null);
            self::assertSame($id, $document['$id'] ?? null);

            if (($document['type'] ?? null) === 'object') {
                self::assertIsArray($document['properties'] ?? null, sprintf('%s must declare properties.', $id));
            } else {
                self::assertIsArray($document['items'] ?? null, sprintf('%s must declare items.', $id));
            }
        }

        self::assertGreaterThanOrEqual(14, count(self::shippedIds()));
    }

    /**
     * Valid fixtures validate; invalid fixtures fail for a named reason.
     *
     * @return void
     */
    public function testValidFixturesValidateAndInvalidOnesFail(): void
    {
        foreach (self::shippedIds() as $id) {
            self::assertNull(self::validate(self::decode($id, 'valid'), self::decode($id, 'schema'), $id), sprintf('%s valid fixture must pass.', $id));
            self::assertNotNull(self::validate(self::decode($id, 'invalid'), self::decode($id, 'schema'), $id), sprintf('%s invalid fixture must fail.', $id));
        }
    }

    /**
     * The three version namespaces stay independent.
     *
     * @return void
     */
    public function testSchemaVersionsStayIndependent(): void
    {
        self::assertSame('1.0', self::decode('alfalaq.schema-envelope', 'schema')['x-schema-version'] ?? null);
        self::assertSame('1.1', self::decode('alfalaq.metadata', 'schema')['x-schema-version'] ?? null);

        foreach (self::shippedIds() as $id) {
            if ($id !== 'alfalaq.metadata') {
                self::assertSame('1.0', self::decode($id, 'schema')['x-schema-version'] ?? null, sprintf('%s payload must start at 1.0.', $id));
            }
        }
    }

    /**
     * Shipped schema ids from the generated inventory.
     *
     * @return list<string> Sorted shipped schema ids.
     */
    private static function shippedIds(): array
    {
        $inventory = json_decode(
            (string) file_get_contents(dirname(__DIR__, 2) . '/docs/artifacts/public-api-inventory.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        $ids = [];

        foreach ($inventory['schemas'] as $row) {
            if ($row['status'] === 'shipped') {
                $ids[] = (string) $row['id'];
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * Absolute path of one checked-in JSON file.
     *
     * @param string $id Schema id.
     * @param string $suffix schema, valid or invalid.
     * @return string Absolute file path.
     */
    private static function path(string $id, string $suffix): string
    {
        return dirname(__DIR__, 2) . '/docs/schemas/' . $id . '.' . $suffix . '.json';
    }

    /**
     * Decode one checked-in JSON file.
     *
     * @param string $id Schema id.
     * @param string $suffix schema, valid or invalid.
     * @return array<string, mixed> Decoded document.
     */
    private static function decode(string $id, string $suffix): array
    {
        $decoded = json_decode((string) file_get_contents(self::path($id, $suffix)), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * Validate one value against the keyword subset used by our documents.
     *
     * @param mixed $value Candidate value.
     * @param array<string, mixed> $schema Schema document or sub-schema.
     * @param string $path Current path for error messages.
     * @return string|null Failure reason, or null when valid.
     */
    private static function validate(mixed $value, array $schema, string $path): ?string
    {
        $types = isset($schema['type'])
            ? (is_array($schema['type']) ? $schema['type'] : [$schema['type']])
            : [];

        if ($types !== [] && ! self::matchesType($value, $types)) {
            return sprintf('%s: expected %s, got %s', $path, implode('|', $types), get_debug_type($value));
        }

        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return sprintf('%s: const mismatch', $path);
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            return sprintf('%s: value outside enum', $path);
        }

        if (is_string($value)) {
            if (isset($schema['pattern']) && preg_match('/' . str_replace('/', '\\/', (string) $schema['pattern']) . '/', $value) !== 1) {
                return sprintf('%s: pattern mismatch', $path);
            }

            if (isset($schema['minLength']) && strlen($value) < $schema['minLength']) {
                return sprintf('%s: too short', $path);
            }

            if (isset($schema['format'])) {
                $format = match ($schema['format']) {
                    'date-time' => '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\+00:00|Z)$/',
                    'date' => '/^\d{4}-\d{2}-\d{2}$/',
                    default => null,
                };

                if ($format !== null && preg_match($format, $value) !== 1) {
                    return sprintf('%s: bad %s format', $path, $schema['format']);
                }
            }
        }

        if (is_int($value) || is_float($value)) {
            if (isset($schema['minimum']) && $value < $schema['minimum']) {
                return sprintf('%s: below minimum', $path);
            }

            if (isset($schema['maximum']) && $value > $schema['maximum']) {
                return sprintf('%s: above maximum', $path);
            }
        }

        if (is_array($value)) {
            foreach ($schema['required'] ?? [] as $key) {
                if (! array_key_exists($key, $value)) {
                    return sprintf('%s.%s: required key missing', $path, $key);
                }
            }

            foreach ($value as $key => $item) {
                if (isset($schema['properties'][$key])) {
                    $failure = self::validate($item, $schema['properties'][$key], $path . '.' . $key);

                    if ($failure !== null) {
                        return $failure;
                    }
                } elseif (($schema['additionalProperties'] ?? true) === false) {
                    return sprintf('%s.%s: additional key', $path, $key);
                }
            }

            if (isset($schema['items'])) {
                foreach ($value as $index => $item) {
                    $failure = self::validate($item, $schema['items'], $path . '[' . $index . ']');

                    if ($failure !== null) {
                        return $failure;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Whether a decoded JSON value matches one of the declared types.
     *
     * @param mixed $value Candidate value.
     * @param list<string> $types Declared JSON Schema types.
     * @return bool True on a type match.
     */
    private static function matchesType(mixed $value, array $types): bool
    {
        foreach ($types as $type) {
            $match = match ($type) {
                // json_decode(..., true) makes {} and [] both empty PHP arrays;
                // an empty array is accepted as either JSON object or array.
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)),
                'array' => is_array($value) && array_is_list($value),
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'null' => $value === null,
                default => false,
            };

            if ($match) {
                return true;
            }
        }

        return false;
    }
}
