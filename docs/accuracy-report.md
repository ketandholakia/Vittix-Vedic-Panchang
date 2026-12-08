# Panchang accuracy report

- **Generated:** 2026-12-08 04:14:51 UTC
- **Git commit:** `b55d06b`
- **Reference:** Swiss Ephemeris 2.10.03 (moshier ephemeris), Lahiri ayanamsha (SIDM_LAHIRI)
- **Fixtures:** seed 20260929, generated 2026-09-29T15:44:32Z
- **Engine under test:** Vittix Panchang, pure-PHP Lahiri engine (EngineFactory::createPurePhpEngine)

Errors are signed (engine − reference) with shortest-angle wraparound;
summary statistics use magnitudes (|error|). Longitudes in arcseconds, times in seconds.

## 1. Body longitudes

Dataset: 2000 random UTC instants, 1950–2100.

### 1.1 Overall

| Dataset | N | mean | RMS | median | p95 | max |
|---|---|---|---|---|---|---|
| tropical longitude | 16000 | 0.50 | 1.03 | 0.22 | 2.32 | 11.49 |
| sidereal longitude | 16000 | 0.48 | 1.03 | 0.21 | 2.35 | 11.43 |

Ayanamsha (engine vs Swiss):

| Variant | N | mean | RMS | max |
|---|---|---|---|---|
| ayanamsha_mean | 2000 | 0.12 | 0.13 | 0.24 |
| ayanamsha_true | 2000 | 0.12 | 0.13 | 0.24 |

### 1.2 Per body

| Body | tropical mean | tropical max | sidereal mean | sidereal max |
|---|---|---|---|---|
| sun | 0.11 | 0.39 | 0.06 | 0.27 |
| moon | 2.22 | 11.49 | 2.24 | 11.43 |
| mercury | 0.28 | 1.01 | 0.27 | 0.81 |
| venus | 0.27 | 1.75 | 0.26 | 1.66 |
| mars | 0.24 | 0.91 | 0.24 | 1.05 |
| jupiter | 0.37 | 1.61 | 0.33 | 1.41 |
| saturn | 0.40 | 1.06 | 0.39 | 1.00 |
| rahu_mean | 0.08 | 0.20 | 0.04 | 0.11 |

### 1.3 By decade (tropical, all bodies)

| Decade | N | mean | p95 | max |
|---|---|---|---|---|
| 1950s | 1152 | 0.42 | 2.08 | 6.09 |
| 1960s | 1056 | 0.48 | 2.54 | 7.81 |
| 1970s | 1080 | 0.41 | 1.91 | 10.10 |
| 1980s | 1024 | 0.46 | 2.53 | 7.56 |
| 1990s | 1080 | 0.48 | 2.93 | 8.83 |
| 2000s | 1032 | 0.49 | 2.69 | 11.49 |
| 2010s | 984 | 0.45 | 1.97 | 9.87 |
| 2020s | 1088 | 0.47 | 2.27 | 7.89 |
| 2030s | 1104 | 0.48 | 2.46 | 7.99 |
| 2040s | 1048 | 0.56 | 2.73 | 8.27 |
| 2050s | 1144 | 0.50 | 1.75 | 8.76 |
| 2060s | 912 | 0.53 | 2.54 | 8.57 |
| 2070s | 1168 | 0.60 | 2.54 | 8.82 |
| 2080s | 976 | 0.56 | 2.52 | 8.33 |
| 2090s | 1048 | 0.57 | 2.32 | 7.41 |
| 2100s | 104 | 0.53 | 1.86 | 5.94 |

### 1.4 Worst 5 cases (tropical)

| Body | UTC instant | error (arcsec) |
|---|---|---|
| moon | 2008-11-13T15:53:26Z | -11.49 |
| moon | 1971-11-04T05:51:23Z | -10.10 |
| moon | 2016-08-14T09:57:50Z | -9.87 |
| moon | 2002-09-08T11:14:17Z | -8.99 |
| moon | 1999-01-03T15:49:31Z | -8.83 |

### 1.5 Worst 5 cases (sidereal)

