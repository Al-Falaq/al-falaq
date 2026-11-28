<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Enums;

/**
 * Whether a numeric answer is the whole answer or a decision aid.
 *
 * This is a policy fact, not a status: a Hijri conversion stays complete even
 * when an authority announcement can legitimately differ from the estimate.
 */
enum DecisionKind: string
{
    case NONE = 'none';
    case OBSERVATION = 'observation';
    case AUTHORITY = 'authority';
}
