<?php

declare(strict_types=1);

/**
 * Generates the checked-in public API inventory artefact.
 *
 * The artefact is a design-time register plus a reflection scan of the public
 * namespaces. It never reads the clock and never touches the network. Git is
 * used only to derive a first_version per class from the tag that first
 * contained the file (tags are the release record; CHANGELOG.md is not parsed);
 * that is why the CI quality job fetches full history.
 *
 * Usage:
 *   php tools/generate_api_inventory.php --out <path>   write the artefact
 *   php tools/generate_api_inventory.php --check        verify it is current
 */

require dirname(__DIR__) . '/vendor/autoload.php';

final class ApiInventoryGenerator
{
    private const PREFIX = 'AlFalaq\\AlFalaq\\';
    private const ARTEFACT_SCHEMA = '1.0';
    private const ENVELOPE_VERSION = '1.0';
    private const DEFAULT_OUTPUT = 'docs/artifacts/public-api-inventory.json';

    /**
     * Astro types that form the stable wiring seam, exempt from the @internal exclusion.
     *
     * @var list<string>
     */
    private const ASTRO_PUBLIC = [
        'Astro/Contracts/SolarDayEngine',
        'Astro/Services/MeanSolarCalculator',
    ];

    /**
     * Schema ids whose shipped_in records the release that introduced them,
     * not their schema version. All other schema ids use their version as the
     * first shipped version (they are independent of the Composer version).
     *
     * @var array<string, string>
     */
    private const SHIPPED_SCHEMA_VERSIONS = [
        'alfalaq.batch.row' => 'v0.7.0',
        'alfalaq.geomagnetic_evaluation' => 'v1.0.0',
        'alfalaq.magnetic_heading' => 'v1.0.0',
        'alfalaq.moon.sky_position' => 'v0.8.0',
        'alfalaq.moon.conjunction' => 'v0.8.0',
        'alfalaq.moon.moonset_diagnostics' => 'v0.8.0',
        'alfalaq.moon.series' => 'v0.8.0',
        'alfalaq.observation_report' => 'v0.8.0',
        'alfalaq.qibla.outcome' => 'v0.8.0',
    ];

    /**
     * P3 schema ids that are documentation artifacts, not payload schemas.
     *
     * They register as shipped identities in reserved_identifiers but have no
     * checked-in JSON Schema document in docs/schemas/, so they are excluded
     * from the schemas() document inventory.
     *
     * @var list<string>
     */
    private const DOCUMENTATION_SCHEMA_IDS = [
        'alfalaq.benchmark.report',
        'alfalaq.benchmark.run',
        'alfalaq.release.attestation',
    ];

    /**
     * Entry point.
     *
     * @param list<string> $argv Process arguments.
     * @return int Process exit code: 0 on success, 1 on drift or bad usage.
     */
    public static function main(array $argv): int
    {
        $mode = '--out';
        $output = self::DEFAULT_OUTPUT;

        if (count($argv) > 1) {
            $mode = $argv[1];
        }

        if (count($argv) > 2) {
            $output = $argv[2];
        }

        if (! in_array($mode, ['--out', '--check'], true)) {
            fwrite(STDERR, "Usage: generate_api_inventory.php [--out <path>|--check]\n");

            return 1;
        }

        $root = dirname(__DIR__);
        $json = json_encode(
            self::generate($root),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ) . "\n";
        $path = $root . '/' . $output;

        if ($mode === '--check') {
            $current = is_file($path) ? (string) file_get_contents($path) : '';

            if ($current !== $json) {
                fwrite(STDERR, sprintf("Public API inventory is stale: %s\n", $output));

                return 1;
            }

            fwrite(STDOUT, sprintf("Public API inventory is current: %s\n", $output));

            return 0;
        }

        $tmp = tempnam(dirname($path), '.api-inventory-');

        if ($tmp === false) {
            fwrite(STDERR, sprintf("Could not create a temporary file for the public API inventory: %s\n", $output));

            return 1;
        }

        if (file_put_contents($tmp, $json) !== strlen($json) || ! rename($tmp, $path)) {
            if (is_file($tmp)) {
                unlink($tmp);
            }

            fwrite(STDERR, sprintf("Could not write public API inventory: %s\n", $output));

            return 1;
        }

        fwrite(STDOUT, sprintf("Wrote public API inventory: %s\n", $output));

        return 0;
    }

