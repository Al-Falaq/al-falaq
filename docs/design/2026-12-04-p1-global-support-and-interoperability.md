# P1 — Global Support and User-Facing Completeness — Design Spec

- **Status:** Design complete and ready to freeze. No implementation is authorized
  by this document.
- **Date:** 2026-12-04.
- **Source:** `docs/artifacts/2026-11-11-project-improvement-report.md`, P1
  workstreams 5–12, decisions 2/3/4/5, the package-boundary decision, and the
  Release B/C roadmap.
- **Companion:** [2026-12-04-p2-astronomical-capability-and-compatibility.md](2026-12-04-p2-astronomical-capability-and-compatibility.md).
  P2.6 lands first and must consume this spec's frozen register (§11).
- **Release target:** Release B (P1.1–P1.4, P1.6), then Release C (P1.5, P1.7).
  P2.6 (Release A) precedes every unit here.
- **First executable unit:** none. This is a vocabulary, boundary and identifier
  freeze; implementation plans come after sign-off.

## 1. Purpose

P0 made the kernel auditable (provenance, applicability, independent evidence,
architecture gates). P1 makes it usable globally without making the kernel
heavy. The work splits cleanly:

- **P1.1–P1.4 and P1.6** define new public vocabulary: locales, civil-time
  context, calendar manifests, profiles and versioned schemas.
- **P1.5 and P1.7** add ergonomic and interoperability layers that consume that
  vocabulary: a thin facade, exporters, a CLI and framework adapters.

The single most important property of this spec for sequencing is §11: every
new *identifier* is fixed here before code exists. P2.6 can then be implemented
against this frozen register without waiting for P1 code, and P1 implementations
cannot silently rename an identity that P2.6's compatibility policy has already
classified.

## 2. Frozen constraints

These are inherited from `AGENTS.md`, the P0 design specs and the report's six
decisions. They are not open for revision in P1.

1. **Zero-dependency, offline, stateless core.** `require: php` only. No network,
   no I/O, no file reads, no clock read inside `src/`. Callers pass instants and
   zones explicitly.
2. **UTC-first calculation.** All astronomy stays UTC. `PrayerSchedule::forZone()`
   is representation-only and must never recompute. `CivilDate` stays 1900–2100.
3. **No change to existing results.** No existing signature, return type,
   exception, golden row, warning code, status meaning, `toArray()` key order,
   `LibraryVersion`, metadata schema `1.1`, validation ledger `1.0`, or method
   enum case changes. All additions are opt-in siblings or additive keys behind
   a new serialization path.
4. **No new warning codes or status meanings.** Release A froze eight
   `WarningCode` cases and five ranked `CalculationStatus` meanings. A P1
   condition is surfaced with an existing code, an applicability fact
   (`ApplicabilityState`, `ModelApplicability.detail`, `DecisionKind`), a typed
   exception, or an additive schema key — never a new warning or a redefined
   status. An additive key is a **minor** bump of that schema (§9); removing,
   renaming, changing a unit or changing a meaning is **major** and needs an ADR.
   Only a change to a warning code or status meaning needs a new ADR outright.
5. **Package boundary (report decision 2).** Core keeps astronomy, policy
   execution, immutable value objects and dependency-free contracts. ICU/CLDR
   formatting, downloaded or frequently updated authority tables, ICS/CSV
   export, CLI, HTTP and framework adapters live in separately versioned
   packages. Core may define contracts and plain `new` recipes; it must not
   require an adapter.
6. **Policy legitimacy (report decision 4).** A new authority, calendar or
   regional profile needs primary evidence, a dated interpretation, independent
   domain review and a maintainer ADR before it can be a named core profile.
   Without that, it remains a documented extension recipe or research note.
7. **Identifier immutability (report decision 5).** Profile IDs, dataset IDs,
   schema IDs and package namespaces are stable, namespaced and immutable. A
   changed rule, source or range gets a *new* identity or revision, never a
   silent rewrite. Generated data carries SHA-256 digests and source manifests.
8. **Formatting is presentation-only.** ISO dates, enum keys, units and machine
   statuses stay locale-neutral on the wire; localization never changes a
   numeric or policy answer.
9. **`Astro/` remains `@internal`** with the one documented `SolarDayEngine` /
   `MeanSolarCalculator` wiring exception unchanged.
10. **Governance of tests.** No coverage floor is lowered, no baseline added;
    new rules need non-vacuous probes; numeric changes need a golden explanation
    and changelog entry.

## 3. Package boundary and namespace reservations

