<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Services;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;

/**
 * Opt-in canonical envelope around an existing SerializesToSchema payload.
 *
 * The wrapper adds `envelope`, `envelope_version`, `schema`,
 * `schema_version`, an optional wrapper-level `display`, and `data` — and
 * nothing else. `data` is the untouched `toArray()` result, so no shipped
 * payload shape changes. Wrapper `1.0`, payload versions from §9 and the
 * nested metadata envelope `1.1` are three independent namespaces. The
 * service never reads the clock, performs I/O or serializes a second time.
 */
final class SchemaSerializer
{
    /** Fixed wrapper id, itself a registered §9 schema id. */
    private const ENVELOPE = 'alfalaq.schema-envelope';

    /** Wrapper format version; never a payload or metadata version. */
    private const ENVELOPE_VERSION = '1.0';

    /**
     * Default serializer: the wrapper has no configuration.
     *
     * @return self Default serializer.
     */
    public static function default(): self
    {
        return new self();
    }

    /**
     * Wrap one payload in the canonical envelope.
     *
     * `display` appears only when a LocalDateContext was supplied; it carries
     * the context's zone, local date and DayRollover value together and is
     * never written inside `data`.
     *
     * @param SerializesToSchema $value Value whose `toArray()` owns the payload.
     * @param LocalDateContext|null $localContext Caller's civil-time context, or null.
     * @return array<string, mixed> Canonical envelope.
     */
    public function wrap(SerializesToSchema $value, ?LocalDateContext $localContext = null): array
    {
        $schemaId = $value->schemaId();
        $wrapped = [
            'envelope' => self::ENVELOPE,
            'envelope_version' => self::ENVELOPE_VERSION,
            'schema' => $schemaId->id,
            'schema_version' => $schemaId->version,
        ];

        if ($localContext !== null) {
            $wrapped['display'] = [
                'zone' => $localContext->zone->getName(),
                'local_date' => $localContext->localDate->isoformat(),
                'rollover' => $localContext->rollover->value,
            ];
        }

        $wrapped['data'] = $value->toArray();

        return $wrapped;
    }
}
