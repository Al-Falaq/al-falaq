<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\Tests\Goldens\Validation\ValidationLedger;
use PHPUnit\Framework\TestCase;

/**
 * Checked-in validation ledger shape, provenance and non-vacuity.
 */
final class LedgerTest extends TestCase
{
    private const LEDGER = __DIR__ . '/../validation-ledger.json';

    /**
     * The shipped ledger is valid, with reviewed Qibla evidence and three no-source gaps.
     */
    public function testShippedLedgerIsValid(): void
    {
        $ledger = ValidationLedger::load(self::LEDGER);
        $ledger->assertValid();

        self::assertSame('1.0', $ledger->schemaVersion);
        self::assertCount(1, $ledger->sources);
        self::assertCount(2, $ledger->vectors);
        self::assertCount(3, $ledger->documentedGaps);
    }

    /**
     * Every public context has a vector or an ADR-backed gap.
     */
    public function testEveryContextHasIndependentEvidenceOrAnAdrBackedGap(): void
    {
        $ledger = ValidationLedger::load(self::LEDGER);

        foreach (['prayer', 'qibla', 'moon', 'hijri'] as $context) {
            self::assertTrue($ledger->hasCoverage($context), sprintf('No validation coverage for %s.', $context));
        }
    }

    /**
     * A non-empty ledger with an independent vector and a valid policy ADR passes.
     */
    public function testAcceptsNonEmptyLedgerWithIndependentVector(): void
    {
        $data = self::shippedData();

        /** @var list<array<string, mixed>> $sources */
        $sources = $data['sources'];
        $sources[] = self::sourceRow();
        $data['sources'] = $sources;

        /** @var list<array<string, mixed>> $vectors */
        $vectors = $data['vectors'];
        $vectors[] = self::vectorRow([
            'policy_difference_adr' => 'docs/artifacts/2026-12-01-validation-gaps-adr.md',
        ]);
        $data['vectors'] = $vectors;
        $path = self::temporaryLedger($data);

        try {
            $ledger = ValidationLedger::load($path);
            $ledger->assertValid();

            self::assertTrue($ledger->hasCoverage('prayer'));
        } finally {
            unlink($path);
        }
    }

    /**
     * An unknown schema version is rejected by the shape gate.
     */
    public function testRejectsUnknownSchemaVersion(): void
    {
        $path = self::temporaryLedger(['schema_version' => '9.9']);

        try {
            $this->expectException(ValidationException::class);
            ValidationLedger::load($path)->assertValid();
        } finally {
            unlink($path);
        }
    }

    /**
     * A vector referencing an unknown source is rejected at load time.
     */
    public function testRejectsVectorWithoutSource(): void
    {
        /** @var array<string, mixed> $data */
        $data = json_decode((string) file_get_contents(self::LEDGER), true, 512, JSON_THROW_ON_ERROR);

        /** @var list<array<string, mixed>> $vectors */
        $vectors = $data['vectors'] ?? [];
        $vectors[] = [
            'id' => 'prayer.bad-vector',
            'context' => 'prayer',
            'output_field' => 'fajr',
            'category' => 'published_timetable',
            'source_id' => 'missing-source',
            'location' => 'KL',
            'observation_date' => '2025-03-01',
            'input_frame' => 'civil',
            'expected_unit' => 'minute',
            'tolerance' => ['unit' => 'minute', 'absolute' => 1.0, 'rule' => 'abs_le'],
            'interpretation' => 'Test vector.',
            'fixture_path' => 'tests/Goldens/validation/missing.csv',
            'policy_difference_adr' => null,
        ];
        $data['vectors'] = $vectors;
        $path = self::temporaryLedger($data);

        try {
            $this->expectException(ValidationException::class);
            ValidationLedger::load($path)->assertValid();
        } finally {
            unlink($path);
        }
    }

    /**
     * A duplicate source id cannot silently overwrite the first source.
     */
    public function testRejectsDuplicateSourceIds(): void
    {
        $data = self::shippedData();
        $data['sources'] = [self::sourceRow(), self::sourceRow()];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Duplicate validation source id');
        $this->loadTemporaryLedger($data);
    }

    /**
     * Pin parity never satisfies non-vacuity without independent evidence or gaps.
     */
    public function testRejectsPinParityAsOnlyContextCoverage(): void
    {
        $data = self::shippedData();
        $data['sources'] = [self::sourceRow()];
        $data['vectors'] = [self::vectorRow(['category' => 'pin_parity'])];
        $data['documented_gaps'] = [];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('No validation coverage for prayer');
        $this->loadTemporaryLedger($data);
    }

