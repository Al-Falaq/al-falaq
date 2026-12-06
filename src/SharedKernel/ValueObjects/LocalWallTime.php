<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Enums\LocalTimeDisambiguation;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;

/**
 * A wall-clock hour/minute on a civil date in a caller's zone.
 *
 * Resolution is a deterministic round-trip check: the wall components are
 * treated as UTC, the offsets just before and just after the local day are
 * probed through DateTimeZone, and each candidate instant is converted back to
 * the zone and compared with the requested wall components. A single match is
 * an ordinary time; two matches are a fall-back fold; none is a spring gap.
 * The clock is never read and no timezone data is carried in this value object.
 */
final readonly class LocalWallTime
{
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

        if ($zone instanceof \DateTimeZone) {
            return new self($date, $hour, $minute, $zone);
        }

        try {
            return new self($date, $hour, $minute, new \DateTimeZone($zone));
        } catch (\Exception) {
            throw new ValidationException(sprintf(
                'Invalid IANA time zone "%s"; pass a valid identifier, see docs/user/timezone.md.',
                $zone,
            ));
        }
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
            $this->candidateUtc($naive, $before),
            $this->candidateUtc($naive, $after),
        ];
        $matches = [];

        foreach ($candidates as $candidate) {
            if ($candidate->setTimezone($this->zone)->format('Y-m-d H:i') === $wall) {
                $matches[$candidate->getTimestamp()] = $candidate;
            }
        }

        if (count($matches) === 1) {
            return reset($matches);
        }

        if ($matches === []) {
            return match ($disambiguation) {
                LocalTimeDisambiguation::REJECT => throw new ValidationException(sprintf(
                    'Local time %s does not exist in %s (spring-forward gap); use EARLIER or LATER.',
                    $wall,
                    $this->zone->getName(),
                )),
                LocalTimeDisambiguation::EARLIER => min($candidates),
                LocalTimeDisambiguation::LATER => max($candidates),
            };
        }

        return match ($disambiguation) {
            LocalTimeDisambiguation::REJECT => throw new ValidationException(sprintf(
                'Local time %s is ambiguous in %s (fall-back fold); use EARLIER or LATER.',
                $wall,
                $this->zone->getName(),
            )),
            LocalTimeDisambiguation::EARLIER => min($candidates),
            LocalTimeDisambiguation::LATER => max($candidates),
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
        return $naive->modify(sprintf('-%d seconds', $offset));
    }
}
