<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Qibla\ValueObjects;

/**
 * Qibla result plus the provenance that explains which geodesy ran.
 */
final readonly class QiblaCalculationOutcome
{
    /**
     * Bind the computed result, its provenance, and optional diagnostics.
     *
     * @param QiblaResult $result Computed result (same value the legacy path returns).
     * @param QiblaCalculationMetadata $metadata Provenance for this calculation.
     * @param QiblaDiagnostics|null $diagnostics Solver diagnostics, or null for legacy callers.
     */
    public function __construct(
        public QiblaResult $result,
        public QiblaCalculationMetadata $metadata,
        public ?QiblaDiagnostics $diagnostics = null,
    ) {}

    /**
     * Wire shape: result, metadata, then optional diagnostics last.
     *
     * @return array{result: array{direction_degrees: float, distance_km: float}, metadata: array<string, mixed>, diagnostics: array{convergence_degrees: float, near_antipodal: bool, bearing_precision_degrees: float}|null}
     */
    public function toArray(): array
    {
        return [
            'result' => $this->result->toArray(),
            'metadata' => $this->metadata->toArray(),
            'diagnostics' => $this->diagnostics?->toArray(),
        ];
    }
}
