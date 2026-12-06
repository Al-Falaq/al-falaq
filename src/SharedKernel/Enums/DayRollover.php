<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Enums;

/**
 * Civil-day rollover policy recorded by a local date context.
 *
 * MIDNIGHT preserves the shipped civil-date behavior; SUNSET is the existing
 * Maghrib-probe frame; FAJR is opt-in and needs explicit schedules at the
 * orchestration boundary. The enum records the caller's choice only — no layer
 * derives a policy from a zone.
 */
enum DayRollover: string
{
    case MIDNIGHT = 'midnight';
    case SUNSET = 'sunset';
    case FAJR = 'fajr';
}
