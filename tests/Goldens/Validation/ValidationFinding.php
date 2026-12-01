<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Categorized result of comparing a checked-in vector with live library output.
 */
final readonly class ValidationFinding
{
    /** @var list<string> */
    private const STATUSES = ['pass', 'fail', 'policy_difference', 'skipped_with_adr'];

    /**
     * Bind a validated comparison finding.
     *
     * @param string $vectorId Id of the vector that produced this finding.
     * @param string $status One of the four frozen finding statuses.
     * @param string $firstFailingField First failing output field; empty only for a pass.
     * @param float $absoluteError Non-negative, non-NAN absolute error.
     * @param float $relativeError Non-negative, non-NAN relative error; INF is allowed.
     * @param float $expected Checked-in expected value.
     * @param float $actual Live library value.
     * @param ReferenceCategory $category Caller-supplied provenance category.
     * @param string|null $adr Policy ADR id when one applies.
     * @param string $explanation Non-blank human-readable explanation.
     */
    public function __construct(
        public string $vectorId,
        public string $status,
        public string $firstFailingField,
        public float $absoluteError,
        public float $relativeError,
        public float $expected,
        public float $actual,
        public ReferenceCategory $category,
        public ?string $adr,
        public string $explanation,
    ) {
        if (! in_array($status, self::STATUSES, true)) {
            throw new ValidationException(sprintf('Unknown validation finding status "%s".', $status));
        }

        if ($absoluteError < 0.0 || $relativeError < 0.0) {
            throw new ValidationException('Validation finding errors must not be negative.');
        }

        if (is_nan($absoluteError) || is_nan($relativeError)) {
            throw new ValidationException('Validation finding errors must not be NAN.');
        }

        if (trim($explanation) === '') {
            throw new ValidationException('Validation finding explanation must not be blank.');
        }

        if ($status !== 'pass' && trim($firstFailingField) === '') {
            throw new ValidationException(sprintf('Validation finding status "%s" needs a failing field.', $status));
        }

        if (in_array($status, ['policy_difference', 'skipped_with_adr'], true) && ($adr === null || trim($adr) === '')) {
            throw new ValidationException(sprintf('Validation finding status "%s" needs an ADR id.', $status));
        }
    }
}
