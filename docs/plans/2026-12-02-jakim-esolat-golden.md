# JAKIM golden from e-Solat official values — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Move the JAKIM preset from the obsolete 20° Fajr angle to the official 18° decision, and replace its Python pin-parity golden with an official-table golden generated from JAKIM's public e-Solat API for eight Malaysian zones.

**Architecture:** One preset literal changes in the `CalculationMethod` enum, with its provenance contract version bumped. A new PHP generator fetches e-Solat timetable rows over HTTP, converts them to UTC, and writes raw official values into `tests/Goldens/prayer_jakim.csv`; cells that cannot match the library to the minute are emptied and allow-listed, following the existing `takwim:` golden convention. CI stays fully offline — the network is used only by the generator.

**Tech Stack:** PHP 8.2 (no runtime dependencies), plain PHPUnit 11, php-cs-fixer `@PER`, PHPStan max, JAKIM e-Solat public API (`takwimsolat` endpoint).

**Spec:** `docs/design/2026-12-02-jakim-esolat-golden-design.md` (commit `f9d0cd9`).

---

### Task 1: Pin the official JAKIM 18° Fajr decision with a failing test

**Files:**
- Modify: `tests/Prayer/CalculationMethodTest.php` (after `testKemenagRowMatchesPin`, around line 122)
- Modify: `src/Prayer/Enums/CalculationMethod.php:336-352`

- [ ] **Step 1: Add the failing test**

Add this method to `tests/Prayer/CalculationMethodTest.php` immediately after `testKemenagRowMatchesPin()`:

```php
    public function testJakimRowMatchesOfficialDecision(): void
    {
        // 116th MKI Muzakarah, 20-21 Nov 2019: Subuh at 18 degrees below the
        // horizon, replacing the earlier 20. Mufti WP Al-Kafi #1638 (3 Mar 2020).
        $params = CalculationMethod::JAKIM->defaultParameters();

        self::assertSame(18.0, $params->fajrAngle);
        self::assertSame(18.0, $params->ishaRule->angle());
        self::assertSame(0, $params->maghribRule->minutesAfterSunset());
        self::assertSame(10, $params->imsakOffsetMinutes);
        self::assertSame(15, $params->ishraqOffsetMinutes);
        self::assertSame(28, $params->dhuhaOffsetMinutes);
        self::assertSame(0.0, $params->elevationM);
        self::assertSame(1, $params->methodAdjustments->for(Prayer::DHUHR));
        self::assertSame(0, $params->methodAdjustments->for(Prayer::MAGHRIB));
    }
```

- [ ] **Step 2: Run the test to verify it fails**

Run: `php vendor/bin/phpunit --no-coverage --filter testJakimRowMatchesOfficialDecision tests/Prayer/CalculationMethodTest.php`
Expected: FAIL with `Failed asserting that 20.0 is identical to 18.0.`

- [ ] **Step 3: Change the preset literal and add the citation**

In `src/Prayer/Enums/CalculationMethod.php`, replace the JAKIM arm's bare `20.0,` (the line between `PolarCircleRule::NEAREST_LATITUDE,` and `new AngleIsha(18.0),` inside `self::JAKIM => ...`) with:

```php
                // JAKIM Subuh uses 18° below the horizon, decided at the
                // 116th MKI Muzakarah (20-21 Nov 2019) and applied nationwide
                // from Ramadan 2020, replacing the earlier 20°. Sources:
                // JAKIM news 25 Nov 2019; Mufti WP Al-Kafi #1638 (3 Mar 2020).
                18.0,
```

Leave `new AngleIsha(18.0)`, `new MinutesAfterSunsetMaghrib(0)`, `0, 10, 15, 28, 0.0, false`, and the `Dhuhr +1` adjustment untouched.

- [ ] **Step 4: Run the test to verify it passes**

Run: `php vendor/bin/phpunit --no-coverage --filter testJakimRowMatchesOfficialDecision tests/Prayer/CalculationMethodTest.php`
Expected: PASS (1 test).

