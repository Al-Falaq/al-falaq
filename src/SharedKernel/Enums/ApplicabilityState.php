<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Enums;

/**
 * How far a calculation's documented validity extends for the supplied inputs.
 *
 * UNAVAILABLE is a documentation state: the service throws before it can emit
 * a successful outcome, so a serialized applicability block never contains it.
 */
enum ApplicabilityState: string
{
    case SUPPORTED = 'supported';
    case EXTRAPOLATED = 'extrapolated';
    case UNAVAILABLE = 'unavailable';
}