| Unit | Package / namespace | Contains | Must not contain |
|---|---|---|---|
| Core kernel | `al-falaq/al-falaq`, `AlFalaq\AlFalaq\*` | Contracts, deterministic value objects, pure orchestration, facade, schema serializer, table adapter logic | intl/CLDR data, tzdb, authority downloads, framework types, I/O |
| Locale adapter | `al-falaq/locale`, `AlFalaq\Locale\*` | `intl` adapter, deterministic fallback formatter, community label packs | Calculation logic; changes to legacy `HijriMonth::label()` |
| Hijri data | `al-falaq/hijri-data-<authority>`, `AlFalaq\Data\Hijri\<Authority>\*` | Inert arrays implementing `MonthStartTable`, manifest and digest | Executable data-author code, I/O, network, autoload side effects |
| Export | `al-falaq/ics-export` (`AlFalaq\Export\Ics\*`), `al-falaq/timetable-export` (`AlFalaq\Export\Tabular\*`) | ICS/CSV/JSON writers over P1.6 schemas | New astronomy, invented prayer rows, schema drift |
| CLI | `al-falaq/cli`, `AlFalaq\Cli\*` | Input bundle parsing, reproducible diagnostics, machine-readable errors | Domain clock reads, hidden profile/zone defaults |
| Bridges | `al-falaq/laravel`, `al-falaq/symfony`, `al-falaq/wordpress`, `al-falaq/psr15`; `AlFalaq\Bridge\*` | Configuration and clock wiring only | Framework types in `src/`, a framework as a core dependency |
| Magnetic (P2.3) | `al-falaq/magnetic-<model>`, `AlFalaq\Magnetic\<Model>\*` | Declination adapters with epoch/model provenance | Any change to true-north `QiblaResult::direction` |

Every optional package declares the core version range it supports, its own
SemVer, its data/source owner and its maintenance owner. An abandoned adapter is
worse than a documented recipe.

## 4. P1.1 — Locale and formatting

### Current seam

`HijriMonth::label(string $locale)` supports `en`/`ar` without intl and stays
frozen. `PrayerSchedule::toArray()` is a stable machine shape, not presentation.
No formatter contract, locale value object or numbering-system control exists.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `LocaleId` | `SharedKernel\ValueObjects` | New core value object |
| `FormatsLabels` | `SharedKernel\Contracts` | New driven port (short name, no `Interface` suffix) |
| `FallbackLabelFormatter`, `IntlLabelFormatter` | `AlFalaq\Locale` | Optional package implementations |
| `NumberingSystem` | `AlFalaq\Locale\ValueObjects` | Package-owned enum: `latn`, `arab`, `arabext` |

`LocaleId` parses a deliberately restricted BCP 47 subset: language (2–3
letters), optional script and optional region; variants, extensions and
private-use subtags are out of scope by design. Its `parent()` is the strict
BCP-47 parent chain (subtag truncation only). The formatter's fallback order
(`ar-EG` → `ar` → `en`) is a **separate, deliberately non-BCP-47 policy** owned
by the formatter, not by `LocaleId::parent()`, and is documented in the
formatter contract. `LocaleId` does not consult CLDR, accepts any well-formed
tag in the supported subset, and is never inferred from coordinates or the
clock.

`FormatsLabels` is deliberately key-based so `SharedKernel` never imports
`Prayer` or `Hijri`:

```php
interface FormatsLabels
{
    public function locale(): LocaleId;
    public function direction(): string; // 'ltr' | 'rtl'
    public function number(int|float $value): string;
    public function label(string $domain, string $key): string;
}
```

Frozen label domains and keys: `prayer` (`imsak`…`isha`), `hijri_month`
(`1`…`12`), `criterion` (`yallop`, `odeh`, `mabims1992`, `neomabims2021`),
`warning` (the eight codes), `status` (the five values), `method` (the 19 enum
values). An unknown key returns the key unchanged — never an exception and never
a fabricated translation.

Fallback rules:

- Supported fallback locales are exactly `en` (LTR), `ar` (RTL) and `fa`
  (RTL). Default numbering is `latn` for `en`, `arab` for `ar`, `arabext` for
  `fa`, and is explicitly overridable.
- `ar-EG` → `ar` → `en`; `fa-IR` → `fa` → `en`; `ms-MY` → `en` with machine keys
  unchanged for any label not supplied by a community pack. Urdu, Malay,
  Indonesian, Turkish, Bengali and other high-demand scripts are
  **community-pack-only**: the deterministic core pack deliberately covers
  `en`/`ar`/`fa`. This limitation is documented, not hidden.
- Missing `intl` never fails: the deterministic formatter works without it.

