<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ConfigurationException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;
use PHPUnit\Framework\TestCase;

/**
 * Immutable named policy identity: versioned ids, legacy aliases, metadata gates.
 */
final class CalculationProfileTest extends TestCase
{
    /**
     * A versioned profile exposes every field and derives its revision from the id.
     *
     * @return void
     */
    public function testVersionedProfileExposesIdentityAndMetadata(): void
    {
        $parameters = CalculationMethod::QATAR->defaultParameters();
        $profile = CalculationProfile::create(
            id: 'prayer.profile.community.example.v2',
            parameters: $parameters,
            authority: 'Example Authority',
            source: 'Example guidance 2026',
            version: '1.0',
            country: 'MY',
            language: LocaleId::fromString('ms-MY'),
            effectiveDate: CivilDate::fromYmd(2026, 1, 1),
        );

        self::assertSame('prayer.profile.community.example.v2', $profile->id);
        self::assertSame($parameters, $profile->parameters);
        self::assertSame('Example Authority', $profile->authority);
        self::assertSame('MY', $profile->country);
        self::assertSame('ms-MY', $profile->language?->__toString());
        self::assertSame('Example guidance 2026', $profile->source);
        self::assertSame('1.0', $profile->version);
        self::assertSame('2026-01-01', $profile->effectiveDate?->isoformat());
        self::assertSame(2, $profile->revision);
    }

    /**
     * Optional metadata defaults to null on a minimal versioned profile.
     *
     * @return void
     */
    public function testMinimalVersionedProfileDefaultsOptionalMetadataToNull(): void
    {
        $profile = self::createProfile('prayer.profile.community.minimal.v1');

        self::assertNull($profile->country);
        self::assertNull($profile->language);
        self::assertNull($profile->effectiveDate);
        self::assertSame(1, $profile->revision);
    }

    /**
     * A legacy alias wraps the enum defaults byte-for-byte with frozen identity fields.
     *
     * @return void
     */
    public function testLegacyAliasMatchesEnumDefaultsByteForByte(): void
    {
        $defaults = CalculationMethod::JAKIM->defaultParameters();
        $profile = CalculationProfile::legacyAlias(CalculationMethod::JAKIM);

        self::assertSame($defaults->toArray(), $profile->parameters->toArray());
        self::assertSame('prayer.profile.legacy.jakim', $profile->id);
        self::assertSame('prayer.method.jakim', $profile->source);
        self::assertSame(CalculationMethod::SOURCE_VERSION, $profile->version);
        self::assertNull($profile->authority);
        self::assertNull($profile->country);
        self::assertNull($profile->language);
        self::assertNull($profile->effectiveDate);
        self::assertNull($profile->revision);
    }

    /**
     * NONE has no defaults, so it has no alias; the configuration failure propagates.
     *
     * @return void
     */
    public function testLegacyAliasForNoneThrowsConfigurationException(): void
    {
        $this->expectException(ConfigurationException::class);

        CalculationProfile::legacyAlias(CalculationMethod::NONE);
    }

    /**
     * Malformed, reserved-namespace and overflowing ids are rejected by name.
     *
     * @return void
     */
    public function testCreateRejectsMalformedIds(): void
    {
        $ids = [
            'prayer.profile.legacy.jakim',
            'prayer.profile.legacy.jakim.v1',
            'prayer.profile.community.example',
            'prayer.profile.community.example.v0',
            'prayer.profile.community.example.v01',
            'prayer.profile.community..v1',
            'Prayer.profile.community.example.v1',
            'other.profile.community.example.v1',
            'prayer.profile.community.example.v' . str_repeat('9', 25),
            'prayer.profile.community.example.v9223372036854775808',
        ];

        foreach ($ids as $id) {
            try {
                self::createProfile($id);
                self::fail(sprintf('expected ValidationException for id %s', $id));
            } catch (ValidationException $exception) {
                self::assertStringContainsString($id, $exception->getMessage());
            }
        }
    }

    /**
     * A revision at PHP_INT_MAX is accepted; one above it is not (equal-length guard).
     *
     * @return void
     */
    public function testCreateAcceptsRevisionAtPhpIntMax(): void
    {
        $profile = self::createProfile('prayer.profile.community.boundary.v' . PHP_INT_MAX);

        self::assertSame(PHP_INT_MAX, $profile->revision);
    }

    /**
     * A non-legacy profile without authority metadata is rejected field by field.
     *
     * @return void
     */
    public function testCreateRejectsBlankAuthoritySourceAndVersion(): void
    {
        $base = CalculationMethod::QATAR->defaultParameters();
        $attempts = [
            'authority' => fn(): CalculationProfile => CalculationProfile::create(
                id: 'prayer.profile.community.blank.v1',
                parameters: $base,
                authority: '  ',
                source: 'source',
                version: '1.0',
            ),
            'source' => fn(): CalculationProfile => CalculationProfile::create(
                id: 'prayer.profile.community.blank.v1',
                parameters: $base,
                authority: 'Authority',
                source: '',
                version: '1.0',
            ),
            'version' => fn(): CalculationProfile => CalculationProfile::create(
                id: 'prayer.profile.community.blank.v1',
                parameters: $base,
                authority: 'Authority',
                source: 'source',
                version: ' ',
            ),
        ];

        foreach ($attempts as $field => $attempt) {
            try {
                $attempt();
                self::fail(sprintf('expected ValidationException for blank %s', $field));
            } catch (ValidationException $exception) {
                self::assertStringContainsString($field, $exception->getMessage());
            }
        }
    }

    /**
     * Country must be a two-letter uppercase ISO code when supplied.
     *
     * @return void
     */
    public function testCreateRejectsMalformedCountry(): void
    {
        foreach (['my', 'MYA', 'M1', ''] as $country) {
            try {
                CalculationProfile::create(
                    id: 'prayer.profile.community.country.v1',
                    parameters: CalculationMethod::QATAR->defaultParameters(),
                    authority: 'Authority',
                    source: 'source',
                    version: '1.0',
                    country: $country,
                );
                self::fail(sprintf('expected ValidationException for country %s', $country));
            } catch (ValidationException $exception) {
                self::assertStringContainsString('country', $exception->getMessage());
            }
        }
    }

    /**
     * Minimal valid versioned profile for id/blank-field probes.
     *
     * @param string $id candidate profile id.
     * @return CalculationProfile Validated profile.
     */
    private static function createProfile(string $id): CalculationProfile
    {
        return CalculationProfile::create(
            id: $id,
            parameters: CalculationMethod::QATAR->defaultParameters(),
            authority: 'Example Authority',
            source: 'Example guidance 2026',
            version: '1.0',
        );
    }
}
