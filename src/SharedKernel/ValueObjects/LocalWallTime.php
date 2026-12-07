<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Enums\LocalTimeDisambiguation;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ResolvesIanaZone;

/**
 * A wall-clock hour/minute on a civil date in a caller's zone.
 *
 * Resolution is a deterministic round-trip check: the wall components are
 * treated as UTC, the offsets 24 hours before and after that instant are probed
 * through DateTimeZone, and each candidate instant is accepted only when that
 * offset is a fixed point at the candidate and the zone renders the exact
 * requested second. A single match is an ordinary time; two matches are a
 * fall-back fold; none is a gap. Only the caller's zone is held (no offsets or
 * transition data), and the clock is never read.
 */
final readonly class LocalWallTime
{
    use ResolvesIanaZone;

    /**
     * @param CivilDate $date Local civil date.
     * @param int $hour Wall-clock hour (0–23).
     * @param int $minute Wall-clock minute (0–59).
     * @param \DateTimeZone $zone Caller's zone.
     */
    private function __construct(
        public CivilDate $date,
        public int $hour,
        public int $minute,
        public \DateTimeZone $zone,
    ) {}

    /**
     * Build from wall components and an IANA name or an already-resolved zone.
     *
     * @param CivilDate $date Local civil date.
     * @param int $hour Wall-clock hour in [0, 23].
     * @param int $minute Wall-clock minute in [0, 59].
     * @param \DateTimeZone|string $zone IANA name or zone instance.
     * @return self Validated wall time.
     */
    public static function fromTime(
        CivilDate $date,
        int $hour,
        int $minute,
        \DateTimeZone|string $zone,
    ): self {
        if ($hour < 0 || $hour > 23) {
            throw new ValidationException(sprintf('Invalid wall hour %d: expected 0–23.', $hour));
        }

        if ($minute < 0 || $minute > 59) {
            throw new ValidationException(sprintf('Invalid wall minute %d: expected 0–59.', $minute));
        }

        return new self($date, $hour, $minute, self::ianaZone($zone));
    }

    /**
     * Resolve the wall time to a UTC instant under the supplied policy.
     *
     * @param LocalTimeDisambiguation $disambiguation Policy for a gap or fold; REJECT by default.
     * @return \DateTimeImmutable The selected UTC instant.
     */
    public function resolveUtc(
        LocalTimeDisambiguation $disambiguation = LocalTimeDisambiguation::REJECT,
    ): \DateTimeImmutable {
        $wall = sprintf(
            '%04d-%02d-%02d %02d:%02d',
            $this->date->year,
            $this->date->month,
            $this->date->day,
            $this->hour,
            $this->minute,
        );
        $naive = new \DateTimeImmutable($wall . ':00', new \DateTimeZone('UTC'));

        $before = $naive->modify('-24 hours')->setTimezone($this->zone)->getOffset();
        $after = $naive->modify('+24 hours')->setTimezone($this->zone)->getOffset();

        $candidates = [
            ['utc' => $this->candidateUtc($naive, $before), 'offset' => $before],
            ['utc' => $this->candidateUtc($naive, $after), 'offset' => $after],
        ];
        $matches = [];

        foreach ($candidates as $candidate) {
            $utc = $candidate['utc'];

            if ($this->zone->getOffset($utc) === $candidate['offset']
                && $utc->setTimezone($this->zone)->format('Y-m-d H:i:s') === $wall . ':00'
            ) {
                $matches[$utc->getTimestamp()] = $utc;
            }
        }

        if (count($matches) === 1) {
            return reset($matches);
        }

        $instants = array_map(static fn(array $candidate): \DateTimeImmutable => $candidate['utc'], $candidates);

        if ($matches === []) {
            return match ($disambiguation) {
                LocalTimeDisambiguation::REJECT => throw new ValidationException(sprintf(
                    'Local time %s does not exist in %s (gap in the zone\'s offset); use EARLIER or LATER.',
                    $wall,
                    $this->zone->getName(),
                )),
                LocalTimeDisambiguation::EARLIER => min($instants),
                LocalTimeDisambiguation::LATER => max($instants),
            };
        }

        return match ($disambiguation) {
            LocalTimeDisambiguation::REJECT => throw new ValidationException(sprintf(
                'Local time %s is ambiguous in %s (fall-back fold); use EARLIER or LATER.',
                $wall,
                $this->zone->getName(),
            )),
            LocalTimeDisambiguation::EARLIER => min($instants),
            LocalTimeDisambiguation::LATER => max($instants),
        };
    }

    /**
     * Convert the naive wall instant to UTC using one probed offset.
     *
     * @param \DateTimeImmutable $naive Wall components stamped as UTC.
     * @param int $offset Zone offset in seconds at the probed instant.
     * @return \DateTimeImmutable Candidate UTC instant.
     */
    private function candidateUtc(\DateTimeImmutable $naive, int $offset): \DateTimeImmutable
    {
        return $naive->modify(sprintf('%d seconds', -$offset));
    }
}
