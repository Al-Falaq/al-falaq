# Hijri conversion (M4)

Three calendar systems behind one interface, plus a Gregorian bridge that can
roll the date at sunset.

## Choosing a calendar

| Calendar | Class | Key | Coverage | Character |
|---|---|---|---|---|
| Tabular (arithmetic Type IIa) | `TabularCalendar` | `tabular` | Gregorian 1900–2100 (`CivilDate`); Hijri arithmetic year ≥ 1 | Closed form, no data. Drifts ±1–2 days from observation — never present it as an observed date. |
| Umm al-Qura | `UmmAlQuraCalendar` | `uqu` | 1423-01 … 1500-12 AH | Rule-generated month-start table (Makkah crescent rule). |
| Neo-MABIMS | `MabimsCalendar` | `mabims` | 1445-01 … 1500-12 AH | Per-country rule-generated month-start table (MY/ID/SG/BN). |

The observational calendars ship **tables, not rules**. The crescent criteria are
evaluated once, at build time, by the pinned reference implementation; the
converted result is therefore identical to the pin's, and conversion is a binary
search rather than a per-call astronomy evaluation. The tables are byte-for-byte
reproducible — see `UQ_PROVENANCE.md`.

## Converting

```php
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$converter = GregorianToHijriConverter::default();

$hijri = $converter->convert(
    new DateTimeImmutable('2025-03-01 12:00:00', new DateTimeZone('UTC')),
    new UmmAlQuraCalendar(),
);   // 1446-09-01

// The calendar can be driven directly when no zone logic is involved:
$calendar = new UmmAlQuraCalendar();
$calendar->fromGregorian(CivilDate::fromYmd(2025, 3, 1))->isoformat();   // '1446-09-01'
$calendar->toGregorian(new HijriDate(1446, 9, 1))->isoformat();         // '2025-03-01'
$calendar->monthLength(1446, 9);                                        // 29
$calendar->shift(new HijriDate(1446, 9, 29), 1)->isoformat();           // '1446-10-01'
```

`HijriDate` deliberately has **no** `plusDays()`: a Hijri date cannot know its
own month length without a calendar, so day arithmetic lives on
`HijriCalendar::shift()`.

## Sunset rollover

Islamic days begin at sunset, and which civil day an instant belongs to depends
on who is asking. `convert()` exposes exactly two frames:

- **Default (`changeAtSunset: false`)** — the civil date is read in the
  **caller's own zone**. `2024-03-01T20:00Z` converts as 2024-03-02 for a Tokyo
  caller and as 2024-03-01 for a Honolulu caller. This is what a user's
  wall-clock calendar means.
- **`changeAtSunset: true`** — the civil date is read in **UTC**, then rolled
  forward at the observer's maghrib (and rolled backward when the instant falls
  before the previous local maghrib, which happens for observers far west of
  Greenwich). Requires both `$coordinates` and `$parameters`; omitting either
  raises `ConfigurationException`.

`LocalDateContext` records a caller's zone, local date and `DayRollover` policy;
it is a civil-time fact, not an astronomy input. It never infers a zone from
coordinates and carries no `CalculationParameters`. `GregorianToHijriConverter`
does not consume it yet: a `SUNSET` or `FAJR` boundary must still be resolved by
the caller before choosing the date to convert.
`LocalWallTime::resolveUtc()` resolves a wall clock in that zone: DST gaps and
folds are rejected by default, with opt-in `EARLIER`/`LATER` UTC choices.

```php
$converter = GregorianToHijriConverter::default();
$instant = new DateTimeImmutable('2025-03-01 12:00:00', new DateTimeZone('UTC'));
$hijri = $converter->convert(
    $instant,
    new UmmAlQuraCalendar(),
    $coordinates = Coordinates::fromDegrees(3.1390, 101.6869),
    $parameters = CalculationMethod::JAKIM->defaultParameters(),
    changeAtSunset: true,
);
```

