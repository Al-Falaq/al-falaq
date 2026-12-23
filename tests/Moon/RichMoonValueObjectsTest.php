<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Moon;

use AlFalaq\AlFalaq\Moon\ValueObjects\ConjunctionEvent;
use AlFalaq\AlFalaq\Moon\ValueObjects\IlluminationSample;
use AlFalaq\AlFalaq\Moon\ValueObjects\MoonSeries;
use AlFalaq\AlFalaq\Moon\ValueObjects\MoonsetDiagnostics;
use AlFalaq\AlFalaq\Moon\ValueObjects\ObservationReport;
use AlFalaq\AlFalaq\Moon\ValueObjects\SkyPosition;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Enums\CalculationStatus;
use AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RichMoonValueObjectsTest extends TestCase
{
    /** @return array<string, array{0: object}> */
    public static function payloadProvider(): array
    {
        return [
            'sky_position' => [SkyPosition::sample()],
            'conjunction' => [ConjunctionEvent::sample()],
            'moonset_diagnostics' => [MoonsetDiagnostics::sample()],
            'illumination_sample' => [IlluminationSample::sample()],
            'moon_series' => [MoonSeries::sample()],
            'observation_report' => [ObservationReport::sample()],
        ];
    }

    /**
     * @param SerializesToSchema $payload
     */
    #[DataProvider('payloadProvider')]
    public function testEveryPayloadDeclaresItsFingerprint(object $payload): void
    {
        $row = $payload->toArray();

        foreach (['reference_frame', 'time_scale', 'horizon_assumption', 'null_behavior'] as $key) {
            self::assertArrayHasKey($key, $row);
            self::assertIsString($row[$key]);
        }
        if ($payload instanceof MoonSeries) {
            self::assertArrayHasKey('sampling_interval', $row);
        }
    }

    public function testEachPayloadCarriesItsFrozenSchemaId(): void
    {
        self::assertSame('alfalaq.moon.sky_position', SkyPosition::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.conjunction', ConjunctionEvent::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.moonset_diagnostics', MoonsetDiagnostics::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.series', IlluminationSample::sample()->schemaId()->id);
        self::assertSame('alfalaq.moon.series', MoonSeries::sample()->schemaId()->id);
        self::assertSame('alfalaq.observation_report', ObservationReport::sample()->schemaId()->id);
    }

    public function testObservationReportIsEvidenceAndNeverAnnouncesAnAuthority(): void
    {
        $row = ObservationReport::sample()->toArray();

        foreach (['source', 'observed_at_utc', 'location', 'criterion_id'] as $key) {
            self::assertArrayHasKey($key, $row);
        }
        foreach (['status', 'decision', 'visible', 'authority_announcement'] as $forbidden) {
            self::assertArrayNotHasKey($forbidden, $row);
        }
        foreach ((new \ReflectionClass(ObservationReport::class))->getMethods() as $method) {
            self::assertDoesNotMatchRegularExpression('/(visible|verdict|decision|announce)/i', $method->getName());
        }
    }

    public function testFrozenDecisionVocabularyIsUnchanged(): void
    {
        self::assertCount(8, \AlFalaq\AlFalaq\SharedKernel\Enums\WarningCode::cases());
        self::assertCount(5, \AlFalaq\AlFalaq\SharedKernel\Enums\CalculationStatus::cases());
        self::assertContains('OBSERVATION', array_map(
            static fn(\AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind $kind): string => $kind->name,
            \AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind::cases(),
        ));
    }

    public function testFrozenVocabularyCaseNamesAreExact(): void
    {
        $warnings = array_map(static fn(WarningCode $case): string => $case->name, WarningCode::cases());
        sort($warnings);
        self::assertSame([
            'CRESCENT_CRITERION_IS_NOT_OBSERVATION',
            'DELTA_T_EXTRAPOLATED',
            'GENERATED_CALENDAR_TABLE',
            'MOONSET_INDETERMINATE',
            'POLAR_FALLBACK_APPLIED',
            'SUNSET_FRAME_MAGHRIB_FALLBACK',
            'TABULAR_CALENDAR_ESTIMATE',
            'UNIDENTIFIED_CALCULATION_SOURCE',
        ], $warnings);

        $statuses = array_map(static fn(CalculationStatus $case): string => $case->name, CalculationStatus::cases());
        sort($statuses);
        self::assertSame([
            'COMPLETE',
            'DECISION_REQUIRED',
            'EXTRAPOLATED',
            'FALLBACK_APPLIED',
            'INDETERMINATE',
        ], $statuses);
    }

    /**
     * Invalid constructor argument sets and the error message each must produce.
     *
     * @return array<string, array{0: class-string, 1: array<string, mixed>, 2: string}>
     */
    public static function invalidPayloadProvider(): array
    {
        $sky = self::skyArgs();
        $conjunction = self::conjunctionArgs();
        $moonset = self::moonsetArgs();
        $sample = self::illuminationArgs();
        $series = self::seriesArgs();
        $observation = self::observationArgs();

        $firstSample = MoonSeries::sample()->samples[0];
        $lateSample = new IlluminationSample(
            instantUtc: new \DateTimeImmutable('2025-03-01T13:30:00+00:00'),
            elongationDeg: 19.12,
            illuminatedFraction: 0.051,
            conditions: ObservationConditions::standard(),
        );

        return [
            'sky_non_utc_instant' => [SkyPosition::class, self::with($sky, 'instantUtc', new \DateTimeImmutable('2025-03-01T18:00:00+08:00')), 'expected zero-offset UTC instant'],
            'sky_nan_altitude' => [SkyPosition::class, self::with($sky, 'altitudeDeg', NAN), 'non-finite'],
            'sky_inf_azimuth' => [SkyPosition::class, self::with($sky, 'azimuthDeg', INF), 'non-finite'],
            'sky_neg_inf_delta_t' => [SkyPosition::class, self::with($sky, 'deltaTSeconds', -INF), 'non-finite'],
            'sky_blank_horizon' => [SkyPosition::class, self::with($sky, 'horizonAssumption', " \t "), 'must not be blank'],

            'conjunction_reversed_window' => [ConjunctionEvent::class, self::with($conjunction, 'windowStartUtc', new \DateTimeImmutable('2025-04-01T00:00:00+00:00')), 'windowStartUtc must not exceed'],
            'conjunction_non_utc_window' => [ConjunctionEvent::class, self::with($conjunction, 'windowEndUtc', new \DateTimeImmutable('2025-03-31T00:00:00+08:00')), 'expected zero-offset UTC instant'],
            'conjunction_before_window' => [ConjunctionEvent::class, self::with($conjunction, 'conjunctionUtc', new \DateTimeImmutable('2025-02-28T00:00:00+00:00')), 'must lie within the conjunction window'],
            'conjunction_after_window' => [ConjunctionEvent::class, self::with($conjunction, 'conjunctionUtc', new \DateTimeImmutable('2025-04-01T00:00:00+00:00')), 'must lie within the conjunction window'],
            'conjunction_negative_separation' => [ConjunctionEvent::class, self::with($conjunction, 'minimumSeparationDeg', -0.01), 'expected finite degrees in [0, 180]'],
            'conjunction_over_max_separation' => [ConjunctionEvent::class, self::with($conjunction, 'minimumSeparationDeg', 180.01), 'expected finite degrees in [0, 180]'],
            'conjunction_nan_separation' => [ConjunctionEvent::class, self::with($conjunction, 'minimumSeparationDeg', NAN), 'non-finite'],
            'conjunction_null_separation' => [ConjunctionEvent::class, self::with($conjunction, 'minimumSeparationDeg', null), 'both null or both populated'],
            'conjunction_null_instant' => [ConjunctionEvent::class, self::with(self::with($conjunction, 'conjunctionUtc', null), 'minimumSeparationDeg', 0.21), 'both null or both populated'],
            'conjunction_blank_horizon' => [ConjunctionEvent::class, self::with($conjunction, 'horizonAssumption', ''), 'must not be blank'],

            'moonset_non_utc_instant' => [MoonsetDiagnostics::class, self::with($moonset, 'moonsetUtc', new \DateTimeImmutable('2025-03-01T20:14:00-05:00')), 'expected zero-offset UTC instant'],
            'moonset_inf_delta_t' => [MoonsetDiagnostics::class, self::with($moonset, 'deltaTSeconds', INF), 'non-finite'],
            'moonset_blank_horizon' => [MoonsetDiagnostics::class, self::with($moonset, 'horizonAssumption', '   '), 'must not be blank'],

            'sample_non_utc_instant' => [IlluminationSample::class, self::with($sample, 'instantUtc', new \DateTimeImmutable('2025-03-01T12:00:00+02:00')), 'expected zero-offset UTC instant'],
            'sample_nan_elongation' => [IlluminationSample::class, self::with($sample, 'elongationDeg', NAN), 'non-finite'],
            'sample_inf_fraction' => [IlluminationSample::class, self::with($sample, 'illuminatedFraction', INF), 'non-finite'],
            'sample_negative_fraction' => [IlluminationSample::class, self::with($sample, 'illuminatedFraction', -0.01), 'expected a finite fraction in [0, 1]'],
            'sample_above_one_fraction' => [IlluminationSample::class, self::with($sample, 'illuminatedFraction', 1.01), 'expected a finite fraction in [0, 1]'],
            'sample_blank_horizon' => [IlluminationSample::class, self::with($sample, 'horizonAssumption', "\n"), 'must not be blank'],

            'series_reversed_span' => [MoonSeries::class, self::with($series, 'startUtc', new \DateTimeImmutable('2025-03-01T14:00:00+00:00')), 'startUtc must not exceed endUtc'],
            'series_non_utc_span' => [MoonSeries::class, self::with($series, 'endUtc', new \DateTimeImmutable('2025-03-01T13:00:00+08:00')), 'expected zero-offset UTC instant'],
            'series_zero_interval' => [MoonSeries::class, self::with($series, 'samplingIntervalMinutes', 0), 'expected a positive integer'],
            'series_negative_interval' => [MoonSeries::class, self::with($series, 'samplingIntervalMinutes', -60), 'expected a positive integer'],
            'series_empty_samples' => [MoonSeries::class, self::with($series, 'samples', []), 'expected a non-empty list'],
            'series_non_list_samples' => [MoonSeries::class, self::with($series, 'samples', [1 => $firstSample]), 'expected a non-empty list'],
            'series_wrong_type_samples' => [MoonSeries::class, self::with($series, 'samples', ['not a sample']), 'expected IlluminationSample'],
            'series_sample_before_span' => [MoonSeries::class, self::with($series, 'samples', [
                new IlluminationSample(new \DateTimeImmutable('2025-03-01T11:00:00+00:00'), 18.0, 0.04, ObservationConditions::standard()),
                $firstSample,
            ]), 'must lie within the series span'],
            'series_sample_after_span' => [MoonSeries::class, self::with($series, 'samples', [$firstSample, $lateSample]), 'must lie within the series span'],
            'series_wrong_cadence' => [MoonSeries::class, self::with(self::with($series, 'endUtc', new \DateTimeImmutable('2025-03-01T13:30:00+00:00')), 'samples', [$firstSample, $lateSample]), 'consecutive samples must advance by exactly 60 minutes'],
            'series_decreasing_cadence' => [MoonSeries::class, self::with($series, 'samples', [MoonSeries::sample()->samples[1], MoonSeries::sample()->samples[0]]), 'consecutive samples must advance by exactly 60 minutes'],
            'series_blank_horizon' => [MoonSeries::class, self::with($series, 'horizonAssumption', ' '), 'must not be blank'],

            'observation_non_utc_instant' => [ObservationReport::class, self::with($observation, 'observedAtUtc', new \DateTimeImmutable('2025-03-01T18:10:00+03:00')), 'expected zero-offset UTC instant'],
            'observation_blank_source' => [ObservationReport::class, self::with($observation, 'source', '   '), 'must not be blank'],
            'observation_blank_location' => [ObservationReport::class, self::with($observation, 'location', "\t"), 'must not be blank'],
            'observation_blank_criterion' => [ObservationReport::class, self::with($observation, 'criterionId', ''), 'must not be blank'],
        ];
    }

    /**
     * @param class-string $class
     * @param array<string, mixed> $args
     * @return void
     */
    #[DataProvider('invalidPayloadProvider')]
    public function testInvalidPayloadsThrowValidationException(string $class, array $args, string $expectedMessage): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($expectedMessage);
        (new \ReflectionClass($class))->newInstanceArgs($args);
    }

    public function testNullBehaviorTransitionsAreExplicit(): void
    {
        $noConjunction = new ConjunctionEvent(
            windowStartUtc: new \DateTimeImmutable('2025-03-01T00:00:00+00:00'),
            windowEndUtc: new \DateTimeImmutable('2025-03-31T00:00:00+00:00'),
            conjunctionUtc: null,
            minimumSeparationDeg: null,
            conditions: ObservationConditions::standard(),
        );
        $conjunctionRow = $noConjunction->toArray();
        self::assertNull($conjunctionRow['conjunction_utc']);
        self::assertNull($conjunctionRow['minimum_separation_deg']);
        self::assertSame('no_conjunction_in_window', $conjunctionRow['null_behavior']);

        $noMoonset = new MoonsetDiagnostics(
            date: CivilDate::fromYmd(2025, 3, 1),
            coordinates: Coordinates::fromDegrees(3.139, 101.6869),
            moonsetUtc: null,
            deltaTSeconds: 69.184,
            conditions: ObservationConditions::standard(),
        );
        $moonsetRow = $noMoonset->toArray();
        self::assertNull($moonsetRow['moonset_utc']);
        self::assertSame('undefined_no_moonset', $moonsetRow['null_behavior']);
    }

    /** @return array<string, array{0: class-string<SkyPosition|ConjunctionEvent|MoonsetDiagnostics|IlluminationSample|MoonSeries|ObservationReport>, 1: string}> */
    public static function sampleSchemaProvider(): array
    {
        return [
            'sky_position' => [SkyPosition::class, 'alfalaq.moon.sky_position'],
            'conjunction' => [ConjunctionEvent::class, 'alfalaq.moon.conjunction'],
            'moonset_diagnostics' => [MoonsetDiagnostics::class, 'alfalaq.moon.moonset_diagnostics'],
            'illumination_sample' => [IlluminationSample::class, 'alfalaq.moon.series'],
            'moon_series' => [MoonSeries::class, 'alfalaq.moon.series'],
            'observation_report' => [ObservationReport::class, 'alfalaq.observation_report'],
        ];
    }

    /**
     * @param class-string<SkyPosition|ConjunctionEvent|MoonsetDiagnostics|IlluminationSample|MoonSeries|ObservationReport> $class
     * @return void
     */
    #[DataProvider('sampleSchemaProvider')]
    public function testSamplePayloadMatchesCheckedInSchemaAndValidFixture(string $class, string $id): void
    {
        $payload = $class::sample()->toArray();
        $schema = self::stringKeyed(self::decodeJson(self::schemaPath($id, 'schema')));

        self::assertNull(self::validate(self::jsonRoundTrip($payload), $schema, $id));

        // IlluminationSample and MoonSeries share alfalaq.moon.series; its
        // checked-in valid fixture is the MoonSeries sample payload.
        if ($class !== IlluminationSample::class) {
            self::assertSame(
                (string) file_get_contents(self::schemaPath($id, 'valid')),
                json_encode($payload, JSON_THROW_ON_ERROR) . "\n",
            );
            self::assertSame($id, $class::sample()->schemaId()->id);
        }
    }

    /** @return list<string> */
    public static function shippedSchemaIds(): array
    {
        return [
            'alfalaq.moon.sky_position',
            'alfalaq.moon.conjunction',
            'alfalaq.moon.moonset_diagnostics',
            'alfalaq.moon.series',
            'alfalaq.observation_report',
        ];
    }

    public function testCheckedInInvalidFixturesFailTheirSchemas(): void
    {
        foreach (self::shippedSchemaIds() as $id) {
            $schema = self::stringKeyed(self::decodeJson(self::schemaPath($id, 'schema')));
            self::assertNotNull(self::validate(self::decodeJson(self::schemaPath($id, 'invalid')), $schema, $id));
        }
    }

    /** @return array<string, array{0: string}> */
    public static function forbiddenObservationKeyProvider(): array
    {
        return [
            'visible' => ['visible'],
            'status' => ['status'],
            'decision' => ['decision'],
            'authority_announcement' => ['authority_announcement'],
        ];
    }

    #[DataProvider('forbiddenObservationKeyProvider')]
    public function testObservationReportPlusForbiddenKeyFailsItsSchema(string $key): void
    {
        $payload = ObservationReport::sample()->toArray();
        $payload[$key] = true;
        $schema = self::stringKeyed(self::decodeJson(self::schemaPath('alfalaq.observation_report', 'schema')));

        self::assertStringContainsString('additional key', (string) self::validate(self::jsonRoundTrip($payload), $schema, 'alfalaq.observation_report'));
    }

    /**
     * @param array<string, mixed> $args
     * @param mixed $value
     * @return array<string, mixed>
     */
    private static function with(array $args, string $key, mixed $value): array
    {
        $args[$key] = $value;

        return $args;
    }

    /** @return array<string, mixed> */
    private static function skyArgs(): array
    {
        return [
            'instantUtc' => new \DateTimeImmutable('2025-03-01T18:00:00+00:00'),
            'coordinates' => Coordinates::fromDegrees(3.139, 101.6869),
            'altitudeDeg' => 12.345,
            'azimuthDeg' => 265.432,
            'deltaTSeconds' => 69.184,
            'conditions' => ObservationConditions::standard(),
            'horizonAssumption' => 'refraction_standard_-0.8333_deg',
        ];
    }

    /** @return array<string, mixed> */
    private static function conjunctionArgs(): array
    {
        return [
            'windowStartUtc' => new \DateTimeImmutable('2025-03-01T00:00:00+00:00'),
            'windowEndUtc' => new \DateTimeImmutable('2025-03-31T00:00:00+00:00'),
            'conjunctionUtc' => new \DateTimeImmutable('2025-03-29T10:47:00+00:00'),
            'minimumSeparationDeg' => 0.21,
            'conditions' => ObservationConditions::standard(),
            'horizonAssumption' => 'none_geocentric',
        ];
    }

    /** @return array<string, mixed> */
    private static function moonsetArgs(): array
    {
        return [
            'date' => CivilDate::fromYmd(2025, 3, 1),
            'coordinates' => Coordinates::fromDegrees(3.139, 101.6869),
            'moonsetUtc' => new \DateTimeImmutable('2025-03-01T20:14:00+00:00'),
            'deltaTSeconds' => 69.184,
            'conditions' => ObservationConditions::standard(),
            'horizonAssumption' => 'refraction_standard_-0.8333_deg',
        ];
    }

    /** @return array<string, mixed> */
    private static function illuminationArgs(): array
    {
        return [
            'instantUtc' => new \DateTimeImmutable('2025-03-01T12:00:00+00:00'),
            'elongationDeg' => 18.75,
            'illuminatedFraction' => 0.048,
            'conditions' => ObservationConditions::standard(),
            'horizonAssumption' => 'none_geocentric',
        ];
    }

    /** @return array<string, mixed> */
    private static function seriesArgs(): array
    {
        return [
            'startUtc' => new \DateTimeImmutable('2025-03-01T12:00:00+00:00'),
            'endUtc' => new \DateTimeImmutable('2025-03-01T13:00:00+00:00'),
            'samplingIntervalMinutes' => 60,
            'samples' => [
                new IlluminationSample(
                    instantUtc: new \DateTimeImmutable('2025-03-01T12:00:00+00:00'),
                    elongationDeg: 18.75,
                    illuminatedFraction: 0.048,
                    conditions: ObservationConditions::standard(),
                ),
                new IlluminationSample(
                    instantUtc: new \DateTimeImmutable('2025-03-01T13:00:00+00:00'),
                    elongationDeg: 19.12,
                    illuminatedFraction: 0.051,
                    conditions: ObservationConditions::standard(),
                ),
            ],
            'conditions' => ObservationConditions::standard(),
            'horizonAssumption' => 'none_geocentric',
        ];
    }

    /** @return array<string, mixed> */
    private static function observationArgs(): array
    {
        return [
            'source' => 'caller.observation.local',
            'observedAtUtc' => new \DateTimeImmutable('2025-03-01T18:10:00+00:00'),
            'location' => 'Kuala Lumpur',
            'criterionId' => 'moon.criterion.odeh',
            'note' => 'Caller-supplied sighting evidence; no authority claim.',
        ];
    }

    /** @return string Absolute path of one checked-in JSON file. */
    private static function schemaPath(string $id, string $suffix): string
    {
        return dirname(__DIR__, 2) . '/docs/schemas/' . $id . '.' . $suffix . '.json';
    }

    /** @return mixed Decoded JSON document. */
    private static function decodeJson(string $path): mixed
    {
        return json_decode((string) file_get_contents($path), false, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<array-key, mixed> $payload
     * @return mixed Decoded JSON object matching checked-in fixtures.
     */
    private static function jsonRoundTrip(array $payload): mixed
    {
        return json_decode(json_encode($payload, JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
    }

    /**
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
     * Validate one value against the keyword subset used by our schema documents.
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

            if ((is_int($minimum) || is_float($minimum)) && $value < $minimum) {
                return sprintf('%s: below minimum', $path);
            }

            if ((is_int($maximum) || is_float($maximum)) && $value > $maximum) {
                return sprintf('%s: above maximum', $path);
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