    /**
     * Build the full artefact array.
     *
     * @param string $root Repository root.
     * @return array<string, mixed> Deterministic artefact.
     */
    private static function generate(string $root): array
    {
        return [
            'schema_version' => self::ARTEFACT_SCHEMA,
            'envelope_version' => self::ENVELOPE_VERSION,
            'classes' => self::classes($root, self::shippedClassVersions()),
            'schemas' => self::schemas(),
            'reserved_identifiers' => self::reserved(),
        ];
    }

    /**
     * First versions pinned by shipped reserved class rows.
     *
     * A class that ships through a reserved row records its release tag in
     * `shipped_in`. Using that pin instead of a live tag lookup makes generation
     * identical before and after the tag is created, so a checkout of the tagged
     * commit passes `api-inventory:check`. Historical classes without a pin keep
     * their tag-derived first version, which no longer changes once released.
     *
     * @return array<string, string> Reserved class id to pinned first version.
     */
    private static function shippedClassVersions(): array
    {
        $out = [];

        foreach (self::reserved() as $row) {
            if ($row['kind'] === 'class' && $row['status'] === 'shipped' && $row['shipped_in'] !== null) {
                $out[$row['id']] = (string) $row['shipped_in'];
            }
        }

        return $out;
    }

    /**
     * Short class id used by the frozen reserved register.
     *
     * @param string $fqcn Fully-qualified class name.
     * @return string Trailing segment.
     */
    private static function shortClassId(string $fqcn): string
    {
        $position = strrpos($fqcn, '\\');

        return $position === false ? $fqcn : substr($fqcn, $position + 1);
    }

