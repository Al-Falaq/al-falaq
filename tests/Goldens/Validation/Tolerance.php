<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Per-output-field comparison tolerance.
 */
final readonly class Tolerance
{
    /** @var list<string> */
    private const UNITS = ['minute', 'degree', 'arcminute', 'day', 'raw'];

    /** @var list<string> */
    private const RULES = ['abs_le', 'rel_le', 'abs_or_rel'];

    /**
     * Bind a validated tolerance.
     */
    public function __construct(
        public string $unit,
        public ?float $absolute = null,
        public ?float $relative = null,
        public string $rule = 'abs_or_rel',
    ) {
        if (! in_array($unit, self::UNITS, true)) {
            throw new ValidationException(sprintf('Unknown validation tolerance unit "%s".', $unit));
        }

        if (! in_array($rule, self::RULES, true)) {
            throw new ValidationException(sprintf('Unknown validation tolerance rule "%s".', $rule));
        }

        if ($absolute === null && $relative === null) {
            throw new ValidationException('A validation tolerance needs an absolute or relative bound.');
        }

        if (($absolute !== null && ! is_finite($absolute)) || ($relative !== null && ! is_finite($relative))) {
            throw new ValidationException('Validation tolerance bounds must be finite.');
        }

        if ($rule === 'abs_le' && $absolute === null) {
            throw new ValidationException('Validation tolerance rule "abs_le" needs an absolute bound.');
        }

        if ($rule === 'rel_le' && $relative === null) {
            throw new ValidationException('Validation tolerance rule "rel_le" needs a relative bound.');
        }
    }

    /**
     * Decide whether an error satisfies this tolerance.
     */
    public function contains(float $absoluteError, float $relativeError): bool
    {
        $absolute = $this->absolute !== null && $absoluteError <= $this->absolute;
        $relative = $this->relative !== null && $relativeError <= $this->relative;

        return match (true) {
            $this->rule === 'abs_le' => $absolute,
            $this->rule === 'rel_le' => $relative,
            default => $absolute || $relative,
        };
    }
}