The maghrib instant comes through `PrayerTimesCalculatorInterface`
(`calculate()`, falling back to `maghribAt()`), so high-latitude and
polar behaviour is exactly the prayer pipeline's. When the full schedule is
undefined but maghrib itself is defined (e.g. `PolarCircleRule::NONE` on a
polar-transition day, where today's sunset exists but tomorrow's sunrise does
not), the bridge resolves maghrib alone via the pipeline's maghrib-only
computation. A non-`NONE` polar rule may instead resolve the day to another
date or latitude before the bridge sees it. When the active rule leaves the
day undefined, the failure mode follows the maghrib rule: a day whose solar
day is undefined (sunrise, transit, or sunset missing — typically polar day
or night) raises `UndefinedScheduleException`, while a rule that needs a
solar angle the sun never reaches (e.g. Tehran's 4.5° maghrib at a latitude
where the sun sets but stays above −4.5°) raises `AstronomicalException` —
neither is guessed.

## Official day corrections

`OffsetStore` is a caller-supplied port — the library ships no correction table:

```php
$hijri = $converter->convert($instant, $calendar, offsets: $officialOffsets);
```

`offsetDaysFor(HijriDate, HijriCalendar): int` is asked once, with the
already-converted date, and the result is applied as a single
`HijriCalendar::shift()`, so a correction crosses month and year boundaries
correctly. A missing entry returns `0`, and `0` is a no-op.

## Provenance

