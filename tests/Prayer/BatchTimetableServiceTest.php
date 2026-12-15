<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Prayer;

use AlFalaq\AlFalaq\Prayer\Contracts\PrayerMetadataCalculatorInterface;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\HighLatitudeRule;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\Prayer\Exceptions\UndefinedScheduleException;
use AlFalaq\AlFalaq\Prayer\Services\BatchTimetableService;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\Prayer\Services\TimetableService;
use AlFalaq\AlFalaq\Prayer\ValueObjects\BatchRow;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerSchedule;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AstronomicalException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use PHPUnit\Framework\TestCase;

final class BatchTimetableServiceTest extends TestCase
{
    public function testOneMonthProducesOneRowPerDayInOrder(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $rows = BatchTimetableService::default()->monthly(
            $coordinates,
            2026,
            2,
            CalculationMethod::JAKIM->defaultParameters(),
        );

        self::assertCount(28, $rows);

        foreach ($rows as $index => $row) {
            self::assertSame(sprintf('2026-02-%02d', $index + 1), $row->date->isoformat());
            self::assertTrue($row->coordinates->equals($coordinates));
            self::assertNotNull($row->outcome);
            self::assertNull($row->failureException);
            self::assertNull($row->polarRule);
            self::assertSame('alfalaq.batch.row', $row->schemaId()->id);
            self::assertSame('1.0', $row->schemaId()->version);
        }
    }

    public function testDefaultWiringMatchesMonthlySourceOfTruthForCustomRules(): void
    {
        // The batch must be a per-day view of the same single-day pipeline the
        // monthly service uses, including parameter-selected strategies.
        $coordinates = Coordinates::fromDegrees(60.0, 10.0);
        $parameters = CalculationMethod::MUSLIM_WORLD_LEAGUE->defaultParameters()
            ->withHighLatitudeRule(HighLatitudeRule::SEVENTH_OF_NIGHT);

        $monthly = TimetableService::default()->monthlyWithMetadata($coordinates, 2026, 2, $parameters);
        $rows = BatchTimetableService::default()->monthly($coordinates, 2026, 2, $parameters);

        self::assertCount(count($monthly), $rows);

        foreach ($rows as $index => $row) {
            self::assertNotNull($row->outcome);
            self::assertSame($monthly[$index]->toArray(), $row->outcome->toArray());

            $wire = $row->toArray();
            self::assertSame(['date', 'coordinates', 'outcome', 'failure'], array_keys($wire));
            self::assertSame($monthly[$index]->toArray(), $wire['outcome']);
            self::assertNull($wire['failure']);
            self::assertArrayNotHasKey('status', $wire);
            self::assertArrayNotHasKey('applicability', $wire);
        }
    }

    public function testInjectedThrowingCalculatorYieldsFailureRowsWithoutStatusOrApplicability(): void
    {
        // Every day throws an exception whose own members disagree with the
        // batch inputs; the row must still use the batch's date, coordinates
        // and active polar rule, and must not invent a status.
        $coordinates = Coordinates::fromDegrees(78.0, 15.0);
        $parameters = CalculationMethod::JAKIM->defaultParameters();
        $failures = [];

        for ($day = 1; $day <= 28; ++$day) {
            $failures[sprintf('2026-02-%02d', $day)] = UndefinedScheduleException::polar(
                Coordinates::fromDegrees(1.0, 2.0),
                CivilDate::fromYmd(2025, 1, 1),
                'makkah',
            );
        }

        $calculator = new BatchTestCalculator(PrayerTimesCalculator::defaultFor($parameters), $failures);
        $rows = BatchTimetableService::default()->with($calculator)->monthly(
            $coordinates,
            2026,
            2,
            $parameters,
        );

        self::assertCount(28, $rows);
        self::assertCount(28, $calculator->dates);
        self::assertSame('2026-02-01', $calculator->dates[0]);
        self::assertSame('2026-02-28', $calculator->dates[27]);

        foreach ($rows as $index => $row) {
            self::assertNull($row->outcome);
            self::assertSame(UndefinedScheduleException::class, $row->failureException);
            self::assertSame('nearest_latitude', $row->polarRule);
            self::assertTrue($row->coordinates->equals($coordinates));
            self::assertSame(sprintf('2026-02-%02d', $index + 1), $row->date->isoformat());

            $wire = $row->toArray();
            self::assertSame(['date', 'coordinates', 'outcome', 'failure'], array_keys($wire));
            self::assertNull($wire['outcome']);
            self::assertSame(
                ['exception' => UndefinedScheduleException::class, 'polar_rule' => 'nearest_latitude'],
                $wire['failure'],
            );
            self::assertArrayNotHasKey('status', $wire);
            self::assertArrayNotHasKey('applicability', $wire);
        }
    }