| Body | UTC instant | error (arcsec) |
|---|---|---|
| moon | 2008-11-13T15:53:26Z | -11.43 |
| moon | 1971-11-04T05:51:23Z | -9.93 |
| moon | 2016-08-14T09:57:50Z | -9.85 |
| moon | 2079-12-10T06:21:10Z | -8.99 |
| moon | 2002-09-08T11:14:17Z | -8.94 |

## 2. Limb transitions

Dataset: 300 random start instants; next end of the current tithi, nakshatra, yoga and karana.
Comparisons above 250 s are treated as anomalies (solver artifacts / boundary races) and excluded from the columns below.

### 2.1 Per limb (anomalies excluded)

| Limb | N clean | mean | RMS | median | p95 | max | anomalies |
|---|---|---|---|---|---|---|---|
| tithi | 300 | 4.19 | 5.36 | 3.56 | 10.05 | 22.18 | 0 |
| nakshatra | 300 | 3.96 | 5.00 | 3.54 | 9.87 | 20.89 | 0 |
| yoga | 300 | 3.57 | 4.53 | 3.08 | 8.16 | 19.43 | 0 |
| karana | 300 | 4.17 | 5.32 | 3.61 | 10.55 | 22.24 | 0 |

### 2.2 Error decomposition (independent bisection vs TransitionFinder)

Pointing = engine’s own boundary − reference (longitude error effect).
Residual = engine’s returned time − engine’s own boundary (refinement effect).

| Limb | pointing mean | pointing max | residual mean | residual max | solver stalls |
|---|---|---|---|---|---|
| tithi | 4.19 | 21.78 | 0.27 | 0.77 | 0 |
| nakshatra | 3.97 | 21.29 | 0.28 | 0.72 | 0 |
| yoga | 3.58 | 19.07 | 0.27 | 0.79 | 0 |
| karana | 4.16 | 21.78 | 0.27 | 0.81 | 0 |

**Solver stalls total: 0 / 1200 comparisons** — cases where the returned time is more than 60 s away from the engine’s own boundary.

### 2.3 Worst 5 cases (non-anomalous)

| Limb | Start (UTC) | error (s) |
|---|---|---|
| karana | 1963-11-30T13:54:57Z | 22.24 |
| tithi | 1963-11-30T13:54:57Z | 22.18 |
| nakshatra | 1963-11-30T13:54:57Z | 20.89 |
| yoga | 1963-11-30T13:54:57Z | 19.43 |
| tithi | 2014-01-25T13:30:47Z | 15.86 |

### 2.4 Anomalies

| Limb | Start (UTC) | total (s) | pointing (s) | residual (s) | classification |
|---|---|---|---|---|---|
| — | — | — | — | — | none |

## 3. Sunrise/sunset and moonrise/moonset

Dataset: 600 city-dates (10 cities × 60 dates across the year and 2000–2050); events keyed by local civil date.
Matched = within ±120 min of a reference event; off-window = engine time further from every reference event of the neighbouring days (selection difference).

### 3.1 By event and convention

| Event | Convention | N | null | missed | off-window | matched mean | p95 | max |
|---|---|---|---|---|---|---|---|---|
| sunrise | upper_limb_refraction | 600 | 0 | 0 | 0 | 12.78 | 18.22 | 23.91 |
| sunrise | disc_center_no_refraction | 600 | 0 | 0 | 0 | 247.86 | 352.06 | 422.72 |
| sunset | upper_limb_refraction | 600 | 0 | 0 | 0 | 12.83 | 18.51 | 24.50 |
| sunset | disc_center_no_refraction | 600 | 0 | 0 | 0 | 247.81 | 350.95 | 423.01 |
| moonrise | upper_limb_refraction | 600 | 27 | 0 | 0 | 14.76 | 21.78 | 29.28 |
| moonrise | disc_center_no_refraction | 600 | 27 | 2 | 0 | 251.40 | 365.70 | 494.24 |
| moonset | upper_limb_refraction | 600 | 9 | 0 | 0 | 13.54 | 20.66 | 28.00 |
| moonset | disc_center_no_refraction | 600 | 9 | 0 | 0 | 252.96 | 369.59 | 510.25 |

