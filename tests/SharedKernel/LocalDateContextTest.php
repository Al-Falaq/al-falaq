<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\SharedKernel;

use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;
use PHPUnit\Framework\TestCase;

final class LocalDateContextTest extends TestCase
{
    public function testAcceptsIanaNameAndDefaultsToMidnight(): void
    {
        $date = CivilDate::fromYmd(2026, 3, 8);
        $context = LocalDateContext::fromZone('America/New_York', $date);

        self::assertSame('America/New_York', $context->zone->getName());
        self::assertSame($date, $context->localDate);
        self::assertSame(DayRollover::MIDNIGHT, $context->rollover);
    }

    public function testAcceptsResolvedZoneAndExplicitRollover(): void
    {
        $zone = new \DateTimeZone('Asia/Kathmandu');
        $context = LocalDateContext::fromZone($zone, CivilDate::fromYmd(2026, 6, 1), DayRollover::SUNSET);

        self::assertSame($zone, $context->zone);
        self::assertSame(DayRollover::SUNSET, $context->rollover);
    }

    public function testRejectsInvalidIanaName(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid IANA time zone');

        LocalDateContext::fromZone('Not/A_Zone', CivilDate::fromYmd(2026, 6, 1));
    }

    public function testRejectsAbbreviationAndRawOffset(): void
    {
        foreach (['EST', '+05:00'] as $zone) {
            try {
                LocalDateContext::fromZone($zone, CivilDate::fromYmd(2026, 6, 1));
                self::fail(sprintf('Expected %s to be rejected.', $zone));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('Invalid IANA time zone', $exception->getMessage());
            }
        }
    }

    public function testRejectsTzdbFileNames(): void
    {
        foreach (['localtime', 'posixrules'] as $zone) {
            try {
                LocalDateContext::fromZone($zone, CivilDate::fromYmd(2026, 6, 1));
                self::fail(sprintf('Expected %s to be rejected.', $zone));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('Invalid IANA time zone', $exception->getMessage());
            }
        }
    }

    public function testRejectsTzdbFileNamesAsResolvedZones(): void
    {
        foreach (['localtime', 'posixrules'] as $zone) {
            $resolved = self::constructZone($zone);
            if ($resolved === null) {
                continue;
            }

            try {
                LocalDateContext::fromZone($resolved, CivilDate::fromYmd(2026, 6, 1));
                self::fail(sprintf('Expected %s to be rejected.', $zone));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('Invalid IANA time zone', $exception->getMessage());
            }
        }
    }

    public function testAcceptsGmtLinkAsNameAndInstance(): void
    {
        $date = CivilDate::fromYmd(2026, 6, 1);

        self::assertSame('GMT', LocalDateContext::fromZone('GMT', $date)->zone->getName());
        self::assertSame('GMT', LocalDateContext::fromZone(new \DateTimeZone('GMT'), $date)->zone->getName());
    }

    public function testRejectsAbbreviationAndRawOffsetInstances(): void
    {
        foreach (['EST', '+05:00'] as $zone) {
            try {
                LocalDateContext::fromZone(new \DateTimeZone($zone), CivilDate::fromYmd(2026, 6, 1));
                self::fail(sprintf('Expected %s to be rejected.', $zone));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('Invalid IANA time zone', $exception->getMessage());
            }
        }
    }

    public function testCarriesOnlyCivilFacts(): void
    {
        $properties = array_map(
            static fn(\ReflectionProperty $property): string => $property->getName(),
            (new \ReflectionClass(LocalDateContext::class))->getProperties(),
        );

        self::assertSame(['zone', 'localDate', 'rollover'], $properties);
    }

    /**
     * Build a zone when the host accepts the file name, otherwise skip it.
     *
     * PHP 8.2 throws \Exception here; 8.3+ throws the narrower
     * DateInvalidTimeZoneException, which extends \Exception.
     */
    private static function constructZone(string $name): ?\DateTimeZone
    {
        try {
            return new \DateTimeZone($name);
        } catch (\Exception) {
            return null;
        }
    }
}
