<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Moon\Traits;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Shared private validation helpers for rich Moon payload fingerprints.
 *
 * Stateless by design: both helpers reject caller inputs before any value
 * object is constructed, with no clock read, no I/O and no dependency on the
 * internal astronomy engine.
 */
trait ValidatesMoonPayloads
{
    /**
     * Reject instants that are not zero-offset UTC.
     *
     * @param \DateTimeImmutable $instant Candidate instant.
     * @param string $name Field name for error messages.
     * @return void
     */
    private static function assertUtc(\DateTimeImmutable $instant, string $name): void
    {
        if ($instant->getOffset() !== 0) {
            throw new ValidationException(sprintf('Invalid %s: expected zero-offset UTC instant.', $name));
        }
    }

    /**
     * Reject strings without any non-whitespace character, including form feeds.
     *
     * @param string $value Candidate text.
     * @param string $name Field name for error messages.
     * @return void
     */
    private static function assertText(string $value, string $name): void
    {
        if (preg_match('/\S/', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must not be blank.', $name));
        }
    }
}
