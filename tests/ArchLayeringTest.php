<?php

declare(strict_types=1);

namespace AlFalaq\AlFalaq\Tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Layering rules: the three directed dependency edges.
 */
#[Group('arch')]
final class ArchLayeringTest extends ArchSupport
{
    /**
     * Existing public signatures carrying an Astro type, with a reason.
     *
     * The two SolarDayEngine signatures on PrayerTimesCalculator are the
     * documented public integration contract (docs/integrations.md). The other
     * seven are internal engine-wiring seams on services/strategies. A tenth
     * signature needs its own explicit entry and reason in the same commit.
     *
     * @var array<string, string>
     */
    private const ASTRO_SIGNATURE_EXEMPTIONS = [
        'AlFalaq\\AlFalaq\\Moon\\Services\\CrescentCalculator::__construct(param:ephemeris:AlFalaq\\AlFalaq\\Astro\\Services\\CrescentEphemeris)' => 'internal-wiring: Moon ephemeris injected by default()',
        'AlFalaq\\AlFalaq\\Moon\\Services\\CrescentCalculator::__construct(param:solar:AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine)' => 'internal-wiring: solar engine injected by default()',
        'AlFalaq\\AlFalaq\\Moon\\Services\\EphemerisConjunctionSearch::__construct(param:ephemeris:AlFalaq\\AlFalaq\\Astro\\Services\\CrescentEphemeris)' => 'internal-wiring: conjunction search injected by default()',
        'AlFalaq\\AlFalaq\\Prayer\\Services\\NightResolver::__construct(param:solar:AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine)' => 'internal-wiring: internal step wired by PrayerTimesCalculator::default()',
        'AlFalaq\\AlFalaq\\Prayer\\Services\\NightResolver::resolve(param:day:AlFalaq\\AlFalaq\\Astro\\ValueObjects\\SolarTime)' => 'internal-wiring: receives the engine result, not a caller input',
        'AlFalaq\\AlFalaq\\Prayer\\Services\\PrayerTimesCalculator::__construct(param:solar:AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine)' => 'public-integration: documented SolarDayEngine port for explicit wiring and test doubles',
        'AlFalaq\\AlFalaq\\Prayer\\Services\\PrayerTimesCalculator::solar(return:value:AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine)' => 'public-integration: documented accessor for the wired solar engine',
        'AlFalaq\\AlFalaq\\Qibla\\Strategies\\SphericalCalculator::__construct(param:engine:AlFalaq\\AlFalaq\\Astro\\Services\\GeodesyEngine)' => 'internal-wiring: geodesy engine injected by the strategy constructor',
        'AlFalaq\\AlFalaq\\Qibla\\Strategies\\Wgs84KarneyCalculator::__construct(param:engine:AlFalaq\\AlFalaq\\Astro\\Services\\KarneyInverse)' => 'internal-wiring: Karney engine injected by the strategy constructor',
    ];

    /**
     * Astro engine depends only inward on Domain value objects, never on contexts.
     */
    public function testAstroDependsOnlyOnDomainValueObjects(): void
    {
        $root = dirname(__DIR__);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/src/Astro', \FilesystemIterator::SKIP_DOTS),
        );
        $violations = [];

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $code = self::codeWithoutCommentsAndStrings($file->getPathname());