- [ ] **Step 5: Commit**

```bash
git add tests/Prayer/CalculationMethodTest.php src/Prayer/Enums/CalculationMethod.php
git commit -m "fix(prayer): set JAKIM Subuh angle to official 18 degrees (#59)"
```

---

### Task 2: Bump the frozen preset contract version

**Files:**
- Modify: `src/Prayer/Enums/CalculationMethod.php:52`
- Modify: `tests/SharedKernel/Provenance/BuiltInSourceIdentityTest.php:82`
- Modify: `tests/Prayer/PrayerMetadataTest.php:247`
- Modify: `docs/user/api-reference.md:47`, `docs/prayer.md:116`, `docs/provenance.md:122,193`

Do not edit `docs/user/v0.*/`, `docs/design/` or `docs/artifacts/` — those are frozen historical records. Do not edit the historical `method-defaults-v1` mention in `CHANGELOG.md`.

- [ ] **Step 1: Change the pinned test expectations first**

Replace `'method-defaults-v1'` with `'method-defaults-v2'` in exactly these three places:

`tests/SharedKernel/Provenance/BuiltInSourceIdentityTest.php`:
```php
        self::assertSame('method-defaults-v2', CalculationMethod::SOURCE_VERSION);
```

`tests/Prayer/PrayerMetadataTest.php` (inside the expected source list):
```php
            ['id' => 'prayer.method.singapore', 'kind' => 'algorithm', 'version' => 'method-defaults-v2', 'digest' => null, 'range' => null],
```

`docs/user/api-reference.md` (in the `CalculationMethod` row):
```
`SOURCE_VERSION = 'method-defaults-v2'`
```

- [ ] **Step 2: Verify the tests fail**

Run: `php vendor/bin/phpunit --no-coverage --filter 'testMethodDefaultsSourceVersionIsFrozen|PrayerMetadataTest'`
Expected: FAIL — existing constant still reports `method-defaults-v1`.

- [ ] **Step 3: Update the constant and remaining current docs**

`src/Prayer/Enums/CalculationMethod.php`:
```php
    public const SOURCE_VERSION = 'method-defaults-v2';
```

`docs/prayer.md:116`:
```
- `prayer.method.<enum value>` (`method-defaults-v2`) always;
```

`docs/provenance.md:122` (table row) and `:193` (prose): replace `method-defaults-v1` with `method-defaults-v2`.

- [ ] **Step 4: Run the affected tests**

Run: `php vendor/bin/phpunit --no-coverage --filter 'testMethodDefaultsSourceVersionIsFrozen|PrayerMetadataTest|testJakimRowMatchesOfficialDecision'`
Expected: PASS (all selected tests).

- [ ] **Step 5: Commit**

```bash
git add src/Prayer/Enums/CalculationMethod.php tests/SharedKernel/Provenance/BuiltInSourceIdentityTest.php tests/Prayer/PrayerMetadataTest.php docs/user/api-reference.md docs/prayer.md docs/provenance.md
git commit -m "chore(provenance): bump preset contract to method-defaults-v2"
```

---

### Task 3: Add the e-Solat golden generator and register it

**Files:**
- Create: `tools/gen_jakim_esolat_goldens.php`
- Modify: `tools/goldens.py:6-32`
- Modify: `tools/export_goldens.py:1-38`
- Modify: `ARCHITECTURE.md:168-179`

- [ ] **Step 1: Write the generator**

Create `tools/gen_jakim_esolat_goldens.php` with exactly this content:

