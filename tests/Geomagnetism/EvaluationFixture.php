<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Geomagnetism;

use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\CompassZoneAssessment;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\DeclinationAccuracy;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEpoch;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticHeight;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticRequest;
use AlFalaq\AlFalaq\SharedKernel\Enums\SourceKind;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Synthetic, non-authoritative evaluation fixtures for contract tests.
 *
 * Values are illustrative only: no model coefficients, accuracy numbers or
 * compass-zone thresholds are claimed.
 */
final class EvaluationFixture
{
    /** Illustrative lowercase 64-hex placeholder for a required coefficient digest. */
    public const DIGEST = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Standard synthetic request.
     *
     * @return GeomagneticRequest Explicit Kuala Lumpur place, epoch and surface HAE.
     */
    public static function request(): GeomagneticRequest
    {
        return new GeomagneticRequest(
            Coordinates::fromDegrees(3.139, 101.6869),
            GeomagneticEpoch::fromDecimalYear(2025.0),
            GeomagneticHeight::surface(),
        );
    }

    /**
     * Synthetic evaluator source; version may be null.
     *
     * @param string|null $version Optional evaluator revision string.
     * @return CalculationSource Algorithm source with no digest or range.
     */
    public static function evaluatorSource(?string $version = null): CalculationSource
    {
        return CalculationSource::algorithm('geomagnetic.evaluator.example', $version);
    }

    /**
     * Synthetic coefficient source with pinned digest and range.
     *
     * @return CalculationSource Official-data source with non-null digest and range.
     */
    public static function coefficientSource(): CalculationSource
    {
        return CalculationSource::officialData(
            'geomagnetic.coefficients.example',
            self::DIGEST,
            '2025.0..2030.0',
        );
    }

    /**
     * Synthetic accuracy fact with a pinned supporting source.
     *
     * @param CalculationSource|null $source Optional supporting source override.
     * @return DeclinationAccuracy Fictitious accuracy fact for contract tests.
     */
    public static function accuracy(?CalculationSource $source = null): DeclinationAccuracy
    {
        return new DeclinationAccuracy(
            'declination',
            'degrees',
            'example.metric',
            0.0,
            $source ?? CalculationSource::officialData(
                'geomagnetic.accuracy.example',
                self::DIGEST,
                '2025.0..2030.0',
            ),
        );
    }

    /**
     * Synthetic compass-zone assessment with a pinned supporting source.
     *
     * @param CalculationSource|null $source Optional supporting source override.
     * @return CompassZoneAssessment Fictitious zone fact for contract tests.
     */
    public static function zone(?CalculationSource $source = null): CompassZoneAssessment
    {
        return new CompassZoneAssessment(
            'example.scheme',
            'example-zone',
            $source ?? CalculationSource::officialData(
                'geomagnetic.zone.example',
                self::DIGEST,
                '2025.0..2030.0',
            ),
        );
    }

    /**
     * Construct a CalculationSource bypassing factory text guards for defensive-constructor probes.
     *
     * @param string|null $version Raw version string.
     * @param string|null $digest Raw digest string.
     * @param string|null $range Raw range string.
     * @param SourceKind $kind Source kind.
     * @return CalculationSource Raw source for testing nested-source guards.
     */
    public static function rawSource(
        ?string $version = null,
        ?string $digest = null,
        ?string $range = null,
        SourceKind $kind = SourceKind::OFFICIAL_DATA,
    ): CalculationSource {
        $reflection = new \ReflectionClass(CalculationSource::class);
        $source = $reflection->newInstanceWithoutConstructor();

        foreach ([
            'id' => 'geomagnetic.coefficients.example',
            'kind' => $kind,
            'version' => $version,
            'digest' => $digest,
            'range' => $range,
        ] as $name => $value) {
            $reflection->getProperty($name)->setValue($source, $value);
        }

        return $source;
    }

    /**
     * Synthetic horizontal NED field with an exact east-positive declination.
     *
     * @param float $declinationEast East-positive declination in degrees.
     * @return GeomagneticEvaluation Evaluation whose derived declination equals the argument.
     */
    public static function evaluationWithDeclination(float $declinationEast): GeomagneticEvaluation
    {
        $radians = $declinationEast * M_PI / 180.0;

        return self::evaluation(
            10.0 * cos($radians),
            10.0 * sin($radians),
            0.0,
        );
    }

    /**
     * Synthetic evaluation with illustrative NED components.
     *
     * @param float $north North nanoteslas.
     * @param float $east East nanoteslas.
     * @param float $down Down nanoteslas.
     * @param DeclinationAccuracy|null $declinationAccuracy Optional accuracy fact.
     * @param CompassZoneAssessment|null $compassZoneAssessment Optional zone fact.
     * @param CalculationSource|null $evaluatorSource Optional evaluator source override.
     * @param CalculationSource|null $coefficientSource Optional coefficient source override.
     * @param string $modelFamily Model family id.
     * @param string $modelRevision Opaque model revision.
     * @return GeomagneticEvaluation Constructed evaluation.
     */
    public static function evaluation(
        float $north = 100.0,
        float $east = 10.0,
        float $down = -100.0,
        ?DeclinationAccuracy $declinationAccuracy = null,
        ?CompassZoneAssessment $compassZoneAssessment = null,
        ?CalculationSource $evaluatorSource = null,
        ?CalculationSource $coefficientSource = null,
        string $modelFamily = 'geomagnetic.model.example',
        string $modelRevision = 'example-revision',
    ): GeomagneticEvaluation {
        return new GeomagneticEvaluation(
            request: self::request(),
            modelFamily: $modelFamily,
            modelRevision: $modelRevision,
            evaluatorSource: $evaluatorSource ?? self::evaluatorSource(),
            coefficientSource: $coefficientSource ?? self::coefficientSource(),
            northNanotesla: $north,
            eastNanotesla: $east,
            downNanotesla: $down,
            declinationAccuracy: $declinationAccuracy,
            compassZoneAssessment: $compassZoneAssessment,
        );
    }
}
