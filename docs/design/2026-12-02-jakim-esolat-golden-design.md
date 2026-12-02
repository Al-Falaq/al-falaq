# JAKIM golden from e-Solat official values — design

Date: 2026-12-02
Status: approved for implementation
Issue: #59 — "JAKIM preset uses old 20° Subuh angle (Malaysia changed to 18° in 2019)"

## 1. Problem and evidence

`CalculationMethod::JAKIM` ships a 20° Fajr angle inherited from the pinned
Python reference (`nexusnv/al-falak` @ `a7baa8b202790d3bc84c47a610ac763be6c0b7e7`).
Malaysia replaced 20° with 18° for Subuh following the 116th Muzakarah meeting
of 20–21 November 2019. The current preset therefore publishes Subuh about
10 minutes earlier than JAKIM's own e-Solat timetable.

Verified evidence (all reproduced during analysis on 2026-12-01/02):

- Source: `src/Prayer/Enums/CalculationMethod.php` JAKIM arm carries `20.0`,
  `AngleIsha(18.0)`, `MinutesAfterSunsetMaghrib(0)`, imsak 10, dhuhr +1.
- Golden: `tests/Goldens/prayer_jakim.csv` KL rows quote 06:02 / 06:01 / 05:41
  MYT for 2025-01-15 / 2025-03-20 / 2025-06-21.
- Official e-Solat API (`takwimsolat`, zone WLY01) gives 06:13 / 06:10 / 05:52
  for the same dates. Library output at 20° is −11 / −9 / −11 min; at 18° it
  is −3 / −1 / −2 min.
- Independent 13-zone × 30-day sample (2026-02-08 … 2026-03-09, 390 rows):
  mean Fajr delta −9.70 min at 20°, −1.59 min at 18°. This reproduces the
  issue owner's reported 9.7 and 1.6 minute averages.

### Primary sources for the angle change

- JAKIM official news, published 25 November 2019: Muzakarah ke-116 began
  20 November 2019 and concluded 21 November 2019 at Hotel Sama-Sama, KLIA;
  22 members; 7 papers tabled.
  https://www.islam.gov.my/en/sdsds/1087-muzakarah-majlis-kebangsaan-bagi-hal-ehwal-ugama-islam-malaysia-kali-ke-116
- Jabatan Mufti Wilayah Persekutuan, Al-Kafi #1638 (3 March 2020): the 116th
  MKI meeting on 20–21 November 2019 decided Subuh uses solar altitude 18°
  below the horizon, replacing the previous 20°, delaying Subuh by an average
  of 8 minutes; the decision followed 18 months of JAKIM research with UM,
  UniSZA and UiTM. It also confirms most state timetables set Imsak 10 minutes
  before Subuh and that Syuruk is unaffected.
  https://muftiwp.gov.my/ms/artikel/al-kafi-li-al-fatawi/4271-al-kafi-1638-pasca-perubahan-waktu-subuh-adakah-waktu-syuruk-dan-imsak-berubah
- Malay Mail, 28 November 2019: Selangor/Jais applied +8 minutes from
  29 November 2019 after the matter was tabled at the 116th Muzakarah.
- Berita Harian, 22 May 2020: from 1 Ramadan 2020 all states use 18°
  (previously 20°, Kelantan 19°), average +8 min.

## 2. Decisions

1. Change both the shipped preset and the golden. The preset moves to 18°;
   the golden stops being a Python pin-parity vector and becomes an official
   e-Solat table record.
2. Restrict the JAKIM golden to Malaysian zones only, because JAKIM is the
   governing authority in Malaysia. Foreign-city rows are dropped; geographic
   coverage for those cities remains available in the other method goldens and
   in the Qibla/Moon grids.
3. Paste e-Solat minute values verbatim into golden cells. Any cell that does
   not match the library's 18° output to the minute is emptied and allow-listed
   with a documented reason, following the existing `takwim:` handling for
   MUIS, Turkey, Kemenag and Brunei.
4. Add a committed generator tool that re-fetches e-Solat; network access is
   required only at regeneration time, never in tests or runtime.
5. Keep Isha 18°, Maghrib at sunset (no +2 blanket offset), Dhuhr +1 and
   Imsak −10. The Maghrib +2 suggestion in issue #59 was an empirical average
   that degrades zones already aligned with e-Solat, so it is not adopted.

## 3. Components and data flow

### 3.1 Preset and provenance

- `src/Prayer/Enums/CalculationMethod.php`: JAKIM Fajr `20.0` → `18.0`; add a
  concise source comment citing the Muzakarah decision and Mufti WP Al-Kafi
  #1638. Leave the other JAKIM parameters unchanged.
- Bump `CalculationMethod::SOURCE_VERSION` from `method-defaults-v1` to
  `method-defaults-v2` (the constant's docblock says it is bumped whenever any
  preset default changes). Update the two tests that pin the string:
  `tests/SharedKernel/Provenance/BuiltInSourceIdentityTest.php` and
  `tests/Prayer/PrayerMetadataTest.php`.
