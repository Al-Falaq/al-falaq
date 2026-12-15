<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\BatchTimetableService;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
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
                self::assertInstanceOf(\stdClass::class, $document['properties'] ?? null, sprintf('%s must declare properties.', $id));
            } else {
                self::assertInstanceOf(\stdClass::class, $document['items'] ?? null, sprintf('%s must declare items.', $id));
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
     * Extra fixtures cover array payloads and row-level constraints.
     *
     * @return void
     */
    public function testAdditionalFixturesFollowTheirExpectedOutcome(): void
    {
        $cases = [
            ['alfalaq.schema-envelope', 'timetable.valid', true],
            ['alfalaq.prayer.timetable', 'invalid-row', false],
            ['alfalaq.batch.row', 'valid-failure', true],
            ['alfalaq.batch.row', 'invalid-top-status', false],
            ['alfalaq.batch.row', 'invalid-both-null', false],
            ['alfalaq.batch.row', 'invalid-both-populated', false],
        ];

        foreach ($cases as [$id, $suffix, $expectedValid]) {
            $schema = self::stringKeyed(self::decode($id, 'schema'));
            $failure = self::validate(self::decode($id, $suffix), $schema, $id);

            if ($expectedValid) {
                self::assertNull($failure, sprintf('%s.%s must validate.', $id, $suffix));
            } else {
                self::assertNotNull($failure, sprintf('%s.%s must fail.', $id, $suffix));
            }
        }
    }

    /**
     * A live batch payload matches the checked-in batch-row schema.
     *
     * @return void
     */
    public function testLiveBatchRowPayloadValidatesAgainstTheSchema(): void
    {
        $schema = self::stringKeyed(self::decode('alfalaq.batch.row', 'schema'));
        $rows = BatchTimetableService::default()->monthly(
            Coordinates::fromDegrees(3.139, 101.6869),
            2025,
            3,
            CalculationMethod::JAKIM->defaultParameters(),
        );

        self::assertNotEmpty($rows);
        self::assertNull(
            self::validate(self::jsonRoundTrip($rows[0]->toArray()), $schema, 'alfalaq.batch.row'),
        );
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
     * A Hijri date that is not a Gregorian leap day still validates.
     *
     * @return void
     */
    public function testHijriBoundaryDateUsesTheHijriPatternNotGregorianFormat(): void
    {
        $schema = self::stringKeyed(self::decode('alfalaq.hijri.date', 'schema'));
        $fixture = self::stringKeyed(self::decode('alfalaq.hijri.date', 'valid'));

        self::assertSame('1446-02-29', $fixture['iso'] ?? null);
        self::assertNull(self::validate(self::decode('alfalaq.hijri.date', 'valid'), $schema, 'alfalaq.hijri.date'));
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
            false,
            512,
            JSON_THROW_ON_ERROR,
        );
        $inventory = self::stringKeyed($decoded);

        self::assertArrayHasKey('schemas', $inventory);
        self::assertIsArray($inventory['schemas']);
        $ids = [];

        foreach ($inventory['schemas'] as $row) {
            $entry = self::stringKeyed($row);
            self::assertIsString($entry['status'] ?? null);
            self::assertIsString($entry['id'] ?? null);

            if ($entry['status'] === 'shipped') {
                $ids[] = $entry['id'];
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
     * Decode one checked-in JSON file, preserving object/array identity.
     *
     * @param string $id Schema id.
     * @param string $suffix schema, valid or invalid.
     * @return mixed Decoded document: stdClass for objects, array for arrays.
     */
    private static function decode(string $id, string $suffix): mixed
    {
        return json_decode((string) file_get_contents(self::path($id, $suffix)), false, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Round-trip a PHP payload through JSON so object/array identity matches JSON.
     *
     * @param array<array-key, mixed> $payload PHP payload.
     * @return mixed Decoded JSON document.
     */
    private static function jsonRoundTrip(array $payload): mixed
    {
        return json_decode(
            json_encode($payload, JSON_THROW_ON_ERROR),
            false,
            512,
            JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Narrow a decoded JSON object to a string-keyed array.
     *
     * JSON arrays decode to integer keys; schema documents and the inventory
     * are objects, so non-string keys are not part of their contract.
     *
     * @param mixed $value Decoded JSON object or array.
     * @return array<string, mixed> String-keyed copy.
     */
    private static function stringKeyed(mixed $value): array
    {
        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }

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
     * Narrow a JSON array of strings to a list.
     *
     * @param mixed $value Decoded JSON value.
     * @return list<string> String items.
     */
    private static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $item) {
            if (is_string($item)) {
                $result[] = $item;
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

        $oneOf = $schema['oneOf'] ?? null;

        if (is_array($oneOf)) {
            $matches = 0;

            foreach ($oneOf as $branch) {
                if (! $branch instanceof \stdClass && ! is_array($branch)) {
                    continue;
                }

                if (self::validate($value, self::stringKeyed($branch), $path) === null) {
                    ++$matches;
                }
            }

            if ($matches !== 1) {
                return sprintf('%s: expected exactly one oneOf branch, matched %d', $path, $matches);
            }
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
            $exclusiveMaximum = $schema['exclusiveMaximum'] ?? null;

            if ((is_int($minimum) || is_float($minimum)) && $value < $minimum) {
                return sprintf('%s: below minimum', $path);
            }

            if ((is_int($maximum) || is_float($maximum)) && $value > $maximum) {
                return sprintf('%s: above maximum', $path);
            }

            if ((is_int($exclusiveMaximum) || is_float($exclusiveMaximum)) && $value >= $exclusiveMaximum) {
                return sprintf('%s: at or above exclusive maximum', $path);
            }
        }

        if ($value instanceof \stdClass || is_array($value)) {
            $members = $value instanceof \stdClass ? get_object_vars($value) : $value;
            $isObject = $value instanceof \stdClass;

            foreach (self::stringList($schema['required'] ?? null) as $key) {
                if (! array_key_exists($key, $members)) {
                    return sprintf('%s.%s: required key missing', $path, $key);
                }
            }

            $properties = self::stringKeyed($schema['properties'] ?? null);
            $noAdditional = $isObject && ($schema['additionalProperties'] ?? true) === false;

            foreach ($members as $key => $item) {
                $property = $properties[$key] ?? null;

                if ($property instanceof \stdClass || is_array($property)) {
                    $failure = self::validate($item, self::stringKeyed($property), $path . '.' . $key);

                    if ($failure !== null) {
                        return $failure;
                    }
                } elseif ($noAdditional) {
                    return sprintf('%s.%s: additional key', $path, $key);
                }
            }

            if (is_array($value)) {
                $items = self::stringKeyed($schema['items'] ?? null);

                foreach ($value as $index => $item) {
                    $failure = self::validate($item, $items, $path . '[' . $index . ']');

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
                'object' => $value instanceof \stdClass,
                'array' => is_array($value),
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