```php
<?php

declare(strict_types=1);

/**
 * Regenerate the JAKIM prayer golden from JAKIM's public e-Solat timetable.
 *
 * Usage (network required only here, never in tests):
 *     php tools/gen_jakim_esolat_goldens.php
 *     python3 tools/goldens.py prayer-jakim
 *
 * Official minute values are written verbatim. Any cell that disagrees with
 * our 18-degree output by a minute or more is emptied; the exact allow-list
 * lines are printed to STDERR for transfer into PrayerGoldensTest.
 */

require __DIR__ . '/../vendor/autoload.php';

use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\Prayer;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

const RETRIEVAL_DATE = '2026-12-02';
const API_BASE = 'https://www.e-solat.gov.my/index.php?r=esolatApi/takwimsolat&period=duration&zone=';

/** @var array<string, string> ISO date => e-Solat Malay-month date. */
$grid = [
    '2025-01-15' => '15-Jan-2025',
    '2025-03-02' => '02-Mac-2025',
    '2025-03-20' => '20-Mac-2025',
    '2025-06-21' => '21-Jun-2025',
    '2025-09-22' => '22-Sep-2025',
    '2025-12-15' => '15-Dis-2025',
];

/** @var array<string, array{0: float, 1: float, 2: string}> Zone => [lat, lon, town]. */
$zones = [
    'WLY01' => [3.1390, 101.6869, 'Kuala Lumpur'],
    'SGR01' => [3.0733, 101.5185, 'Shah Alam'],
    'JHR02' => [1.4927, 103.7414, 'Johor Bahru'],
    'PNG01' => [5.4141, 100.3288, 'George Town'],
    'PRK02' => [4.5975, 101.0901, 'Ipoh'],
    'PHG02' => [3.8077, 103.3260, 'Kuantan'],
    'KTN01' => [6.1254, 102.2381, 'Kota Bharu'],
    'SWK08' => [1.5533, 110.3592, 'Kuching'],
];

/** @var array<string, Prayer> e-Solat field => marker. */
$published = [
    'imsak' => Prayer::IMSAK,
    'fajr' => Prayer::FAJR,
    'syuruk' => Prayer::SYURUK,
    'dhuha' => Prayer::DHUHA,
    'dhuhr' => Prayer::DHUHR,
    'asr' => Prayer::ASR,
    'maghrib' => Prayer::MAGHRIB,
    'isha' => Prayer::ISHA,
];

/** @var array<string, string> Marker value => reason. */
$unpublished = [
    Prayer::SUNRISE->value => 'unpublished by e-Solat (syuruk is the published sunrise alias)',
    Prayer::ISHRAQ->value => 'unpublished by e-Solat',
];

$calculator = PrayerTimesCalculator::default();
$params = CalculationMethod::JAKIM->defaultParameters();
$myt = new DateTimeZone('Asia/Kuala_Lumpur');
$utc = new DateTimeZone('UTC');
$rows = [];
$allowList = [];

foreach ($zones as $zone => [$lat, $lon, $town]) {
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query(['datestart' => '2025-01-15', 'dateend' => '2025-12-15']),
        'timeout' => 90,
        'ignore_errors' => true,
    ]]);

    $raw = @file_get_contents(API_BASE . $zone, false, $context);

    if ($raw === false) {
        throw new RuntimeException('No e-Solat response for zone ' . $zone);
    }

    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('Malformed e-Solat response for ' . $zone . ': ' . $e->getMessage(), 0, $e);
    }

    if (($decoded['status'] ?? null) !== 'OK!' || ! is_array($decoded['prayerTime'] ?? null)) {
        throw new RuntimeException('Bad e-Solat status for zone ' . $zone);
    }

    $byDate = [];

    foreach ($decoded['prayerTime'] as $entry) {
        $byDate[(string) $entry['date']] = $entry;
    }

    foreach ($grid as $iso => $apiDate) {
        if (! isset($byDate[$apiDate])) {
            throw new RuntimeException(sprintf('Missing %s in e-Solat zone %s', $apiDate, $zone));
        }

        $entry = $byDate[$apiDate];
        [$y, $m, $d] = array_map('intval', explode('-', $iso));
        $schedule = $calculator->calculate(
            Coordinates::fromDegrees($lat, $lon),
            CivilDate::fromYmd($y, $m, $d),
            $params,
        );
        $row = ['jakim', $iso, sprintf('%.4F', $lat), sprintf('%.4F', $lon)];

        foreach (Prayer::cases() as $prayer) {
            $key = $prayer->value;

            if (isset($unpublished[$key])) {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => '%s',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                    $unpublished[$key],
                );

                continue;
            }

            $apiKey = array_search($prayer, $published, true);

            if ($apiKey === false) {
                throw new RuntimeException('No e-Solat mapping for ' . $key);
            }

            [$hh, $mm, $ss] = array_map('intval', explode(':', (string) $entry[$apiKey]));
            $local = (new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d), $myt))->setTime($hh, $mm, $ss);
            $delta = (int) round(($schedule->timeFor($prayer)->getTimestamp() - $local->getTimestamp()) / 60);

            if ($delta !== 0) {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'no-fit %+d min vs e-Solat official table (zone reference point / ihtiyat; issue #59)',",
                    $iso,
                    $lat,
                    $lon,
                    $key,
                    $delta,
                );

                continue;
            }

            $row[] = $local->setTimezone($utc)->format('Y-m-d\TH:i:s+00:00');
        }

        $row[] = sprintf('takwim:e-solat.gov.my@%s %s %s', RETRIEVAL_DATE, $zone, $town);
        $rows[] = implode(',', $row);
    }
}

if (count($rows) !== 48) {
    throw new RuntimeException(sprintf('Expected 48 golden rows, got %d.', count($rows)));
}

$path = __DIR__ . '/../tests/Goldens/prayer_jakim.csv';
$raw = (string) file_get_contents($path);
$eol = str_contains($raw, "\r\n") ? "\r\n" : "\n";
$header = 'method,date,latitude,longitude,imsak,fajr,sunrise,syuruk,ishraq,dhuha,dhuhr,asr,maghrib,isha,source';
$out = $header . $eol . implode($eol, $rows) . $eol;
$tmp = $path . '.tmp.' . (string) getmypid();
$handle = fopen($tmp, 'wb');

if ($handle === false) {
    throw new RuntimeException('Cannot open ' . $tmp);
}

if (fwrite($handle, $out) !== strlen($out) || ! fflush($handle)) {
    fclose($handle);

    throw new RuntimeException('Cannot write ' . $tmp);
}

fclose($handle);

$check = fopen($tmp, 'rb');

if ($check === false) {
    throw new RuntimeException('Cannot verify ' . $tmp);
}

$count = 0;
$width = 0;

while (($cells = fgetcsv($check, 0, ',', '"', '')) !== false) {
    $count++;

    if ($count === 1) {
        $width = count($cells);
    }
}

fclose($check); // Read-handle close intentionally unchecked: rows already counted, nothing to lose.

if ($count !== 49 || $width !== 15) {
    throw new RuntimeException(sprintf('Refusing to publish truncated %s: got %d rows x %d cols.', $tmp, $count, $width));
}

if (! rename($tmp, $path)) {
    throw new RuntimeException('Cannot replace ' . $path);
}

fwrite(STDERR, "JAKIM allow-list entries:\n" . implode("\n", $allowList) . "\n");
echo 'wrote ' . $path . PHP_EOL;
```

