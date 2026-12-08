# Accuracy and Supported Date Range

Vittix Panchang uses a highly optimized pure-PHP astronomical engine designed for standard astrological and calendrical computations.

## Supported Date Range

**The officially supported and tested date range is 1900–2100 AD.**

Calculations outside this range will still execute without throwing errors, but the precision degrades exponentially.

### Why 1900–2100?

1. **Delta T Approximations**: The time difference between Terrestrial Time (TT) and Universal Time (UT) is known as Delta T (ΔT). This engine uses the standard polynomial approximations from Espenak and Meeus for the 20th and 21st centuries. For dates outside this range (especially historical dates before 1600 AD), these polynomials diverge from historical eclipse records.

2. **Orbital Perturbations**: A high-precision engine (like VSOP87 or JPL DE431) evaluates thousands of periodic terms for planetary orbits. For extreme speed in pure PHP, this engine evaluates a truncated series of periodic terms (usually those > 0.0001 degrees) and assumes linear/quadratic changes to orbital elements. These truncated terms are highly accurate near J2000.0 but drift over millennia.

3. **Nutation & Precession**: The IAU nutation models and precession matrices used here are linearized around J2000.0.

## Expected Precision (1900–2100)

Within the supported range, the engine provides the following precision compared to JPL DE-based Swiss Ephemeris:

| Calculation | Typical Error | Max Error | Implication for Panchang |
|-------------|---------------|-----------|--------------------------|
| Sun Longitude | ≈ 1" mean (< 0.0003°) | 5" (0.0014°) | ≈ 2–3 s drift in Sankranti; error beyond ~2050 is dominated by the ΔT model |
| Moon Longitude | ≈ 2" mean (< 0.001°) | 11" (0.003°) to 2025; ≈ 15" to 2100 | ≈ 4–20 s drift in Tithi boundaries; beyond ~2040 dominated by the ΔT forecast (0.55" per second) |
| Lunar Node (Rahu/Ketu) | < 0.001° | 0.002° | Negligible |
| Planets (Mercury-Saturn) | < 0.005° | 0.02° | Negligible for house placements, slight drift in exact aspect timings |
| Ayanamsha (Lahiri) | ≈ 0.1" | 0.24" | Matches Swiss SIDM_LAHIRI mean ayanamsha (Raman/KP follow their own polynomials) |
| Ascendant (Lagna) | < 0.01° | 0.02° | < 30 seconds in Lagna degree |
| Sunrise/Sunset | < 10 seconds | 30 seconds | Includes refraction & dip correction |

### Near-Boundary Warnings

Panchang limbs (Tithi, Nakshatra, etc.) are discrete periods. Because there is a very small computational variance (e.g. ±10 seconds for a Tithi end time), if a limb ends exactly at sunrise (within a few seconds), the engine might flip the *active* limb for that day.

The engine detects this automatically and sets the `accuracy->nearBoundary` flag to `true` when a transition happens within **2 minutes of sunrise**, warning you that the calculated result is sensitive to minute computational differences or location coordinate precision.

### Horizon Dip and Elevation

Sunrise and Sunset calculations incorporate standard atmospheric refraction and horizon dip based on observer elevation.

- Standard altitude `h₀ = -0.8333°` (refraction 34' + solar semi-diameter 16')
- Dip correction `= 1.92 × √(elevation in meters)` arcminutes

This ensures accuracy for mountainous locations where sunrise occurs earlier than at sea level.

## AccuracyInfo Object

Every `PanchangDay` and `PanchangResult` includes an `AccuracyInfo` object:

```php
$day->accuracy->nearBoundary;                    // bool
$day->accuracy->estimatedAngularErrorDegrees;    // float
$day->accuracy->estimatedTimeErrorSeconds;       // float
```

| Property | Description |
|----------|-------------|
| `nearBoundary` | `true` if any limb transition within 2 minutes of sunrise |
| `estimatedAngularErrorDegrees` | Estimated max positional error in degrees |
| `estimatedTimeErrorSeconds` | Estimated max timing error for limb boundaries |

## Architecture & Accuracy Features