- `SINGAPORE`, `MUIS` and `BRUNEI` remain at 20°/18°: Indonesia, Singapore and
  Brunei still use 20° per the Berita Harian source.

### 3.2 Generator

New `tools/gen_jakim_esolat_goldens.php`:

- Fixed zone → representative town coordinate map (8 entries):
  `WLY01` Kuala Lumpur 3.1390/101.6869, `SGR01` Shah Alam 3.0733/101.5185,
  `JHR02` Johor Bahru 1.4927/103.7414, `PNG01` George Town 5.4141/100.3288,
  `PRK02` Ipoh 4.5975/101.0901, `PHG02` Kuantan 3.8077/103.3260,
  `KTN01` Kota Bharu 6.1254/102.2381, `SWK08` Kuching 1.5533/110.3592.
- Fixed 6-date grid shared with the other prayer goldens: 2025-01-15,
  2025-03-02, 2025-03-20, 2025-06-21, 2025-09-22, 2025-12-15.
- Fetch `https://www.e-solat.gov.my/index.php?r=esolatApi/takwimsolat&period=duration&zone=<ZONE>`
  by POST with `datestart=2025-01-15&dateend=2025-12-15`; select the six grid
  dates from each response. A full-year request was verified to return 335
  rows including all six grid dates. Use PHP streams only (no Composer
  dependency).
- Convert each published HH:MM:SS marker from Asia/Kuala_Lumpur (+08:00) to a
  UTC ISO string in the golden schema.
- Markers e-Solat publishes: imsak, fajr, syuruk, dhuha, dhuhr, asr, maghrib,
  isha. `sunrise` and `ishraq` are unpublished by the API → empty cells with
  reason "unpublished by e-Solat (syuruk is the published sunrise alias)".
- Write `tests/Goldens/prayer_jakim.csv` with the unchanged 15-column header.
  Source tag shape: `takwim:e-solat.gov.my@<RETRIEVAL_DATE> <ZONE> <town>`,
  where `RETRIEVAL_DATE` is a fixed constant in the generator (`2026-12-02`)
  updated only on a deliberate snapshot refresh, so re-runs are byte-stable.
  Keep CRLF/LF consistent with the target file.
- Compute the 18° schedule with `PrayerTimesCalculator` for the same
  date/coordinates. For every published marker whose e-Solat minute differs
  from library output, write an empty cell and print the corresponding
  allow-list key `jakim|<date>|<lat>|<lon>|<marker>` to stderr for transfer into
  `PrayerGoldensTest::ALLOWED_EMPTY_CELLS`.
- Fail loudly on a missing zone response, missing grid date, non-OK status, or
  malformed time; never write a partial file (build in memory, write once).
- Re-running with unchanged inputs is byte-stable and idempotent.

### 3.3 Generator registry

- Register `prayer-jakim` in `tools/goldens.py` and document it in the module
  docstring and `ARCHITECTURE.md` tool inventory.
- Remove `JAKIM` from `METHODS` in `tools/export_goldens.py` so `prayer-pin`
  cannot regenerate the old pin-parity JAKIM file over the e-Solat one.
  Update the docstring, which currently lists JAKIM among the pin methods.
- Add a short note in `docs/prayer.md` explaining why JAKIM is no longer a
  pin-parity golden.

### 3.4 Tests