    /**
     * Discover public class-likes by namespace scan, not by a class list.
     *
     * @param string $root Repository root.
     * @param array<string, string> $shippedVersions Pinned first versions for shipped reserved classes.
     * @return list<array<string, mixed>> Sorted class descriptors.
     */
    private static function classes(string $root, array $shippedVersions = []): array
    {
        $classes = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root . '/src', \FilesystemIterator::SKIP_DOTS),
        );

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $pathname = str_replace('\\', '/', $file->getPathname());
            $relative = substr($pathname, strlen(str_replace('\\', '/', $root) . '/src/'), -4);

            if (str_starts_with($relative, 'Hijri/Data/')
                || (str_starts_with($relative, 'Astro/') && ! in_array($relative, self::ASTRO_PUBLIC, true))) {
                continue;
            }

            $fqcn = self::PREFIX . str_replace('/', '\\', $relative);
            $isClassLike = class_exists($fqcn)
                || interface_exists($fqcn)
                || trait_exists($fqcn)
                || enum_exists($fqcn);

            if (! $isClassLike) {
                continue;
            }

            $reflection = new \ReflectionClass($fqcn);
            $segments = explode('/', $relative);
            $role = count($segments) > 1 ? $segments[count($segments) - 2] : 'facade';
            $methods = [];

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $fqcn || $method->isInternal()) {
                    continue;
                }

                $methods[] = [
                    'name' => $method->getName(),
                    'classification' => 'stable',
                    'deprecated_since' => null,
                    'migration_note' => null,
                    'removal_target' => null,
                    'adr' => null,
                ];
            }

            usort($methods, static fn(array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

            $classes[] = [
                'fqcn' => $fqcn,
                'role' => $role,
                'namespace' => $reflection->getNamespaceName(),
                'classification' => 'stable',
                'deprecated_since' => null,
                'migration_note' => null,
                'removal_target' => null,
                'adr' => null,
                'first_version' => $shippedVersions[$fqcn]
                    ?? $shippedVersions[self::shortClassId($fqcn)]
                    ?? self::firstVersion($root, $relative),
                'methods' => $methods,
            ];
        }

        usort($classes, static fn(array $a, array $b): int => strcmp((string) $a['fqcn'], (string) $b['fqcn']));

        return $classes;
    }

    /**
     * First released tag that contained a source file.
     *
     * @param string $root Repository root.
     * @param string $relative PSR-4 relative path without extension.
     * @return string Tag name, or "unreleased" when no tag contains the file.
     */
    private static function firstVersion(string $root, string $relative): string
    {
        $path = 'src/' . $relative . '.php';
        $command = 'git -C ' . escapeshellarg($root)
            . ' log --diff-filter=A --format=%H -- ' . escapeshellarg($path);
        $commits = [];
        exec($command, $commits);

        if ($commits === []) {
            return 'unreleased';
        }

        $addCommit = trim((string) end($commits));
        $command = 'git -C ' . escapeshellarg($root)
            . ' tag --contains ' . escapeshellarg($addCommit) . ' --sort=version:refname';
        $tags = [];
        exec($command, $tags);

        if ($tags === []) {
            return 'unreleased';
        }

        return trim((string) $tags[0]);
    }

    /**
     * Versioned schema ids reserved by the frozen P1/P2 specs.
     *
     * @return list<array<string, mixed>> Sorted schema descriptors.
     */
    private static function schemas(): array
    {
        $schemas = [];

        foreach (self::schemaRows() as [$id, $version, $status, $owner]) {
            if (in_array($id, self::DOCUMENTATION_SCHEMA_IDS, true)) {
                continue;
            }

            $schemas[] = [
                'id' => $id,
                'version' => $version,
                'status' => $status,
                'kind' => 'schema_id',
                'scope' => 'core',
                'owner_spec' => $owner,
                'classification' => 'stable',
                'deprecated_since' => null,
                'migration_note' => null,
                'removal_target' => null,
                'adr' => null,
                'minor' => $version === '1.1' && $status === 'reserved',
                'unknown_key_tolerance' => $status === 'reserved',
                'notes' => match ($id) {
                    'alfalaq.schema-envelope' => 'Wrapper envelope schema; independent of the Composer version.',
                    'alfalaq.metadata' => 'Common metadata envelope; independent of the Composer version.',
                    default => 'Payload schema; independent of the Composer version.',
                },
            ];
        }

        usort($schemas, static fn(array $a, array $b): int => strcmp((string) $a['id'], (string) $b['id']));

        return $schemas;
    }

    /**
     * The frozen schema id/version/owner tuples.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private static function schemaRows(): array
    {
        return [
            ['alfalaq.schema-envelope', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.metadata', '1.1', 'shipped', 'P1 §9'],
            ['alfalaq.prayer.schedule', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.prayer.outcome', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.prayer.timetable', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.qibla.outcome', '1.1', 'shipped', 'P1 §9'],
            ['alfalaq.moon.geometry', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.moon.evaluation', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.hijri.date', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.hijri.outcome', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.hijri.calendar_manifest', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.profile', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.local_context', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.formatted_labels', '1.0', 'shipped', 'P1 §9'],
            ['alfalaq.moon.sky_position', '1.0', 'shipped', 'P2 §10'],
            ['alfalaq.moon.conjunction', '1.0', 'shipped', 'P2 §10'],
            ['alfalaq.moon.moonset_diagnostics', '1.0', 'shipped', 'P2 §10'],
            ['alfalaq.moon.series', '1.0', 'shipped', 'P2 §10'],
            ['alfalaq.observation_report', '1.0', 'shipped', 'P2 §10'],
            ['alfalaq.geomagnetic_evaluation', '1.0', 'shipped', 'PR 2 / ADR v2'],
            ['alfalaq.magnetic_heading', '2.0', 'shipped', 'PR 2 / ADR v2'],
            ['alfalaq.batch.row', '1.0', 'shipped', 'P2 §10'],
            ['alfalaq.benchmark.report', '1.0', 'shipped', 'P3 §9'],
            ['alfalaq.benchmark.run', '1.0', 'shipped', 'P3 §9'],
            ['alfalaq.release.attestation', '1.0', 'shipped', 'P3 §11'],
        ];
    }

    /**
     * Seed rows from the frozen P1 §11 and P2 §10 registers.
     *
     * @return list<array<string, mixed>> Sorted reserved identifiers.
     */
    private static function reserved(): array
    {
        $rows = [];
        $add = static function (string $id, string $kind, string $status, string $scope, string $owner, string $version, string $notes, bool $minor = false, bool $unknown = false, ?string $shippedIn = null) use (&$rows): void {
            $rows[] = [
                'id' => $id,
                'kind' => $kind,
                'status' => $status,
                'scope' => $scope,
                'owner_spec' => $owner,
                'first_version' => $version,
                'notes' => $notes,
                'shipped_in' => $status === 'shipped' ? ($shippedIn ?? $version) : null,
                'classification' => 'stable',
                'deprecated_since' => null,
                'migration_note' => null,
                'removal_target' => null,
                'adr' => null,
                'minor' => $minor,
                'unknown_key_tolerance' => $unknown,
            ];
        };

        foreach (['AlFalaq\\Locale', 'AlFalaq\\Data\\Hijri', 'AlFalaq\\Export', 'AlFalaq\\Cli', 'AlFalaq\\Bridge', 'AlFalaq\\Magnetic'] as $namespace) {
            $add($namespace . '\\*', 'namespace', 'reserved', 'external', 'P1 §3 / P2 §6', 'package-0.1.0', 'Documentation-only in the core inventory.');
        }

        // P3 §12: optional package namespaces. AlFalaq\Cli\* is already emitted
        // by the loop above — adding it again would duplicate a reserved id.
        foreach (['AlFalaq\\Export\\Ics', 'AlFalaq\\Export\\Tabular', 'AlFalaq\\Laravel', 'AlFalaq\\Symfony', 'AlFalaq\\WordPress', 'AlFalaq\\Psr15'] as $namespace) {
            $add($namespace . '\\*', 'namespace', 'reserved', 'external', 'P3 §12', 'package-0.1.0', 'Optional package namespace; documentation-only in the core inventory.');
        }
        $add('hijri.release-manifest.saudi.v1', 'release_manifest', 'reserved', 'external', 'P3 §12', 'v1', 'Signed release manifest identity owned by al-falaq/hijri-data-saudi.');

        $classOwners = [
            'LocaleId' => 'P1 §4',
            'FormatsLabels' => 'P1 §4',
            'LocalDateContext' => 'P1 §5',
            'LocalWallTime' => 'P1 §5',
            'ResolvesIanaZone' => 'P1 §5',
            'LocalTimeDisambiguation' => 'P1 §5',
            'DayRollover' => 'P1 §5',
            'SchemaId' => 'P1 §9',
            'SerializesToSchema' => 'P1 §9',
            'SchemaSerializer' => 'P1 §9',
            'CalculationProfile' => 'P1 §7',
            'ProfileRegistry' => 'P1 §7',
            'CalendarManifest' => 'P1 §6',
            'MonthStartTable' => 'P1 §6',
            'MonthStartTableCalendar' => 'P1 §6',
            'CalendarRegistry' => 'P1 §6',
            'AlFalaq\\AlFalaq\\AlFalaq' => 'P1 §8',
            'ObservationConditions' => 'P2 §4',
            'RefractionModel' => 'P2 §4',
            'DeltaTProvider' => 'P2 §4',
            'DeltaTValue' => 'P2 §4',
            'CacheKey' => 'P2 §8',
            'CalculationCache' => 'P2 §8',
            'BatchTimetableService' => 'P2 §8',
            'BatchRow' => 'P2 §8',
            'SkyPosition' => 'P2 §5',
            'ConjunctionEvent' => 'P2 §5',
            'MoonsetDiagnostics' => 'P2 §5',
            'IlluminationSample' => 'P2 §5',
            'MoonSeries' => 'P2 §5',
            'ObservationReport' => 'P2 §5',
            'TopocentricPositionCalculator' => 'P2 §5',
            'MoonsetDiagnosticsCalculator' => 'P2 §5',
            'SeriesCalculator' => 'P2 §5',
            'ConjunctionCalculator' => 'P2 §5',
            'ResolvesUtcJulianDay' => 'P2 §5',
            'ValidatesMoonPayloads' => 'P2 §5',
            'QiblaDiagnostics' => 'P2 §6 / P2 §10',
            'MagneticHeading' => 'PR 2 / ADR v2',
            'GeomagneticModel' => 'PR 2 / ADR v2',
            'GeomagneticEpoch' => 'PR 2 / ADR v2',
            'GeomagneticHeight' => 'PR 2 / ADR v2',
            'GeomagneticRequest' => 'PR 2 / ADR v2',
            'DeclinationAccuracy' => 'PR 2 / ADR v2',
            'CompassZoneAssessment' => 'PR 2 / ADR v2',
            'GeomagneticEvaluation' => 'PR 2 / ADR v2',
            'ValidatesGeomagneticPayloads' => 'PR 2 / ADR v2',
        ];

        $shippedClasses = [
            'LocaleId' => 'v0.6.0',
            'FormatsLabels' => 'v0.6.0',
            'LocalDateContext' => 'v0.6.0',
            'LocalWallTime' => 'v0.6.0',
            'ResolvesIanaZone' => 'v0.6.0',
            'LocalTimeDisambiguation' => 'v0.6.0',
            'DayRollover' => 'v0.6.0',
            'CalendarManifest' => 'v0.6.0',
            'MonthStartTable' => 'v0.6.0',
            'MonthStartTableCalendar' => 'v0.6.0',
            'CalendarRegistry' => 'v0.6.0',
            'CalculationProfile' => 'v0.6.0',
            'ProfileRegistry' => 'v0.6.0',
            'AlFalaq\\AlFalaq\\AlFalaq' => 'v0.7.0',
            'ObservationConditions' => 'v0.8.0',
            'RefractionModel' => 'v0.8.0',
            'DeltaTProvider' => 'v0.8.0',
            'DeltaTValue' => 'v0.8.0',
            'CacheKey' => 'v0.7.0',
            'CalculationCache' => 'v0.7.0',
            'BatchTimetableService' => 'v0.7.0',
            'BatchRow' => 'v0.7.0',
            'SchemaId' => 'v0.6.0',
            'SerializesToSchema' => 'v0.6.0',
            'SchemaSerializer' => 'v0.6.0',
            'SkyPosition' => 'v0.8.0',
            'ConjunctionEvent' => 'v0.8.0',
            'MoonsetDiagnostics' => 'v0.8.0',
            'IlluminationSample' => 'v0.8.0',
            'MoonSeries' => 'v0.8.0',
            'ObservationReport' => 'v0.8.0',
            'TopocentricPositionCalculator' => 'v0.8.0',
            'MoonsetDiagnosticsCalculator' => 'v0.8.0',
            'SeriesCalculator' => 'v0.8.0',
            'ConjunctionCalculator' => 'v0.8.0',
            'ResolvesUtcJulianDay' => 'v0.8.0',
            'ValidatesMoonPayloads' => 'v0.8.0',
            'QiblaDiagnostics' => 'v0.8.0',
            'MagneticHeading' => 'v1.0.0',
            'GeomagneticModel' => 'v1.0.0',
            'GeomagneticEpoch' => 'v1.0.0',
            'GeomagneticHeight' => 'v1.0.0',
            'GeomagneticRequest' => 'v1.0.0',
            'DeclinationAccuracy' => 'v1.0.0',
            'CompassZoneAssessment' => 'v1.0.0',
            'GeomagneticEvaluation' => 'v1.0.0',
            'ValidatesGeomagneticPayloads' => 'v1.0.0',
        ];

        $shippedNotes = [
            'LocaleId' => 'Shipped by P1.1 (PR 6); restricted BCP 47 locale identity.',
            'FormatsLabels' => 'Shipped by P1.1 (PR 6); key-based presentation port.',
            'LocalDateContext' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'LocalWallTime' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'ResolvesIanaZone' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'LocalTimeDisambiguation' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'DayRollover' => 'Shipped by P1.2 (PR 2); immutable additive core type.',
            'CalendarManifest' => 'Shipped by P1.3 (PR 3); immutable dataset descriptor.',
            'MonthStartTable' => 'Shipped by P1.3 (PR 3); inert data port.',
            'MonthStartTableCalendar' => 'Shipped by P1.3 (PR 3); validating table adapter.',
            'CalendarRegistry' => 'Shipped by P1.3 (PR 3); keyed calendar lookup.',
            'CalculationProfile' => 'Shipped by P1.4 (PR 4); immutable named policy identity over CalculationParameters.',
            'ProfileRegistry' => 'Shipped by P1.4 (PR 4); keyed lookup of the 18 legacy profile aliases.',
            'AlFalaq\\AlFalaq\\AlFalaq' => 'Shipped by P1.5 (PR 1); delegates to shipped services, no hidden defaults.',
            'ObservationConditions' => 'Shipped by P2.1 (PR 2); validated scalar atmosphere/horizon inputs, default reproduces current behavior.',
            'RefractionModel' => 'Shipped by P2.1 (PR 2); driven port resolving a horizon refraction correction in degrees.',
            'DeltaTProvider' => 'Shipped by P2.1 (PR 2); driven port resolving ΔT seconds and revision identity for a decimal year.',
            'DeltaTValue' => 'Shipped by P2.1 (PR 2); validated ΔT seconds, revision identity, calibrated range and applicability.',
            'CacheKey' => 'Shipped by P2.5 (PR 2); deterministic hash over a canonical key record.',
            'CalculationCache' => 'Shipped by P2.5 (PR 2); caller-owned driven port, no core implementation.',
            'BatchTimetableService' => 'Shipped by P2.5 (PR 2); per-day delegate with partial-failure rows.',
            'BatchRow' => 'Shipped by P2.5 (PR 2); success outcome or documented failure fact, no new status.',
            'SchemaId' => 'Shipped by P1.6 (PR 5); versioned canonical schema identity.',
            'SerializesToSchema' => 'Shipped by P1.6 (PR 5); driven payload-serialization capability.',
            'SchemaSerializer' => 'Shipped by P1.6 (PR 5); opt-in canonical envelope wrapper.',
            'SkyPosition' => 'Shipped by P2.2 (PR 3); topocentric lunar position payload with explicit fingerprint.',
            'ConjunctionEvent' => 'Shipped by P2.2 (PR 3); apparent geocentric conjunction window payload with explicit null behavior.',
            'MoonsetDiagnostics' => 'Shipped by P2.2 (PR 3); apparent geocentric moonset diagnostics payload with explicit null behavior.',
            'IlluminationSample' => 'Shipped by P2.2 (PR 3); single apparent geocentric elongation/illumination sample.',
            'MoonSeries' => 'Shipped by P2.2 (PR 3); regularly sampled apparent geocentric illumination series.',
            'ObservationReport' => 'Shipped by P2.2 (PR 3); caller-supplied sighting evidence, never an authority announcement.',
            'TopocentricPositionCalculator' => 'Shipped by P2.2 (PR 3); topocentric lunar position service over the injected ΔT provider and conditions.',
            'MoonsetDiagnosticsCalculator' => 'Shipped by P2.2 (PR 3); moonset diagnostics service with documented undefined_no_moonset null behavior.',
            'SeriesCalculator' => 'Shipped by P2.2 (PR 3); bounded regular geocentric illumination series service.',
            'ConjunctionCalculator' => 'Shipped by P2.2 (PR 3); capped-window geocentric conjunction search with documented no_conjunction_in_window null behavior.',
            'ResolvesUtcJulianDay' => 'Shipped by P2.2 (PR 3); stateless private UTC/Julian-day and decimal-year helper trait for the rich Moon services.',
            'ValidatesMoonPayloads' => 'Shipped by P2.2 (PR 3); stateless private UTC instant and non-blank text helper trait for the rich Moon payloads.',
            'QiblaDiagnostics' => 'Shipped by P2.3 (PR 4); additive diagnostics key on alfalaq.qibla.outcome 1.1.',
            'MagneticHeading' => 'Shipped by magnetism PR 2 (breaking v1.0.0); alfalaq.magnetic_heading 2.0 with nested evaluation evidence.',
            'GeomagneticModel' => 'Shipped by magnetism PR 2 (v1.0.0); one-method driven port implemented by external model packages.',
            'GeomagneticEpoch' => 'Shipped by magnetism PR 2 (v1.0.0); finite decimal-year epoch with CivilDate conversion.',
            'GeomagneticHeight' => 'Shipped by magnetism PR 2 (v1.0.0); finite HAE height in kilometres with named surface.',
            'GeomagneticRequest' => 'Shipped by magnetism PR 2 (v1.0.0); required coordinates, epoch and HAE height.',
            'DeclinationAccuracy' => 'Shipped by magnetism PR 2 (v1.0.0); optional typed accuracy statement with supporting source.',
            'CompassZoneAssessment' => 'Shipped by magnetism PR 2 (v1.0.0); optional scheme-defined compass-zone statement with supporting source.',
            'GeomagneticEvaluation' => 'Shipped by magnetism PR 2 (v1.0.0); NED field evaluation, derived quantities and alfalaq.geomagnetic_evaluation 1.0 payload.',
            'ValidatesGeomagneticPayloads' => 'Shipped by magnetism PR 2 (v1.0.0); stateless private UTF-8 text and nested-source guard trait for the Geomagnetism value objects.',
        ];

        foreach (array_keys($classOwners) as $class) {
            $shippedIn = $shippedClasses[$class] ?? null;
            $add(
                $class,
                'class',
                $shippedIn === null ? 'reserved' : 'shipped',
                'core',
                $classOwners[$class],
                $shippedIn ?? 'unreleased',
                $shippedIn === null
                    ? 'Reserved class; flips to shipped in its implementation commit.'
                    : ($shippedNotes[$class] ?? throw new \LogicException(
                        sprintf('Missing shipped note for %s; add it to $shippedNotes.', $class),
                    )),
            );
        }

        foreach (['midnight', 'sunset', 'fajr'] as $value) {
            $add('day_rollover.' . $value, 'enum_value', 'shipped', 'core', 'P1 §5', '1.0', 'Frozen DayRollover value; shipped by P1.2.', true, true, 'v0.6.0');
        }

        foreach (['reject', 'earlier', 'later'] as $value) {
            $add('local_time_disambiguation.' . $value, 'enum_value', 'shipped', 'core', 'P1 §5', '1.0', 'Frozen LocalTimeDisambiguation value; shipped by P1.2.', true, true, 'v0.6.0');
        }

        foreach (['latn', 'arab', 'arabext'] as $value) {
            $add('numbering_system.' . $value, 'enum_value', 'reserved', 'external', 'P1 §4', '1.0', 'Optional locale package enum.', true, true);
        }

        foreach (['prayer', 'hijri_month', 'criterion', 'warning', 'status', 'method'] as $domain) {
            $add('label_domain.' . $domain, 'label_domain', 'shipped', 'core', 'P1 §4', '1.0', 'Shipped by P1.1 (PR 6); formatter label domain; unknown keys must be ignored.', true, true, 'v0.6.0');
        }

        foreach (['dataset_id.hijri'] as $id) {
            $add($id, 'dataset_id', 'reserved', 'core', 'P1 §6 / P2 §4', 'v1', 'Immutable dataset identity; a changed source or range needs a new revision.');
        }
        $add('dataset_id.delta_t', 'dataset_id', 'shipped', 'core', 'P1 §6 / P2 §4', 'v1', 'ΔT dataset identity; revision moon.delta-t.espenak-2005-2050.v1.', false, false, 'v0.8.0');

        foreach ([
            'hijri.dataset.umm_al_qura.none.v1',
            'hijri.dataset.mabims.my.v1',
            'hijri.dataset.mabims.id.v1',
            'hijri.dataset.mabims.sg.v1',
            'hijri.dataset.mabims.bn.v1',
        ] as $id) {
            $add(
                $id,
                'dataset_id',
                'shipped',
                'core',
                'P1 §6',
                'v1',
                'Generated-table dataset identity shipped by P1.3 (PR 3).',
                false,
                false,
                'v0.6.0',
            );
        }

        $add(
            'hijri.dataset.umm_al_qura.saudi.v1',
            'dataset_id',
            'shipped',
            'core',
            'P1 §6 / PR 8',
            'v1',
            'Official KACST Umm al-Qura dataset shipped by al-falaq/hijri-data-saudi 0.1.0 (CC BY 4.0).',
            false,
            false,
            'package-0.1.0',
        );

        foreach (['profile_id.community', 'profile_id.authority'] as $id) {
            $add($id, 'profile_id', 'shipped', 'core', 'P1 §7 / P2 §7 / PR 6 / PR 7', 'v1', 'Immutable profile identity namespace; flipped by PR 7 after the PR 6 governance ADR.', false, false, 'v0.8.0');
        }
        $add(
            'prayer.profile.authority.craag_algiers.v1',
            'profile_id',
            'shipped',
            'core',
            'P2 §7 / PR 7',
            'v1',
            'CRAAG / Algerian Ministry 2024 Algiers timetable revision (18° Fajr, 17° Isha, Maghrib +3 min), accepted by the PR 6 ADR.',
            false,
            false,
            'v0.8.0',
        );

        // Enum values are frozen; ids are recorded individually so the
        // transition check can require shipped status for every alias.
        foreach (self::legacyAliasIds() as $id) {
            $add($id, 'profile_id', 'shipped', 'core', 'P1 §7 / P1 §11', 'method-defaults-v2', 'Legacy alias; byte-for-byte compatible with the enum defaults.');
        }

        $add('uqu', 'calendar_key', 'shipped', 'core', 'P1 §6 / P1 §11', 'v0.3.0', 'Generated Umm al-Qura table; never renamed to imply official status.');
        $add('uqu_saudi', 'calendar_key', 'shipped', 'core', 'P1 §6 / PR 8', 'package-0.1.0', 'Official KACST dataset key from al-falaq/hijri-data-saudi; never a rename of uqu.', false, false, 'package-0.1.0');
        $add('warning_codes.frozen', 'warning_code', 'shipped', 'core', 'P0 / P1 §11', '1.1', 'Eight codes are frozen; no new code is added by P1 or P2.');
        $add('calculation_status.frozen', 'enum_value', 'shipped', 'core', 'P0 / P1 §11', '1.1', 'Five ranked status meanings are frozen.');

        foreach (['envelope', 'envelope_version', 'schema', 'schema_version', 'data'] as $key) {
            $add('schema_key.' . $key, 'schema_key', 'shipped', 'core', 'P1 §9 / P1 §11', '1.0', 'Wrapper-level key; never a payload key.', true, true, 'v0.6.0');
        }
        $add('schema_key.display', 'schema_key', 'shipped', 'core', 'P1 §8–§9 / P1 §11', '1.0', 'Optional display wrapper block; never a payload key.', true, true, 'v0.6.0');

        $add('schema_key.qibla.diagnostics', 'schema_key', 'shipped', 'core', 'P2 §6 / P2 §10', '1.1', 'Additive key bumps alfalaq.qibla.outcome to 1.1; common envelope stays 1.1.', true, true, 'v0.8.0');
        $add('manifest_key.dataset_id', 'schema_key', 'shipped', 'core', 'P1 §6 / P1 §11', '1.1', 'Additive manifest key; consumers ignore unknown keys.', true, true, 'v0.6.0');
        $add('manifest_key.effective_date', 'schema_key', 'shipped', 'core', 'P1 §6 / P1 §11', '1.1', 'Additive manifest key; consumers ignore unknown keys.', true, true, 'v0.6.0');
        $add('manifest_key.revision', 'schema_key', 'shipped', 'core', 'P1 §6 / P1 §11', '1.1', 'Derived from the dataset id; never an independent revision.', true, true, 'v0.6.0');
        foreach (['solar.refraction.<model>', 'solar.radius.<convention>'] as $id) {
            $add($id, 'source_id', 'reserved', 'core', 'P2 §4 / P2 §10', 'v1', 'Immutable model source id; a changed model gets a new revision.');
        }
        $add('moon.delta-t.<model>.v<int>', 'source_id', 'reserved', 'core', 'P2 §4 / P2 §10', 'v1', 'Immutable ΔT revision id; digest and range live in the manifest.');
        $add('solar.horizon-dip', 'source_id', 'shipped', 'core', 'P2 §4 / P2 §10', 'v1', 'Frozen horizon-dip source id; a changed model gets a new revision.', false, false, 'v0.8.0');
        $add('solar.refraction.standard', 'source_id', 'shipped', 'core', 'P2 §4 / P2 §10', 'v1', 'Frozen standard refraction source id; a changed model gets a new revision.', false, false, 'v0.8.0');
        $add('solar.radius.standard', 'source_id', 'shipped', 'core', 'P2 §4 / P2 §10', 'v1', 'Frozen standard solar-radius source id; a changed convention gets a new revision.', false, false, 'v0.8.0');
        $add('moon.delta-t.espenak-2005-2050.v1', 'source_id', 'shipped', 'core', 'P2 §4 / P2 §10', 'v1', 'Frozen Espenak 2005–2050 ΔT polynomial revision; calibrated range 2005..2050.', false, false, 'v0.8.0');
        $add('method_case.new', 'enum_value', 'reserved', 'core', 'P2 §7 / P2 §10', 'unreleased', 'New CalculationMethod cases are forbidden without a major ADR; use a profile revision.');
        $add('compatibility_inventory', 'artifact', 'shipped', 'core', 'P2 §9', 'unreleased', 'Generated inventory artefact delivered by P2.6.');
        $add('compatibility_policy_page', 'artifact', 'shipped', 'core', 'P2 §9', 'unreleased', 'Published policy page delivered by P2.6.');

        foreach (self::schemaRows() as [$id, $version, $status, $owner]) {
            $add(
                $id,
                'schema_id',
                $status,
                'core',
                $owner,
                $version,
                match ($id) {
                    'alfalaq.schema-envelope' => 'Wrapper envelope schema id from the frozen register.',
                    'alfalaq.metadata' => 'Common metadata envelope id from the frozen register.',
                    default => 'Payload schema id from the frozen register.',
                },
                $version === '1.1' && $status === 'reserved',
                $status === 'reserved',
                self::SHIPPED_SCHEMA_VERSIONS[$id] ?? null,
            );
        }

        usort($rows, static fn(array $a, array $b): int => strcmp((string) $a['id'], (string) $b['id']));

        return $rows;
    }

    /**
     * The 18 frozen legacy profile alias ids. NONE has no default parameter set
     * and therefore no alias (P1 §7).
     *
     * @return list<string> Sorted alias identifiers.
     */
    private static function legacyAliasIds(): array
    {
        $values = [
            'muslim_world_league', 'egyptian', 'karachi', 'umm_al_qura', 'dubai',
            'moon_sighting_committee', 'north_america', 'kuwait', 'qatar', 'singapore',
            'turkey', 'tehran', 'morocco', 'jakim', 'kemenag', 'muis', 'brunei', 'uoif',
        ];

        $ids = array_map(
            static fn(string $value): string => 'prayer.profile.legacy.' . $value,
            $values,
        );
        sort($ids);

        return $ids;
    }
}

exit(ApiInventoryGenerator::main($argv));
