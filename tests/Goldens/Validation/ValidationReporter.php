<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests\Goldens\Validation;

/**
 * Deterministic, clock-free rendering of categorized validation findings.
 */
final class ValidationReporter
{
    /** @var list<string> */
    private const STATUS_ORDER = ['pass', 'fail', 'policy_difference', 'skipped_with_adr'];

    /**
     * Render status counts followed by one line per finding.
     *
     * @param list<ValidationFinding> $findings Findings to render.
     * @return string Report with stable counts and finding lines.
     */
    public static function report(array $findings): string
    {
        $counts = array_fill_keys(self::STATUS_ORDER, 0);

        foreach ($findings as $finding) {
            ++$counts[$finding->status];
        }

        $lines = [];

        foreach (self::STATUS_ORDER as $status) {
            $lines[] = sprintf('%s: %d', $status, $counts[$status]);
        }

        foreach ($findings as $finding) {
            $adr = $finding->adr !== null ? sprintf(' adr=%s', $finding->adr) : '';
            $lines[] = sprintf(
                '- %s [%s] category=%s field=%s expected=%s actual=%s absolute=%s relative=%s%s %s',
                $finding->vectorId,
                $finding->status,
                $finding->category->value,
                $finding->firstFailingField,
                sprintf('%.12g', $finding->expected),
                sprintf('%.12g', $finding->actual),
                sprintf('%.12g', $finding->absoluteError),
                sprintf('%.12g', $finding->relativeError),
                $adr,
                $finding->explanation,
            );
        }

        return implode("\n", $lines) . "\n";
    }
}