- [ ] **Step 2: Register the target in `tools/goldens.py`**

Add one line to the module docstring target list after `prayer-t2`:
```
    prayer-jakim      e-Solat official-table JAKIM golden (php, in place, needs network)
```
Add one entry to `TARGETS` after `"prayer-t2"`:
```python
    "prayer-jakim": (["php", "tools/gen_jakim_esolat_goldens.php"], "JAKIM golden from e-Solat official tables"),
```

- [ ] **Step 3: Stop `prayer-pin` from overwriting JAKIM**

In `tools/export_goldens.py`, remove `"JAKIM"` from the `METHODS` list so it reads:
```python
METHODS = ["MUSLIM_WORLD_LEAGUE", "EGYPTIAN", "KARACHI", "UMM_AL_QURA",
           "DUBAI", "MOON_SIGHTING_COMMITTEE", "NORTH_AMERICA", "KUWAIT",
           "QATAR", "SINGAPORE"]
```
Update the module docstring's first line from `Export M1 prayer parity goldens from the pinned al-falak source.` to:
```
Export M1 pin-parity prayer goldens from the pinned al-falak source.

JAKIM is deliberately excluded: its golden is sourced from JAKIM's public
e-Solat timetable by tools/gen_jakim_esolat_goldens.php, not from the pin.
```

