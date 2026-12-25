---
title: Moon Sighting
description: What crescent visibility means, who defined the four criteria and
  how each algorithm works, then how to compute them.
slug: v0.8.0/moon-sighting
---

# Moon Sighting

Whether the new crescent can be seen on a given evening is one of the oldest applied-astronomy questions. It opens Ramadan, ends it, and starts each Hijri month — and for over a thousand years, the answer came from someone standing on a hill at sunset, looking west. This page explains what that observer was judging, how four published criteria turned that judgement into arithmetic, and only then how to compute them with al-falaq.

If terms such as *elongation*, *ARCV*, *topocentric* or *ΔT* are new, read [Astronomy Fundamentals](../fundamentals/) first — it defines every concept here in Al Falaq's own terms, with links back to each API field.

Weather, optics, horizon obstructions, and religious rulings are deliberately out of scope: the library returns geometric scores, never verdicts on practice.

## Before you start

You do not need an astronomy background to use this page, but four ideas make every verdict below easier to read:

1. **The question is about one evening, at one place.** al-falaq computes the sky at *local sunset* for the coordinates you pass. There is no global "can the crescent be seen?" answer, because altitude, elongation and lag all depend on where the observer stands.
2. **Geometry comes first; criteria come second.** One `CrescentGeometry` describes that evening, then four independent criteria score it. Computing all four is cheap once the geometry exists, and storing the geometry lets you re-score it later.
3. **A criterion is not an observation.** It is a published rule applied to geometry. Weather, horizon obstructions, observer experience and optical aid are not modelled. `evaluateWithMetadata()` / `evaluateGeometryWithMetadata()` emit `crescent_criterion_is_not_observation` with `decision_required` status so a verdict cannot be presented as a sighting; the plain `evaluate()` / `evaluateGeometry()` return verdicts without that warning or status.
4. **A verdict is not a month-start decision.** Religious authorities fold in actual sighting reports and local rulings. The [Hijri Converter](../hijri-converter/) page explains how one national-proxy decision is encoded as a table.

