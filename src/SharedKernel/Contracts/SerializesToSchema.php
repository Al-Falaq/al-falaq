<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Driven capability for a value that publishes one canonical payload.
 *
 * `toArray()` is the only payload serializer: an opt-in wrapper must reuse it
 * verbatim and never redefine a payload key. An implementation declares the
 * schema id and version of its payload; it never reads the clock, performs
 * I/O or imports the internal Astro engine.
 */
interface SerializesToSchema
{
    /**
     * Versioned id of this payload's schema.
     *
     * @return SchemaId Stable id and payload version.
     */
    public function schemaId(): SchemaId;

    /**
     * The canonical JSON-safe payload.
     *
     * @return array<array-key, mixed> Payload keys owned by this value; a timetable adapter returns a list.
     */
    public function toArray(): array;
}