- [ ] **Step 4: Update the tool inventory**

In `ARCHITECTURE.md:168-179`, add after the `gen_t2_drift_goldens.php` entry:
```
  `gen_jakim_esolat_goldens.php` (JAKIM golden from the public e-Solat API;
  writes raw official values, empties no-fit cells, network only at regen),
```
and add `prayer-jakim` to the `goldens.py` sentence in the same block.

- [ ] **Step 5: Verify lint, style and registry**

Run: `composer lint && composer cs && python3 tools/goldens.py --list`
Expected: lint/cs pass; list includes `prayer-jakim`. `composer cs` may report formatting issues in the new file — if so, run `composer cs-fix` and re-run `composer cs` before committing.

- [ ] **Step 6: Commit**

```bash
git add tools/gen_jakim_esolat_goldens.php tools/goldens.py tools/export_goldens.py ARCHITECTURE.md
git commit -m "feat(goldens): generate JAKIM golden from e-Solat public API"
```

---

### Task 4: Generate the golden and pin the documented empty cells

**Files:**
- Modify: `tests/Goldens/prayer_jakim.csv` (regenerated, 48 rows)
- Modify: `tests/Goldens/PrayerGoldensTest.php` (`ALLOWED_EMPTY_CELLS` and class docblock)

- [ ] **Step 1: Run the generator and capture the emitted allow-list**

Run: `php tools/gen_jakim_esolat_goldens.php 2> /tmp/opencode/jakim_allowlist.txt`
Expected stdout: `wrote .../tests/Goldens/prayer_jakim.csv`
Expected stderr file: begins with `JAKIM allow-list entries:` followed by PHP array lines.

- [ ] **Step 2: Verify the generated golden shape**

Run:
```bash
python3 -c "
import csv
p='tests/Goldens/prayer_jakim.csv'
rows=list(csv.DictReader(open(p,newline='')))
print('rows',len(rows))
print('zones',len({r['source'].split()[1] for r in rows}))
print('dates',len({r['date'] for r in rows}))
print('py-sourced',sum('py:' in r['source'] for r in rows))
print('sample',rows[0]['date'],rows[0]['source'])
"
```
Expected: `rows 48`, `zones 8`, `dates 6`, `py-sourced 0`, sample source starts `takwim:e-solat.gov.my@2026-12-02 WLY01`.

- [ ] **Step 3: Add the generated allow-list entries**

Open `/tmp/opencode/jakim_allowlist.txt`. Copy every line after the `JAKIM allow-list entries:` header into `PrayerGoldensTest::ALLOWED_EMPTY_CELLS`, inserting them after the existing `kemenag|2025-12-15...` entries (before the closing `];` at line 107). The copied lines are complete PHP array entries of the form:
```php
        'jakim|2025-01-15|3.1390|101.6869|sunrise' => 'unpublished by e-Solat (syuruk is the published sunrise alias)',
        'jakim|2025-01-15|3.1390|101.6869|fajr' => 'no-fit -3 min vs e-Solat official table (zone reference point / ihtiyat; issue #59)',
```
Every key must be present; do not drop or edit a line.

- [ ] **Step 4: Update the class docblock**

In `tests/Goldens/PrayerGoldensTest.php`, in the class docblock's expected-file-set paragraph, add `JAKIM (e-Solat official-table rows, issue #59)` to the list of non-pin golden sources so it no longer reads as an 11-pin method.

