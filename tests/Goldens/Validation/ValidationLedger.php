<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use JsonException;
use ValueError;

/**
 * Checked-in validation ledger and its offline shape/non-vacuity rules.
 */
final readonly class ValidationLedger
{
    /** @var list<string> */
    private const CONTEXTS = [
        'prayer', 'qibla', 'moon', 'hijri',
        'p2.1.models', 'p2.2.moon', 'p2.3.qibla.magnetic', 'p2.4.profiles',
    ];

    /** @var list<string> */
    private const MOON_PAYLOADS = ['sky_position', 'conjunction', 'moonset_diagnostics', 'series', 'observation_report'];

    /**
     * Bind a decoded ledger.
     *
     * @param array<string, SourceIdentity> $sources Sources keyed by stable id.
     * @param list<ValidationVector> $vectors Declared validation vectors.
     * @param list<array{context: string, reason: string, adr: string, payload?: string}> $documentedGaps ADR-backed evidence gaps.
     */
    public function __construct(
        public string $schemaVersion,
        public array $sources,
        public array $vectors,
        public array $documentedGaps,
    ) {}

    /**
     * Load and decode a ledger file, normalizing malformed rows to ValidationException.
     *
     * @param string $path Path to the checked-in JSON ledger.
     */
    public static function load(string $path): self
    {
        $data = self::decode($path);
        $schemaVersion = self::requireString($data, 'schema_version', 'ledger');

        $sources = [];
        $sourceRows = self::requireRows($data, 'sources');

        foreach ($sourceRows as $index => $row) {
            $label = sprintf('sources[%d]', $index);
            $sourceRow = self::requireRow($row, $label);

            $source = new SourceIdentity(
                self::requireString($sourceRow, 'id', $label),
                self::requireString($sourceRow, 'title', $label),
                self::requireString($sourceRow, 'locator', $label),
                self::requireString($sourceRow, 'version_or_date', $label),
                self::requireString($sourceRow, 'accessed_on', $label),
                self::requireString($sourceRow, 'license', $label),
                self::requireBool($sourceRow, 'independent_of_pin', $label),
            );

            if (isset($sources[$source->id])) {
                throw new ValidationException(sprintf('Duplicate validation source id "%s".', $source->id));
            }

            $sources[$source->id] = $source;
        }

        $vectors = [];
        $vectorRows = self::requireRows($data, 'vectors');

        foreach ($vectorRows as $index => $row) {
            $label = sprintf('vectors[%d]', $index);
            $vectorRow = self::requireRow($row, $label);
            $sourceId = self::requireString($vectorRow, 'source_id', $label);

            if (! isset($sources[$sourceId])) {
                throw new ValidationException(sprintf(
                    'Validation vector %s references missing source %s.',
                    self::requireString($vectorRow, 'id', $label),
                    $sourceId,
                ));
            }

            $toleranceLabel = $label . '.tolerance';
            $toleranceRow = self::requireRow($vectorRow['tolerance'] ?? null, $toleranceLabel);

            $vectors[] = new ValidationVector(
                self::requireString($vectorRow, 'id', $label),
                self::requireString($vectorRow, 'context', $label),
                self::requireString($vectorRow, 'output_field', $label),
                self::category(self::requireString($vectorRow, 'category', $label), $label),
                $sources[$sourceId],
                self::requireString($vectorRow, 'location', $label),
                self::requireString($vectorRow, 'observation_date', $label),
                self::requireString($vectorRow, 'input_frame', $label),
                self::requireString($vectorRow, 'expected_unit', $label),
                new Tolerance(
                    self::requireString($toleranceRow, 'unit', $toleranceLabel),
                    self::optionalFloat($toleranceRow, 'absolute', $toleranceLabel),
                    self::optionalFloat($toleranceRow, 'relative', $toleranceLabel),
                    self::optionalString($toleranceRow, 'rule', $toleranceLabel) ?? 'abs_or_rel',
                ),
                self::requireString($vectorRow, 'interpretation', $label),
                self::requireString($vectorRow, 'fixture_path', $label),
                self::optionalString($vectorRow, 'policy_difference_adr', $label),
                self::optionalArray($vectorRow, 'bindings', $label),
            );
        }

        /** @var list<array{context: string, reason: string, adr: string, payload?: string}> $gaps */
        $gaps = [];
        $gapRows = self::requireRows($data, 'documented_gaps');

        foreach ($gapRows as $index => $row) {
            $label = sprintf('documented_gaps[%d]', $index);
            $gapRow = self::requireRow($row, $label);
            $context = self::requireString($gapRow, 'context', $label);

            if (! in_array($context, self::CONTEXTS, true)) {
                throw new ValidationException(sprintf('Unknown validation gap context "%s".', $context));
            }

            $payload = self::optionalString($gapRow, 'payload', $label);
            if ($payload !== null && ! in_array($payload, self::MOON_PAYLOADS, true)) {
                throw new ValidationException(sprintf('Unknown Moon payload "%s" in %s.', $payload, $label));
            }

            $gap = [
                'context' => $context,
                'reason' => self::requireString($gapRow, 'reason', $label),
                'adr' => self::requireString($gapRow, 'adr', $label),
            ];
            if ($payload !== null) {
                $gap['payload'] = $payload;
            }
            $gaps[] = $gap;
        }

        return new self($schemaVersion, $sources, $vectors, $gaps);
    }

    /**
     * Validate shape, fixture paths, ADR paths and per-context non-vacuity.
     */
    public function assertValid(): void
    {
        if ($this->schemaVersion !== '1.0') {
            throw new ValidationException(sprintf('Unsupported validation ledger schema "%s".', $this->schemaVersion));
        }

        $ids = [];

        foreach ($this->vectors as $vector) {
            if (isset($ids[$vector->id])) {
                throw new ValidationException(sprintf('Duplicate validation vector id "%s".', $vector->id));
            }

            $ids[$vector->id] = true;

            if ($vector->bindings !== []) {
                foreach (['model_version', 'input_assumptions', 'applicability_status'] as $fact) {
                    if (! array_key_exists($fact, $vector->bindings)) {
                        throw new ValidationException(sprintf('Validation vector %s lacks binding %s.', $vector->id, $fact));
                    }
                }
            }

            if (! is_file(dirname(__DIR__, 3) . '/' . $vector->fixturePath)) {
                throw new ValidationException(sprintf('Validation fixture %s does not exist.', $vector->fixturePath));
            }

            if ($vector->policyDifferenceAdr !== null && ! is_file(dirname(__DIR__, 3) . '/' . $vector->policyDifferenceAdr)) {
                throw new ValidationException(sprintf('Validation policy ADR %s does not exist.', $vector->policyDifferenceAdr));
            }
        }

        foreach ($this->documentedGaps as $gap) {
            if (trim($gap['reason']) === '' || trim($gap['adr']) === '') {
                throw new ValidationException('A documented validation gap needs a reason and ADR.');
            }

            if (! is_file(dirname(__DIR__, 3) . '/' . $gap['adr'])) {
                throw new ValidationException(sprintf('Validation gap ADR %s does not exist.', $gap['adr']));
            }
        }

        foreach (self::CONTEXTS as $context) {
            if (! $this->hasCoverage($context)) {
                throw new ValidationException(sprintf('No validation coverage for %s.', $context));
            }
        }
    }

    /**
     * Whether a context has independent evidence or an ADR-backed gap.
     *
     * @param string $context Public context to check.
     */
    public function hasCoverage(string $context): bool
    {
        foreach ($this->vectors as $vector) {
            if ($vector->context === $context && $vector->isIndependentEvidence()) {
                return true;
            }
        }

        foreach ($this->documentedGaps as $gap) {
            if ($gap['context'] === $context) {
                return true;
            }
        }

        return false;
    }

    /**
     * Decode a ledger file into its top-level row map.
     *
     * @param string $path Ledger file path.
     * @return array<array-key, mixed> Decoded ledger map.
     */
    private static function decode(string $path): array
    {
        try {
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ValidationException(sprintf('Cannot decode validation ledger %s: %s.', $path, $exception->getMessage()));
        }

        if (! is_array($data)) {
            throw new ValidationException(sprintf('Validation ledger %s must contain a JSON object.', $path));
        }

        return $data;
    }

    /**
     * Read a top-level list of rows from a decoded ledger.
     *
     * @param array<array-key, mixed> $data Decoded ledger map.
     * @param string $key Top-level key holding the list.
     * @return list<mixed> Rows in file order.
     */
    private static function requireRows(array $data, string $key): array
    {
        if (array_key_exists($key, $data) && $data[$key] === null) {
            throw new ValidationException(sprintf('Validation ledger %s must be a list, not null.', $key));
        }

        $rows = $data[$key] ?? [];

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new ValidationException(sprintf('Validation ledger %s must be a list.', $key));
        }

        return $rows;
    }

    /**
     * Normalize a non-object row to a ValidationException.
     *
     * @param mixed $value Decoded row.
     * @param string $label Row label for the error message.
     * @return array<array-key, mixed> Row fields.
     */
    private static function requireRow(mixed $value, string $label): array
    {
        if (! is_array($value)) {
            throw new ValidationException(sprintf('%s must be an object.', $label));
        }

        return $value;
    }

    /**
     * Read a required string field from a row.
     *
     * @param array<array-key, mixed> $row Row fields.
     * @param string $key Field name.
     * @param string $label Row label for the error message.
     */
    private static function requireString(array $row, string $key, string $label): string
    {
        $value = $row[$key] ?? null;

        if (! is_string($value)) {
            throw new ValidationException(sprintf('%s.%s must be a string.', $label, $key));
        }

        return $value;
    }

    /**
     * Read an optional string field from a row.
     *
     * @param array<array-key, mixed> $row Row fields.
     * @param string $key Field name.
     * @param string $label Row label for the error message.
     */
    private static function optionalString(array $row, string $key, string $label): ?string
    {
        $value = $row[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new ValidationException(sprintf('%s.%s must be a string when present.', $label, $key));
        }

        return $value;
    }

    /**
     * Read an optional associative object field from a row.
     *
     * @param array<array-key, mixed> $row Decoded row.
     * @param string $key Field name.
     * @param string $label Row label for the error message.
     * @return array<string, mixed> Validated associative array.
     */
    private static function optionalArray(array $row, string $key, string $label): array
    {
        $value = $row[$key] ?? null;

        if ($value === null) {
            return [];
        }

        if (! is_array($value) || array_is_list($value)) {
            throw new ValidationException(sprintf('%s.%s must be an object when present.', $label, $key));
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    /**
     * Read a required boolean field from a row.
     *
     * @param array<array-key, mixed> $row Row fields.
     * @param string $key Field name.
     * @param string $label Row label for the error message.
     */
    private static function requireBool(array $row, string $key, string $label): bool
    {
        $value = $row[$key] ?? null;

        if (! is_bool($value)) {
            throw new ValidationException(sprintf('%s.%s must be a boolean.', $label, $key));
        }

        return $value;
    }

    /**
     * Read an optional finite numeric bound from a tolerance row.
     *
     * @param array<array-key, mixed> $row Tolerance fields.
     * @param string $key Field name.
     * @param string $label Row label for the error message.
     */
    private static function optionalFloat(array $row, string $key, string $label): ?float
    {
        $value = $row[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_float($value) && ! is_int($value)) {
            throw new ValidationException(sprintf('%s.%s must be a number when present.', $label, $key));
        }

        return (float) $value;
    }

    /**
     * Convert a wire category value into the frozen enum.
     *
     * @param string $value Wire value.
     * @param string $label Vector label for the error message.
     */
    private static function category(string $value, string $label): ReferenceCategory
    {
        try {
            return ReferenceCategory::from($value);
        } catch (ValueError) {
            throw new ValidationException(sprintf('%s.category "%s" is not a known reference category.', $label, $value));
        }
    }
}