- **Planetary positions**: Truncated VSOP87 series (Mercury-Saturn), ELP2000-82 (Moon); the Sun is the VSOP87 Earth series turned through 180° (FK5 correction, nutation and aberration applied)
- **Nutation**: IAU 1980 63-term series
- **Obliquity**: Mean + true obliquity with nutation
- **Sidereal time**: IAU 2000/2006 polynomials (J2000.0)
- **Ayanamsha**: Configurable (Lahiri, Raman, Krishnamurti) with true ayanamsha = mean + Δψ
- **Ascendant**: Meeus formulas with nutation/obliquity
- **Lunar nodes**: Mean nodes from the Ω term plus nutation in longitude (true equinox of date, as Swiss Ephemeris reports them)
- **Root finding**: Bracketed secant refinement with forced-bisection safeguard, fractional-JD precision,
  0.5-second tolerance; throws `TransitionSearchException` on non-convergence (never returns an
  unrefined bound)
- **Time scale**: TT = UT + ΔT (Espenak/Meeus polynomials to 2005, observed annual values 2005–2026, then a forecast anchored on the 2026 observation; each second of ΔT error moves the Moon ≈0.55″, so dates after ~2040 carry ΔT-forecast uncertainty)

## Comparison with Other Engines

| Feature | Vittix Panchang | Swiss Ephemeris (sweph) | JPL DE431 |
|---------|-----------------|-------------------------|-----------|
| Language | Pure PHP 8.2+ | C library + PHP ext | C/Fortran |
| Extensions | None required | `sweph` PHP extension | Native |
| Speed | ~5-10ms (warm) | ~1-5ms | ~10-50ms |
| Precision (1900-2100) | < 0.01° | < 0.001° | < 0.0001° |
| Date range | 1900-2100 (official) | 3000 BC - 3000 AD | 1550-2650 AD |
| Dependencies | PSR-16 cache (opt) | Swiss Ephemeris files | JPL kernels |

## When to Use What

**Use Vittix Panchang when:**
- Building PHP/Laravel applications
- Need pure PHP with no extensions
- Date range 1900-2100
- Sub-arcminute accuracy sufficient
- Want zero-config deployment

**Consider Swiss Ephemeris when:**
- Need arcsecond precision
- Historical dates before 1600 AD
- Already have C extension capability
- Building high-precision professional software

## Verification

The test suite includes regression snapshots against known reference data. Run tests to verify accuracy:

```bash
composer test
```

Key test categories:
- Planetary position regression tests
- Panchang limb boundary tests
- Sunrise/sunset accuracy tests
- Ayanamsha verification tests
- Festival date verification tests

## Validation (Swiss Ephemeris harness)

The tables above are estimates. This repository also ships a measurement
harness that compares the engine against a trusted reference — **Swiss
Ephemeris** (through `pyswisseph`) — and reports the real, measured errors.
Where measured results differ from the estimates above, trust the measured
report ([docs/accuracy-report.md](accuracy-report.md)).

### What is compared

| Dataset | Reference (Swiss Ephemeris) | Engine output | Units |
|---|---|---|---|
| 2000 random instants, 1950–2100 | apparent tropical longitude, Lahiri sidereal longitude, ayanamsha for Sun, Moon, Mercury–Saturn, mean Rahu | `tropicalLongitude()`, `siderealLongitude()`, `ayanamsa()` | arcsec, shortest-angle signed difference |
| 300 start instants × 4 limbs | next end of current tithi / nakshatra / yoga / karana, found by sub-second root finding on Swiss longitudes | `TransitionFinder::findTithiEnd()` etc. | seconds |
| 10 cities × 60 dates (2000–2050) | `swe.rise_trans` in two conventions: (i) upper limb + standard refraction, (ii) disc centre, no refraction | `solarEvents()`, `lunarEvents()` | seconds |

Reference details: pyswisseph 2.10.03, **Moshier ephemeris** by default (no
data files needed; `--ephemeris swiss` switches to the Swiss Ephemeris
`.se1` files if they are installed), ayanamsha `SE_SIDM_LAHIRI`, and a fixed
seed (20260929) so runs are reproducible.

### Regenerate the reference fixtures

```bash
pip install -r tools/reference/requirements-dev.txt
python tools/reference/generate_fixtures.py            # full set, Moshier
python tools/reference/generate_fixtures.py --quick    # tiny set for pipeline checks
python tools/reference/generate_fixtures.py --ephemeris swiss --ephe-path /path/to/ephe
```

Fixtures are written to `tests/fixtures/reference/*.json` with a metadata
header (swisseph version, ephemeris, ayanamsha, seed, generation date).
The accuracy tests skip cleanly when the fixtures are absent.

### Run the tests

