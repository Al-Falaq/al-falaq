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

            $document = self::stringKeyed(self::decode($id, 'schema'));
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
            $schema = self::stringKeyed(self::decode($id, 'schema'));
            self::assertNull(self::validate(self::decode($id, 'valid'), $schema, $id), sprintf('%s valid fixture must pass.', $id));
            self::assertNotNull(self::validate(self::decode($id, 'invalid'), $schema, $id), sprintf('%s invalid fixture must fail.', $id));
        }
    }

    /**
     * The three version namespaces stay independent.
     *
     * @return void
     */
    public function testSchemaVersionsStayIndependent(): void
    {
        self::assertSame('1.0', self::stringKeyed(self::decode('alfalaq.schema-envelope', 'schema'))['x-schema-version'] ?? null);
        self::assertSame('1.1', self::stringKeyed(self::decode('alfalaq.metadata', 'schema'))['x-schema-version'] ?? null);

        foreach (self::shippedIds() as $id) {
            if ($id !== 'alfalaq.metadata') {
                self::assertSame('1.0', self::stringKeyed(self::decode($id, 'schema'))['x-schema-version'] ?? null, sprintf('%s payload must start at 1.0.', $id));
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
        $decoded = json_decode(
            (string) file_get_contents(dirname(__DIR__, 2) . '/docs/artifacts/public-api-inventory.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        self::assertIsArray($decoded);
        $inventory = self::stringKeyed($decoded);

        self::assertArrayHasKey('schemas', $inventory);
        self::assertIsArray($inventory['schemas']);
        $ids = [];

        foreach ($inventory['schemas'] as $row) {
            self::assertIsArray($row);
            self::assertIsString($row['status'] ?? null);
            self::assertIsString($row['id'] ?? null);

            if ($row['status'] === 'shipped') {
                $ids[] = $row['id'];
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
     * Decode one checked-in JSON file (object or array document).
     *
     * @param string $id Schema id.
     * @param string $suffix schema, valid or invalid.
     * @return array<mixed> Decoded document.
     */
    private static function decode(string $id, string $suffix): array
    {
        $decoded = json_decode((string) file_get_contents(self::path($id, $suffix)), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * Narrow a decoded JSON object to a string-keyed array.
     *
     * JSON arrays decode to integer keys; schema documents and the inventory
     * are objects, so non-string keys are not part of their contract.
     *
     * @param mixed $value Decoded JSON object.
     * @return array<string, mixed> String-keyed copy.
     */
    private static function stringKeyed(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $result[$key] = $item;
            }
        }

        return $result;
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
        $types = [];
        $declaredType = $schema['type'] ?? null;

        if (is_string($declaredType)) {
            $types[] = $declaredType;
        } elseif (is_array($declaredType)) {
            foreach ($declaredType as $candidate) {
                if (is_string($candidate)) {
                    $types[] = $candidate;
                }
            }
        }

        if ($types !== [] && ! self::matchesType($value, $types)) {
            return sprintf('%s: expected %s, got %s', $path, implode('|', $types), get_debug_type($value));
        }

        if (array_key_exists('const', $schema) && $value !== $schema['const']) {
            return sprintf('%s: const mismatch', $path);
        }

        $enum = $schema['enum'] ?? null;

        if (is_array($enum) && ! in_array($value, $enum, true)) {
            return sprintf('%s: value outside enum', $path);
        }

        if (is_string($value)) {
            $pattern = $schema['pattern'] ?? null;

            if (is_string($pattern) && preg_match('/' . str_replace('/', '\\/', $pattern) . '/', $value) !== 1) {
                return sprintf('%s: pattern mismatch', $path);
            }

            $minLength = $schema['minLength'] ?? null;

            if (is_int($minLength) && strlen($value) < $minLength) {
                return sprintf('%s: too short', $path);
            }

            $format = $schema['format'] ?? null;

            if (is_string($format)) {
                $regex = match ($format) {
                    'date-time' => '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\+00:00|Z)$/',
                    'date' => '/^\d{4}-\d{2}-\d{2}$/',
                    default => null,
                };

                if ($regex !== null && preg_match($regex, $value) !== 1) {
                    return sprintf('%s: bad %s format', $path, $format);
                }
            }
        }

        if (is_int($value) || is_float($value)) {
            $minimum = $schema['minimum'] ?? null;
            $maximum = $schema['maximum'] ?? null;

            if ((is_int($minimum) || is_float($minimum)) && $value < $minimum) {
                return sprintf('%s: below minimum', $path);
            }

            if ((is_int($maximum) || is_float($maximum)) && $value > $maximum) {
                return sprintf('%s: above maximum', $path);
            }
        }

        if (is_array($value)) {
            $required = $schema['required'] ?? [];

            if (is_array($required)) {
                foreach ($required as $key) {
                    if ((! is_string($key) && ! is_int($key)) || ! array_key_exists($key, $value)) {
                        return sprintf('%s.%s: required key missing', $path, is_scalar($key) ? (string) $key : '?');
                    }
                }
            }

            $properties = $schema['properties'] ?? [];

            if (! is_array($properties)) {
                $properties = [];
            }

            $noAdditional = ($schema['additionalProperties'] ?? true) === false;

            foreach ($value as $key => $item) {
                $property = $properties[$key] ?? null;

                if (is_array($property)) {
                    $failure = self::validate($item, self::stringKeyed($property), $path . '.' . $key);

                    if ($failure !== null) {
                        return $failure;
                    }
                } elseif ($noAdditional) {
                    return sprintf('%s.%s: additional key', $path, $key);
                }
            }

            $items = $schema['items'] ?? null;

            if (is_array($items)) {
                foreach ($value as $index => $item) {
                    $failure = self::validate($item, self::stringKeyed($items), $path . '[' . $index . ']');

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
