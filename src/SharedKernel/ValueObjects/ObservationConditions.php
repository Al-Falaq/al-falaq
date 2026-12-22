<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\SharedKernel\ValueObjects;

use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\Traits\ValidatesFinite;

/**
 * Validated observer conditions for refraction and horizon geometry.
 *
 * The defaults reproduce the library's current atmospheric assumptions, so a
 * caller who never overrides conditions gets unchanged numeric behavior. Every
 * field is range-checked when it enters the object; the `with*()` methods bind
 * a new instance and leave the original untouched.
 */
final readonly class ObservationConditions
{
    use ValidatesFinite;

    /** ADR-frozen grammar: the required prefix plus a non-empty lowercase model segment. */
    private const REFRACTION_MODEL_PATTERN = '/\Asolar\.refraction\.[a-z0-9][a-z0-9._-]*\z/';

    /** Maximum bytes of a rejected model id echoed in an error message. */
    private const MESSAGE_ID_LIMIT = 64;

    /**
     * Bind validated atmosphere, horizon and model inputs (factories only).
     *
     * @param float $pressureHpa Station pressure in hPa, finite in [300, 1100].
     * @param float $temperatureC Air temperature in Celsius, finite in (-273.15, 60].
     * @param float $horizonDipDeg Apparent horizon dip in degrees, finite in [-1, 1].
     * @param string $refractionModelId Lowercase dotted `solar.refraction.*` model id.
     * @param float $solarRadiusArcmin Solar apparent radius in arcminutes, finite in (0, 60].
     */
    private function __construct(
        public float $pressureHpa,
        public float $temperatureC,
        public float $horizonDipDeg,
        public string $refractionModelId,
        public float $solarRadiusArcmin,
    ) {}

    /**
     * Library defaults reproducing the shipped refraction assumptions.
     *
     * @return self Standard conditions: 1010 hPa, 10 °C, 0° dip, standard model, 16′ radius.
     */
    public static function standard(): self
    {
        return new self(1010.0, 10.0, 0.0, 'solar.refraction.standard', 16.0);
    }

    /**
     * Override the station pressure, keeping everything else.
     *
     * @param mixed $pressureHpa Finite number in [300, 1100] hPa; bools reject.
     * @return self New conditions; this instance is unchanged.
     */
    public function withPressureHpa(mixed $pressureHpa): self
    {
        return new self(
            pressureHpa: self::assertPressureHpa($pressureHpa),
            temperatureC: $this->temperatureC,
            horizonDipDeg: $this->horizonDipDeg,
            refractionModelId: $this->refractionModelId,
            solarRadiusArcmin: $this->solarRadiusArcmin,
        );
    }

    /**
     * Override the air temperature, keeping everything else.
     *
     * @param mixed $temperatureC Finite number in (-273.15, 60] Celsius; bools reject.
     * @return self New conditions; this instance is unchanged.
     */
    public function withTemperatureC(mixed $temperatureC): self
    {
        return new self(
            pressureHpa: $this->pressureHpa,
            temperatureC: self::assertTemperatureC($temperatureC),
            horizonDipDeg: $this->horizonDipDeg,
            refractionModelId: $this->refractionModelId,
            solarRadiusArcmin: $this->solarRadiusArcmin,
        );
    }

    /**
     * Override the apparent horizon dip, keeping everything else.
     *
     * @param mixed $horizonDipDeg Finite number in [-1, 1] degrees; bools reject.
     * @return self New conditions; this instance is unchanged.
     */
    public function withHorizonDipDeg(mixed $horizonDipDeg): self
    {
        return new self(
            pressureHpa: $this->pressureHpa,
            temperatureC: $this->temperatureC,
            horizonDipDeg: self::assertHorizonDipDeg($horizonDipDeg),
            refractionModelId: $this->refractionModelId,
            solarRadiusArcmin: $this->solarRadiusArcmin,
        );
    }

    /**
     * Override the refraction model id, keeping everything else.
     *
     * @param string $refractionModelId Lowercase dotted `solar.refraction.*` id.
     * @return self New conditions; this instance is unchanged.
     */
    public function withRefractionModelId(string $refractionModelId): self
    {
        return new self(
            pressureHpa: $this->pressureHpa,
            temperatureC: $this->temperatureC,
            horizonDipDeg: $this->horizonDipDeg,
            refractionModelId: self::assertRefractionModelId($refractionModelId),
            solarRadiusArcmin: $this->solarRadiusArcmin,
        );
    }

    /**
     * Override the solar apparent radius, keeping everything else.
     *
     * @param mixed $solarRadiusArcmin Finite number in (0, 60] arcminutes; bools reject.
     * @return self New conditions; this instance is unchanged.
     */
    public function withSolarRadiusArcmin(mixed $solarRadiusArcmin): self
    {
        return new self(
            pressureHpa: $this->pressureHpa,
            temperatureC: $this->temperatureC,
            horizonDipDeg: $this->horizonDipDeg,
            refractionModelId: $this->refractionModelId,
            solarRadiusArcmin: self::assertSolarRadiusArcmin($solarRadiusArcmin),
        );
    }

    /**
     * Require a finite station pressure inside [300, 1100] hPa.
     *
     * @param mixed $value Candidate pressure.
     * @return float Validated pressure.
     */
    private static function assertPressureHpa(mixed $value): float
    {
        $pressure = self::assertFinite($value, 'pressureHpa');

        if ($pressure < 300.0 || $pressure > 1100.0) {
            throw new ValidationException(sprintf('Invalid pressureHpa %.2f: expected finite hPa in [300, 1100].', $pressure));
        }

        return $pressure;
    }

    /**
     * Require a finite temperature above absolute zero and at most 60 Celsius.
     *
     * @param mixed $value Candidate temperature.
     * @return float Validated temperature.
     */
    private static function assertTemperatureC(mixed $value): float
    {
        $temperature = self::assertFinite($value, 'temperatureC');

        if ($temperature <= -273.15 || $temperature > 60.0) {
            throw new ValidationException(sprintf('Invalid temperatureC %.2f: expected finite Celsius in (-273.15, 60].', $temperature));
        }

        return $temperature;
    }

    /**
     * Require a finite horizon dip inside [-1, 1] degrees.
     *
     * @param mixed $value Candidate horizon dip.
     * @return float Validated horizon dip.
     */
    private static function assertHorizonDipDeg(mixed $value): float
    {
        $dip = self::assertFinite($value, 'horizonDipDeg');

        if ($dip < -1.0 || $dip > 1.0) {
            throw new ValidationException(sprintf('Invalid horizonDipDeg %.2f: expected finite degrees in [-1, 1].', $dip));
        }

        return $dip;
    }

    /**
     * Require the ADR-frozen `solar.refraction.<model>` grammar.
     *
     * A single anchored pattern keeps the prefix and a non-empty model segment
     * together, so a bare prefix or a dotted/dashed empty model cannot slip in.
     *
     * @param string $value Candidate model id.
     * @return string Validated model id.
     */
    private static function assertRefractionModelId(string $value): string
    {
        if (preg_match(self::REFRACTION_MODEL_PATTERN, $value) !== 1) {
            throw new ValidationException(sprintf(
                'Invalid refractionModelId "%s": expected solar.refraction.<model> with a lowercase model id.',
                self::printableId($value),
            ));
        }

        return $value;
    }

    /**
     * Bound, escape and cap a rejected id before echoing it in an error.
     *
     * The input is bounded first so escaping cannot be forced to process an
     * arbitrarily large value; high bytes are escaped to ASCII so the final
     * byte-wise truncation never splits a UTF-8 character.
     *
     * @param string $value Rejected caller input.
     * @return string Safe, bounded, ASCII-only representation of the id.
     */
    private static function printableId(string $value): string
    {
        $bounded = substr($value, 0, self::MESSAGE_ID_LIMIT);
        $escaped = (string) preg_replace('/[\x00-\x1F\x7F]/', '?', $bounded);
        $ascii = (string) preg_replace_callback(
            '/[\x80-\xFF]/',
            static fn(array $matches): string => sprintf('\\x%02X', ord($matches[0])),
            $escaped,
        );

        return substr($ascii, 0, self::MESSAGE_ID_LIMIT);
    }

    /**
     * Require a finite solar apparent radius inside (0, 60] arcminutes.
     *
     * @param mixed $value Candidate solar radius.
     * @return float Validated solar radius.
     */
    private static function assertSolarRadiusArcmin(mixed $value): float
    {
        $radius = self::assertFinite($value, 'solarRadiusArcmin');

        if ($radius <= 0.0 || $radius > 60.0) {
            throw new ValidationException(sprintf('Invalid solarRadiusArcmin %.2f: expected finite arcminutes in (0, 60].', $radius));
        }

        return $radius;
    }
}