```bash
composer accuracy     # the accuracy group only (tagged #[Group('accuracy')])
composer test         # default suite; excludes the accuracy group for speed
```

Tolerances live in `tests/Accuracy/Tolerances.php`: each asserted constant is
calibrated to the current measured worst case (documented in its comment),
with the tighter goal kept next to it as `*_TARGET_*`. Tighten the constants
as the engine improves.

### Run the report

```bash
composer accuracy:report             # writes docs/accuracy-report.md and prints it
composer accuracy:report -- --json   # machine-readable summary on stdout
php tools/accuracy_report.php --no-write   # print only, do not update the file
```

The report is stamped with the generation date and the current git commit.

### How to read the report

- **Longitudes** — errors in arcseconds (magnitudes; signed values only in
  the worst-case lists). `sidereal ≈ tropical − ayanamsha`, so a constant
  ayanamsha offset appears in both columns.
- **Transitions** — errors in seconds. Comparisons above
  `Tolerances::TRANSITION_ANOMALY_SECONDS` are counted as anomalies and
  classified via the pointing/residual decomposition: *pointing* = engine's
  own boundary vs the reference (longitude error), *residual* = engine's
  returned time vs its own boundary (refinement/solver effect).
- **Events** — errors in seconds for events matched within ±2 minutes;
  `missed` = engine returned null where the reference has an event;
  `off-window` = engine time is closer to a neighbouring day's event
  (selection difference).
- Each section ends with the worst cases **including their inputs** (UTC
  instants / cities / dates) so they can be reproduced by hand.

The harness only measures: it never modifies `src/`. Bugs and convention
mismatches it finds are reported in its output rather than silently patched.

### Lahiri ayanamsha: comparison against Swiss Ephemeris and the IAE (report only)

The engine's `LahiriAyanamsha` is a cubic polynomial
(23.8537491° + 1.396971°T + 0.000308°T² + 0.000002°T³ at J2000.0, T in
Julian centuries). This note compares it with the Swiss Ephemeris
`SIDM_LAHIRI` implementation and with the value published by the
**Indian Astronomical Ephemeris (IAE)**. The engine constant was
**deliberately not changed** in this review.

| Epoch (12h UT) | Vittix (this engine) | Swiss `SIDM_LAHIRI` mean | Swiss `SIDM_LAHIRI` true | IAE published value |
|---|---|---|---|---|
| 2000-01-01 | 23.853749° = 23°51′13.50″ | 23.857092° = 23°51′25.53″ | 23.853222° = 23°51′11.60″ | ≈ 23°51′25.5″ |
| 2024-01-01 | 24.189040° = 24°11′20.54″ | 24.192363° = 24°11′32.51″ | 24.190871° = 24°11′27.13″ | — |

- **Mean vs true.** The Swiss *mean* value is the geometric ayanamsha;
  the *true* value adds the nutation in longitude (Δψ) and is what
  `SEFLG_SIDEREAL` actually subtracts from apparent tropical longitudes.
  The IAE value commonly quoted for 2000.0 (23°51′25.5″; standard
  interpolation 23°51′25.5″ + 50.29″·(Y−2000)) corresponds to the Swiss
  **mean** ayanamsha (agreement ≈ 0.03″). Indian national ephemerides refer
  their sidereal (nirayana) positions to the *true* equinox, i.e. they
  reduce with the true ayanamsha — the same convention Swiss Ephemeris
  implements.
- **Our engine.** The polynomial has no nutation term, so it behaves like a
  *mean-style* ayanamsha, but its J2000.0 constant sits **≈ 12″ below** the
  IAE/Swiss mean value (measured: −12.04″ at 2000.0, −11.96″ at 2024.0, and
  effectively constant over 1950–2100). This offset propagates into every
  sidereal longitude; relative to Swiss sidereal output there is an
  additional Δψ-sized oscillation of up to ±17″ because our sidereal
  reduction does not remove nutation the way Swiss does.
- **Recommendation.** Follow the IAE/Swiss convention: (1) align the
  polynomial constant with the IAE mean value (or adopt the official IAE
  series/precession rate); and (2) treat the returned ayanamsha as the
  *mean* ayanamsha and subtract it together with Δψ from apparent tropical
  longitudes when producing sidereal output — matching how `SEFLG_SIDEREAL`
  and the Indian ephemeris reduce nirayana coordinates.