- [ ] **Step 5: Run the golden test to verify it passes**

Run: `php vendor/bin/phpunit --no-coverage tests/Goldens/PrayerGoldensTest.php`
Expected: PASS. If a failure names a `jakim|...` empty cell, that key is missing from `ALLOWED_EMPTY_CELLS` — copy it from the stderr file and re-run.

- [ ] **Step 6: Commit**

```bash
git add tests/Goldens/prayer_jakim.csv tests/Goldens/PrayerGoldensTest.php
git commit -m "test(goldens): pin JAKIM golden to e-Solat official timetables (#59)"
```

---

### Task 5: Update the user guide and changelog

**Files:**
- Modify: `docs/user/calculation-methods.md:39,59,69-80`
- Modify: `CHANGELOG.md`
- Regenerate: `docs/user/changelog.md` via `composer changelog`

- [ ] **Step 1: Update the calculation-methods table and guidance**

In `docs/user/calculation-methods.md`, replace line 39:
```
| JAKIM (Malaysia) | 20° | 18° angle | sunset | Fajr−10 | Dhuhr +1 |
```
with:
```
| JAKIM (Malaysia) | 18° | 18° angle | sunset | Fajr−10 | Dhuhr +1 |
```
Replace line 59 with:
```
- **Malaysia:** `JAKIM` (18°/18°, the official convention adopted at the 116th MKI Muzakarah on 20–21 November 2019 and applied nationwide from Ramadan 2020). Its golden is sourced from JAKIM's public e-Solat timetable rather than the Python pin.
```
Replace line 69 with:
```
JAKIM follows Malaysia's 18° Subuh decision; Singapore, MUIS and Brunei share the older regional 20°/18° twilight computation by design — their authorities still publish 20°. The separate presets exist for national operations (naming, zone handling, timetable alignment), not because the sky differs.
```
Add to the provenance notes after the existing bullets:
```
- **JAKIM (18°/18°)** follows the 116th MKI Muzakarah decision of 20–21 November 2019 (JAKIM news, 25 Nov 2019; Mufti WP Al-Kafi #1638, 3 Mar 2020), which replaced the earlier 20° Subuh parameter. Its golden carries `takwim:e-solat.gov.my@...` rows from the public e-Solat API; cells where the official minute differs from our model are emptied rather than silently fitted.
```

- [ ] **Step 2: Add a changelog entry**

Under the existing `## [Unreleased]` heading, add a `### Changed` section after the current `### Added` block (i.e. immediately before `## [0.4.0] - 2026-11-30`):
```markdown
### Changed

- JAKIM now uses the official 18° Subuh angle adopted at the 116th MKI Muzakarah (20–21 November 2019) instead of the obsolete 20°, and its golden is generated from JAKIM's public e-Solat timetable. Preset contract version is now `method-defaults-v2`.
```

- [ ] **Step 3: Regenerate the published changelog page**

Run: `composer changelog && composer changelog:check`
Expected: `docs/user/changelog.md` updated; check exits 0.

- [ ] **Step 4: Commit**

```bash
git add docs/user/calculation-methods.md CHANGELOG.md docs/user/changelog.md
git commit -m "docs: document JAKIM 18-degree decision and e-Solat golden"
```

---

### Task 6: Full verification and byte-stability

**Files:** none (verification only)

- [ ] **Step 1: Run the canonical gate**

Run: `composer ci`
Expected: all stages pass — `lint`, `cs`, `stan`, `changelog:check`, `test` (coverage ratchet 95).

- [ ] **Step 2: Verify generator byte-stability**

Run:
```bash
sha256sum tests/Goldens/prayer_jakim.csv
php tools/gen_jakim_esolat_goldens.php > /dev/null 2> /tmp/opencode/jakim_allowlist_2.txt
sha256sum tests/Goldens/prayer_jakim.csv
diff /tmp/opencode/jakim_allowlist.txt /tmp/opencode/jakim_allowlist_2.txt
```
Expected: identical hashes; `diff` produces no output.