`GregorianToHijriConverter::convertWithMetadata()` takes the same arguments as
`convert()` and returns a `HijriCalculationOutcome`: the unchanged `HijriDate`
plus `HijriCalculationMetadata`. The metadata extends the common envelope with
`input` (instant, zone, frame, and the sunset frame's coordinates/parameters),
`effective.gregorian_date` (the date actually converted), `calendar`, `offsets`,
and `fallback`:

- `calendar` is the converting calendar's `CalendarProvenance`: `key`, `family`,
  `coverage`, `authority`, `range`, `digest`, `source`, and `license`. The
  built-in calendars describe themselves; a custom calendar that does not
  implement `DescribesCalendar` is reported by `name()` with null facts and an
  `unidentified_calculation_source` warning. For MABIMS, `key` is the generic
  `mabims` and `authority` carries the member state — key per-country
  corrections by `authority`, not `key`.
- `offsets.days` is `null` when no `OffsetStore` answered and the store's answer
  otherwise; `applied` is `days !== null`. A store returning `0` is distinct
  from no store.
- `fallback.applied` and `fallback.kind = maghrib_only` report a sunset probe
  that used maghrib alone; the warning's `date` is the effective Gregorian
  date, not necessarily the day whose individual probe fell back. Coverage
  warnings are driven by `calendar.coverage`: generated tables warn
  `generated_calendar_table`, arithmetic calendars warn
  `tabular_calendar_estimate`, and an official table emits neither.

`convert()` is the compact, non-deprecated path. It returns the same value and
never reads provenance or calendar identity, so a calendar whose
`calendarProvenance()` throws still converts. Both methods share one private
numeric trace. See [Calculation Metadata](user/calculation-metadata.md#hijri)
for the full wire examples.

## Applicability

`convertWithMetadata()` also publishes a shared `applicability` block with one
model keyed by `CalendarProvenance::key` (`tabular`, `uqu`, `mabims`, or a
grammar-safe custom key): `supported` over that calendar's published `range`,
with `coverage` from the provenance. Assumptions are `frame` (`civil_date` or
`sunset_rollover`) and `offset_store` (`null` or `caller`). The decision kind is
`authority`: a computed table is an estimate and an authority announcement may
legitimately differ by a day, while `status` stays warning-derived. A custom
key outside the stable id grammar contributes no model fact (an empty `models`
list); a blank or whitespace-only range is reported as `not published`. Both
keep the `calendar` block verbatim and introduce no new exception. See the
[applicability matrix](applicability.md) for the full ranges and assumptions.

## When a date is out of range

Nothing saturates and nothing wraps.

| Situation | Exception |
|---|---|
| `convert()` instant whose resolved civil date is outside `CivilDate` (1900–2100) | `ValidationException` from `CivilDate`; the domain cannot represent the day |
| Gregorian day outside a table-backed calendar's span (e.g. UQ before `2002-03-15`) | `HijriOutOfRangeException` (message names the calendar, the date and the span) |
| Hijri month outside the shipped table | `HijriOutOfRangeException` |
| Shift or offset that would leave the span | `HijriOutOfRangeException` |
| A Hijri date whose Gregorian result falls outside `CivilDate` (1900–2100), including tabular `toGregorian()` | `HijriOutOfRangeException` with the calendar's effective conversion range |
| Impossible day for a real month (e.g. day 30 of a 29-day month) | `ValidationException`; `shift()` validates even when the shift is zero |
| Shift magnitude beyond ±3650 days | `ValidationException` (the calendar is not walked) |
| `changeAtSunset` without coordinates or parameters | `ConfigurationException` |
| `changeAtSunset` where the full schedule is undefined but maghrib is defined | converts using the maghrib-only fallback |
| `changeAtSunset` on `1900-01-01` (first supported civil day) | the backward probe is skipped; the current UTC day is used |
| `changeAtSunset` when the previous UTC day's schedule is undefined | the backward probe is skipped; the current UTC day is used |
| `changeAtSunset` on 2100-12-31 with `PolarCircleRule::NEAREST_DAY` wired via `PrayerTimesCalculator::defaultFor()` | `calculate()` resolves to the prior solvable date (2100-12-30), so every instant whose UTC civil date is 2100-12-31 is after that schedule's maghrib and the `plusDays(1)` rollover raises `ValidationException` from `CivilDate` |
| `changeAtSunset` on 2100-12-31 with the converter's default wiring or a rule that keeps the requested date | before maghrib: the full schedule is undefined at the edge but maghrib is defined, so the maghrib-only fallback resolves the day; at/after maghrib the rollover needs 2101-01-01, which is outside `CivilDate`, so `ValidationException` |
| Non-int argument to a typed contract parameter | `TypeError` |

`HijriOutOfRangeException` extends `ValidationException`, so a `catch (ValidationException)` catches both; catch the former first when the distinction matters.

Extend coverage by adding a table, not by widening a guard.

## Algorithm appendix

### Tabular (Type IIa)

Epoch `1 Muharram 1 AH` = Julian Date `1948439.5` (622-07-19 proleptic
Gregorian). Leap years are the remainders `{2, 5, 7, 10, 13, 16, 18, 21, 24, 26,
29}` mod 30 — 11 leaps of 355 days per cycle. Month lengths: odd months 30,
even months 29, Dhu al-Hijjah 30 in leap years. `adjustmentDays` (int, −2…2)
shifts the whole conversion, playing the role of .NET `HijriAdjustment`.
Anchors: `2025-03-01 → 1446-09-01`, `1937-03-14 → 1356-01-01`,
`1355-11-25 → 1937-02-06`. Arithmetic (`monthLength()`, `shift()`) accepts
any year ≥ 1, but `toGregorian()` is bounded by `CivilDate` (1900–2100) and
raises `HijriOutOfRangeException` outside that window.

### Umm al-Qura and MABIMS tables

Both are generated from `PYTHON_PIN` by `tools/gen_hijri.py`, which walks the
pinned rule one month at a time and emits an array of month-start Gregorian days
plus a sentinel. The pin's rules are:

- **Umm al-Qura** (evaluated at Makkah): on the 29th evening the month completes
  29 days iff the moonset lag is positive and the moon age is below 15 days at
  Makkah sunset; otherwise 30.
- **Neo-MABIMS** (evaluated at each member state's national proxy point):
  crescent altitude ≥ 3° and elongation ≥ 6.4° at sunset.

The canonical digest of a table is `sha256("\n".join(starts))` — ASCII LF, no
trailing newline — and is embedded as a PHP constant. Regeneration:

```bash
python3 tools/gen_hijri.py --path <pinned-checkout>
php vendor/bin/phpunit --no-coverage tests/Goldens/HijriGoldensTest.php
```

Two consecutive runs must produce no diff; that is the determinism gate.
Trailing-zero and rounding conventions are the generator's, and the committed
CSVs are its output — if parity fails, fix the calendar, never the golden.

## Calendar manifests and dataset identity

A table-backed calendar dataset is identified by
`hijri.dataset.<family>.<authority-or-none>.v<int>`. The family segment is the
provenance family value; the authority segment is the lowercased authority code
(or `none`) derived from the provenance, while the provenance itself keeps the
uppercase code; the trailing revision is the only revision fact. A changed
source, range or rule requires a new revision, never a silent rewrite.

The shipped dataset ids, their keys and the member-state authority codes are
listed in
[Hijri Converter](user/hijri-converter.md#choosing-a-dataset-explicitly).

`CalendarManifest` is a data-package descriptor; per-result identity is still
`CalendarProvenance`. `MonthStartTable` supplies inert data only: `key()`,
`manifest()`, `hijriStart()` and `starts()` (whole Hijri years of starts plus
one sentinel).
`MonthStartTableCalendar` validates the whole table at construction — whole
Hijri years, a month-1/day-1 anchor, ascending 29/30-day months and the
canonical digest defined above — and throws `HijriDataException` for malformed
data.

The digest check is integrity against data supplied by the same package, not
authenticity: signing, release verification and rollback identity belong to the
P3 supply-chain workstream. Resolving a key — and why the generic `mabims` key
is absent — is documented in
[Hijri Converter](user/hijri-converter.md#choosing-a-dataset-explicitly).

## Model constants, units and validity

The [Release D model-inventory ADR](artifacts/2026-12-21-release-d-model-inventory-adr.md)
owns the immutable dataset and model ids and the full transcription; this table
mirrors its hijri entries. No number changes here.

| Constant / rule | Value as documented | Unit | Validity / range | Source |
|---|---|---|---|---|
| CivilDate span | `1900-01-01..2100-12-31 CE` | Gregorian dates | Outside throws `HijriOutOfRangeException` / `ValidationException` | §When a date is out of range |
| Tabular Type IIa epoch | `1 Muharram 1 AH` = JD `1948439.5` (`622-07-19` proleptic Gregorian) | Julian Day | Arithmetic year ≥ 1; conversion bounded by `CivilDate` | §Algorithm appendix |
| 30-year leap cycle | `{2, 5, 7, 10, 13, 16, 18, 21, 24, 26, 29}` mod 30 — 11 leaps of 355 days | days / years | Odd months 30, even 29, Dhu al-Hijjah 30 in leap years | §Algorithm appendix |
| `adjustmentDays` | int `−2…2` | days | Shifts whole conversion | §Algorithm appendix |
| Umm al-Qura generated rule | 29 days iff moonset lag positive and moon age < 15 days at Makkah sunset, else 30 | days / hours | Table span (`uqu` before `2002-03-15` out of range) | `PYTHON_PIN` via `tools/gen_hijri.py` |
| Neo-MABIMS generated rule | altitude ≥ 3° and elongation ≥ 6.4° at national proxy point | degrees | Generated table span | `PYTHON_PIN` via `tools/gen_hijri.py` |
| Table digest | `sha256("\n".join(starts))` — ASCII LF, no trailing newline | hex digest | Embedded as PHP constant; determinism gate | §Algorithm appendix |
| Shift magnitude | ±3650 days | days | Beyond throws `ValidationException` | §When a date is out of range |

## See also

- [Hijri Converter](user/hijri-converter.md) — the published user guide