Wire rule: formatted strings are presentation output only. Outcome schemas keep
ISO strings, enum values, units and statuses in their existing locale-neutral
form. A mixed localized/ISO output is a formatter concern, not a schema change.

## 5. P1.2 — Civil date, timezone and rollover

### Current seam

`PrayerSchedule` stores UTC and renders a zone; `GregorianToHijriConverter`
already accepts a caller-zone civil date and an explicit `changeAtSunset` frame
using the Maghrib probe. DST gaps/folds and rollover policy are implicit.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `LocalDateContext` | `SharedKernel\ValueObjects` | New core value object |
| `LocalWallTime` | `SharedKernel\ValueObjects` | New core value object |
| `DayRollover` | `SharedKernel\Enums` | `midnight`, `sunset`, `fajr` |
| `LocalTimeDisambiguation` | `SharedKernel\Enums` | `reject`, `earlier`, `later` |

`LocalDateContext` carries `DateTimeZone $zone`, `CivilDate $localDate` and
`DayRollover $rollover`. It accepts an IANA name or a `DateTimeZone` at the edge
and wraps an invalid name in `ValidationException`. It never infers a zone from
coordinates and never reads the clock. It deliberately carries **no**
coordinates and no `CalculationParameters`: those are astronomy inputs, not
civil-time facts. A caller requesting `SUNSET`/`FAJR` rollover supplies them
explicitly to the orchestration entry point (§8); no layer derives them from a
zone. `DayRollover::MIDNIGHT` is the default and
preserves today's civil-date behavior; `SUNSET` is the existing Maghrib-probe
frame; `FAJR` is opt-in and requires explicit today/tomorrow schedules at the
orchestration boundary. The facade (§8) supports `MIDNIGHT` and `SUNSET` only;
`FAJR` is exposed by `GregorianToHijriConverter::convertAtFajr()` (§8), an
additive opt-in sibling of `convert()` that takes explicit today/tomorrow
`PrayerSchedule`s, so no layer silently selects a Fajr boundary. No default
changes.

`LocalWallTime` combines a `CivilDate`, a wall-clock hour/minute and a zone, and
`resolveUtc()` applies `LocalTimeDisambiguation`:

- `REJECT` (default) throws `ValidationException` for both a nonexistent spring
  gap time and an ambiguous fall-back time.
- For a gap, `EARLIER` uses the post-transition offset and `LATER` the
  pre-transition offset; the names refer to the resulting UTC instants.
- For a fold, `EARLIER` uses the pre-transition offset (first occurrence) and
  `LATER` the post-transition offset (second occurrence).
- Resolution is a round-trip check, deterministic and clock-free.

Rollover resolution is an orchestration concern, not a value-object concern:
`LocalDateContext` records the policy; the facade or converter applies it. The
solar engine and `CivilDate` remain UTC-safe and unchanged. No zone may be
inferred from a `Coordinates` value.

Fixtures planned: New York spring/fall DST, Lord Howe half-hour zone, Kathmandu
quarter-hour zone, UTC+14/UTC−12 dateline, a historical offset change, and the
1900/2100 representable edges.

## 6. P1.3 — Calendar data and policy system

### Current seam

`HijriCalendar` drives conversion; `TabularCalendar`, `UmmAlQuraCalendar` and
`MabimsCalendar` own it; `OffsetStore` applies caller corrections. `CalendarProvenance`
already reports key/family/coverage/authority/range/digest/source/license, and
generated tables embed SHA-256 constants.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `CalendarManifest` | `Hijri\ValueObjects` | New core value object |
| `MonthStartTable` | `Hijri\Contracts` | New driven port (inert data) |
| `MonthStartTableCalendar` | `Hijri\Strategies` | New core adapter |
| `CalendarRegistry` | `Hijri\Services` | New core service, keyed lookup |

`CalendarManifest` is a *data-package descriptor*, not a replacement for the
per-result `CalendarProvenance`. It carries the eight provenance fields plus
`dataset_id`, `effective_date` and a numeric `revision`. Its new keys appear only
through the P1.6 schema serializer; `HijriCalculationOutcome::toArray()` stays
byte-for-byte unchanged (schema `1.1` remains additive, consumers ignore unknown
keys).

Dataset ids: `hijri.dataset.<family>.<authority-or-none>.v<int>`; lowercase
`[a-z0-9][a-z0-9._-]*`; a changed source, range or rule requires a new revision.
The identities assigned to the shipped generated tables are
`hijri.dataset.umm_al_qura.none.v1` and
`hijri.dataset.mabims.<my|id|sg|bn>.v1`; they are introduced as manifest data by
P1.3 and are not a change to the shipped converters. The MABIMS country segment
is the lowercase ISO code: `strtolower($country->value)` (the enum `value` is
uppercase, e.g. `MY` → `my`); the raw enum value is never interpolated. The
current calendar key `uqu` stays `uqu` and stays `generated_table`; it must
never be renamed to imply official status.

