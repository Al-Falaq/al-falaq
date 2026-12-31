<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * Height above the WGS84 ellipsoid (HAE), in kilometres.
 *
 * Core validates finiteness only and accepts finite negative HAE; each model
 * rejects heights outside its declared interval. There is no implicit default.
 */
final readonly class GeomagneticHeight
{
    use ValidatesFinite;

    private function __construct(private float $kilometres) {}

    /**
     * Named zero-kilometre ellipsoid-surface height.
     *
     * @return self Height of 0.0 km HAE.
     */
    public static function surface(): self
    {
        return new self(0.0);
    }

    /**
     * Build from a finite HAE height in kilometres.
     *
     * @param mixed $kilometres Finite kilometres above the WGS84 ellipsoid.
     * @return self Validated height.
     */
    public static function fromKilometres(mixed $kilometres): self
    {
        return new self(self::assertFinite($kilometres, 'kilometres'));
    }

    /**
     * Height in kilometres above the WGS84 ellipsoid.
     *
     * @return float Validated HAE kilometres.
     */
    public function kilometres(): float
    {
        return $this->kilometres;
    }
}
