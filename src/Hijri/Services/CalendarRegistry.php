<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Hijri\Services;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Data\UmmAlQuraMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\TabularCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use Closure;

/**
 * Keyed lookup of Hijri calendars by calendar key or immutable dataset id.
 *
 * The default registry keeps the shipped keys (`tabular`, `uqu`) and adds the
 * five generated-table dataset identities. It deliberately has no generic
 * `mabims` key: choosing a member state is an authority decision the library
 * must not make silently. Generated tables are built on first resolution and
 * memoised, so asking for one dataset does not validate all five.
 */
final class CalendarRegistry
{
    /** @var array<array-key, HijriCalendar> Resolved calendars, keyed as registered. */
    private array $calendars;

    /**
     * @param array<array-key, HijriCalendar> $calendars Eager calendars keyed by calendar key or dataset id.
     * @param array<string, Closure(): HijriCalendar> $factories Deferred calendar builders keyed by dataset id.
     * @param list<string> $order Registration order, unaffected by lazy resolution.
     */
    private function __construct(
        array $calendars,
        private readonly array $factories,
        private readonly array $order,
    ) {
        $this->calendars = $calendars;
    }

    /**
     * Built-in registry: legacy keys plus the five shipped dataset identities.
     *
     * @return self Default registry.
     */
    public static function default(): self
    {
        $calendars = [
            'tabular' => new TabularCalendar(),
            'uqu' => new UmmAlQuraCalendar(),
        ];

        $factories = [];

        foreach (self::defaultTables() as $table) {
            $factories[$table->manifest()->datasetId] = static fn(): HijriCalendar => new MonthStartTableCalendar($table);
        }

        return new self($calendars, $factories, array_merge(
            array_map('strval', array_keys($calendars)),
            array_keys($factories),
        ));
    }

    /**
     * Copy with one calendar registered or replaced.
     *
     * @param string $key Calendar key or dataset id.
     * @param HijriCalendar $calendar Calendar to register.
     * @return self New registry; this instance is unchanged.
     */
    public function with(string $key, HijriCalendar $calendar): self
    {
        if (trim($key) === '') {
            throw new ValidationException('Calendar registry key must not be blank.');
        }

        if (str_starts_with($key, 'hijri.dataset.')
            && (! $calendar instanceof MonthStartTableCalendar || $calendar->manifest()->datasetId !== $key)) {
            throw new ValidationException(sprintf(
                "Calendar dataset id '%s' cannot be bound to a calendar with a different identity.",
                $key,
            ));
        }

        $calendars = $this->calendars;
        $calendars[$key] = $calendar;
        $order = $this->order;

        if (! in_array($key, $order, true)) {
            $order[] = $key;
        }

        return new self($calendars, $this->factories, $order);
    }

    /**
     * Resolve a calendar key or dataset id.
     *
     * @param string $key Calendar key or dataset id.
     * @return HijriCalendar Registered calendar.
     */
    public function get(string $key): HijriCalendar
    {
        if (! isset($this->calendars[$key])) {
            if (! isset($this->factories[$key])) {
                throw new ValidationException(sprintf(
                    "Unknown calendar key '%s'; known keys: %s.",
                    $key,
                    implode(', ', $this->keys()),
                ));
            }

            $this->calendars[$key] = ($this->factories[$key])();
        }

        return $this->calendars[$key];
    }

    /**
     * Registered keys in registration order.
     *
     * @return list<string> Calendar keys and dataset ids.
     */
    public function keys(): array
    {
        return $this->order;
    }

    /**
     * Five shipped generated-table datasets.
     *
     * @return list<MonthStartTable> Umm al-Qura plus four MABIMS member states.
     */
    private static function defaultTables(): array
    {
        return [
            new UmmAlQuraMonthStartTable(),
            new MabimsMonthStartTable(MabimsCountry::MY),
            new MabimsMonthStartTable(MabimsCountry::ID),
            new MabimsMonthStartTable(MabimsCountry::SG),
            new MabimsMonthStartTable(MabimsCountry::BN),
        ];
    }
}
