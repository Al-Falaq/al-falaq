<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Reviewed identity of an external validation source.
 */
final readonly class SourceIdentity
{
    /**
     * Bind a validated source identity.
     */
    public function __construct(
        public string $id,
        public string $title,
        public string $locator,
        public string $versionOrDate,
        public string $accessedOn,
        public string $license,
        public bool $independentOfPin,
    ) {
        self::assertId($id);

        foreach (['title' => $title, 'locator' => $locator, 'versionOrDate' => $versionOrDate, 'license' => $license] as $name => $value) {
            if (trim($value) === '') {
                throw new ValidationException(sprintf('Validation source %s must not be empty.', $name));
            }
        }

        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $accessedOn) !== 1) {
            throw new ValidationException('Validation source accessed_on must be YYYY-MM-DD.');
        }

        [$year, $month, $day] = array_map('intval', explode('-', $accessedOn));

        if (! checkdate($month, $day, $year)) {
            throw new ValidationException('Validation source accessed_on is not a calendar date.');
        }
    }

    /**
     * Validate the stable source-id grammar.
     */
    private static function assertId(string $id): void
    {
        if (preg_match('/\A[a-z0-9][a-z0-9._-]*\z/', $id) !== 1) {
            throw new ValidationException(sprintf('Invalid validation source id "%s".', $id));
        }
    }
}