    public function testOneFailedDayDoesNotLoseEarlierRowsOrBlockLaterDays(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $parameters = CalculationMethod::JAKIM->defaultParameters()
            ->withPolarCircleRule(PolarCircleRule::MAKKAH);
        $delegate = PrayerTimesCalculator::defaultFor($parameters);
        $calculator = new BatchTestCalculator($delegate, [
            '2026-02-10' => UndefinedScheduleException::polar(
                Coordinates::fromDegrees(10.0, 20.0),
                CivilDate::fromYmd(2026, 2, 10),
                'none',
            ),
            '2026-02-11' => new AstronomicalException('Unable to compute Asr.'),
        ]);

        $rows = BatchTimetableService::default()->with($calculator)->monthly(
            $coordinates,
            2026,
            2,
            $parameters,
        );

        self::assertCount(28, $rows);
        self::assertSame(
            array_map(static fn(int $day): string => sprintf('2026-02-%02d', $day), range(1, 28)),
            $calculator->dates,
        );

        foreach ($rows as $index => $row) {
            if (! in_array($index + 1, [10, 11], true)) {
                self::assertNotNull($row->outcome);
                self::assertNull($row->failureException);
                self::assertNull($row->polarRule);

                continue;
            }

            $expectedException = $index + 1 === 10
                ? UndefinedScheduleException::class
                : AstronomicalException::class;

            self::assertNull($row->outcome);
            self::assertSame($expectedException, $row->failureException);
            self::assertSame('makkah', $row->polarRule);
            self::assertTrue($row->coordinates->equals($coordinates));
            self::assertSame(sprintf('2026-02-%02d', $index + 1), $row->date->isoformat());

            $wire = $row->toArray();
            self::assertSame(
                ['exception' => $expectedException, 'polar_rule' => 'makkah'],
                $wire['failure'],
            );
            self::assertNull($wire['outcome']);
            self::assertArrayNotHasKey('status', $wire);
            self::assertArrayNotHasKey('applicability', $wire);
        }
    }

    public function testGlobalValidationHappensBeforeTheLoop(): void
    {
        $coordinates = Coordinates::fromDegrees(3.1390, 101.6869);
        $parameters = CalculationMethod::JAKIM->defaultParameters();
        $calculator = new BatchTestCalculator(PrayerTimesCalculator::defaultFor($parameters));
        $service = BatchTimetableService::default()->with($calculator);

        foreach ([0, 13] as $month) {
            try {
                $service->monthly($coordinates, 2026, $month, $parameters);
                self::fail(sprintf('Expected ValidationException for month %d.', $month));
            } catch (ValidationException $e) {
                self::assertSame(sprintf('Invalid month %d: expected 1–12.', $month), $e->getMessage());
            }
        }

        try {
            $service->monthly($coordinates, 1899, 1, $parameters);
            self::fail('Expected ValidationException for year 1899.');
        } catch (ValidationException $e) {
            self::assertStringContainsString('Invalid year 1899', $e->getMessage());
        }

        self::assertSame([], $calculator->dates);
    }

    public function testFailureRowAcceptsNullPolarRule(): void
    {
        $date = CivilDate::fromYmd(2026, 2, 10);
        $coordinates = Coordinates::fromDegrees(78.0, 15.0);
        $row = BatchRow::failure($date, $coordinates, AstronomicalException::class, null);

        self::assertSame([
            'date' => '2026-02-10',
            'coordinates' => ['latitude' => 78.0, 'longitude' => 15.0],
            'outcome' => null,
            'failure' => ['exception' => AstronomicalException::class, 'polar_rule' => null],
        ], $row->toArray());
    }

    public function testFailureRowAcceptsEveryPolarRuleValue(): void
    {
        $date = CivilDate::fromYmd(2026, 2, 10);
        $coordinates = Coordinates::fromDegrees(78.0, 15.0);

        foreach (PolarCircleRule::cases() as $rule) {
            $row = BatchRow::failure($date, $coordinates, UndefinedScheduleException::class, $rule->value);

            self::assertSame($rule->value, $row->polarRule);
        }
    }

    public function testFailureRowRejectsBlankExceptionIdentity(): void
    {
        foreach (['', '   '] as $blank) {
            try {
                BatchRow::failure(
                    CivilDate::fromYmd(2026, 2, 10),
                    Coordinates::fromDegrees(78.0, 15.0),
                    $blank,
                    null,
                );
                self::fail('Expected ValidationException for a blank exception identity.');
            } catch (ValidationException $e) {
                self::assertSame('Batch failure exception identity must not be blank.', $e->getMessage());
            }
        }
    }

    public function testFailureRowRejectsUnknownPolarRule(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid batch failure polar rule: expected none, nearest_latitude, nearest_day or makkah.');

        BatchRow::failure(
            CivilDate::fromYmd(2026, 2, 10),
            Coordinates::fromDegrees(78.0, 15.0),
            AstronomicalException::class,
            'bogus',
        );
    }
}

/**
 * Test double: delegates to a real pipeline and throws date-keyed failures.
 */
final class BatchTestCalculator implements PrayerMetadataCalculatorInterface
{
    /** @var list<string> */
    public array $dates = [];

    /**
     * @param PrayerMetadataCalculatorInterface $delegate Real pipeline for successful days.
     * @param array<string, \Throwable> $failures Date ISO => throwable to throw.
     */
    public function __construct(
        private readonly PrayerMetadataCalculatorInterface $delegate,
        private readonly array $failures = [],
    ) {}

    public function calculate(Coordinates $coordinates, CivilDate $date, CalculationParameters $parameters): PrayerSchedule
    {
        return $this->delegate->calculate($coordinates, $date, $parameters);
    }

    public function calculateWithMetadata(
        Coordinates $coordinates,
        CivilDate $date,
        CalculationParameters $parameters,
    ): PrayerCalculationOutcome {
        $this->dates[] = $date->isoformat();
        $failure = $this->failures[$date->isoformat()] ?? null;

        if ($failure !== null) {
            throw $failure;
        }

        return $this->delegate->calculateWithMetadata($coordinates, $date, $parameters);
    }

    public function maghribAt(Coordinates $coordinates, CivilDate $date, CalculationParameters $parameters): \DateTimeImmutable
    {
        return $this->delegate->maghribAt($coordinates, $date, $parameters);
    }
}