The measured effect of the current offset is visible in the sidereal
columns of the generated report ([docs/accuracy-report.md](accuracy-report.md)),
which absorb the constant offset plus the nutation term.

> **If the constant is ever changed, treat it as a versioned change:** it
> shifts every sidereal output, so regenerate the fixtures
> (`python tools/reference/generate_fixtures.py`) in the same commit and
> re-run `composer accuracy` / `composer accuracy:report`.

### Known comparator differences (engine vs Swiss Ephemeris)

Two differences between the engine and the reference are *policy/convention*
choices, not ephemeris errors, and they explain the largest late-century or
high-latitude residuals:

1. **ΔT model for future dates.** From 2026 the engine uses a forecast
   anchored on the observed 2026 value and fitted to Swiss Ephemeris's
   prediction (`DeltaT::forecast()`); before the fit the Espenak–Meeus
   polynomials ran ≈ +18 s above Swiss by 2050 and ≈ +110 s by 2100. ΔT beyond
   ~2040 is a forecast and genuinely uncertain: each second moves the Moon
   ≈ 0.55″, so the late-century Moon residual (≈ 11″ max) is dominated by it.
   Compare with ΔT matched when the question is “is the ephemeris right”, and
   as-shipped when the question is “do the two implementations agree”.
2. **Sunrise/sunset horizon altitude.** Swiss Ephemeris `rise_trans` (default
   pressure 1013.25 mbar, 15 °C) places the upper-limb event at a geocentric
   Sun-centre altitude of −0.8764° on average (refraction ≈ 36.7′ + semi-diameter
   ≈ 16.0′ − parallax 0.15′); the engine uses the standard h₀ = −0.8333°
   (34′ + 16′) used by USNO/NOAA and by Drik Panchang (on 2026-12-08 for New
   Delhi, sea level, Drik shows 07:01/17:24 and the engine 07:01:23/17:24:17;
   with the observer's 212 m elevation applied it would be 06:59). The 2.6′
   difference moves sunrise later and sunset earlier by a near-constant
   12.8 s (≈ 19 s at London, where the Sun crosses the horizon more
   obliquely). It is a convention, not an ephemeris error: the same Swiss
   comparison with disc-centre/no-refraction shows the engine's geometry
   agrees to the 0.15′ solar parallax.
3. **Horizon conventions at extreme grazing latitudes.** Near the polar edge
   (e.g. Svalbard) moonrise/moonset can be a graze of minutes; the engine's
   geocentric h₀ = 0.7275·π − 34′ and Swiss `rise_trans` (topocentric) can
   then disagree on whether a brief event exists at all, and matching events
   can differ by minutes (rate → 0 amplifies any model difference). This only
   affects razor-edge cases; for all test cities the conventions agree to
   ≤ 48 s (see §3.5 of the report).
### Drik Panchang compatibility (`AyanamshaSystem::LahiriDrik`)

The default `AyanamshaSystem::Lahiri` matches Swiss Ephemeris (`SIDM_LAHIRI`)
to ≈0.1″. Drik Panchang (drikpanchang.com) does not: its 2024 Sankranti
moments for New Delhi are ≈10 minutes later than Swiss-matching Lahiri (e.g.
Mesha Sankranti 21:15 vs 21:04 IST). Fitting the published 2024 moments (11) and 2000 moments (12)
shows Drik subtracts a nutation-free ayanamsha ≈20.7″ larger than the
Swiss-anchored mean Lahiri (residual sd 0.95″, i.e. within Drik's one-minute
rounding).

`AyanamshaSystem::LahiriDrik` reproduces that: all 11 2024 Sankranti moments
agree with Drik to ≤ 40 s, and the 12 moments each of 2000, 2012 and 2030 to ≤ 46 s (`DrikSankrantiTest`). Notes:

- It affects only quantities that depend on sidereal longitudes — Sankranti,
  solar months, nakshatra and yoga end times (≈ 45 s). Tithi and karana
  (Moon − Sun elongation) are identical.
- The offset is 20.66″ in 2024 and ≈23.6″ in 2000, so it is modelled as
  20.66″ − 12.05″ per century × (t − 2024). Drik's precession rate is
  undocumented and two epochs are fitted; 2012 and 2030 (not used in the fit) are predicted to within 1.8″, so expect extra error outside
  ≈ 2000–2030.
- Use plain `Lahiri` when the goal is astronomical correctness against Swiss
  Ephemeris, `LahiriDrik` when the goal is agreement with Drik's published
  tables.
