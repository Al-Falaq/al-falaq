<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use PHPUnit\Framework\TestCase;

/**
 * Release D exit-gate evidence: every advanced context and Moon payload has an
 * accepted independent vector or an ADR-backed no-source finding. The fixture
 * records producer-emitted assumption values plus curated model-version and
 * applicability facts derived from shipped metadata; ReleaseDProducerFactsTest
 * re-verifies the emitted values against live producers on every run.
 */
final class ReleaseDEvidenceTest extends TestCase
{
    private const LEDGER = __DIR__ . '/../validation-ledger.json';
    private const SHIPPED = __DIR__ . '/../validation/release-d-outputs.json';
    private const ADR = 'docs/artifacts/2026-12-21-release-d-validation-evidence-adr.md';

    /** @var list<string> */
    private const CONTEXTS = ['p2.1.models', 'p2.2.moon', 'p2.3.qibla.magnetic', 'p2.4.profiles'];

    /** @var list<string> */
    private const MOON_PAYLOADS = ['sky_position', 'conjunction', 'moonset_diagnostics', 'series', 'observation_report'];

    /** @var array<string, array{model_version: string, input_assumptions: array<string, mixed>, applicability_status: string, magnetic_sibling_facts?: array<string, string>}> */
    private const EXPECTED_FACTS = [
        'p2.1.models' => [
            'model_version' => 'prayer.high-latitude.middle_of_night, prayer.isha.angle, prayer.maghrib.interval, prayer.method.muslim_world_league@method-defaults-v2, solar.mean-meeus@meeus-2ed',
            'input_assumptions' => ['refraction_model' => 'standard', 'pressure_hpa' => 1010.0, 'temperature_c' => 10.0, 'elevation_m' => 0.0, 'rounding' => 'half_up_to_minute_utc'],
            'applicability_status' => 'supported',
        ],
        'p2.2.moon:sky_position' => [
            'model_version' => 'moon.delta-t.espenak-2005-2050.v1',
            'input_assumptions' => ['reference_frame' => 'topocentric', 'time_scale' => 'utc', 'horizon_assumption' => 'none_topocentric', 'null_behavior' => 'none', 'refraction_model' => 'solar.refraction.standard', 'pressure_hpa' => 1010.0, 'temperature_c' => 10.0],
            'applicability_status' => 'none (geometry-only payload; no status block)',
        ],
        'p2.2.moon:conjunction' => [
            'model_version' => 'moon.delta-t.espenak-2005-2050.v1',
            'input_assumptions' => ['reference_frame' => 'apparent_geocentric', 'time_scale' => 'utc', 'horizon_assumption' => 'none_geocentric', 'null_behavior' => 'none', 'refraction_model' => 'solar.refraction.standard', 'pressure_hpa' => 1010.0, 'temperature_c' => 10.0],
            'applicability_status' => 'none (geometry-only payload; no status block)',
        ],
        'p2.2.moon:moonset_diagnostics' => [
            'model_version' => 'moon.delta-t.espenak-2005-2050.v1',
            'input_assumptions' => ['reference_frame' => 'apparent_geocentric', 'time_scale' => 'utc', 'horizon_assumption' => 'fixed_depression_-0.8333_deg', 'null_behavior' => 'none', 'refraction_model' => 'solar.refraction.standard', 'pressure_hpa' => 1010.0, 'temperature_c' => 10.0],
            'applicability_status' => 'none (geometry-only payload; no status block)',
        ],
        'p2.2.moon:series' => [
            'model_version' => 'moon.delta-t.espenak-2005-2050.v1',
            'input_assumptions' => ['reference_frame' => 'apparent_geocentric', 'time_scale' => 'utc', 'horizon_assumption' => 'none_geocentric', 'null_behavior' => 'none', 'sampling_interval' => '60_minutes', 'refraction_model' => 'solar.refraction.standard', 'pressure_hpa' => 1010.0, 'temperature_c' => 10.0],
            'applicability_status' => 'none (geometry-only payload; no status block)',
        ],
        'p2.2.moon:observation_report' => [
            'model_version' => 'caller.observation.local',
            'input_assumptions' => ['criterion_id' => 'moon.criterion.odeh', 'reference_frame' => 'caller_supplied', 'time_scale' => 'utc', 'horizon_assumption' => 'caller_supplied', 'null_behavior' => 'none'],
            'applicability_status' => 'none (caller-supplied evidence; no verdict or status)',
        ],
        'p2.3.qibla.magnetic' => [
            'model_version' => 'qibla.spherical@todhunter-haversine',
            'input_assumptions' => ['heading_reference' => 'true_north', 'magnetic_declination_degrees' => null],
            'applicability_status' => 'none (magnetic sibling payload; no status block)',
            'magnetic_sibling_facts' => ['heading_reference' => 'magnetic', 'derived_from' => 'qibla_true_north'],
        ],
        'p2.4.profiles' => [
            'model_version' => 'prayer.profile.authority.craag_algiers.v1',
            'input_assumptions' => ['method' => 'muslim_world_league', 'maghrib_rule' => 'interval', 'maghrib_minutes' => 3],
            'applicability_status' => 'supported',
        ],
    ];

