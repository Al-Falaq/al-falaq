<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;
use PHPUnit\Framework\TestCase;

/**
 * Opt-in envelope: five wrapper keys, optional display, untouched payload.
 */
final class SchemaSerializerTest extends TestCase
{
    /**
     * Without a context the wrapper adds exactly five keys and keeps data verbatim.
     *
     * @return void
     */
    public function testWrapAddsOnlyTheWrapperKeysAndKeepsPayloadByteForByte(): void
    {
        $payload = self::payload();
        $wrapped = SchemaSerializer::default()->wrap($payload);

        self::assertSame(
            ['envelope', 'envelope_version', 'schema', 'schema_version', 'data'],
            array_keys($wrapped),
        );
        self::assertSame('alfalaq.schema-envelope', $wrapped['envelope']);
        self::assertSame('1.0', $wrapped['envelope_version']);
        self::assertSame('alfalaq.prayer.schedule', $wrapped['schema']);
        self::assertSame('1.0', $wrapped['schema_version']);
        self::assertSame([
            'imsak' => '2025-03-01T04:52:00+00:00',
            'fajr' => '2025-03-01T05:12:00+00:00',
            'sunrise' => '2025-03-01T06:31:00+00:00',
            'syuruk' => '2025-03-01T06:54:00+00:00',
            'ishraq' => '2025-03-01T07:39:00+00:00',
            'dhuha' => '2025-03-01T09:27:00+00:00',
            'dhuhr' => '2025-03-01T12:18:00+00:00',
            'asr' => '2025-03-01T15:04:00+00:00',
            'maghrib' => '2025-03-01T18:05:00+00:00',
            'isha' => '2025-03-01T19:21:00+00:00',
        ], $wrapped['data']);
        self::assertArrayNotHasKey('display', $wrapped);
    }

    /**
     * With a context, display is a wrapper key emitted outside data, all three parts together.
     *
     * @return void
     */
    public function testWrapWithContextEmitsDisplayOutsideData(): void
    {
        $context = LocalDateContext::fromZone(
            'America/New_York',
            CivilDate::fromYmd(2026, 12, 4),
            DayRollover::SUNSET,
        );
        $wrapped = SchemaSerializer::default()->wrap(self::payload(), $context);

        self::assertSame(
            ['envelope', 'envelope_version', 'schema', 'schema_version', 'display', 'data'],
            array_keys($wrapped),
        );
        self::assertSame([
            'zone' => 'America/New_York',
            'local_date' => '2026-12-04',
            'rollover' => 'sunset',
        ], $wrapped['display']);
        $data = $wrapped['data'] ?? null;
        self::assertIsArray($data);
        self::assertArrayNotHasKey('display', $data);
    }

    /**
     * The wrapper round-trips through JSON and puts no object on the wire.
     *
     * @return void
     */
    public function testWrapIsLosslessAndWireSafe(): void
    {
        $payload = self::payload();
        $wrapped = SchemaSerializer::default()->wrap($payload);
        $decoded = json_decode(
            json_encode($wrapped, JSON_THROW_ON_ERROR),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame($wrapped, $decoded);
        self::assertSame($payload->toArray(), $decoded['data']);

        foreach ($wrapped as $value) {
            self::assertFalse(is_object($value), 'No object may reach the wire.');
        }
    }

    /**
     * One reusable payload implementation of the driven capability.
     *
     * @return SerializesToSchema Test payload.
     */
    private static function payload(): SerializesToSchema
    {
        return new class implements SerializesToSchema {
            /**
             * Payload schema identity.
             *
             * @return SchemaId Id and version.
             */
            public function schemaId(): SchemaId
            {
                return new SchemaId('alfalaq.prayer.schedule', '1.0');
            }

            /**
             * Canonical payload.
             *
             * @return array<string, string> Ten UTC ISO-8601 prayer times.
             */
            public function toArray(): array
            {
                return [
                    'imsak' => '2025-03-01T04:52:00+00:00',
                    'fajr' => '2025-03-01T05:12:00+00:00',
                    'sunrise' => '2025-03-01T06:31:00+00:00',
                    'syuruk' => '2025-03-01T06:54:00+00:00',
                    'ishraq' => '2025-03-01T07:39:00+00:00',
                    'dhuha' => '2025-03-01T09:27:00+00:00',
                    'dhuhr' => '2025-03-01T12:18:00+00:00',
                    'asr' => '2025-03-01T15:04:00+00:00',
                    'maghrib' => '2025-03-01T18:05:00+00:00',
                    'isha' => '2025-03-01T19:21:00+00:00',
                ];
            }
        };
    }
}