            foreach (['Prayer', 'Qibla', 'Moon', 'Hijri'] as $context) {
                if (preg_match('/AlFalaq\\\\AlFalaq\\\\(?:' . $context . '(?![\\w])|\\{(?:[^},]*,)*\\s*' . $context . '(?![\\w]))/', $code) === 1) {
                    $violations[] = $file->getPathname() . ': Astro must not reference ' . $context;
                }
            }
        }

        // Regression (#20): bare-use evasion + string-literal false positive.
        $context = 'Astro'; // probe the loop-built pattern with a bare-use context.
        $probeBare = 'use AlFalaq\\AlFalaq\\Astro;';
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:' . $context . '(?![\\w])|\\{(?:[^},]*,)*\\s*' . $context . '(?![\\w]))/', $probeBare));
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:' . $context . '(?![\\w])|\\{(?:[^},]*,)*\\s*' . $context . '(?![\\w]))/', 'use AlFalaq\\AlFalaq\\Astro as Engine;'));
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:' . $context . '(?![\\w])|\\{(?:[^},]*,)*\\s*' . $context . '(?![\\w]))/', 'use AlFalaq\\AlFalaq\\{Astro, Qibla};'));
        self::assertSame(0, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:' . $context . '(?![\\w])|\\{(?:[^},]*,)*\\s*' . $context . '(?![\\w]))/', 'use AlFalaq\\AlFalaq\\Astrology;'));
        $probeStringBlanked = "\n";
        self::assertSame(0, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:' . $context . '(?![\\w])|\\{(?:[^},]*,)*\\s*' . $context . '(?![\\w]))/', $probeStringBlanked));

        self::assertSame([], $violations);
    }

    /**
     * Domain purity + evaluator purity: Contracts/ValueObjects/Enums never
     * touch the Astro engine, and Moon Strategies stay engine-free (pure
     * criterion polynomials); only Services and non-Moon Strategies may.
     */
    public function testEngineImportsStayOutOfDomainAndMoonStrategies(): void
    {
        $root = dirname(__DIR__);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/src', \FilesystemIterator::SKIP_DOTS),
        );
        $violations = [];

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relative = substr($file->getPathname(), strlen($root . '/src/'));
            // Astro's own Contracts/ValueObjects carry the Astro\ namespace by definition; the reverse direction is covered by testAstroDependsOnlyOnDomainValueObjects.
            if (str_starts_with($relative, 'Astro/')) {
                continue;
            }

            $isDomain = (bool) preg_match('#/(Contracts|ValueObjects|Enums)/#', $relative);
            $isMoonStrategy = str_starts_with($relative, 'Moon/Strategies/');

            if (! $isDomain && ! $isMoonStrategy) {
                continue;
            }

            $code = self::codeWithoutCommentsAndStrings($file->getPathname());

            if (preg_match('/AlFalaq\\\\AlFalaq\\\\(?:Astro(?![\\w])|\\{(?:[^},]*,)*\\s*Astro(?![\\w]))/', $code) === 1) {
                $violations[] = $file->getPathname() . ': engine import outside Services/non-Moon Strategies';
            }
        }

        // Regression (#20): bare-use evasion + string-literal false positive.
        $probeBare = 'use AlFalaq\\AlFalaq\\Astro;';
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:Astro(?![\\w])|\\{(?:[^},]*,)*\\s*Astro(?![\\w]))/', $probeBare));
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:Astro(?![\\w])|\\{(?:[^},]*,)*\\s*Astro(?![\\w]))/', 'use AlFalaq\\AlFalaq\\Astro as Engine;'));
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:Astro(?![\\w])|\\{(?:[^},]*,)*\\s*Astro(?![\\w]))/', 'use AlFalaq\\AlFalaq\\{Astro, Qibla};'));
        self::assertSame(0, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:Astro(?![\\w])|\\{(?:[^},]*,)*\\s*Astro(?![\\w]))/', 'use AlFalaq\\AlFalaq\\Astrology;'));
        $probeStringBlanked = "\n";
        self::assertSame(0, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:Astro(?![\\w])|\\{(?:[^},]*,)*\\s*Astro(?![\\w]))/', $probeStringBlanked));

        self::assertSame([], $violations);
    }

    /**
     * The Hijri context is data + arithmetic: it must never reach for the
     * astronomy engine or the Moon context. The M4 design composes prayer
     * times through `PrayerTimesCalculator` when it needs a sunset, so no
     * Hijri file has any reason to reference Astro or Moon.
     */
    public function testHijriStaysFreeOfAstronomyAndMoon(): void
    {
        $root = dirname(__DIR__);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/src/Hijri', \FilesystemIterator::SKIP_DOTS),
        );
        $violations = [];

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $code = self::codeWithoutCommentsAndStrings($file->getPathname());

            if (preg_match('/AlFalaq\\\\AlFalaq\\\\(?:(?:Astro|Moon)(?![\\w])|\\{(?:[^},]*,)*\\s*(?:Astro|Moon)(?![\\w]))/', $code) === 1) {
                $violations[] = $file->getPathname() . ': Hijri must not reference Astro or Moon';
            }
        }

        // Regression (#20): bare-use evasion + string-literal false positive.
        $probeBare = 'use AlFalaq\\AlFalaq\\Astro;';
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:(?:Astro|Moon)(?![\\w])|\\{(?:[^},]*,)*\\s*(?:Astro|Moon)(?![\\w]))/', $probeBare));
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:(?:Astro|Moon)(?![\\w])|\\{(?:[^},]*,)*\\s*(?:Astro|Moon)(?![\\w]))/', 'use AlFalaq\\AlFalaq\\Moon as Engine;'));
        self::assertSame(1, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:(?:Astro|Moon)(?![\\w])|\\{(?:[^},]*,)*\\s*(?:Astro|Moon)(?![\\w]))/', 'use AlFalaq\\AlFalaq\\{Moon, Qibla};'));
        self::assertSame(0, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:(?:Astro|Moon)(?![\\w])|\\{(?:[^},]*,)*\\s*(?:Astro|Moon)(?![\\w]))/', 'use AlFalaq\\AlFalaq\\Astrology;'));
        $probeStringBlanked = "\n";
        self::assertSame(0, preg_match('/AlFalaq\\\\AlFalaq\\\\(?:(?:Astro|Moon)(?![\\w])|\\{(?:[^},]*,)*\\s*(?:Astro|Moon)(?![\\w]))/', $probeStringBlanked));

        self::assertSame([], $violations);
    }

    /**
     * Internal Astro types may not appear in a new public/protected signature.
     *
     * The import scans above cannot see a type hint; this reflection scan can.
     * Existing seams are named exactly in ASTRO_SIGNATURE_EXEMPTIONS.
     */
    public function testAstroTypesDoNotLeakIntoPublicSignatures(): void
    {
        $observed = self::observedAstroLeaks();

        self::assertGreaterThanOrEqual(
            9,
            count($observed),
            'The Astro signature scan found too few entries; the gate would pass vacuously.',
        );

        $unlisted = array_diff(array_keys($observed), array_keys(self::ASTRO_SIGNATURE_EXEMPTIONS));

        self::assertSame([], $unlisted, sprintf(
            'New Astro type in a public signature; add an explicit exemption with a reason: %s',
            implode(', ', $unlisted),
        ));
    }

    /**
     * Every allow-list entry must still describe an observed signature.
     */
    public function testAstroSignatureAllowListDoesNotRot(): void
    {
        $observed = self::observedAstroLeaks();

        self::assertCount(count(self::ASTRO_SIGNATURE_EXEMPTIONS), $observed);

        foreach (self::ASTRO_SIGNATURE_EXEMPTIONS as $key => $reason) {
            self::assertNotSame('', $reason, sprintf('%s has no stated reason.', $key));
            self::assertArrayHasKey($key, $observed, sprintf('%s is no longer an Astro signature leak.', $key));
        }
    }

    /**
     * Scanner regression probe: properties, parameters and returns are all seen.
     */
    public function testAstroLeakScannerFindsPropertyParamAndReturn(): void
    {
        $keys = array_map(
            static fn(array $leak): string => self::astroLeakKey($leak),
            self::astroSignatureLeaks(new \ReflectionClass(AstroSignatureLeakProbe::class)),
        );

        self::assertSame([
            'AlFalaq\\AlFalaq\\Tests\\AstroSignatureLeakProbe::$day(property:day:AlFalaq\\AlFalaq\\Astro\\ValueObjects\\SolarTime)',
            'AlFalaq\\AlFalaq\\Tests\\AstroSignatureLeakProbe::make(param:engine:AlFalaq\\AlFalaq\\Astro\\Contracts\\SolarDayEngine)',
            'AlFalaq\\AlFalaq\\Tests\\AstroSignatureLeakProbe::make(return:value:AlFalaq\\AlFalaq\\Astro\\Services\\KarneyInverse)',
        ], $keys);
    }

    /**
     * @return array<string, array{class: string, member: string, kind: string, name: string, type: string}> Observed leaks keyed by descriptor.
     */
    private static function observedAstroLeaks(): array
    {
        $found = [];

        foreach (self::srcClasses() as $class) {
            if (str_starts_with($class, 'AlFalaq\\AlFalaq\\Astro\\')) {
                continue;
            }

            foreach (self::astroSignatureLeaks(new \ReflectionClass($class)) as $leak) {
                $found[self::astroLeakKey($leak)] = $leak;
            }
        }

        ksort($found);

        return $found;
    }
}

/**
 * Test-only fixture: deliberately carries Astro types in three positions.
 */
final class AstroSignatureLeakProbe
{
    public \AlFalaq\AlFalaq\Astro\ValueObjects\SolarTime $day;

    public function make(\AlFalaq\AlFalaq\Astro\Contracts\SolarDayEngine $engine): \AlFalaq\AlFalaq\Astro\Services\KarneyInverse
    {
        throw new \LogicException('probe only');
    }
}
