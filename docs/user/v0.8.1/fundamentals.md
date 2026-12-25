---
title: Astronomy Fundamentals
description: Plain-language, Al Falaq-specific definitions of the angles, time
  scales, geodesy and lunar concepts behind Moon sighting, Hijri conversion,
  Qibla and prayer times.
slug: v0.8.1/fundamentals
---

# Astronomy Fundamentals

This is the glossary you can read *before* the task guides. No astronomy
background is assumed: each entry says what a term means in plain words, what it
means in Al Falaq, where it appears in the API, what it is commonly confused
with, and where the underlying source is recorded. Terms are defined at first
use here, so you do not need another reference to read this page.

If you already know the domain, go straight to [Moon Sighting](../moon-sighting/),
[Hijri Converter](../hijri-converter/) or [Qibla Direction](../qibla/).

## Angles and the horizon

A full turn is 360 **degrees** (°). One **arcminute** (′) is 1/60 of a degree — an
angle, not a minute of time. Al Falaq measures crescent width in arcminutes and
uses arcminutes in some golden tolerances; lag, by contrast, is minutes of
*time*. See `CrescentGeometry::widthArcmin` and its `width_arcminutes` wire key
in [API Reference](../api-reference/#moon--crescent-geometry-and-criteria).

**Angular separation** is the angle between two directions in the sky. Al
Falaq's crescent pipeline uses the sun–moon separation, called **elongation**
or **ARCL**, from geocentric right-ascension/declination separation. See
[Moon Sighting](../moon-sighting/#the-vocabulary-first-what-are-we-measuring) and
[Citations](../citations/).

**Altitude** is how high a body stands above the horizon, in degrees. In
`CrescentGeometry`, moon altitude is **topocentric** (from the observer) while
sun altitude stays **geocentric**. Altitude is *not* ARCV: ARCV compares the two
bodies with each other, altitude compares one body with the horizon.

**Azimuth** is a direction around the horizon, measured clockwise from north;
the closely related **bearing** is the direction you travel toward a point.
Al Falaq stores a sun–moon azimuth difference (`deltaAzimuthDeg`) for crescent
geometry, and Qibla returns an *initial bearing* toward the Kaaba — not a
magnetic compass heading. See [Qibla Direction](../qibla/#compass-headings-need-your-declination).

The **horizon** is the apparent line where sky meets Earth. At sea level it sits
at eye level; from a hill it dips, so Al Falaq applies the standard dip
correction `−0.833° − 0.0293°·√h` (height in metres) to sunrise, sunset and
Maghrib. **Twilight** is the residual light after sunset or before sunrise;
prayer methods express Fajr and Isha as solar *depression angles* below the
horizon, not as measured brightness. See [Prayer Times](../prayer-times/) and
[Calculation Methods](../calculation-methods/).

**Sunrise** and **sunset** are upper-limb events: the moment the sun's upper
edge appears or dips below the horizon. The crescent geometry is evaluated at
**local sunset**, because that is when the observer looks. **Moonset** is the
analogous event for the moon, and **lag** is the signed number of minutes
between sunset and moonset: a positive lag leaves an observing window, a
negative lag means the moon set first. A moon that never sets is represented as
`null` lag and `null` age-at-moonset, not as a fabricated number. See
[Degenerate skies](../moon-sighting/#degenerate-skies).

> **Upper-limb vs centre convention.** Al Falaq's rise/set instants use the
> upper-limb convention with a depression angle, not the instant the body's
> centre crosses the horizon. Do not mix the two when comparing with an
> external ephemeris that reports centre crossings. The solar theory behind
> these instants is cited in [Citations](../citations/).

## Where positions are measured

**Geocentric** means measured from Earth's centre; **topocentric** means
measured from the observer's surface. Yallop reads geocentric ARCV, Odeh reads
topocentric ARCV (derived as `moonAltitude − sunAltitude`), and both MABIMS
criteria read topocentric moon altitude. The sun's altitude stays geocentric
throughout. These frames are not interchangeable: swapping them moves boundary
calls by arcminutes. See the frame note in
[Moon Sighting](../moon-sighting/#computing-it-geometry-first-criteria-second).

**Parallax** is the apparent shift in a nearby body's position when you view it
from the surface instead of Earth's centre. Al Falaq applies parallax to the
moon only — never to the sun — and uses it both to correct the moon's altitude
and to derive the crescent's semi-diameter. It is a geometric correction, not
atmospheric refraction.

**Mean** position is the smooth, averaged position; **apparent** position is
corrected for effects such as aberration and nutation (for example, apparent
solar longitude). The equation of time is the difference between apparent and
mean solar time. "Apparent" does not mean "topocentric": the two describe
different corrections. See [Citations](../citations/) for the Meeus chapters behind
these terms.

## The lunar month

**Conjunction** (astronomical **new moon**) is the instant the sun and moon share
ecliptic longitude. Al Falaq locates it as the hourly minimum of geocentric
ARCL over a 30-day window, with a 0.1-day reporting floor. **Lunar age** is the
number of hours since that conjunction at sunset; the 1992 MABIMS rule instead
uses **age at moonset**. See [Moon Sighting](../moon-sighting/) and
`Moon\Services\EphemerisConjunctionSearch` in [API Reference](../api-reference/#moon--crescent-geometry-and-criteria).

A **synodic month** is the roughly 29.53-day cycle between successive
conjunctions. The library does not assume a fixed month length for crescent
geometry: it searches the preceding 30 days. In prose you may see "previous
lunation" for a pre-conjunction evening whose age is reported near 29 days —
check the lag before trusting that branch.

**Elongation (ARCL)** is the sun–moon angular separation described above.
Below roughly 6–7° — the **Danjon limit** — there is not enough angle for
sunlight to paint a visible sliver, so the crescent is physically impossible.
Odeh enforces a strict 6.4° floor. MABIMS 1992 instead requires altitude ≥ 2°
with elongation ≥ 3°, or an alternative age-at-moonset branch (≥ 8 hours);
Neo-MABIMS 2021 requires altitude ≥ 3° **and** elongation ≥ 6.4°, with no age
branch. See [Citations](../citations/).

**ARCV (arc of vision)** is the vertical part of that separation — roughly how
far the moon stands above the sun. It is the workhorse of Yallop and Odeh, and
it is *not* the same quantity as altitude: Al Falaq stores geocentric ARCV
(`arcvGeoDeg`) and derives topocentric ARCV on demand.

**Crescent width** (arcminutes) and **illuminated fraction** are geometric
proxies for contrast against twilight. Width comes from the moon's semi-diameter
and `(1 − cos ARCL)`; illumination is `(1 − cos ARCL)/2`. They describe the
shape of the sliver, not the probability that somebody will see it. See the
full-geometry explanation in [Moon Sighting](../moon-sighting/).

## Time scales and models

A **Julian Day** is a continuous day count used by astronomers;
2000-01-01 00:00 UTC is Julian Day 2451544.5. Al Falaq uses it internally via
`SharedKernel\ValueObjects\JulianDay`; your inputs and outputs stay ordinary
UTC dates. See [Citations](../citations/) (Meeus, Ch. 7).

**UTC** is the civil clock scale; **TT** (Terrestrial Time) is the uniform time
scale used by ephemerides. **ΔT** is TT − UT1. Al Falaq anchors the sunset
instant in UTC, uses UT for sidereal time and TT for the ephemeris; merging them
biases altitudes by roughly 0.3°. The default ΔT provider is the Espenak
polynomial calibrated for 2005–2050 and reports out-of-range years as
extrapolated in metadata. See
[Calculation Metadata](../calculation-metadata/#δt-and-no-moonset) and
[Citations](../citations/).

An **ephemeris** is a model or table of positions over time. Al Falaq uses a
low-precision Meeus-based solar theory shared with prayer times and Meeus Ch. 47
lunar terms for crescent geometry; **solar theory** and **lunar theory** name
those two pieces. **Interpolation** estimates an event between computed samples
— for example, the transit and hour-angle refinement in Meeus Ch. 15.

> **What "Meeus-based" does and does not guarantee.** It means specific
> chapters and equations of Jean Meeus, *Astronomical Algorithms*, 2nd ed. were
> transcribed and pinned. It does not promise survey-grade ephemeris accuracy,
> nor does it make a result independently validated: see
> [Independent Validation](../validation/) for the distinction between pin parity,
> a published criterion and independent evidence.

## Earth shape and direction

A **geodesic** is the shortest path between two points on a surface; the
*inverse* geodesic problem asks for the initial bearing and distance between
two known points. On a sphere that shortest path follows a **great circle**
(the intersection of the sphere with a plane through its centre). The
**initial bearing** is the direction at the starting point — on long arcs it
differs from the direction at the destination.

Al Falaq ships two answers because it models the Earth two ways:

* a **sphere** with the IUGG mean radius 6371.0088 km, using Todhunter's
  spherical bearing formula and a haversine distance — the fast default;
* the **WGS84 ellipsoid**, wider at the equator than pole-to-pole, solved with
  Karney's inverse geodesic algorithm — the precise opt-in.

Across the golden city grid the two differ by at most about 0.25° in bearing
and about 26 km in distance. Neither is "wrong": they answer slightly different
geometric questions. Use the sphere to face a room correctly, the ellipsoid
when tenths of a degree matter. See [Qibla Direction](../qibla/) and
[Citations](../citations/).

Qibla bearings are measured from **true north**. A compass points at **magnetic
north**, which differs by a location- and date-dependent declination. Al Falaq
does not bundle a magnetic model: it reports `heading_reference: true_north`
and a null magnetic declination, and computes a compass heading only when you
supply the declination yourself. See
[Qibla Direction](../qibla/#compass-headings-need-your-declination).

## Observation, calculation and authority

Three different things are easy to collapse into one, so Al Falaq keeps them
apart:

| Concept | What it is | In Al Falaq |
| --- | --- | --- |
| **Computed visibility** | A criterion's verdict from geometry alone | Yallop, Odeh, MABIMS 1992 and Neo-MABIMS 2021 score the same `CrescentGeometry`; a verdict carries `visible`, `score` and `zone` |
| **Observation** | A person actually seeing (or not seeing) the crescent | Not modelled: weather, horizon obstructions, observer experience and optical aid are outside the library |
| **Authority decision** | A community's religious month-start announcement | Not derived from geometry; per-country MABIMS tables encode one national-proxy folding, and caller-supplied `OffsetStore` values carry official day corrections |

The metadata evaluation (`evaluateWithMetadata()` / `evaluateGeometryWithMetadata()`)
emits `crescent_criterion_is_not_observation` with status `decision_required`,
so a criterion verdict cannot be presented as a sighting. The plain
`evaluate()` / `evaluateGeometry()` methods return verdicts without that
warning or status.
The validation ledger likewise records no accepted independent observation
report for Moon and no published authority month-start table for Hijri — see
[Independent Validation](../validation/#honest-gaps). Computed dates can therefore
differ from announced dates by a day by design; that is a policy difference,
not a tolerance to widen.

The same distinction applies to sources. "Transcribed from a published
criterion" means the algorithm follows a named paper or committee rule.
"Behavioural parity" means the golden pins agree with the Python sibling —
regression protection, not independent evidence. "Independently validated" is
reserved for evidence authored outside that lineage; only the Qibla geodesy has
an accepted independent family today. See [Citations](../citations/) and
[Independent Validation](../validation/).

## Read next

* [Moon Sighting](../moon-sighting/) — the four criteria and worked examples
* [Hijri Converter](../hijri-converter/) — from crescent concepts to month-start tables
* [Qibla Direction](../qibla/) — the two geodesies in practice
* [Calculation Metadata](../calculation-metadata/) — provenance fields behind these terms
* [Citations](../citations/) — the books, papers and committees behind every model