- Replace `tests/Goldens/prayer_jakim.csv` with the 48 generated rows.
- In `tests/Goldens/PrayerGoldensTest.php`, add the generated JAKIM entries to
  `ALLOWED_EMPTY_CELLS`, each with a reason such as "no-fit +N min vs e-Solat
  official table (zone reference point / administrative minutes; issue #59)".
  Update the class docblock to list JAKIM among official-table goldens.
- Existing file-set, header, uniqueness, row-count and empty-row tests remain
  unchanged; no new test class is required.

### 3.5 Documentation

- `docs/user/calculation-methods.md`: JAKIM row 20° → 18°; Malaysia bullet
  cites the Muzakarah decision; provenance note records that JAKIM follows the
  18° official convention from November 2019 / Ramadan 2020 and that its golden
  is sourced from the e-Solat public API.
- `docs/user/api-reference.md`, `docs/prayer.md`, `docs/provenance.md`: update
  the `SOURCE_VERSION` string to `method-defaults-v2`.
- `CHANGELOG.md` gains an entry; regenerate `docs/user/changelog.md` with
  `composer changelog` (never hand-edit the generated page).
- Versioned `docs/user/v0.*/` pages and historical `docs/design/` +
  `docs/artifacts/` records are frozen and are not edited.

## 4. Error handling and risks

- e-Solat may change its endpoint or response shape; the generator fails
  loudly and leaves the committed golden untouched. The existing golden stays
  usable offline.
- Zone reference-point offsets produce 1–3 minute residuals; those cells are
  emptied rather than papered over with a blanket adjustment.
- Changing `SOURCE_VERSION` changes metadata output for every method, not just
  JAKIM. This is intentional: the constant pins the whole frozen defaults
  contract, and the affected tests are updated with it.
- `export_goldens.py` losing JAKIM reduces pin coverage from 11 to 10 methods;
  that is the intended consequence of moving JAKIM to an authority source.

## 5. Acceptance criteria

1. `CalculationMethod::JAKIM->defaultParameters()->fajrAngle === 18.0`.
2. `tests/Goldens/prayer_jakim.csv` has 48 rows (8 zones × 6 dates), all
   `source` tags are `takwim:e-solat.gov.my@...`, and no `py:` row remains.
3. `php tools/gen_jakim_esolat_goldens.php` produces a byte-identical file on
   a second run while the API data is unchanged.
4. `python3 tools/goldens.py --list` shows `prayer-jakim`; `prayer-pin` no
   longer writes `prayer_jakim.csv`.
5. `composer ci` passes (lint, cs, stan, changelog:check, test), including the
   golden and provenance tests.
6. Docs and changelog reflect 18° and `method-defaults-v2`.

## 6. Out of scope

- No change to `SINGAPORE`, `MUIS`, `BRUNEI`, `KEMENAG` or any non-JAKIM
  preset.
- No ihtiyat or Maghrib offset tuning.
- No change to the Astro engine or to runtime network behaviour.
- No new Composer dependency; runtime `require` stays `php`-only.

## 7. Amendment (2026-12-02): official reference points and reference-only golden

The original §2 decision 3 ("paste e-Solat values verbatim but empty cells that
disagree with our engine to the minute") was tested and rejected: at the town
coordinates only 15 of 384 published cells matched, producing 36 fully-empty
rows and a golden that did not actually contain e-Solat values.

Authoritative reference coordinates were then found in JAKIM's official PDF
`Penyelarasan Zon-Zon Waktu Solat Seluruh Malaysia`
(https://www.e-solat.gov.my/portalassets/files/Penyelarasan-Zon-Waktu-Solat.pdf).
Each zone is computed from its listed reference point, normally the westmost
town in the zone (e.g. SWK08 uses Sematan, 1°49′N 109°46′E = 1.8167/109.7667).
With those points, 122/378 cells match exactly and the residual is 0/−1 min for
fajr/dhuhr/asr/maghrib/isha, +1…+3 for syuruk and +4…+6 for dhuha (PRK02's
dhuha offset is +15 in e-Solat vs our +28). A further ~1-minute model residual
means exact cell-for-cell parity remains impossible, so the golden is now a
**reference-only official-table record with a tolerance drift gate**:

1. The generator's `$zones` map uses the PDF reference points:
   `WLY01`/`SGR01` Kg. Gedangsa 3.7333/101.3833; `JHR02` Kg. Sedenak
   1.7167/103.5333; `PNG01` Pantai Acheh 5.4167/100.2000; `PRK02` Kuala
   Kangsar 4.7667/100.9333; `PHG02` Cempaka 3.0833/102.7833; `KTN01` Rantau
   Panjang 6.0167/101.9833; `SWK08` Sematan 1.8167/109.7667.
2. Every published e-Solat value is written **verbatim** (converted MYT → UTC).
   There is no parity-driven emptying. Only three kinds of cell are empty:
   `sunrise` (not published; syuruk is the alias), `ishraq` (not published),
   and `dhuha` where e-Solat returns `00:00:00` (invalid source data, SWK08).
   Each gets a documented reason in `ALLOWED_EMPTY_CELLS`.
3. `PrayerGoldensTest::checkFile()` branches on rows whose `source` starts with
   `takwim:e-solat.gov.my@`: populated cells are checked with a ±5-minute
   tolerance gate (`assertLessThanOrEqual(300, abs(delta))`) instead of
   `Comparator::minutesEqual()`. All other files keep exact-minute parity.
   This is a drift guard: large future divergences still fail CI.
4. The task-4 golden (commit `61893de`, town coordinates, 36 empty rows) is
   superseded, not kept. Its large allow-list and fully-empty-row
   documentation are removed; only the three empty-cell categories above are
   allow-listed.
5. Acceptance criteria replace §5 items 2–4: golden has 48 rows with official
   PDF coordinates; every published cell holds the verbatim e-Solat minute;
   `PrayerGoldensTest` passes with the tolerance gate; no fully-empty JAKIM
   rows. Documentation notes the official PDF as the coordinate source.

### §7 clarification (2026-12-02): dhuha exclusion from the drift gate

JAKIM's dhuha offset is zone-specific (15–28 min after syuruk) while the engine
uses a fixed +28 min, so dhuha cannot be drift-gated against the engine. The
official dhuha value is still stored verbatim in every row; only the engine
comparison is skipped for that marker on JAKIM rows. The ±5-minute gate remains
in force for the other seven markers (observed maximum residual: 4 minutes).
