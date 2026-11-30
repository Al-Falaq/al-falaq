<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * One checked-in independent or parity validation vector.
 */
final readonly class ValidationVector
{
    /** @var list<string> */
    private const CONTEXTS = ['prayer', 'qibla', 'moon', 'hijri'];

    /**
     * Bind a validated vector.
     */
    public function __construct(
        public string $id,
        public string $context,
        public string $outputField,
        public ReferenceCategory $category,
        public SourceIdentity $source,
        public string $location,
        public string $observationDate,
        public string $inputFrame,
        public string $expectedUnit,
        public Tolerance $tolerance,
        public string $interpretation,
        public string $fixturePath,
        public ?string $policyDifferenceAdr = null,
    ) {
        if (preg_match('/\A[a-z0-9][a-z0-9._-]*\z/', $id) !== 1) {
            throw new ValidationException(sprintf('Invalid validation vector id "%s".', $id));
        }

        if (! in_array($context, self::CONTEXTS, true)) {
            throw new ValidationException(sprintf('Unknown validation context "%s".', $context));
        }

        foreach (['outputField' => $outputField, 'location' => $location, 'observationDate' => $observationDate, 'inputFrame' => $inputFrame, 'expectedUnit' => $expectedUnit, 'interpretation' => $interpretation, 'fixturePath' => $fixturePath] as $name => $value) {
            if (trim($value) === '') {
                throw new ValidationException(sprintf('Validation vector %s must not be empty.', $name));
            }
        }

        if ($policyDifferenceAdr !== null && trim($policyDifferenceAdr) === '') {
            throw new ValidationException('Validation vector policy ADR must not be blank when present.');
        }
    }

    /**
     * Whether this vector satisfies P0.3's independent-family requirement.
     */
    public function isIndependentEvidence(): bool
    {
        return $this->category !== ReferenceCategory::PIN_PARITY
            && $this->source->independentOfPin;
    }
}
