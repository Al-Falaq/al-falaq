<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

/**
 * Provenance category of a validation vector.
 *
 * PIN_PARITY is regression protection only; the other four categories can
 * satisfy the independent-family requirement defined by P0.3.
 */
enum ReferenceCategory: string
{
    case PIN_PARITY = 'pin_parity';
    case REFERENCE_IMPLEMENTATION = 'reference_implementation';
    case PUBLISHED_TIMETABLE = 'published_timetable';
    case OBSERVATION_REPORT = 'observation_report';
    case AUTHORITY_ANNOUNCEMENT = 'authority_announcement';
}