### 3.2 By city (upper-limb + refraction, matched events only)

| City | sun N | sun mean | sun max | moon N | moon mean | moon max | moon null/off-window |
|---|---|---|---|---|---|---|---|
| Delhi | 120 | 12.47 | 15.70 | 115 | 13.79 | 16.85 | 0 |
| Mumbai | 120 | 11.49 | 14.24 | 117 | 12.56 | 14.81 | 0 |
| Ahmedabad | 120 | 11.81 | 14.86 | 116 | 12.98 | 15.82 | 0 |
| Kolkata | 120 | 11.82 | 14.97 | 115 | 12.93 | 15.88 | 0 |
| Chennai | 120 | 11.17 | 14.05 | 118 | 12.15 | 15.01 | 0 |
| Bengaluru | 120 | 11.12 | 14.14 | 118 | 12.12 | 14.66 | 0 |
| Varanasi | 120 | 12.09 | 15.00 | 116 | 13.34 | 15.73 | 0 |
| Kathmandu | 120 | 12.36 | 15.60 | 117 | 13.69 | 16.71 | 0 |
| London | 120 | 18.89 | 24.50 | 116 | 21.38 | 29.28 | 0 |
| New York | 120 | 14.80 | 18.55 | 116 | 16.53 | 21.11 | 0 |

### 3.3 By decade (upper-limb + refraction, matched only)

| Decade | N | mean | p95 | max |
|---|---|---|---|---|
| 2000s | 240 | 12.81 | 18.51 | 24.50 |
| 2010s | 240 | 12.83 | 18.13 | 23.91 |
| 2020s | 240 | 12.76 | 18.36 | 23.26 |
| 2030s | 240 | 12.80 | 18.44 | 23.93 |
| 2050s | 240 | 12.82 | 18.19 | 23.44 |

### 3.4 Worst 5 matched cases (upper-limb + refraction)

| Event | City | Date | error (s) |
|---|---|---|---|
| moonrise | London | 2025-09-15 | 29.28 |
| moonset | London | 2025-05-15 | -28.00 |
| moonset | London | 2025-09-15 | -27.18 |
| moonrise | London | 2012-02-15 | 26.10 |
| moonrise | London | 2025-04-15 | 25.71 |

### 3.5 Convention check

| Event | upper limb + refraction (mean) | disc centre, no refraction (mean) | matches |
|---|---|---|---|
| sunrise | 12.78 | 247.86 | upper limb + refraction |
| sunset | 12.83 | 247.81 | upper limb + refraction |
| moonrise | 14.76 | 251.40 | upper limb + refraction |
| moonset | 13.54 | 252.96 | upper limb + refraction |

## 4. Observations

- Planets: worst tropical longitude error 1.8 arcsec (§1.2).
- Lahiri ayanamsha differs from Swiss Ephemeris by 0.12 arcsec on average (§1.1, §1.4); the offset
  propagates into all sidereal longitudes.
- ΔT model: from 2026 the engine uses a forecast anchored on the observed 2026 value and fitted to
  the Swiss Ephemeris prediction (see DeltaT::forecast()). The residual Moon error is largest late in
  the century, where ΔT is genuinely unknown: each second of ΔT error moves the Moon ≈ 0.55″.
  See “Known comparator differences” in docs/accuracy.md.
- TransitionFinder refinement converges for all 1200 comparisons; worst residual below 1 s (§2.2).
- Moonrise/moonset match the reference’s local-date convention (§3.1).
- Sunrise/sunset matches the upper-limb + standard-refraction convention (§3.5).
  The ≈ 12–13 s mean error is a constant, opposite-signed offset (sunrise later, sunset earlier):
  Swiss Ephemeris places the event at a geocentric altitude of −0.8764° (refraction ≈ 36.7′ at
  1013.25 mbar / 15 °C) while the engine uses the standard h₀ = −0.8333° (34′ + 16′), the convention
  of USNO/NOAA and Drik Panchang. It is a convention difference, not an ephemeris error; see
  “Known comparator differences” in docs/accuracy.md.
