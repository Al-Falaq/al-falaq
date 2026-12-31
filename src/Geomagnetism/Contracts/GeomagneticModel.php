<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\Contracts;

use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticEvaluation;
use AlFalaq\AlFalaq\Geomagnetism\ValueObjects\GeomagneticRequest;

/**
 * Driven port for one geomagnetic field evaluator.
 *
 * Implemented by external model packages and constructed explicitly by the
 * caller; core ships no bundled model and performs no provider discovery.
 * A non-zero height is never silently ignored.
 */
interface GeomagneticModel
{
    /**
     * Evaluate the local NED field and its provenance for the given request.
     *
     * @param GeomagneticRequest $request Explicit place, epoch and HAE height.
     * @return GeomagneticEvaluation Field components, derived quantities and source identity.
     */
    public function evaluate(GeomagneticRequest $request): GeomagneticEvaluation;
}