    public function testEveryAdvancedContextAndMoonPayloadHasEvidenceOrGap(): void
    {
        $ledger = ValidationLedger::load(self::LEDGER);
        $ledger->assertValid();

        self::assertSame('1.0', $ledger->schemaVersion);
        self::assertGreaterThan(0, count($ledger->vectors));
        self::assertTrue(is_file(dirname(__DIR__, 3) . '/' . self::ADR));

        foreach (self::CONTEXTS as $context) {
            $covered = false;
            // The stream-level Moon gap delegates output-fact checks to the five
            // per-payload rows below.
            $expected = self::EXPECTED_FACTS[$context] ?? null;
            foreach ($ledger->vectors as $vector) {
                if ($vector->context !== $context || ! $vector->isIndependentEvidence()) {
                    continue;
                }
                $covered = true;
                if ($expected === null) {
                    continue;
                }
                foreach (['model_version', 'input_assumptions', 'applicability_status'] as $fact) {
                    self::assertArrayHasKey($fact, $vector->bindings, sprintf('%s lacks %s binding.', $vector->id, $fact));
                    self::assertSame(
                        $expected[$fact],
                        $vector->bindings[$fact],
                        sprintf('%s has a stale %s fact.', $vector->id, $fact),
                    );
                }
            }
            foreach ($ledger->documentedGaps as $gap) {
                if ($gap['context'] !== $context || $gap['adr'] !== self::ADR) {
                    continue;
                }
                $covered = true;
                if ($expected !== null) {
                    self::assertOutputFacts($context, self::shippedOutput($context));
                }
            }
            self::assertTrue($covered, sprintf('No independent evidence or ADR-backed gap for %s.', $context));
        }

        foreach (self::MOON_PAYLOADS as $payload) {
            $key = 'p2.2.moon:' . $payload;
            $covered = false;
            foreach ($ledger->vectors as $vector) {
                if ($vector->context === 'p2.2.moon'
                    && ($vector->bindings['payload'] ?? null) === $payload
                    && $vector->isIndependentEvidence()) {
                    $covered = true;
                    foreach (['model_version', 'input_assumptions', 'applicability_status'] as $fact) {
                        self::assertArrayHasKey($fact, $vector->bindings, sprintf('%s lacks %s binding.', $vector->id, $fact));
                        self::assertSame(
                            self::EXPECTED_FACTS[$key][$fact],
                            $vector->bindings[$fact],
                            sprintf('%s has a stale %s binding for %s.', $vector->id, $fact, $payload),
                        );
                    }
                    self::assertOutputFacts($key, self::shippedOutput($key));
                }
            }
            foreach ($ledger->documentedGaps as $gap) {
                if ($gap['context'] !== 'p2.2.moon' || ($gap['payload'] ?? null) !== $payload || $gap['adr'] !== self::ADR) {
                    continue;
                }
                $covered = true;
                self::assertOutputFacts($key, self::shippedOutput($key));
            }
            self::assertTrue($covered, sprintf('No evidence or ADR-backed gap for Moon payload %s.', $payload));
        }
    }

    /**
     * Assert the three exit-gate facts directly against a shipped metadata record.
     *
     * @param string $key Context or context:payload key.
     * @param array<string, mixed> $output Verbatim shipped metadata from the checked-in fixture.
     */
    private function assertOutputFacts(string $key, array $output): void
    {
        foreach (['model_version', 'input_assumptions', 'applicability_status'] as $fact) {
            self::assertArrayHasKey($fact, $output, sprintf('Shipped output %s lacks %s.', $key, $fact));
            self::assertSame(
                self::EXPECTED_FACTS[$key][$fact],
                $output[$fact],
                sprintf('Shipped output %s has an unexpected %s.', $key, $fact),
            );
        }

        if (isset(self::EXPECTED_FACTS[$key]['magnetic_sibling_facts'])) {
            self::assertSame(
                self::EXPECTED_FACTS[$key]['magnetic_sibling_facts'],
                $output['magnetic_sibling_facts'] ?? null,
                sprintf('Shipped output %s has unexpected magnetic sibling constants.', $key),
            );
        }
    }

    /**
     * Read one verbatim shipped metadata record (never recomputing astronomy).
     *
     * @param string $key Context or context:payload key.
     * @return array<string, mixed> Shipped output facts.
     */
    private static function shippedOutput(string $key): array
    {
        /** @var array<string, array<string, mixed>> $data */
        $data = json_decode((string) file_get_contents(self::SHIPPED), true, 512, JSON_THROW_ON_ERROR);

        self::assertArrayHasKey($key, $data, sprintf('Shipped output fixture lacks %s.', $key));

        return $data[$key];
    }
}