- [ ] **Step 3: Review the final diff**

Run: `git diff --stat main...HEAD && git status --short`
Expected: clean working tree; changed files limited to the preset, version strings, generator, generator registry, golden, golden test docs/allow-list, and docs/changelog (plus this plan and spec commits).

---

## Self-review checklist (completed)

- Spec §1 evidence → Task 1 test and source comment; §2 decisions → Tasks 1–5; §3.1 → Tasks 1–2; §3.2 → Task 3; §3.3 → Task 3; §3.4 → Task 4; §3.5 → Tasks 2 and 5; §4 risks → Task 3 error handling and Task 4 allow-list; §5 criteria → Task 6 and Task 4 Step 2.
- No placeholders: every code step contains complete code or an exact command with expected output.
- Type/name consistency: `RETRIEVAL_DATE`, `API_BASE`, `$grid`, `$zones`, `$published`, `$unpublished` are defined once in Task 3 and used only there; `method-defaults-v2` is used identically in Tasks 2 and 5.

---

## Amendment (2026-12-02) — supersedes Tasks 3–4 and part of Task 6

The original Task 3/4 approach (empty cells that fail exact-minute parity) is
superseded after live testing: it produced 36 fully-empty rows and discarded
almost all official values. The approved design amendment is in
`docs/design/2026-12-02-jakim-esolat-golden-design.md` §7.

### Revised Task 3A: generator uses official reference points and writes verbatim values

**Files:** Modify `tools/gen_jakim_esolat_goldens.php`.

Replace the `$zones` map with (values from JAKIM's official PDF
`Penyelarasan Zon-Zon Waktu Solat Seluruh Malaysia`):

```php
$zones = [
    'WLY01' => [3.7333, 101.3833, 'Kg. Gedangsa'],
    'SGR01' => [3.7333, 101.3833, 'Kg. Gedangsa'],
    'JHR02' => [1.7167, 103.5333, 'Kg. Sedenak'],
    'PNG01' => [5.4167, 100.2000, 'Pantai Acheh'],
    'PRK02' => [4.7667, 100.9333, 'Kuala Kangsar'],
    'PHG02' => [3.0833, 102.7833, 'Cempaka'],
    'KTN01' => [6.0167, 101.9833, 'Rantau Panjang'],
    'SWK08' => [1.8167, 109.7667, 'Sematan'],
];
```

Add a comment above `$zones` citing the PDF URL. Remove `$published`,
`$calculator`, `$params` and the entire `$schedule` computation and
`$delta`/`no-fit` branch. The loop body for each `Prayer::cases()` becomes:

```php
        foreach (Prayer::cases() as $prayer) {
            $key = $prayer->value;

            if ($key === Prayer::SUNRISE->value) {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'unpublished by e-Solat (syuruk is the published sunrise alias)',",
                    $iso, $lat, $lon, $key,
                );

                continue;
            }

            if ($key === Prayer::ISHRAQ->value) {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'unpublished by e-Solat',",
                    $iso, $lat, $lon, $key,
                );

                continue;
            }

            $apiKey = match ($prayer) {
                Prayer::IMSAK => 'imsak',
                Prayer::FAJR => 'fajr',
                Prayer::SYURUK => 'syuruk',
                Prayer::DHUHA => 'dhuha',
                Prayer::DHUHR => 'dhuhr',
                Prayer::ASR => 'asr',
                Prayer::MAGHRIB => 'maghrib',
                Prayer::ISHA => 'isha',
            };

            if ($apiKey === 'dhuha' && ($entry[$apiKey] ?? null) === '00:00:00') {
                $row[] = '';
                $allowList[] = sprintf(
                    "        'jakim|%s|%.4F|%.4F|%s' => 'invalid dhuha 00:00:00 published by e-Solat for this zone',",
                    $iso, $lat, $lon, $key,
                );

                continue;
            }

            [$hh, $mm, $ss] = array_map('intval', explode(':', (string) $entry[$apiKey]));
            $local = (new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $d), $myt))->setTime($hh, $mm, $ss);
            $row[] = $local->setTimezone($utc)->format('Y-m-d\TH:i:s+00:00');
        }
```

