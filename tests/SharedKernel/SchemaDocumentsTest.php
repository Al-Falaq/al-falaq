<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\BatchTimetableService;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\QiblaResult;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\Tests\Geomagnetism\EvaluationFixture;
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

            $document = JsonSchemaValidator::stringKeyed(self::decode($id, 'schema'));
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
            $schema = JsonSchemaValidator::stringKeyed(self::decode($id, 'schema'));
            self::assertNull(JsonSchemaValidator::validate(self::decode($id, 'valid'), $schema, $id), sprintf('%s valid fixture must pass.', $id));
            self::assertNotNull(JsonSchemaValidator::validate(self::decode($id, 'invalid'), $schema, $id), sprintf('%s invalid fixture must fail.', $id));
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
            ['alfalaq.qibla.outcome', 'valid-legacy', true],
            ['alfalaq.qibla.outcome', 'invalid-diagnostics', false],
            ['alfalaq.geomagnetic_evaluation', 'valid-null-assessments', true],
            ['alfalaq.geomagnetic_evaluation', 'valid-unicode-whitespace-version', true],
            ['alfalaq.geomagnetic_evaluation', 'valid-form-feed-version', true],
            ['alfalaq.geomagnetic_evaluation', 'valid-model-revision-nel', true],
            ['alfalaq.geomagnetic_evaluation', 'invalid-model-revision-bom', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-ascii-whitespace-version', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-coefficient-digest-pattern', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-implicit-height', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-status', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-identity-model-revision', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-identity-coefficient-source', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-coefficient-digest', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-digest', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-accuracy-digest', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-zone-digest', false],
            ['alfalaq.geomagnetic_evaluation', 'invalid-model-family-newline', false],
            ['alfalaq.magnetic_heading', 'invalid-reference', false],
            ['alfalaq.magnetic_heading', 'invalid-legacy', false],
            ['alfalaq.magnetic_heading', 'invalid-nested-digest', false],
            ['alfalaq.prayer.timetable', 'invalid-row', false],
            ['alfalaq.batch.row', 'valid-failure', true],
            ['alfalaq.batch.row', 'invalid-top-status', false],
            ['alfalaq.batch.row', 'invalid-both-null', false],
            ['alfalaq.batch.row', 'invalid-both-populated', false],
        ];

        foreach ($cases as [$id, $suffix, $expectedValid]) {
            $schema = JsonSchemaValidator::stringKeyed(self::decode($id, 'schema'));
            $failure = JsonSchemaValidator::validate(self::decode($id, $suffix), $schema, $id);

            if ($expectedValid) {
                self::assertNull($failure, sprintf('%s.%s must validate.', $id, $suffix));
            } else {
                self::assertNotNull($failure, sprintf('%s.%s must fail.', $id, $suffix));
            }
        }
    }

    /**
     * Pattern whitespace classes follow JSON Schema's ECMAScript semantics.
     *
     * @return void
     */
    public function testValidatorUsesEcmascriptWhitespaceSemantics(): void
    {
        $schema = ['type' => 'string', 'pattern' => '\\S'];

        self::assertNull(JsonSchemaValidator::validate("\u{0085}", $schema), 'U+0085 is not ECMAScript whitespace.');
        self::assertNotNull(JsonSchemaValidator::validate("\u{FEFF}", $schema), 'U+FEFF is ECMAScript whitespace.');
        self::assertNotNull(JsonSchemaValidator::validate("\u{00A0}", $schema), 'NBSP is ECMAScript whitespace.');
        self::assertNotNull(JsonSchemaValidator::validate("\u{2028}", $schema), 'U+2028 is ECMAScript whitespace.');
        self::assertNull(JsonSchemaValidator::validate('v1', $schema));
    }

    /**
     * A live batch payload matches the checked-in batch-row schema.
     *
     * @return void
     */
    public function testLiveBatchRowPayloadValidatesAgainstTheSchema(): void
    {
        $schema = JsonSchemaValidator::stringKeyed(self::decode('alfalaq.batch.row', 'schema'));
        $rows = BatchTimetableService::default()->monthly(
            Coordinates::fromDegrees(3.139, 101.6869),
            2025,
            3,
            CalculationMethod::JAKIM->defaultParameters(),
        );

        self::assertNotEmpty($rows);
        self::assertNull(
            JsonSchemaValidator::validate(self::jsonRoundTrip($rows[0]->toArray()), $schema, 'alfalaq.batch.row'),
        );
    }

    /**
     * The three version namespaces stay independent.
     *
     * @return void
     */
    public function testSchemaVersionsStayIndependent(): void
    {
        self::assertSame('1.0', JsonSchemaValidator::stringKeyed(self::decode('alfalaq.schema-envelope', 'schema'))['x-schema-version'] ?? null);
        self::assertSame('1.1', JsonSchemaValidator::stringKeyed(self::decode('alfalaq.metadata', 'schema'))['x-schema-version'] ?? null);
        self::assertSame('1.1', JsonSchemaValidator::stringKeyed(self::decode('alfalaq.qibla.outcome', 'schema'))['x-schema-version'] ?? null);
        self::assertSame('1.0', JsonSchemaValidator::stringKeyed(self::decode('alfalaq.geomagnetic_evaluation', 'schema'))['x-schema-version'] ?? null);
        self::assertSame('2.0', JsonSchemaValidator::stringKeyed(self::decode('alfalaq.magnetic_heading', 'schema'))['x-schema-version'] ?? null);

        foreach (self::shippedIds() as $id) {
            if (! in_array($id, ['alfalaq.metadata', 'alfalaq.qibla.outcome', 'alfalaq.magnetic_heading'], true)) {
                self::assertSame('1.0', JsonSchemaValidator::stringKeyed(self::decode($id, 'schema'))['x-schema-version'] ?? null, sprintf('%s payload must start at 1.0.', $id));
            }
        }
    }

    /**
     * Live Qibla outcomes validate against the 1.1 payload schema.
     *
     * @return void
     */
    public function testLiveQiblaOutcomePayloadValidatesAgainstTheSchema(): void
    {
        $schema = JsonSchemaValidator::stringKeyed(self::decode('alfalaq.qibla.outcome', 'schema'));
        $places = [
            Coordinates::fromDegrees(3.1390, 101.6869),
            Coordinates::fromDegrees(-21.4225241, -140.1738182),
            Coordinates::fromDegrees(21.4225241, 39.8261818),
        ];

        foreach ([QiblaCalculator::default(), QiblaCalculator::wgs84()] as $calculator) {
            foreach ($places as $coordinates) {
                self::assertNull(
                    JsonSchemaValidator::validate(
                        self::jsonRoundTrip($calculator->calculateWithMetadata($coordinates)->toArray()),
                        $schema,
                        'alfalaq.qibla.outcome',
                    ),
                );
            }
        }
    }

    /**
     * Live evaluation payloads validate against the 1.0 schema.
     *
     * @return void
     */
    public function testLiveGeomagneticEvaluationPayloadValidatesAgainstTheSchema(): void
    {
        $schema = JsonSchemaValidator::stringKeyed(self::decode('alfalaq.geomagnetic_evaluation', 'schema'));
        $evaluations = [
            EvaluationFixture::evaluation(),
            EvaluationFixture::evaluation(
                declinationAccuracy: EvaluationFixture::accuracy(),
                compassZoneAssessment: EvaluationFixture::zone(),
            ),
        ];

        foreach ($evaluations as $evaluation) {
            self::assertNull(
                JsonSchemaValidator::validate(
                    self::jsonRoundTrip($evaluation->toArray()),
                    $schema,
                    'alfalaq.geomagnetic_evaluation',
                ),
            );
        }
    }

    /**
     * Live magnetic heading payloads validate against the 2.0 schema.
     *
     * @return void
     */
    public function testLiveMagneticHeadingPayloadValidatesAgainstTheSchema(): void
    {
        $schema = JsonSchemaValidator::stringKeyed(self::decode('alfalaq.magnetic_heading', 'schema'));
        $evaluation = EvaluationFixture::evaluation(
            declinationAccuracy: EvaluationFixture::accuracy(),
            compassZoneAssessment: EvaluationFixture::zone(),
        );
        $cases = [
            new QiblaResult(292.4, 7070.0),
            new QiblaResult(5.0, 1000.0),  // wraps to 355.0
            new QiblaResult(10.0, 1000.0), // exact zero heading
        ];

        foreach ($cases as $result) {
            self::assertNull(
                JsonSchemaValidator::validate(
                    self::jsonRoundTrip($result->magneticHeadingFrom($evaluation)->toArray()),
                    $schema,
                    'alfalaq.magnetic_heading',
                ),
            );
        }
    }

    /**
     * A Hijri date that is not a Gregorian leap day still validates.
     *
     * @return void
     */
    public function testHijriBoundaryDateUsesTheHijriPatternNotGregorianFormat(): void
    {
        $schema = JsonSchemaValidator::stringKeyed(self::decode('alfalaq.hijri.date', 'schema'));
        $fixture = JsonSchemaValidator::stringKeyed(self::decode('alfalaq.hijri.date', 'valid'));

        self::assertSame('1446-02-29', $fixture['iso'] ?? null);
        self::assertNull(JsonSchemaValidator::validate(self::decode('alfalaq.hijri.date', 'valid'), $schema, 'alfalaq.hijri.date'));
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
        $inventory = JsonSchemaValidator::stringKeyed($decoded);

        self::assertArrayHasKey('schemas', $inventory);
        self::assertIsArray($inventory['schemas']);
        $ids = [];

        foreach ($inventory['schemas'] as $row) {
            $entry = JsonSchemaValidator::stringKeyed($row);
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
}