`MonthStartTable` exposes `key()`, `manifest()` and `starts(): list<CivilDate>`.
`MonthStartTableCalendar` implements `HijriCalendar` and `DescribesCalendar` and
validates at construction: strictly increasing starts, contiguous Hijri months
1–12, 29/30-day lengths, no duplicates, non-empty range, digest matching the
canonical data, and non-empty version/revision. Invalid data throws
`HijriDataException`. It performs no I/O; optional packages supply final
`readonly` arrays only, with no autoload side effects or executable code from
the data author.

**Trust boundary.** The digest check proves only that the array matches the
digest supplied *by the same data package*. It is an integrity/consistency
check, **not authenticity**: a package author can supply a matching pair.
Source authenticity, signing, release verification and rollback identity belong
to the P3 supply-chain workstream (report item 24), not to the core adapter.

The trailing `.v<int>` of `dataset_id` and the manifest's `revision` are **one
fact**: `revision` is derived from `dataset_id` (or the constructor asserts
equality). Two independently mutable revision values are forbidden.

An official Saudi dataset must be a *separate* named dataset with its own id,
manifest, source, license, range and digest, selected explicitly by the caller.
There is no silent fallback from `uqu` to an official table. Forward and reverse
range tests, sunset-frame tests, offset-precedence tests and documented one-day
disagreement examples are mandatory; a disagreement is an authority policy fact,
never a tolerance failure.

## 7. P1.4 — Extensible calculation profiles

### Current seam

`CalculationMethod` has 19 frozen cases; `defaultParameters()` builds validated
`CalculationParameters` for 18 of them (`NONE` has no defaults and throws);
custom behavior is already possible through strategy contracts.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `CalculationProfile` | `Prayer\ValueObjects` | New immutable value object |
| `ProfileRegistry` | `Prayer\Services` | New `final` service with `default()` |

A profile holds `id`, `parameters: CalculationParameters`, `authority`,
`country`, `language: ?LocaleId`, `source`, `version`, `effectiveDate`.
Policy values live in `CalculationParameters` only — the profile does not
duplicate Fajr/Isha/Maghrib, Madhab, high-latitude, polar, Ramadan or adjustment
fields. Construction reuses the existing parameter validation and rejects a
profile whose authority metadata is missing, unless it is a legacy alias;
failures are `ConfigurationException` / `ValidationException`.

Profile ids: `prayer.profile.<namespace>.<name>.v<int>` (lowercase grammar as in
§6). The 18 enum cases with a default parameter set map to frozen legacy aliases
`prayer.profile.legacy.<enum value>`; `CalculationMethod::NONE` has no defaults
(`defaultParameters()` throws `ConfigurationException`) and therefore has **no**
alias — it remains an explicit `CalculationParameters::create()` recipe. A
legacy alias's `parameters->toArray()` must equal
`CalculationMethod::<case>->defaultParameters()->toArray()` byte-for-byte. A
profile supplies the *method* layer of adjustments;
`PrayerAdjustments::combinedWith()` sums the method and caller offsets per
prayer (a +5 method offset plus a +3 caller offset yields +8, not an override),
enforcing the per-prayer `[-60, 60]` bound on the sum.

