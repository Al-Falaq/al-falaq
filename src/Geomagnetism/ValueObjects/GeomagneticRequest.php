<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Immutable geomagnetic evaluation request: WGS84 place, decimal-year epoch and HAE height.
 *
 * All three arguments are required; core never supplies an implicit height or
 * epoch and never reads the clock.
 */
final readonly class GeomagneticRequest
{
    /**
     * Bind one validated evaluation request.
     *
     * @param Coordinates $coordinates WGS84 geodetic latitude/longitude in degrees.
     * @param GeomagneticEpoch $epoch Decimal-year query epoch.
     * @param GeomagneticHeight $height Height above the WGS84 ellipsoid in kilometres.
     */
    public function __construct(
        public Coordinates $coordinates,
        public GeomagneticEpoch $epoch,
        public GeomagneticHeight $height,
    ) {}

    /**
     * Named-shape export for nested embedding in evaluation payloads.
     *
     * @return array{coordinates: array{latitude: float, longitude: float}, epoch_decimal_year: float, height_km: float}
     */
    public function toArray(): array
    {
        return [
            'coordinates' => $this->coordinates->toArray(),
            'epoch_decimal_year' => $this->epoch->decimalYear(),
            'height_km' => $this->height->kilometres(),
        ];
    }
}