Keep the grid, POST fetch/status/date guards, CRLF detection, 48-row + 49×15
shape verification, atomic write, STDERR allow-list emission, and `wrote …`
stdout line unchanged. Update the file docblock to say official values are
written verbatim and cells are empty only for unpublished/invalid markers.

### Revised Task 4A: regenerate golden and replace the test gate

**Files:** `tests/Goldens/prayer_jakim.csv`, `tests/Goldens/PrayerGoldensTest.php`.

1. Revert `tests/Goldens/PrayerGoldensTest.php` to its state at `63872cc`
   (`git checkout 63872cc -- tests/Goldens/PrayerGoldensTest.php`) to remove the
   near-empty-row documentation and the 105 no-fit allow-list entries, then
   keep only the accurate docblock improvements: `10 pin`, JAKIM listed as
   e-Solat official-table rows generated by `gen_jakim_esolat_goldens.php`.
2. Run `php tools/gen_jakim_esolat_goldens.php 2> /tmp/opencode/jakim_allowlist.txt`.
   Verify 48 rows, 8 zones, 6 dates, no `py:` source, and **no fully-empty row**.
3. Copy the emitted allow-list lines (only `sunrise`, `ishraq`, invalid `dhuha`)
   into `ALLOWED_EMPTY_CELLS`.
4. In `checkFile()`, after `$expectedDt` is built and before the
   `Comparator::minutesEqual()` assert, add:

```php
            $source = (string) ($data['source'] ?? '');

            if (str_starts_with($source, 'takwim:e-solat.gov.my@')) {
                $delta = abs($expectedDt->getTimestamp() - $schedule->timeFor($prayer)->getTimestamp());

                self::assertLessThanOrEqual(
                    300,
                    $delta,
                    sprintf(
                        '%s %s %s: e-Solat %s is more than 5 min from computed %s (issue #59)',
                        $data['method'],
                        $data['date'],
                        $prayer->value,
                        $expected,
                        $schedule->timeFor($prayer)->format('Y-m-d H:i'),
                    ),
                );

                continue;
            }
```

5. Update the class docblock to state that JAKIM rows are reference-only
   official values checked with a ±5-minute drift gate, not exact parity.
6. Run `php vendor/bin/phpunit --no-coverage tests/Goldens/PrayerGoldensTest.php`
   and `composer test-unit`; both must pass.
7. Commit with message `test(goldens): store JAKIM e-Solat values with drift gate (#59)`.

### Revised Task 6 verification additions

- Confirm `python3 -c "import csv; rows=list(csv.DictReader(open('tests/Goldens/prayer_jakim.csv'))); print(sum(all(v=='' for k,v in r.items() if k not in ('method','date','latitude','longitude','source')) for r in rows))"` prints `0`.
- Confirm at least 300 of 384 published cells are populated (expected ~378 minus invalid dhuha).
- `composer ci` must pass.

### Amendment note: dhuha exclusion

Revised Task 4A step 4 is refined by review: inside the e-Solat branch, skip
the tolerance assertion when `$prayer === Prayer::DHUHA`, with a comment that
JAKIM's dhuha offset is zone-specific (15–28 min) and not modelled by the
engine (fixed +28). Add `testJakimGoldenCarriesAllEightZonesAndSixDates()`
asserting 48 rows, 6 dates and 8 distinct zone codes, since WLY01/SGR01 share
coordinates and could otherwise be dropped silently. Gate selection uses
`$method === CalculationMethod::JAKIM` rather than the source string. The
generator deduplicates STDERR allow-list keys by key because WLY01/SGR01 share
coordinates.