`ProfileRegistry::default()` registers the 18 aliases only. `with($profile)`
returns a new registry; `get($id)` throws on an unknown id. First step is
code-defined profiles with no remote loading. Data-defined profiles require a
separate ADR covering schema validation, trust boundaries and inert data (the
same gates as §6 and the report's P3 supply-chain workstream).

Each new religious or regional profile requires the §2.6 ADR, a provenance page
and a compatibility entry. A profile that cannot be distinguished from an
existing preset stays an extension recipe.

## 8. P1.5 — Convenience facade

### Current seam

Services are independently injectable and `docs/integrations.md` has executable
plain-`new` recipes. The facade is ergonomics, not a composition root.

### Frozen design

`AlFalaq\AlFalaq\AlFalaq` in `src/AlFalaq.php`: `final`, `default()` and
`with(...)` factories, no global container, no clock read, no inferred zone,
profile or authority. It delegates to existing services and returns the same
value objects.

| Method | Return | Underlying service |
|---|---|---|
| `prayerTimes(Coordinates, CivilDate, CalculationParameters\|CalculationProfile, ?LocalDateContext = null)` | `PrayerSchedule` | `PrayerTimesCalculator` |
| `monthlyPrayerTimes(Coordinates, int, int, ...)` | `list<PrayerSchedule>` | `TimetableService` |
| `nextPrayer(PrayerSchedule, PrayerSchedule, DateTimeImmutable)` | `NextPrayer` | `NextPrayerResolver` |
| `qibla(Coordinates)` | `QiblaResult` | `QiblaCalculator` |
| `crescentVisibility(Coordinates, CivilDate, ?float)` | verdict map | `CrescentCalculator::evaluate()` |
| `hijriDate(DateTimeImmutable, string\|HijriCalendar, ?Coordinates, ?CalculationParameters, ?LocalDateContext, ?OffsetStore)` | `HijriDate` | `GregorianToHijriConverter` |
| `convertHijri(HijriDate, string\|HijriCalendar)` | `CivilDate` | `GregorianToHijriConverter` / calendar |

`SUNSET` rollover requires explicit `?Coordinates` and
`?CalculationParameters`: the shipped `convertWithMetadata()` and
`HijriCalculationMetadata` reject a sunset frame without both. The facade
mirrors those arguments and throws `ValidationException` when a `SUNSET`
rollover is requested without them; it never derives coordinates from a zone.
Coordinates and parameters are the `SUNSET` boundary inputs only — they are
**not** Fajr boundary inputs. `FAJR` rollover is not a facade operation; its
public entry point is the additive sibling
`GregorianToHijriConverter::convertAtFajr(\DateTimeImmutable $instant,
HijriCalendar $calendar, PrayerSchedule $todayFajr, PrayerSchedule $tomorrowFajr,
?OffsetStore $offsets = null): HijriDate`, where the two schedules supply the
Fajr instants. A facade call requesting `FAJR` throws `ValidationException`
rather than choosing a frame. `LocalDateContext` stays zone/date/rollover only
(§5).

The optional `?LocalDateContext` on `prayerTimes()` is a **display** input. The
requested zone and local date are recorded in the P1.6 schema envelope's
`display` block (§9), never in the frozen `PrayerCalculationMetadata::toArray()`;
`forZone()` still changes representation only and no astronomy is recomputed.
When a context was supplied the block emits all three keys — `zone`,
`local_date` and `rollover` (the context's `DayRollover` value); with no context
the block is absent.
This closes the report's "requested time zone" audit field without changing a
shipped shape.

String calendar keys resolve through `CalendarRegistry`; an unknown key throws.
Opt-in provenance siblings are `prayerTimesWithMetadata()`,
`monthlyPrayerTimesWithMetadata()`, `qiblaWithMetadata()`,
`crescentGeometryWithMetadata()`, `crescentEvaluationWithMetadata()` and
`hijriDateWithMetadata()`. They return the already-frozen outcome envelopes and
add no new metadata logic.

Advanced operations (custom strategies, model configurations, caches) stay on
the underlying services so the facade does not become a god class. Tests assert
facade/service output equality for representative inputs, that an ambiguous
request without an explicit profile or parameters throws rather than selecting
a default authority, and that no facade file imports `Astro/`.

## 9. P1.6 — Canonical schemas and serializers

### Current seam

`PrayerSchedule::toArray()` and the outcome envelopes have stable shapes.
There is no schema identifier, JSON Schema directory, or cross-language
contract test.

### Frozen design

| Type | Namespace | Status |
|---|---|---|
| `SchemaId` | `SharedKernel\ValueObjects` | New value object: `alfalaq.<domain>(.<payload>)?` — one or two lowercase suffix segments — plus a version; `alfalaq.metadata` is the one-segment form |
| `SerializesToSchema` | `SharedKernel\Contracts` | New driven capability: `schemaId()`, `toArray()` |
| `SchemaSerializer` | `SharedKernel\Services` | New `final` service with `default()` |

`toArray()` remains the canonical *payload* serializer. `SchemaSerializer`
adds a wrapper and nothing else:

```json
{
  "envelope": "alfalaq.schema-envelope",
  "envelope_version": "1.0",
  "schema": "alfalaq.prayer.outcome",
  "schema_version": "1.0",
  "display": { "zone": "America/New_York", "local_date": "2026-12-04", "rollover": "midnight" },
  "data": { "result": {}, "metadata": {} }
}
```

**Three independent version namespaces — never conflate them:**

- `envelope_version` (`1.0`) versions the wrapper format only.
- `schema_version` versions the *payload* schema id (`alfalaq.prayer.outcome`,
  etc.); each payload starts at `1.0`.
- The nested `metadata.schema_version` is the shipped common provenance
  envelope, `CalculationMetadata::SCHEMA_VERSION = '1.1'`, and does not move.

`display` is an optional wrapper-level block, present only when a
`LocalDateContext` was supplied (§8); when present it emits all three keys —
`zone`, `local_date` and `rollover` (the context's `DayRollover` value). It is
not a payload key, so it never changes a shipped `toArray()` shape. Existing
`toArray()` shapes are unchanged, so no current consumer breaks. The wrapper is
opt-in; a second serializer must never redefine payload keys.

Reserved schema ids and first versions (independent of package version):

| Schema id | Version | Owner |
|---|---|---|
| `alfalaq.schema-envelope` | `1.0` | §9 wrapper envelope (fixed wrapper literal) |
| `alfalaq.metadata` | `1.1` | P0 (existing common envelope) |
| `alfalaq.prayer.schedule` | `1.0` | existing legacy payload, now named |
| `alfalaq.prayer.outcome` | `1.0` | P0 envelope |
| `alfalaq.prayer.timetable` | `1.0` | monthly sequence |
| `alfalaq.qibla.outcome` | `1.0` | P0 envelope |
| `alfalaq.moon.geometry` | `1.0` | P0 geometry payload |
| `alfalaq.moon.evaluation` | `1.0` | P0 evaluation payload |
| `alfalaq.hijri.date` | `1.0` | existing date payload |
| `alfalaq.hijri.outcome` | `1.0` | P0 envelope |
| `alfalaq.hijri.calendar_manifest` | `1.0` | §6 |
| `alfalaq.profile` | `1.0` | §7 |
| `alfalaq.local_context` | `1.0` | §5 |
| `alfalaq.formatted_labels` | `1.0` | §4 |

Rules: ISO 8601 UTC strings; local values only when a `LocalDateContext` was
supplied; numeric keys carry units; enums serialize to string values; nullable
facts are present with `null`; no `DateTimeImmutable`, PHP enum object, internal
class name or exception message on the wire. `envelope_version`,
`schema_version` and `metadata.schema_version` mean the three different things
defined above; an additive *payload* key bumps that payload schema minor, and a
removal, rename, unit or meaning change bumps it major with an ADR. JSON Schema
documents go under `docs/schemas/` with a `docs/README.md` map row. Valid/invalid fixtures,
round-trip tests where lossless, and a contract test that executes the examples
in `docs/integrations.md` are mandatory. An additive change is a minor schema
bump (consumers ignore unknown keys); removing, renaming, changing a unit or
changing a meaning is a major bump.

P2.6 registers these ids; it does not own or version them.

## 10. P1.7 — Exports, CLI and ecosystem adapters

All units here are optional packages using the P1.6 schemas; none changes core
numeric behavior.

| Unit | Package | Decisions frozen before code |
|---|---|---|
| ICS export | `al-falaq/ics-export` | Event names from `alfalaq.formatted_labels`; UIDs derive from a **stable event identity only** — coordinates + local date + `Prayer` value + profile/dataset id — and **never from a schema id or schema version**, so a schema bump updates the existing event instead of creating a duplicate. A changed profile/dataset *revision* is a genuinely different policy and legitimately gets a new UID; each of the ten `Prayer` values on one date/location gets its own UID. `VTIMEZONE` from the caller-supplied zone only, never inferred; alarms optional; an undefined prayer is skipped with a per-row failure, never fabricated; updates preserve UIDs |
| Tabular export | `al-falaq/timetable-export` | CSV/JSON columns are the P1.6 schema fields with units, status, provenance and schema id; no locale-mangled dates or enum keys |
| CLI | `al-falaq/cli` | Exit codes; determinism; machine-readable errors; complete input/profile/dataset/library/schema bundle saved for reproduction; human output is secondary |
| Bridges | `al-falaq/<framework>` | Supported framework versions; configuration and clock wiring only; smoke test or executable snippet; named maintenance owner |

The reproducibility bundle is the same record the report asks a bug report to
carry: requested inputs, profile id, dataset ids, `LibraryVersion`, schema ids
and the outcome (`result` plus full `metadata`). No package writes that bundle
into `src/` or adds a core runtime dependency.

## 11. Frozen register consumed by P2.6

This is the contract between P1 and the compatibility work. P2.6 seeds its
generated inventory from these rows while the symbols are still absent from
`src/`. `owner` is the spec that may amend an identity; `p2.6 treatment` says how
the policy must classify it.

| Identifier family | Grammar / value | First version | Owner | P2.6 treatment |
|---|---|---|---|---|
| `AlFalaq\Locale\*` namespace | Reserved optional package | package `0.1.0` | §4 | Reserved; a shipped class is additive minor in that package |
| `AlFalaq\Data\Hijri\<Authority>\*` namespace | Reserved data packages | data revision `v1` | §6 | Reserved; dataset revisions are immutable identities |
| `AlFalaq\Export\*`, `AlFalaq\Cli\*`, `AlFalaq\Bridge\*` | Reserved optional packages | package `0.1.0` | §10 | Reserved; no core SemVer impact |
| `LocaleId`, `LocalDateContext`, `LocalWallTime`, `LocalTimeDisambiguation` | FQCNs in `SharedKernel` | package minor | §4–§5 | New core classes/enum: additive minor |
| `ResolvesIanaZone` | FQCN in `SharedKernel\Traits` | package minor | §5 | New stateless trait for civil-time callers: additive minor |
| `FormatsLabels`, `SchemaId`, `SerializesToSchema`, `SchemaSerializer`, `CalculationProfile`, `ProfileRegistry`, `CalendarManifest`, `MonthStartTable`, `MonthStartTableCalendar`, `CalendarRegistry`, `DayRollover` | FQCNs in `SharedKernel`/`Prayer`/`Hijri` per §4–§9 | package minor | §4–§9 | New core classes/enum: additive minor |
| `DayRollover` values | `midnight`, `sunset`, `fajr` | `1.0` | §5 | New enum values: additive; renaming is major |
| `LocalTimeDisambiguation` values | `reject`, `earlier`, `later` | `1.0` | §5 | Additive enum values |
| Label domains | `prayer`, `hijri_month`, `criterion`, `warning`, `status`, `method` | `1.0` | §4 | Additive keys; unknown keys must be ignored |
| `NumberingSystem` values | `latn`, `arab`, `arabext` | `1.0` | §4 | Package-owned additive enum |
| Dataset id | `hijri.dataset.<family>.<authority-or-none>.v<int>` | `v1` | §6 | Immutable; changed source/range → new revision |
| Calendar key `uqu` | verbatim string | shipped | §6 | Frozen; cannot be renamed to imply official status |
| Profile id | `prayer.profile.<namespace>.<name>.v<int>` | `v1` | §7 | Immutable identity; changed rule → new revision |
| Legacy aliases | `prayer.profile.legacy.<enum value>` (18; `NONE` has no defaults and no alias) | shipped-equivalent | §7 | Must remain byte-for-byte compatible with enum defaults |
| Facade `AlFalaq\AlFalaq\AlFalaq` | root class + methods in §8 | package minor | §8 | Additive minor; removal is major |
| Schema ids | table in §9 plus `1.0`/`1.1` versions | as listed | §9 | Independent of Composer version; additive minor, breaking major; `alfalaq.metadata` `1.1` is already `shipped`; every §9 payload is `1.0` |
| Schema wrapper keys | `envelope`, `envelope_version`, `schema`, `schema_version`, `data` | `1.0` | §9 | Additive wrapper; existing `toArray()` contracts unchanged |
| `display` wrapper block | optional `zone`, `local_date`, `rollover` in `alfalaq.schema-envelope` | `1.0` | §8–§9 | Wrapper-level only; emits all three keys when a context was supplied; never a payload key or a metadata shape change |
| Facade rollover inputs | `?Coordinates`, `?CalculationParameters` on `hijriDate()`; `?LocalDateContext` on `prayerTimes()` | package minor | §8 | Additive facade arguments; `SUNSET` without them throws; `FAJR` is not a facade operation (§5, §8) |
| Fajr rollover entry point | `GregorianToHijriConverter::convertAtFajr(\DateTimeImmutable, HijriCalendar, PrayerSchedule, PrayerSchedule, ?OffsetStore): HijriDate` | package minor | §5, §8 | Additive opt-in sibling of `convert()`; explicit today/tomorrow Fajr schedules; never derives a boundary or reads the clock |
| Warning codes / statuses | eight codes, five meanings | frozen in Release A | P0 | No new codes or meanings; an ADR is required to amend |
| Manifest additive keys | `dataset_id`, `effective_date`, `revision` | schema `1.1`-additive | §6 | Reserved; unknown-key tolerance is mandatory |

## 12. Cross-workstream dependency order

This is the **design-level dependency order** for freezing vocabulary,
identifiers and contracts. It is not the delivery/commit order: that is defined
by `docs/artifacts/2026-12-05-release-b-pr-plan.md`, which lands the core types
(PRs 2–4 and 6) before the P1.6 JSON Schema documents (PR 5) because those
documents validate the shipped payload shapes. Every §11 identity is unchanged.

P2.6 → P1.6 (schema ids) → P1.4 (profiles) and P1.2 (local context) and P1.3
(calendar registry) → P1.5 (facade) → P1.1 (formatted labels) → P1.7
(exports/adapters). P1.1 may proceed in parallel with P1.2 once P1.6 is frozen;
P1.7 depends on both P1.5 and P1.6. No unit changes an existing numeric output.

## 13. Definition of ready (per workstream)

| Workstream | Policy owner | Evidence gate | Acceptance fixture gate |
|---|---|---|---|
| P1.1 | Maintainer + community locale reviewers | Translation source and license chosen; `intl` use opt-in | RTL, `arab`, `arabext`, Latin, missing-locale, mixed ISO/localized, zone-crossed date snapshots |
| P1.2 | Domain/API team | Written DST gap/fold and rollover policy; no zone inference | NY DST, half-hour, quarter-hour, dateline, historical offset, 1900/2100 edges |
| P1.3 | Calendar/data team + authority reviewer | Source, license, effective date, digest, generator pin per dataset | Monotonic/duplicate/range/digest rejection, sunset frame, offset precedence, one-day disagreement |
| P1.4 | Domain/API team + domain reviewer per profile | Primary source, interpretation, scope, dissent, ADR | 18 legacy alias byte-for-byte equality; `NONE` has no alias; missing-authority metadata rejection |
| P1.5 | Domain/API team | Named user journey and minimum method set agreed | Facade/service equality; ambiguous-request rejection; framework-free smoke test |
| P1.6 | Domain/API team | Every public payload inventoried; versioning policy agreed | JSON Schema valid/invalid fixtures; round-trip; integration-doc example contract |
| P1.7 | Release/DevEx team | Package ownership and supported versions stated | ICS UID/rollover/undefined-prayer, CLI bundle, each adapter smoke test |

## 14. Verification plan

Narrow first, then the applicable gate. Mandatory for every shipped slice:
`composer lint`, `composer cs`, `composer stan`, `composer arch`,
`composer test-unit`, `composer changelog:check`, `composer validate --strict`.
Full `composer ci` (coverage 95% ratchet) before merge. Additional per slice:

- P1.1/P1.6: serialization snapshot tests, JSON Schema validation, contract test
  over `docs/integrations.md` examples.
- P1.2: DST/dateline boundary tests proving `forZone()` does not recompute.
- P1.3: calendar data validation tests, digest checks, offline-only fixture reads.
- P1.4: alias equality and profile immutability tests.
- P1.5: facade/service equality and no-default-authority tests.
- P1.7: package smoke tests and reproducibility-bundle round trip.
- Mutation where a new signal path is introduced; benchmark for facade/cache
  adjacent work only; no golden row changes expected in P1. Any numeric drift
  needs a before/after comparison, golden explanation and changelog entry.
- Documentation and release work travel with the code: API reference, relevant
  contributor page, migration note, changelog and generated published changelog.

## 15. Acceptance criteria

1. The §11 register is copied into P2.6's inventory before any P1 class exists,
   with already-shipped facts (`uqu`, `alfalaq.metadata`, the 18 legacy aliases,
   `warning_codes.frozen`, `calculation_status.frozen`) marked `shipped` and
   every other row marked `reserved`, each linked to this spec. A shipped
   workstream flips its rows to `shipped` in the same commit. External-scope rows
   stay `reserved` in the core inventory by design.
2. P1 ships no new warning code, no changed status meaning, no changed legacy
   result, no core runtime dependency, and no clock/I/O inside `src/`.
3. Every new identity is stable, namespaced, versioned and documented; every
   optional package declares its core range and owner.
4. Formats are presentation-only; the wire stays locale-neutral and every P1.6
   schema has a document, fixtures and a contract test.
5. A caller can select a named profile and an explicit calendar without a
   facade silently choosing an authority or zone.
6. `composer ci` is green with all floors intact; docs map, API reference,
   changelog and generated page are synchronized.
7. A sunset rollover through the facade carries explicit coordinates and
   parameters; a Fajr rollover uses `GregorianToHijriConverter::convertAtFajr()`
   with explicit today/tomorrow schedules; the requested display zone is
   recorded only at wrapper level; no shipped `toArray()` shape, warning code or
   status meaning changes.

## 16. Out of scope

No implementation, plan file, code, changelog edit or release tag is part of
this document. No solar/atmospheric model options, ΔT provider rewrite, rich
Moon phase APIs, magnetic declination adapter, cache/batch API, or compatibility
policy decision belongs here — those are P2 and are specified in the companion
document.
