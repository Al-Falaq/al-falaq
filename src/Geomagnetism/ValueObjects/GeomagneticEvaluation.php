<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Complete NED geomagnetic field evaluation with provenance and optional assessments.
 *
 * Declination, inclination, horizontal and total intensity are derived once
 * here from the provider's NED components so packages cannot disagree. Nested
 * sources are guarded for JSON safety and pinned coefficient identity; no
 * status, applicability_status or unavailable outcome is ever emitted.
 */
final readonly class GeomagneticEvaluation implements SerializesToSchema
{
    use ValidatesFinite;

    /** Canonical payload schema id. */
    private const SCHEMA_ID = 'alfalaq.geomagnetic_evaluation';

    /** Stable lowercase model-family id grammar. */
    private const MODEL_FAMILY_PATTERN = '/\A[a-z0-9][a-z0-9._-]*\z/';

    private float $declinationDegreesEast;
    private float $inclinationDegrees;
    private float $horizontalIntensityNt;
    private float $totalIntensityNt;

    /**
     * Bind one validated field evaluation and derive its field quantities.
     *
     * @param GeomagneticRequest $request Validated place, epoch and HAE height.
     * @param string $modelFamily Stable lowercase family id.
     * @param string $modelRevision Immutable opaque revision, serialized verbatim.
     * @param CalculationSource $evaluatorSource Evaluator identity; version may be null.
     * @param CalculationSource $coefficientSource Coefficient dataset identity with non-null digest and range.
     * @param float $northNanotesla Local geodetic north component in nT.
     * @param float $eastNanotesla Local geodetic east component in nT.
     * @param float $downNanotesla Local geodetic down component in nT.
     * @param DeclinationAccuracy|null $declinationAccuracy Optional citable accuracy statement.
     * @param CompassZoneAssessment|null $compassZoneAssessment Optional scheme-defined zone assessment.
     */
    public function __construct(
        public GeomagneticRequest $request,
        public string $modelFamily,
        public string $modelRevision,
        public CalculationSource $evaluatorSource,
        public CalculationSource $coefficientSource,
        public float $northNanotesla,
        public float $eastNanotesla,
        public float $downNanotesla,
        public ?DeclinationAccuracy $declinationAccuracy = null,
        public ?CompassZoneAssessment $compassZoneAssessment = null,
    ) {
        self::assertNonBlankUtf8($modelFamily, 'modelFamily');

        if (preg_match(self::MODEL_FAMILY_PATTERN, $modelFamily) !== 1) {
            throw new ValidationException('Invalid modelFamily: expected a lowercase id.');
        }

        self::assertNonBlankUtf8($modelRevision, 'modelRevision');
        self::assertNestedSource($evaluatorSource, 'evaluatorSource');
        self::assertNestedSource($coefficientSource, 'coefficientSource');

        if ($coefficientSource->digest === null || $coefficientSource->range === null) {
            throw new ValidationException('Invalid coefficientSource: digest and range must be non-null.');
        }

        if ($declinationAccuracy !== null) {
            self::assertNestedSource($declinationAccuracy->source, 'declinationAccuracy.source');
        }

        if ($compassZoneAssessment !== null) {
            self::assertNestedSource($compassZoneAssessment->source, 'compassZoneAssessment.source');
        }

        self::assertFinite($northNanotesla, 'northNanotesla');
        self::assertFinite($eastNanotesla, 'eastNanotesla');
        self::assertFinite($downNanotesla, 'downNanotesla');

        $derived = self::deriveQuantities($northNanotesla, $eastNanotesla, $downNanotesla);
        $this->declinationDegreesEast = $derived['declinationDegreesEast'];
        $this->inclinationDegrees = $derived['inclinationDegrees'];
        $this->horizontalIntensityNt = $derived['horizontalIntensityNt'];
        $this->totalIntensityNt = $derived['totalIntensityNt'];
    }

    /**
     * East-positive declination in degrees, derived from `atan2(E, N)`.
     *
     * @return float Finite declination in degrees.
     */
    public function declinationDegreesEast(): float
    {
        return $this->declinationDegreesEast;
    }

    /**
     * Inclination in degrees, derived from `atan2(D, H)`.
     *
     * @return float Finite inclination in degrees.
     */
    public function inclinationDegrees(): float
    {
        return $this->inclinationDegrees;
    }

    /**
     * Horizontal intensity in nanoteslas, derived from `hypot(N, E)`.
     *
     * @return float Finite horizontal intensity strictly greater than zero.
     */
    public function horizontalIntensityNt(): float
    {
        return $this->horizontalIntensityNt;
    }

    /**
     * Total intensity in nanoteslas, derived from `hypot(H, D)`.
     *
     * @return float Finite total intensity.
     */
    public function totalIntensityNt(): float
    {
        return $this->totalIntensityNt;
    }

    /**
     * Versioned identity of this payload's schema.
     *
     * @return SchemaId Stable id and payload version.
     */
    public function schemaId(): SchemaId
    {
        return new SchemaId(self::SCHEMA_ID, '1.0');
    }

    /**
     * Canonical JSON-safe `alfalaq.geomagnetic_evaluation` 1.0 payload.
     *
     * @return array{
     *     request: array{coordinates: array{latitude: float, longitude: float}, epoch_decimal_year: float, height_km: float},
     *     model_family: string,
     *     model_revision: string,
     *     evaluator_source: array{id: string, kind: string, version: string|null, digest: string|null, range: string|null},
     *     coefficient_source: array{id: string, kind: string, version: string|null, digest: string|null, range: string|null},
     *     north_nt: float,
     *     east_nt: float,
     *     down_nt: float,
     *     declination_degrees_east: float,
     *     inclination_degrees: float,
     *     horizontal_intensity_nt: float,
     *     total_intensity_nt: float,
     *     declination_accuracy: array{quantity: string, unit: string, metric_id: string, value: float, source: array{id: string, kind: string, version: string|null, digest: string|null, range: string|null}}|null,
     *     compass_zone_assessment: array{scheme_id: string, zone_id: string, source: array{id: string, kind: string, version: string|null, digest: string|null, range: string|null}}|null,
     * } Evaluation payload with explicit null assessments and no status keys.
     */
    public function toArray(): array
    {
        return [
            'request' => $this->request->toArray(),
            'model_family' => $this->modelFamily,
            'model_revision' => $this->modelRevision,
            'evaluator_source' => $this->evaluatorSource->toArray(),
            'coefficient_source' => $this->coefficientSource->toArray(),
            'north_nt' => $this->northNanotesla,
            'east_nt' => $this->eastNanotesla,
            'down_nt' => $this->downNanotesla,
            'declination_degrees_east' => $this->declinationDegreesEast,
            'inclination_degrees' => $this->inclinationDegrees,
            'horizontal_intensity_nt' => $this->horizontalIntensityNt,
            'total_intensity_nt' => $this->totalIntensityNt,
            'declination_accuracy' => $this->declinationAccuracy?->toArray(),
            'compass_zone_assessment' => $this->compassZoneAssessment?->toArray(),
        ];
    }

    /**
     * Derive all field quantities once from NED components using hypot().
     *
     * @param float $north North nanoteslas.
     * @param float $east East nanoteslas.
     * @param float $down Down nanoteslas.
     * @return array{declinationDegreesEast: float, inclinationDegrees: float, horizontalIntensityNt: float, totalIntensityNt: float}
     */
    private static function deriveQuantities(float $north, float $east, float $down): array
    {
        $horizontal = hypot($north, $east);
        $derived = [
            'declinationDegreesEast' => atan2($east, $north) * 180.0 / M_PI,
            'inclinationDegrees' => atan2($down, $horizontal) * 180.0 / M_PI,
            'horizontalIntensityNt' => $horizontal,
            'totalIntensityNt' => hypot($horizontal, $down),
        ];

        foreach ($derived as $value) {
            if (! is_finite($value)) {
                throw new ValidationException('Invalid NED field: derived angles and intensities must be finite.');
            }
        }

        if ($horizontal <= 0.0) {
            throw new ValidationException('Invalid NED field: horizontal intensity must be > 0.');
        }

        return $derived;
    }

    /**
     * Reject blank or malformed UTF-8 text.
     *
     * @param string $value Candidate text.
     * @param string $name Field name for the error message.
     * @return void
     */
    private static function assertNonBlankUtf8(string $value, string $name): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must be valid UTF-8.', $name));
        }

        if (preg_match('/\S/u', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must not be blank.', $name));
        }
    }

    /**
     * Guard nested CalculationSource version and range strings for JSON safety.
     *
     * @param CalculationSource $source Source carried by the evaluation or an assessment.
     * @param string $name Field name for the error message.
     * @return void
     */
    private static function assertNestedSource(CalculationSource $source, string $name): void
    {
        foreach (['version' => $source->version, 'range' => $source->range] as $field => $value) {
            if ($value !== null && (trim($value) === '' || preg_match('//u', $value) !== 1)) {
                throw new ValidationException(sprintf('Invalid %s %s: expected non-blank valid UTF-8.', $name, $field));
            }
        }
    }
}
