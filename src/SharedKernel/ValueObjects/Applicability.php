<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Enums\ApplicabilityState;
use AlFalaq\AlFalaq\SharedKernel\Enums\DecisionKind;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * Applicability facts attached to the shared calculation envelope.
 *
 * The state is the highest-ranked state of the models; it is supplied by the
 * constructing service from the same run, never recomputed from warnings.
 * An empty model list can only be supported: no fact can justify a higher
 * state, and a successful envelope must never report `unavailable`.
 * Assumptions are copied by value so caller-owned references cannot change a
 * validated fact after construction.
 */
final readonly class Applicability
{
    public ApplicabilityState $state;

    /** @var list<ModelApplicability> De-duplicated model facts. */
    public array $models;

    /** @var array<string, int|float|string|bool|null> Validated assumptions. */
    public array $assumptions;

    public DecisionKind $decision;

    /**
     * Bind validated applicability facts.
     *
     * @param ApplicabilityState $state Highest-ranked model state.
     * @param list<ModelApplicability> $models Model facts; duplicate (id, state, range) triples collapse.
     * @param array<string, int|float|string|bool|null> $assumptions Named, finite assumptions.
     * @param DecisionKind $decision Policy kind of the answer.
     */
    public function __construct(
        ApplicabilityState $state,
        array $models,
        array $assumptions,
        DecisionKind $decision,
    ) {
        if (! array_is_list($models)) {
            throw new ValidationException('Applicability models must be a list.');
        }

        $unique = [];
        $seen = [];
        $highest = null;

        foreach ($models as $model) {
            if (! $model instanceof ModelApplicability) {
                throw new ValidationException('Applicability models must be ModelApplicability instances.');
            }

            $key = $model->id . '|' . $model->state->value . '|' . $model->range;

            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $unique[] = $model;
            }

            if ($highest === null || self::rank($model->state) > self::rank($highest)) {
                $highest = $model->state;
            }
        }

        if ($highest === null) {
            if ($state !== ApplicabilityState::SUPPORTED) {
                throw new ValidationException('Applicability state must be supported when no models are supplied.');
            }
        } elseif ($state !== $highest) {
            throw new ValidationException('Applicability state must be the highest-ranked model state.');
        }

        $validated = [];

        foreach ($assumptions as $name => $value) {
            if (! is_string($name) || trim($name) === '') {
                throw new ValidationException('Applicability assumption keys must be non-empty strings.');
            }

            if (is_float($value) && ! is_finite($value)) {
                throw new ValidationException(sprintf('Applicability assumption "%s" must be finite.', $name));
            }

            if (! is_int($value) && ! is_float($value) && ! is_string($value) && ! is_bool($value) && $value !== null) {
                throw new ValidationException(sprintf('Applicability assumption "%s" must be a finite scalar or null.', $name));
            }

            $validated[$name] = $value;
        }

        $this->state = $state;
        $this->models = $unique;
        $this->assumptions = $validated;
        $this->decision = $decision;
    }

    /**
     * Wire shape with the four keys in constructor order.
     *
     * @return array{state: string, models: list<array{id: string, state: string, range: string, checked_value: float|null, unit: string|null, detail: string|null}>, assumptions: array<string, int|float|string|bool|null>, decision: string} Four-key wire shape.
     */
    public function toArray(): array
    {
        return [
            'state' => $this->state->value,
            'models' => array_map(
                static fn(ModelApplicability $model): array => $model->toArray(),
                $this->models,
            ),
            'assumptions' => $this->assumptions,
            'decision' => $this->decision->value,
        ];
    }

    /**
     * Applicability precedence rank (higher wins).
     *
     * @param ApplicabilityState $state State to rank.
     * @return int Zero for supported, two for unavailable.
     */
    private static function rank(ApplicabilityState $state): int
    {
        return match ($state) {
            ApplicabilityState::SUPPORTED => 0,
            ApplicabilityState::EXTRAPOLATED => 1,
            ApplicabilityState::UNAVAILABLE => 2,
        };
    }
}
