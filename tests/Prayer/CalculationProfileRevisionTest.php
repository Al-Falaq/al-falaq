<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Prayer\Strategies\MinutesAfterSunsetMaghrib;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalculationProfileRevisionTest extends TestCase
{
    /** Concrete id frozen by the PR 6 profile-decision ADR. */
    private const REVISION_ID = 'prayer.profile.authority.craag_algiers.v1';

    public function testConcreteRevisionResolvesWithAdrParameters(): void
    {
        $profile = ProfileRegistry::default()->get(self::REVISION_ID);

        self::assertSame('CRAAG / Ministère des Affaires Religieuses et des Wakfs', $profile->authority);
        self::assertSame('craag.ephemerides.2024-algiers.v1', $profile->source);
        self::assertSame('2024-algiers-tables.v1', $profile->version);
        self::assertSame('DZ', $profile->country);
        self::assertSame(1, $profile->revision);
        self::assertSame([
            'method' => 'muslim_world_league',
            'madhab' => 'shafi',
            'high_latitude_rule' => 'middle_of_night',
            'polar_circle_rule' => 'nearest_latitude',
            'fajr_angle_degrees' => 18.0,
            'isha_rule' => [
                'type' => 'angle',
                'angle_degrees' => 17.0,
                'minutes' => null,
            ],
            'maghrib_rule' => [
                'type' => 'interval',
                'angle_degrees' => null,
                'minutes' => 3,
            ],
            'dhuhr_offset_minutes' => 0,
            'imsak_offset_minutes' => 10,
            'ishraq_offset_minutes' => 15,
            'dhuha_offset_minutes' => 28,
            'elevation_m' => 0.0,
            'is_ramadan' => false,
            'method_adjustments' => [
                'imsak' => 0,
                'fajr' => 0,
                'sunrise' => 0,
                'syuruk' => 0,
                'ishraq' => 0,
                'dhuha' => 0,
                'dhuhr' => 1,
                'asr' => 0,
                'maghrib' => 0,
                'isha' => 0,
            ],
            'adjustments' => [
                'imsak' => 0,
                'fajr' => 0,
                'sunrise' => 0,
                'syuruk' => 0,
                'ishraq' => 0,
                'dhuha' => 0,
                'dhuhr' => 0,
                'asr' => 0,
                'maghrib' => 0,
                'isha' => 0,
            ],
        ], $profile->parameters->toArray());
    }

    /**
     * CRAAG "Horaires de prières à Alger" 2024 rows with the engine's computed
     * values; every marker is within one minute of the published table.
     *
     * @return array<string, array{0: string, 1: array<string, string>, 2: array<string, string>}>
     */
    public static function craagVectorProvider(): array
    {
        return [
            '2024-01-13' => ['2024-01-13', [
                'fajr' => '06:29', 'sunrise' => '08:00', 'dhuhr' => '12:57',
                'asr' => '15:34', 'maghrib' => '17:56', 'isha' => '19:19',
            ], [
                'fajr' => '06:29', 'sunrise' => '08:01', 'dhuhr' => '12:57',
                'asr' => '15:34', 'maghrib' => '17:56', 'isha' => '19:19',
            ]],
            '2024-03-15' => ['2024-03-15', [
                'fajr' => '05:32', 'sunrise' => '06:58', 'dhuhr' => '12:58',
                'asr' => '16:21', 'maghrib' => '18:59', 'isha' => '20:17',
            ], [
                'fajr' => '05:32', 'sunrise' => '06:59', 'dhuhr' => '12:57',
                'asr' => '16:21', 'maghrib' => '18:59', 'isha' => '20:17',
            ]],
            '2024-06-15' => ['2024-06-15', [
                'fajr' => '03:37', 'sunrise' => '05:29', 'dhuhr' => '12:50',
                'asr' => '16:40', 'maghrib' => '20:12', 'isha' => '21:53',
            ], [
                'fajr' => '03:37', 'sunrise' => '05:29', 'dhuhr' => '12:49',
                'asr' => '16:40', 'maghrib' => '20:12', 'isha' => '21:53',
            ]],
            '2024-10-15' => ['2024-10-15', [
                'fajr' => '05:30', 'sunrise' => '06:56', 'dhuhr' => '12:35',
                'asr' => '15:43', 'maghrib' => '18:14', 'isha' => '19:32',
            ], [
                'fajr' => '05:30', 'sunrise' => '06:56', 'dhuhr' => '12:34',
                'asr' => '15:44', 'maghrib' => '18:14', 'isha' => '19:32',
            ]],
            '2024-12-15' => ['2024-12-15', [
                'fajr' => '06:21', 'sunrise' => '07:53', 'dhuhr' => '12:44',
                'asr' => '15:15', 'maghrib' => '17:36', 'isha' => '19:01',
            ], [
                'fajr' => '06:20', 'sunrise' => '07:53', 'dhuhr' => '12:43',
                'asr' => '15:15', 'maghrib' => '17:36', 'isha' => '19:01',
            ]],
        ];
    }

    /**
     * @param array<string, string> $expected Computed marker times (Africa/Algiers).
     * @param array<string, string> $published CRAAG published marker times.
     * @dataProvider craagVectorProvider
     */
    #[DataProvider('craagVectorProvider')]
    public function testRevisionMatchesPublishedCraagRowsWithinOneMinute(
        string $date,
        array $expected,
        array $published,
    ): void {
        $profile = ProfileRegistry::default()->get(self::REVISION_ID);
        $coords = Coordinates::fromDegrees(36.75, 3.00);
        $civil = CivilDate::fromYmd((int) substr($date, 0, 4), (int) substr($date, 5, 2), (int) substr($date, 8, 2));
        $zone = new \DateTimeZone('Africa/Algiers');

        $schedule = PrayerTimesCalculator::defaultFor($profile->parameters)->calculate($coords, $civil, $profile->parameters);
        $computed = [
            'fajr' => $schedule->fajr->setTimezone($zone)->format('H:i'),
            'sunrise' => $schedule->sunrise->setTimezone($zone)->format('H:i'),
            'dhuhr' => $schedule->dhuhr->setTimezone($zone)->format('H:i'),
            'asr' => $schedule->asr->setTimezone($zone)->format('H:i'),
            'maghrib' => $schedule->maghrib->setTimezone($zone)->format('H:i'),
            'isha' => $schedule->isha->setTimezone($zone)->format('H:i'),
        ];

        self::assertSame($expected, $computed);

        foreach ($published as $marker => $publishedTime) {
            $delta = (int) substr($computed[$marker], 0, 2) * 60 + (int) substr($computed[$marker], 3, 2)
                - ((int) substr($publishedTime, 0, 2) * 60 + (int) substr($publishedTime, 3, 2));

            self::assertLessThanOrEqual(1, abs($delta), sprintf('%s %s drift %d min', $date, $marker, $delta));
        }
    }

    /**
     * @param array<string, string> $expected Unused vector expectation (shared provider).
     * @param array<string, string> $published Unused published row (shared provider).
     * @dataProvider craagVectorProvider
     */
    #[DataProvider('craagVectorProvider')]
    public function testMaghribSafetyMarginIsTheBeforeAfterDifferenceFromMwl(
        string $date,
        array $expected,
        array $published,
    ): void {
        $profile = ProfileRegistry::default()->get(self::REVISION_ID);
        $base = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters();
        $coords = Coordinates::fromDegrees(36.75, 3.00);
        $civil = CivilDate::fromYmd((int) substr($date, 0, 4), (int) substr($date, 5, 2), (int) substr($date, 8, 2));
        $before = PrayerTimesCalculator::defaultFor($base)->calculate($coords, $civil, $base);
        $after = PrayerTimesCalculator::defaultFor($profile->parameters)->calculate($coords, $civil, $profile->parameters);

        self::assertSame(3 * 60, $after->maghrib->getTimestamp() - $before->maghrib->getTimestamp(), $date . ' maghrib');

        foreach (['imsak', 'fajr', 'sunrise', 'dhuhr', 'asr', 'isha'] as $marker) {
            self::assertSame(
                0,
                $after->{$marker}->getTimestamp() - $before->{$marker}->getTimestamp(),
                sprintf('%s %s unchanged', $date, $marker),
            );
        }
    }

    public function testCallerAdjustmentIsNotSilentlyOverridden(): void
    {
        $profile = ProfileRegistry::default()->get(self::REVISION_ID);
        $adjusted = $profile->parameters->withMaghribRule(new MinutesAfterSunsetMaghrib(7));
        $adjustedProfile = CalculationProfile::create(
            $profile->id,
            $adjusted,
            $profile->authority ?? 'test-authority',
            $profile->source ?? 'test-source',
            $profile->version ?? 'v1',
        );

        $coords = Coordinates::fromDegrees(36.75, 3.00);
        $date = CivilDate::fromYmd(2026, 12, 14);
        $facade = AlFalaq::default();

        $profileResult = $facade->prayerTimes($coords, $date, $profile);
        $adjustedResult = $facade->prayerTimes($coords, $date, $adjustedProfile);
        $directAdjusted = PrayerTimesCalculator::defaultFor($adjusted)->calculate($coords, $date, $adjusted);

        self::assertSame(7, $adjusted->maghribRule->minutesAfterSunset());
        self::assertSame($directAdjusted->maghrib->getTimestamp(), $adjustedResult->maghrib->getTimestamp());
        self::assertNotSame($profileResult->maghrib->getTimestamp(), $adjustedResult->maghrib->getTimestamp());
    }

    public function testNoNewCalculationMethodCase(): void
    {
        self::assertCount(19, CalculationMethod::cases());
    }
}