See [Astronomy Fundamentals](../fundamentals/#observation-calculation-and-authority) for the full distinction between geometry, observation and authority.

## The vocabulary first: what are we measuring?

At sunset on the 29th of a Hijri month, the moon is a thin crescent low in the west — if it is there at all. Six quantities describe the scene, and every criterion below is built from them:

| Term | What it is, in plain words |
| --- | --- |
| **Sunset** | The moment the sun's upper edge dips below the horizon. Everything is evaluated here, because this is when the observer looks. |
| **Moon age** | Hours since conjunction (the astronomical new moon, when sun and moon share ecliptic longitude). A 10-hour-old moon is fundamentally harder to see than a 25-hour-old one. |
| **Altitude** | How high the moon stands above the horizon at sunset, in degrees. Higher means clearer of haze. |
| **ARCL (elongation)** | The angular separation between the sun and the moon — the length of the sky between them. Below about 6–7°, the crescent is physically impossible (the Danjon limit): there is not enough angle for sunlight to paint a visible sliver. |
| **ARCV (arc of vision)** | The vertical component of that separation — roughly, moon altitude minus sun altitude. This is the "how far above the sunset glow" number, and the workhorse of the Yallop and Odeh criteria. |
| **Lag** | Minutes between sunset and moonset. A moon that sets 10 minutes after the sun gives you a 10-minute window; one that sets *before* the sun gives you none. |
| **Width and illumination** | The crescent's thickness (arcminutes) and lit fraction — proxies for contrast against twilight. |

al-falaq bundles all of these into one immutable `CrescentGeometry` per evening. The criteria then score the same bundle differently — which is why you can compute the sky once and ask all four opinions. Full definitions, common confusions and source pointers are in [Astronomy Fundamentals](../fundamentals/) — see [angles and the horizon](../fundamentals/#angles-and-the-horizon) and [the lunar month](../fundamentals/#the-lunar-month).

## Why these four criteria?

They are **four parallel opinions, not one selectable calculation method**. Each was authored by a different community, for a different purpose, and each answers the same geometry with a different rule:

| Criterion | Origin | What it was for |
| --- | --- | --- |
| Yallop (1997) | HM Nautical Almanac Office, UK | The first widely adopted rule fitted to a catalogue of real positive *and* negative sighting reports |
| Odeh (2006) | Islamic Crescents' Observation Project | A re-fit of the same idea to a newer, Middle East-heavy dataset, in a different reference frame |
| MABIMS 1992 | Brunei–Indonesia–Malaysia–Singapore religious-ministers forum | A deliberately simple regional threshold rule that governed official calendars for ~30 years |
| Neo-MABIMS 2021 | The same forum, after reviewing accumulated sightings | A tightened regional rule replacing thresholds that admitted evenings nobody actually saw |

Yallop and Odeh are fitted curves; the two MABIMS rules are committee thresholds. They are not successive versions of one algorithm and there is no "best" one to select — the library reports all four so a caller can see where they agree and where they diverge. The sources are recorded in [Citations](../citations/).

## Yallop (1997): the astronomer who catalogued sightings

**Who and when.** Bernard Yallop was an astronomer at HM Nautical Almanac Office in the United Kingdom. In 1997 he published *"A Method for Predicting the First Sighting of the New Crescent Moon"* (NAO Technical Note No. 69) — the first widely adopted criterion built by fitting mathematics to a large catalogue of real sighting reports, both positive and negative, rather than reasoning from optics alone.

**The idea.** Yallop asked: given the moon's width (which encodes age, distance, and illumination in one number) and the geocentric arc of vision, can we draw boundary curves separating evenings when people *did* see the crescent from evenings when they *did not*? His answer is a single number, `q`:

```
limit  = -0.1018·w³ + 0.7319·w² − 6.3226·w + 11.8371   (w = crescent width, arcmin)
q      = (ARCV_geocentric − limit) / 10
```

The cubic `limit` is the best-time curve — the ARCV at which a crescent of width `w` sits exactly on the edge of visibility. Dividing the surplus by 10 normalises it into zones:

| Zone | `q` range | Meaning |
| --- | --- | --- |
| A | > 0.216 | Easily visible with the naked eye |
| B | > −0.014 | Visible under perfect conditions |
| C | > −0.160 | May need optical aid to find, then visible naked-eye |
| D | > −0.232 | Visible with binoculars or telescope only |
| E | > −0.293 | Not visible, even with optical aid (but above the physical limit) |
| F | ≤ −0.293 | Not visible — below the physical possibility curve |

al-falaq counts zones A–D as `visible: true` and E–F as `false` (a PHP convention; Yallop's paper returns only the letter). Two deliberate quirks are transcribed faithfully: the criterion takes **geocentric** ARCV (measured from Earth's centre, not the observer's surface), and it is evaluated **at sunset** even though the crescent keeps improving for minutes afterward — so Yallop understates visibility by design. A Makkah `E` on a very young evening is conservative, not a bug.

## Odeh (2006): the engineer who re-fitted the data

**Who and when.** Mohammad Odeh ( ICOP — the Islamic Crescents' Observation Project, which he founded) published his criterion in 2006 after collecting one of the largest modern sighting datasets, with heavy coverage from the Middle East. Where Yallop fitted one global curve, Odeh re-fitted the boundary as a function of the same width polynomial but calibrated the zone thresholds against newer reports and separated the Danjon floor explicitly.

**The idea and the algorithm.** The structure mirrors Yallop's, with two differences that matter:

```
limit = -0.1018·w³ + 0.7319·w² − 6.3226·w + 7.1651
V     = ARCV_topocentric − limit
```

First, Odeh takes **topocentric** ARCV (measured from the observer, parallax-corrected) where Yallop takes geocentric — swapping them moves boundary calls by arcminutes, so the frame discipline is load-bearing. Second, the Danjon limit is enforced as a hard floor: any evening with `ARCL < 6.4°` is class D regardless of `V`. Above the floor, classes run `A (V ≥ 5.65)`, `B (V ≥ 2.0)`, `C (V ≥ −0.96)`, else `D`; anything but D counts as visible. The constant differs (`+7.1651` vs Yallop's `+11.8371`) because the two authors fitted different datasets to different frames — they are cousins, not duplicates.

## MABIMS 1992 and Neo-MABIMS 2021: the committee criteria

**Who and when.** MABIMS is the informal ministerial forum of Brunei, Indonesia, Malaysia, and Singapore (Menteri Agama Brunei, Indonesia, Malaysia, Singapura). In **1992** its scholars agreed the first regional rule: the crescent counts as seen when the moon stands at least 2° high with at least 3° elongation, *or* the moon is at least 8 hours old at moonset. For nearly thirty years this Labuan rule governed official calendars across the region. In **2021**, after reviewing accumulated sighting records (notably that 2°/3° admitted evenings nobody ever actually saw), the forum adopted the stricter **Neo-MABIMS** rule: altitude ≥ 3° **and** elongation ≥ 6.4°, with the age branch dropped.

**The algorithms, plainly.** These are threshold rules, not fitted curves — deliberately simple enough for a committee to apply from tables:

* **1992:** visible if `(altitude ≥ 2° AND elongation ≥ 3°) OR (age at moonset ≥ 8 h)`. Note *altitude*, never ARCV — the committee judged height above the horizon, not height above the sun. And note *age at moonset*, not at sunset: an old moon that lingers counts even if it was low at sunset.
* **2021:** visible if `(altitude ≥ 3° AND elongation ≥ 6.4°)` — both must hold, no age fallback. The 6.4° elongation floor matches the Danjon physics; the 3° altitude floor clears the horizon haze that produced false positives under the old 2°.

al-falaq transcribes both exactly (`>=` on every threshold), with the 1992 evaluator owning the no-moonset window: when the moon never sets, age-at-moonset is null and the verdict falls back to the altitude/elongation branch alone.

## The four criteria side by side

| Criterion | Geometry it reads | `score` | `zone` labels | Primary reference |
| --- | --- | --- | --- | --- |
| Yallop | `arcvGeoDeg` (geocentric ARCV) and `widthArcmin` | `q`, the surplus over the best-time curve divided by 10 | `A`–`F`; zones A–D count as `visible: true` | Yallop (1997), NAO Technical Note No. 69 |
| Odeh | `elongationDeg` (Danjon floor), `widthArcmin`, and topocentric ARCV derived as `moonAltitude − sunAltitude` | `V`, the surplus over Odeh's fitted curve | `A`–`D`; only D counts as `visible: false` | Odeh (2006), ICOP criterion |
| MABIMS 1992 | `moonAltitude`, `elongationDeg`, `ageAtMoonsetHours` | elongation in degrees | `visible` / `not-visible` | MABIMS 1992 (Labuan rule) |
| Neo-MABIMS 2021 | `moonAltitude`, `elongationDeg` | elongation in degrees | `visible` / `not-visible` | Neo-MABIMS 2021 |

Yallop's zone boundaries are strict `>`; Odeh's classes and both MABIMS gates are inclusive `>=` — that is faithfully transcribed, not a rounding inconsistency. Odeh's Danjon floor is strict below 6.4°, so an elongation of exactly 6.4° escapes the floor. See [Citations](../citations/) for the papers and [API Reference](../api-reference/#moon--crescent-geometry-and-criteria) for the evaluator classes.

## Why the verdicts differ: worked examples

On the Ramadan-eve evening **2025-02-28 in Kuala Lumpur** (3.1390, 101.6869), the geometry is elongation 6.1740°, topocentric moon altitude 4.2545°, geocentric ARCV 6.0880°, width 0.0953 arcmin, lag 0.4121 h, moon age 0.4167 d and age-at-moonset 0.4338 d. The four criteria disagree for specific, checkable reasons:

| Criterion | Verdict | Why |
| --- | --- | --- |
| Yallop | `F`, `q = −0.5153`, not visible | The crescent width is tiny, so the fitted best-time curve lies far above the measured geocentric ARCV — below the physical possibility curve |
| Odeh | `D`, `V = −1.4821`, not visible | Elongation 6.1740° is just below the strict 6.4° Danjon floor, so the verdict is D regardless of `V` |
| MABIMS 1992 | `visible`, score 6.1740° | Altitude ≥ 2° and elongation ≥ 3° both hold, so the OR-gate passes — the old rule is deliberately more permissive |
| Neo-MABIMS 2021 | `not-visible`, score 6.1740° | Altitude ≥ 3° holds but elongation ≥ 6.4° fails, so the AND-gate fails |

The same evening in **Makkah** (21.4225, 39.8262) scores Yallop `E` (`q = −0.2391`), Odeh `C` (`V = 1.2830`), and `visible` under both MABIMS rules — the moon is higher (6.5258°) and more elongated (8.3559°). The Ramadan-eve pin is often written as the tuple `(F, D, false, true)` for KL and `(E, C, true, true)` for Makkah, in the order *Yallop zone, Odeh class, Neo-MABIMS, MABIMS 1992*; the associative array is keyed `yallop`, `odeh`, `mabims1992`, `neomabims2021`. On the eclipse-day new moon **2025-03-29**, both cities are invisible under all four criteria.

The numeric vectors above come from the pinned crescent-evening golden
(Meeus, *Astronomical Algorithms*, 2nd ed., Ch. 47; Python pin
`a7baa8b202790d3bc84c47a610ac763be6c0b7e7`, evening 2025-02-28) — see
[Citations](../citations/). They are regression pins, not independent
observational evidence — see [Independent Validation](../validation/#honest-gaps).

## Computing it: geometry first, criteria second

With the concepts in place, the code reads naturally. The service works in two phases — run the sky once, score it four ways:

```php
use AlFalaq\AlFalaq\Moon\Services\CrescentCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;

$calculator = CrescentCalculator::default();
$coords = Coordinates::fromDegrees(3.1390, 101.6869);
$date = CivilDate::fromYmd(2025, 2, 28); // Ramadan-eve young crescent

// Phase 1: the sky at sunset (Meeus ch. 47 lunar theory, ~1.4k ephemeris
// evaluations: hourly conjunction search, solar/lunar positions, sidereal
// time, parallax-corrected topocentric moon, analytic moonset and lag).
$geometry = $calculator->atSunset($coords, $date);

// Phase 2: four criteria score that one geometry bundle (pure polynomials,
// no further astronomy — safe to store and re-score later).
$verdicts = $calculator->evaluateGeometry($geometry);

// Or both at once:
$verdicts = $calculator->evaluate($coords, $date);
$verdicts['yallop']->visible; // bool (zones A–D)
$verdicts['yallop']->zone;    // 'A'..'F'
$verdicts['odeh']->zone;      // 'A'..'D'
$verdicts['mabims1992']->visible;
$verdicts['neomabims2021']->visible;
```

Frame discipline worth knowing (deliberate guards, not bugs): Yallop reads geocentric ARCV, Odeh reads topocentric ARCV, MABIMS reads altitude — never interchange them. The sun's altitude stays geocentric throughout (the reference applies parallax to the moon only). Sidereal time uses the UTC instant while the ephemeris uses TT (~70 s Delta-T apart; merging them biases altitudes by ~0.3°).

On the Ramadan-eve test evening (2025-02-28), Kuala Lumpur scores `(F, D, false, true)` and Makkah `(E, C, true, true)` — mixed verdicts that exercise every branch, pinned in the goldens. On the eclipse-day new moon (2025-03-29), both cities are invisible everywhere.

## Degenerate skies

* **Polar night with no sunset** (Tromsø, 2025-01-01): there is no sunset to evaluate at, so `atSunset()` raises `AstronomicalException`.
* **Sunset with no moonset** (circumpolar moon): the geometry is finite with `lag` and `ageAtMoonset` both null. Pass it through `evaluateGeometry()` unchanged — the null window resolves inside the 1992 evaluator's altitude/elongation-only fallback. No caller-side special-casing.
* **Eclipse-day ages** hit the 0.1-day floor; pre-conjunction evenings read ~29 days (the previous lunation) and can spuriously pass the 1992 age branch — check `lag` first.

## A note on what scores are not

A `visible: true` from Yallop does not declare Ramadan open, and a `false` does not declare it closed. Actual month starts fold in weather, observer experience, horizon quality, and the local authority's ruling — and the per-country MABIMS tables in [Hijri Converter](../hijri-converter/) already encode how one such folding is done at national-proxy level. Use crescent scores as *evidence for* a decision process, never as the decision.

The `score` field is also **not comparable across criteria**. Yallop exposes `q` (normalised by a factor of 10), Odeh exposes `V` (a raw surplus in degrees over its own fitted curve), and both MABIMS evaluators expose elongation in degrees. MABIMS does not have a separate "exposure" value: its score is the same elongation it tests against the threshold. A larger `q` than `V` says nothing about which criterion is more confident; compare the `visible` booleans and read each criterion on its own scale.

## Rich Moon outputs

Four additional services expose the underlying astronomy and caller evidence
directly: `TopocentricPositionCalculator` (`SkyPosition`, the moon's apparent
altitude and azimuth at one UTC instant), `MoonsetDiagnosticsCalculator`
(`MoonsetDiagnostics`, the moonset instant for a date and observer),
`SeriesCalculator` (`MoonSeries` of `IlluminationSample` points at a chosen
whole-minute cadence), and `ConjunctionCalculator` (`ConjunctionEvent`, the
youngest sun–moon conjunction in a UTC window). A fifth payload,
`ObservationReport`, records caller-supplied sighting evidence (`source`,
`observed_at_utc`, `location`, `criterion_id`).

These are **geometric and evidence payloads, not a universal visibility flag or
an authority announcement**. Each states its own reference frame, time scale,
assumptions and null behavior in its payload; none adds a `visible` decision or
declares a month start. `ObservationReport` records what a caller reported and
under which criterion it was interpreted — nothing more. Degenerate cases such
as a circumpolar moon with no moonset or a window with no conjunction use
documented null fields (`undefined_no_moonset`, `no_conjunction_in_window`)
rather than a new status; polar night with no sunset still raises
`AstronomicalException` for sunset-based crescent evaluation. No new warning
code or status meaning is added. For opt-in provenance on the sunset geometry and
criteria, see [Calculation Metadata](../calculation-metadata/#crescent-geometry).

## See also

* [Calculation Metadata](../calculation-metadata/#crescent-geometry) — opt-in provenance for geometry and verdicts
* [Hijri Converter](../hijri-converter/) — how Neo-MABIMS becomes month-start tables
* [Errors](../errors/) — `AstronomicalException` when there is no sunset
* [Citations](../citations/) — Yallop (1997), Odeh (2006), MABIMS 1992 / 2021, Meeus ch. 47