    /**
     * A vector policy-difference ADR must exist on disk.
     */
    public function testRejectsVectorWithMissingPolicyAdr(): void
    {
        $data = self::shippedData();
        $data['sources'] = [self::sourceRow()];
        $data['vectors'] = [self::vectorRow(['policy_difference_adr' => 'docs/artifacts/missing-adr.md'])];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Validation policy ADR');
        $this->loadTemporaryLedger($data);
    }

    /**
     * A documented gap cannot name a context outside the public four.
     */
    public function testRejectsGapWithUnknownContext(): void
    {
        $data = self::shippedData();

        /** @var list<array<string, mixed>> $gaps */
        $gaps = $data['documented_gaps'] ?? [];
        $gaps[] = [
            'context' => 'astrology',
            'reason' => 'Not a public context.',
            'adr' => 'docs/artifacts/2026-12-01-validation-gaps-adr.md',
        ];
        $data['documented_gaps'] = $gaps;

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Unknown validation gap context');
        $this->loadTemporaryLedger($data);
    }

    /**
     * A malformed category is a validation failure, not an enum ValueError.
     */
    public function testRejectsMalformedVectorCategory(): void
    {
        $data = self::shippedData();
        $data['sources'] = [self::sourceRow()];
        $data['vectors'] = [self::vectorRow(['category' => 'fortnight'])];

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('not a known reference category');
        $this->loadTemporaryLedger($data);
    }

    /**
     * Explicit null collections are malformed; empty arrays remain valid.
     */
    public function testRejectsNullLedgerCollections(): void
    {
        $data = self::shippedData();
        $data['sources'] = null;

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Validation ledger sources must be a list, not null.');
        $this->loadTemporaryLedger($data);
    }

    /**
     * Persist a temporary ledger variant for a rejection case.
     *
     * @param array<string, mixed> $data Ledger data to encode.
     * @return string Path to the encoded temporary file.
     */
    private static function temporaryLedger(array $data): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'ledger-');
        file_put_contents($path, json_encode($data, JSON_THROW_ON_ERROR));

        return $path;
    }

    /**
     * Load the shipped ledger as mutable data for a test case.
     *
     * @return array<string, mixed> Ledger data.
     */
    private static function shippedData(): array
    {
        /** @var array<string, mixed> $data */
        $data = json_decode((string) file_get_contents(self::LEDGER), true, 512, JSON_THROW_ON_ERROR);

        return $data;
    }

    /**
     * Build a valid source row for a test case.
     *
     * @return array<string, mixed> Source row.
     */
    private static function sourceRow(): array
    {
        return [
            'id' => 'example-timetable-2025',
            'title' => 'Example published timetable',
            'locator' => 'https://example.invalid/timetable',
            'version_or_date' => '2025-edition',
            'accessed_on' => '2026-12-01',
            'license' => 'CC-BY-4.0',
            'independent_of_pin' => true,
        ];
    }

    /**
     * Build a valid vector row with optional overrides for a test case.
     *
     * @param array<string, mixed> $overrides Fields to replace.
     * @return array<string, mixed> Vector row.
     */
    private static function vectorRow(array $overrides = []): array
    {
        return array_merge([
            'id' => 'prayer.example.fajr',
            'context' => 'prayer',
            'output_field' => 'fajr',
            'category' => 'published_timetable',
            'source_id' => 'example-timetable-2025',
            'location' => 'KL',
            'observation_date' => '2025-03-01',
            'input_frame' => 'civil',
            'expected_unit' => 'minute',
            'tolerance' => ['unit' => 'minute', 'absolute' => 1.0, 'rule' => 'abs_le'],
            'interpretation' => 'Test vector.',
            'fixture_path' => 'tests/Goldens/prayer_singapore.csv',
            'policy_difference_adr' => null,
        ], $overrides);
    }

    /**
     * Load and validate a temporary ledger variant, cleaning up afterwards.
     *
     * @param array<string, mixed> $data Ledger data to encode.
     */
    private function loadTemporaryLedger(array $data): void
    {
        $path = self::temporaryLedger($data);

        try {
            ValidationLedger::load($path)->assertValid();
        } finally {
            unlink($path);
        }
    }
}
