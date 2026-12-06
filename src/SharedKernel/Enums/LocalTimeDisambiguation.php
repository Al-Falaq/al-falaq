<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Enums;

/**
 * How a wall-clock time that is nonexistent or repeated in a zone is resolved.
 *
 * REJECT is the default and refuses both a spring-forward gap and a fall-back
 * fold. EARLIER and LATER name the resulting UTC instants: for a gap EARLIER
 * uses the post-transition offset and LATER the pre-transition offset; for a
 * fold EARLIER is the first occurrence (pre-transition offset) and LATER the
 * second (post-transition offset).
 */
enum LocalTimeDisambiguation: string
{
    case REJECT = 'reject';
    case EARLIER = 'earlier';
    case LATER = 'later';
}
