<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\ValueObjects;

use AlFalaq\AlFalaq\Geomagnetism\Traits\ValidatesGeomagneticPayloads;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;

/**
 * Optional model-declared compass-zone assessment with its supporting source.
 *
 * Scheme and zone ids are arbitrary scheme-defined strings, not a closed core
 * enum and not a status. Horizontal intensity stays on the evaluation so a
 * consumer can inspect the measurement a scheme classified.
 */
final readonly class CompassZoneAssessment
{
    use ValidatesGeomagneticPayloads;

    /**
     * Bind one validated compass-zone statement.
     *
     * @param string $schemeId Scheme identity (non-blank valid UTF-8).
     * @param string $zoneId Scheme-defined zone id (non-blank valid UTF-8).
     * @param CalculationSource $source Supporting source with JSON-safe version and range.
     */
    public function __construct(
        public string $schemeId,
        public string $zoneId,
        public CalculationSource $source,
    ) {
        self::assertNonBlankUtf8($schemeId, 'schemeId');
        self::assertNonBlankUtf8($zoneId, 'zoneId');
        self::assertNestedSource($source, 'source');
    }

    /**
     * Nested assessment payload; the supporting source is exported verbatim.
     *
     * @return array{scheme_id: string, zone_id: string, source: array{id: string, kind: string, version: string|null, digest: string|null, range: string|null}}
     */
    public function toArray(): array
    {
        return [
            'scheme_id' => $this->schemeId,
            'zone_id' => $this->zoneId,
            'source' => $this->source->toArray(),
        ];
    }

}
