<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\Moon\Services\ConjunctionCalculator;
use AlFalaq\AlFalaq\Moon\Services\EspenakDeltaTProvider;
use AlFalaq\AlFalaq\Moon\Services\MoonsetDiagnosticsCalculator;
use AlFalaq\AlFalaq\Moon\Services\SeriesCalculator;
use AlFalaq\AlFalaq\Moon\Services\TopocentricPositionCalculator;
use AlFalaq\AlFalaq\Moon\ValueObjects\ObservationReport;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Qibla\Services\QiblaCalculator;
use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\ObservationConditions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Re-verifies producer-emitted assumption values in release-d-outputs.json on
 * every run, so the evidence gate never compares only a fixture to its literal
 * copy. Derived model_version and applicability_status facts (assembled from
 * shipped metadata SOURCE_IDs or documented no-status payloads) remain curated
 * in the fixture as recorded by the Release D validation evidence ADR.
 */
final class ReleaseDProducerFactsTest extends TestCase
{
    private const FIXTURE = __DIR__ . '/../validation/release-d-outputs.json';

    public function testP21ModelsEmitRecordedAssumptionsAndMetadataFacts(): void
    {
        $facts = self::fixture('p2.1.models');
        $params = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters();
        $metadata = PrayerTimesCalculator::default()
            ->withObservationConditions(ObservationConditions::standard())
            ->calculateWithMetadata(self::coordinates(), self::civilDate(), $params)
            ->metadata->toArray();

        self::assertIsArray($metadata['applicability']);
        self::assertSame($facts['input_assumptions'], $metadata['applicability']['assumptions']);
        self::assertSame($facts['applicability_status'], $metadata['applicability']['state']);
        self::assertSame($facts['model_version'], self::sourceVersions($metadata['sources']));
    }

    /**
     * @param array<string, mixed> $facts Captured emitted assumptions.
     */
    #[DataProvider('moonPayloadProvider')]
    public function testMoonPayloadsEmitRecordedAssumptionsAndNoStatusBlock(string $key, array $facts): void
    {
        $payload = self::moonPayload($key);

        $assumptions = $facts['input_assumptions'];
        self::assertIsArray($assumptions);
        foreach ($assumptions as $field => $expected) {
            self::assertIsString($field);
            self::assertArrayHasKey($field, $payload, sprintf('%s must emit %s.', $key, $field));
            self::assertSame($expected, $payload[$field], sprintf('%s emitted a different assumption.', $key));
        }
        self::assertArrayNotHasKey('applicability_status', $payload);
        self::assertArrayNotHasKey('status', $payload);

        self::assertSame(
            $key === 'p2.2.moon:observation_report' ? 'caller.observation.local' : EspenakDeltaTProvider::default()->forDecimalYear(2024.5)->sourceId,
            $facts['model_version'],
            sprintf('%s records the wrong model version source.', $key),
        );
    }

    public function testQiblaAndMagneticSiblingEmitRecordedFacts(): void
    {
        $facts = self::fixture('p2.3.qibla.magnetic');
        $metadata = QiblaCalculator::default()->calculateWithMetadata(self::coordinates())->metadata->toArray();

        self::assertIsArray($metadata['applicability']);
        self::assertSame($facts['input_assumptions'], $metadata['applicability']['assumptions']);
        self::assertSame($facts['model_version'], self::sourceVersions($metadata['sources']));

        $declination = new MagneticDeclination(10.5, 'example.authoritative.research-only.v1', 2026.5, 2020.0, 2030.0, 0.25);
        $sibling = QiblaCalculator::default()->calculate(self::coordinates())
            ->magneticHeadingWith($declination)->toArray();

        self::assertSame([
            'heading_reference' => $sibling['heading_reference'],
            'derived_from' => $sibling['derived_from'],
        ], $facts['magnetic_sibling_facts'] ?? null);
        self::assertArrayNotHasKey('applicability_status', $sibling);
        self::assertArrayNotHasKey('status', $sibling);
    }

    public function testProfileRevisionEmitsRecordedParametersAndStatus(): void
    {
        $facts = self::fixture('p2.4.profiles');
        $profile = ProfileRegistry::default()->get('prayer.profile.authority.craag_algiers.v1');
        $params = $profile->parameters->toArray();

        self::assertSame([
            'method' => $params['method'],
            'maghrib_rule' => $params['maghrib_rule']['type'],
            'maghrib_minutes' => $params['maghrib_rule']['minutes'],
        ], $facts['input_assumptions']);
        self::assertSame($profile->id, $facts['model_version']);
        $profileMetadata = PrayerTimesCalculator::defaultFor($profile->parameters)
            ->calculateWithMetadata(self::coordinates(), self::civilDate(), $profile->parameters)
            ->metadata->toArray();
        self::assertIsArray($profileMetadata['applicability']);
        self::assertSame($facts['applicability_status'], $profileMetadata['applicability']['state']);
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>}> */
    public static function moonPayloadProvider(): array
    {
        $out = [];
        foreach (['sky_position', 'conjunction', 'moonset_diagnostics', 'series', 'observation_report'] as $payload) {
            $key = 'p2.2.moon:' . $payload;
            $out[$payload] = [$key, self::fixture($key)];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private static function fixture(string $key): array
    {
        /** @var array<string, array<string, mixed>> $data */
        $data = json_decode((string) file_get_contents(self::FIXTURE), true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey($key, $data);

        return $data[$key];
    }

    /** @return array<string, mixed> */
    private static function moonPayload(string $key): array
    {
        $c = self::coordinates();
        $d = self::civilDate();
        $instant = new \DateTimeImmutable('2024-06-15T18:00:00+00:00');
        $end = new \DateTimeImmutable('2024-06-15T20:00:00+00:00');

        return match ($key) {
            'p2.2.moon:sky_position' => TopocentricPositionCalculator::default()->at($c, $instant)->toArray(),
            'p2.2.moon:conjunction' => ConjunctionCalculator::default()->search($d, CivilDate::fromYmd(2024, 7, 15))->toArray(),
            'p2.2.moon:moonset_diagnostics' => MoonsetDiagnosticsCalculator::default()->at($c, $d)->toArray(),
            'p2.2.moon:series' => SeriesCalculator::default()->between($instant, $end, 60)->toArray(),
            'p2.2.moon:observation_report' => ObservationReport::sample()->toArray(),
            default => self::fail(sprintf('Unknown Moon payload key %s.', $key)),
        };
    }

    /**
     * @param list<array{id: string, version: ?string}> $sources Shipped metadata source rows.
     */
    private static function sourceVersions(array $sources): string
    {
        return implode(', ', array_map(
            static fn(array $s): string => $s['id'] . ($s['version'] === null ? '' : '@' . $s['version']),
            $sources,
        ));
    }

    private static function coordinates(): Coordinates
    {
        return Coordinates::fromDegrees(36.75, 3.00);
    }

    private static function civilDate(): CivilDate
    {
        return CivilDate::fromYmd(2024, 6, 15);
    }
}
