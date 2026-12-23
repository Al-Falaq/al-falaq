<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\Contracts;

use AlFalaq\AlFalaq\Qibla\ValueObjects\MagneticDeclination;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

/**
 * Driven port supplying magnetic declination for a location and decimal year.
 *
 * Implemented by optional external packages (the `AlFalaq\Magnetic\*` family),
 * never by the core: the library has no bundled geomagnetic model. Returned
 * declinations are east-positive degrees, with the provider's model id, epoch,
 * declared validity range and uncertainty carried on the value object.
 */
interface ProvidesMagneticDeclination
{
    /**
     * Resolve the east-positive magnetic declination at the given coordinates and epoch.
     *
     * @param Coordinates $coordinates Location at which the declination applies.
     * @param float $decimalYear Decimal year at which the declination applies.
     * @return MagneticDeclination Declination with model identity and validity facts.
     * @throws ValidationException When the coordinates or decimal year are outside the provider model's declared coverage.
     */
    public function at(Coordinates $coordinates, float $decimalYear): MagneticDeclination;
}
