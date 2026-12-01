<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

/**
 * Compare one live output value with a checked-in expectation under a tolerance.
 */
final readonly class ValidationComparator
{
    /**
     * Build the categorized finding for one output field.
     *
     * @param string $vectorId Caller-supplied id of the compared vector.
     * @param string $outputField Name of the compared output field.
     * @param ReferenceCategory $category Caller-supplied provenance category.
     * @param float $expected Checked-in expected value.
     * @param float $actual Live library value.
     * @param Tolerance $tolerance Per-field comparison tolerance.
     * @return ValidationFinding Categorized comparison result.
     */
    public function compare(string $vectorId, string $outputField, ReferenceCategory $category, float $expected, float $actual, Tolerance $tolerance): ValidationFinding
    {
        $absolute = abs($actual - $expected);
        $relative = $expected === 0.0 ? ($actual === 0.0 ? 0.0 : INF) : $absolute / abs($expected);

        if (is_nan($absolute) || is_nan($relative)) {
            $absolute = INF;
            $relative = INF;
        }

        $within = $tolerance->contains($absolute, $relative);
        $status = $within ? 'pass' : 'fail';

        return new ValidationFinding(
            $vectorId,
            $status,
            $within ? '' : $outputField,
            $absolute,
            $relative,
            $expected,
            $actual,
            $category,
            null,
            $within
                ? sprintf('Field "%s" is within tolerance.', $outputField)
                : sprintf('Field "%s" is outside tolerance.', $outputField),
        );
    }
}
