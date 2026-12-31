<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Geomagnetism\Traits;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CalculationSource;

/**
 * Stateless private guards shared by the Geomagnetism value objects.
 *
 * Nested `CalculationSource` version and range strings follow the frozen
 * ASCII `trim()` blank rule plus a UTF-8 check so `toArray()` is always
 * JSON-safe; assessment and revision text requires Unicode non-blank content.
 */
trait ValidatesGeomagneticPayloads
{
    /**
     * Reject blank or malformed UTF-8 text, including Unicode whitespace.
     *
     * @param string $value Candidate text.
     * @param string $name Field name for the error message.
     * @return void
     */
    private static function assertNonBlankUtf8(string $value, string $name): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must be valid UTF-8.', $name));
        }

        if (preg_match('/\S/u', $value) !== 1) {
            throw new ValidationException(sprintf('Invalid %s: must not be blank.', $name));
        }
    }

    /**
     * Guard a nested CalculationSource's optional version and range strings.
     *
     * @param CalculationSource $source Source carried by the evaluation or an assessment.
     * @param string $name Field name for the error message.
     * @return void
     */
    private static function assertNestedSource(CalculationSource $source, string $name): void
    {
        foreach (['version' => $source->version, 'range' => $source->range] as $field => $value) {
            if ($value !== null && (trim($value) === '' || preg_match('//u', $value) !== 1)) {
                throw new ValidationException(sprintf('Invalid %s %s: expected non-blank valid UTF-8.', $name, $field));
            }
        }
    }
}
