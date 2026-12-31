<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

/**
 * Minimal JSON Schema validator for the keyword subset used by checked-in schemas.
 *
 * Supports `type`, `oneOf`, `const`, `enum`, `pattern` (Unicode-aware, per
 * JSON Schema 2020-12), `minLength`,
 * `format` (date-time/date), `minimum`, `exclusiveMinimum`, `maximum`,
 * `exclusiveMaximum`, `minItems`, `maxItems`, `required`, `properties`,
 * `additionalProperties`, and `items`.
 */
final class JsonSchemaValidator
{
    /**
     * ECMAScript (JSON Schema 2020-12) whitespace class.
     *
     * PCRE `/u` whitespace differs from ECMAScript (notably U+0085 and U+FEFF),
     * so `\s` and `\S` are translated to this explicit class before matching.
     */
    private const ECMASCRIPT_WHITESPACE = '\x20\x09\x0A\x0B\x0C\x0D\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}';

    /**
     * Validate one value against a schema document or sub-schema.
     *
     * @param mixed $value Candidate value.
     * @param array<string, mixed> $schema Schema document or sub-schema.
     * @param string $path Current path for error messages.
     * @return string|null Failure reason, or null when valid.
     */
    public static function validate(mixed $value, array $schema, string $path = '$'): ?string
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

            if (is_string($pattern)) {
                $pattern = str_replace(
                    ['\\S', '\\s'],
                    ['[^' . self::ECMASCRIPT_WHITESPACE . ']', '[' . self::ECMASCRIPT_WHITESPACE . ']'],
                    $pattern,
                );

                // ECMA-262 `$` matches only at the true end of the string;
                // PCRE `$` also matches before a trailing newline. Anchor `$`
                // to `\z` so JSON Schema patterns match PHP's `\A...\z` guards.
                $anchored = str_starts_with($pattern, '^') ? '\\A' . substr($pattern, 1) : $pattern;

                if (str_ends_with($anchored, '$') && ! str_ends_with($anchored, '\\$')) {
                    $anchored = substr($anchored, 0, -1) . '\\z';
                }

                if (preg_match('/' . str_replace('/', '\\/', $anchored) . '/u', $value) !== 1) {
                    return sprintf('%s: pattern mismatch', $path);
                }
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
            $exclusiveMinimum = $schema['exclusiveMinimum'] ?? null;
            $maximum = $schema['maximum'] ?? null;
            $exclusiveMaximum = $schema['exclusiveMaximum'] ?? null;

            if ((is_int($minimum) || is_float($minimum)) && $value < $minimum) {
                return sprintf('%s: below minimum', $path);
            }

            if ((is_int($exclusiveMinimum) || is_float($exclusiveMinimum)) && $value <= $exclusiveMinimum) {
                return sprintf('%s: at or below exclusive minimum', $path);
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
                $minItems = $schema['minItems'] ?? null;
                $maxItems = $schema['maxItems'] ?? null;

                if (is_int($minItems) && count($value) < $minItems) {
                    return sprintf('%s: too few items', $path);
                }

                if (is_int($maxItems) && count($value) > $maxItems) {
                    return sprintf('%s: too many items', $path);
                }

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
     * Narrow a decoded JSON object to a string-keyed array.
     *
     * JSON arrays decode to integer keys; schema documents and the inventory
     * are objects, so non-string keys are not part of their contract.
     *
     * @param mixed $value Decoded JSON object or array.
     * @return array<string, mixed> String-keyed copy.
     */
    public static function stringKeyed(mixed $value): array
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
