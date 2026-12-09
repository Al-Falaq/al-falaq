<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\Contracts;

use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocaleId;

/**
 * Key-based presentation port for locale packages outside the calculation core.
 *
 * Frozen label domains are `prayer`, `hijri_month`, `criterion`, `warning`,
 * `status` and `method`; an implementation returns the key unchanged when it
 * has no translation. Formatted strings are presentation only: ISO dates,
 * enum values, units, machine statuses and calculation results stay
 * locale-neutral. An unrecognised domain is treated exactly like an unknown
 * key: the key is returned unchanged, never thrown. This port never feeds
 * astronomy and never reads the clock.
 */
interface FormatsLabels
{
    /**
     * Locale this formatter renders.
     *
     * @return LocaleId Validated presentation locale.
     */
    public function locale(): LocaleId;

    /**
     * Text direction for the rendered locale.
     *
     * @return string Either 'ltr' or 'rtl'.
     */
    public function direction(): string;

    /**
     * Render a number in the configured numbering system.
     *
     * The package defaults are `latn` for `en`, `arab` for `ar` and
     * `arabext` for `fa`; an implementor may override the system explicitly.
     *
     * @param int|float $value Finite numeric value.
     * @return string Localised digit string, never a numeric type.
     */
    public function number(int|float $value): string;

    /**
     * Translate one frozen domain/key pair, or return the key unchanged.
     *
     * @param string $domain One of the six frozen label domains; an unknown domain is also returned unchanged.
     * @param string $key Key inside that domain; unknown keys are returned unchanged.
     * @return string Presentation label; machine identifiers are never rewritten.
     */
    public function label(string $domain, string $key): string;
}
