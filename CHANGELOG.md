# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.1.0] - 2026-12-08

### Fixed — output-changing accuracy corrections

Measured against Swiss Ephemeris 2.10.03 on 2000 instants (1950–2100); see
`docs/accuracy-report.md`. Tithi, nakshatra, yoga and karana end times now agree to
≈4 s on average (worst 22 s), down from 29–83 s average (worst 206 s).

- **Sun longitude** now comes from the VSOP87 Earth series (+180°, FK5 correction,
  nutation, aberration) instead of the Meeus ch. 25 low-accuracy method: mean error
  11.4″ → 0.1″, max 34″ → 0.4″. `SolarPositionCalculator` takes an optional
  `EarthPositionCalculator` as a third constructor argument.
- **Lahiri ayanamsha** J2000 anchor corrected to `23.8570711` (was `23.8537491`), removing
  a constant 12″ offset against Swiss `SIDM_LAHIRI`.
- **`AstronomyEngineInterface::ayanamsa()` now returns the *true* ayanamsha (mean + Δψ)**
  in `PurePhpAstronomyEngine`. The engine's tropical longitudes are apparent (they include
  nutation), so the sidereal zodiac needs the same term subtracted; before, every sidereal
  longitude carried a spurious ±17″ wobble (up to ≈7 min on Sankranti times). The value
  reported as `ayanamsha` in results therefore differs from earlier versions by up to
  ≈17″. `PurePhpAstronomyEngine::meanAyanamsa()` returns the nutation-free value.
  Custom `AstronomyEngineInterface` implementations with apparent tropical longitudes
  should include nutation in `ayanamsa()` as well.
- **Rahu/Ketu (mean node)** now include nutation in longitude, as Swiss Ephemeris reports
  them (error 11″ → 0.1″).
- **ΔT** for 2026 onward uses a forecast anchored on the observed 2026 value
  (`DeltaT::forecast()`), replacing polynomials that over-predicted (a 4.7 s step at 2026,
  ≈203 s in 2100). Moon error late in the century drops from up to 74″ to ≈11″. This is a
  prediction: expect it to drift from the true ΔT by seconds per decade beyond ~2040.
- **Added `AyanamshaSystem::LahiriDrik`**: Lahiri as Drik Panchang applies it (nutation-free, ≈20.7″ above the Swiss-anchored value), reproducing Drik's 2000, 2012, 2024 and 2030 Sankranti moments to ≤ 46 s (offset 20.66″ at 2024.0, drifting −12.05″/century). New `AppliedAsIsAyanamshaInterface` marks ayanamsha calculators whose value the engine must not add nutation to. Calibrated on 2000 and 2024 data; see docs/accuracy.md.
- Sankranti moments and regression snapshots shift by seconds to ≈5 minutes (Mesha 2024:
  21:04:23 IST); re-baseline any stored expectations.

## [3.0.0] - 2026-11-15

> ⚠️ **BREAKING RELEASE.** In addition to the corrected outputs below (Ascendant/Kundali,
> Purnimanta months and Adhika flags, Samvat years, festival dates, balance-dasha
> Antardashas — all produce different, correct numbers than 2.6.0), the API changed:
> `AyanamshaCalculatorInterface::id()`, `FestivalRuleInterface::score()`, the
> `FestivalEngine` constructor, `ViddhaTithiRule` taking `Kala`, the removal of
> `PurnimantaMonthCalculator::purnimantaMonth(month, paksha)` and the new `getHoras()`
> signature. See **UPGRADE.md → "Upgrade to v3.0"** for the migration steps, and flush
> persistent PSR-16 caches (the key format changed).

### Fixed — output-changing (verify downstream consumers before upgrading)

- **Ascendant was 180° off (returned the Descendant).** Both signs in the tan(λ_asc)
  formula were inverted, so every Ascendant, Kundali house assignment and any yoga/Varga
  lagna derived from it was antipodal. Verified: sunrise Ascendant now equals the Sun's
  sidereal longitude, sunset is opposite, equator/RAMC=0 gives 90° tropical. No test or
  fixture had pinned the wrong values. (1)
- **Purnimanta month wrong around Adhika months.** Krishna Paksha was blindly shifted +1
  from the Amanta name — in 2023 (Adhika Shravana) Aug 5/10 were reported as Bhadrapada
  instead of nija Shravana. Purnimanta is now computed properly: the month runs full moon
  to full moon and is named after the Amanta lunation that begins with the first new moon
  after its starting full moon; its Adhika status follows that lunation. New
  `Lunation`/`amantaLunation()` classification is shared by `PanchangaCalculator::forDay`
  and `HinduCalendarCalculator`; `PanchangDay::isAdhikaMasa` now follows the displayed
  month system, and `HinduCalendarResult` gained `purnimantaIsAdhikaMasa`. The old
  `PurnimantaMonthCalculator::purnimantaMonth(amantaMonth, paksha)` shortcut was removed
  (it cannot express the correction). Kshaya months are named after the following
  lunation instead of being shifted. (3)
- **Samvat years changed on calendar-month shortcuts.** Vikram flipped on April 1, Shaka
  on March 22 and Gujarati on November 1. New exact methods
  `vikramSamvatExact()`/`shakaSamvatExact()`/`gujaratiSamvatExact()` resolve the lunar new
  year (Chaitra / Kartika Shukla Pratipada) via the lunar machinery and the tithi at
  sunrise; `HinduCalendarCalculator::calculate()` gained an optional location parameter
  and `PanchangService` uses the exact years. The date-only methods remain as documented
  `@deprecated` approximations. Examples: 2025-03-29 → VS 2081 / 2025-03-31 → VS 2082;
  Gujarati 2025-10-21 → 2081 / 2025-10-25 → 2082. (4)
- **Festival engine: Adhika double-fires, missed festivals, wrong-day results.**
  - 2023 Raksha Bandhan and Janmashtami fired twice (Adhika Shravana not skipped) — rules
    now skip Adhika months.
  - 2026 Gudi Padwa (Mar 19) and Janmashtami (Sep 4) were never reported: rules sampled a
    single instant instead of computing the tithi/kala overlap. Rules now score the exact
    overlap of the tithi with their kala window (Madhyahna, Aparahna, Pradosh, Nishita,
    Sunrise) across the window, using real next sunrises and bisection-located boundaries,
    with a documented nearest-window fallback for razor-edge years.
  - Diwali followed sunrise-Amavasya and was one day late in 2023/2025/2026; it now
    follows Amavasya at Pradosh: 2023-11-12, 2025-10-20, 2026-11-08 (drikpanchang-verified).
  - Akshaya Tritiya 2026-04-19 (Tritiya at Madhyahna; was Apr 20), Ganesha Chaturthi
    Madhyahna (2026-09-14), Rama Navami Madhyahna; Nishita windows belong to the civil day
    whose sunset begins the night (puja may fall past midnight).
  - Every catalog festival now resolves to exactly one date per year (tested 2023–2026);
    the per-date context is computed once and shared across rules. `FestivalEngine` is
    constructed from (engine, TithiCalculator, LunarMonthCalculator) instead of a
    `PanchangaCalculator`. (5)
- **Vimshottari balance-dasha Antardashas were wrong.** For the first, partial Mahadasha
  the nine Antardashas were rescaled to fit the remaining time. They are now built from
  the full-length timeline starting at the Mahadasha's true start (birth − elapsed), with
  pre-birth sub-periods dropped and the running one (e.g. Rahu, not Sun) listed first,
  truncated. (6)

### Fixed — non-output-changing

- **PSR-16 cache keys** no longer contain the reserved `:` (strict caches such as
  Symfony's rejected them): positions are `vpanchang.pos.<body>.<jd>` and ayanamsha values
  `vpanchang.ayan.<system>.<jd>`. The ayanamsha key names the system via the new
  `AyanamshaCalculatorInterface::id()` method, so two engines with different ayanamsha
  systems sharing one cache no longer return each other's values. (2)
- **Choghadiya** Tuesday and Wednesday night rows were wrong; all 14 rows are now derived
  structurally from the cycle (day: weekday-lord offset +1/segment; night:
  (dayStart+5) mod 7, −2/segment). Other 12 rows unchanged. (7)
- `SolarEventCalculator` docblock now matches the code (horizon dip 1.92′·√elevation, not
  1.76′). The dead `AdhikaMasaCalculator::findSankranti()` was already absent.
- `LunarMonthCalculator` memoizes phase searches (bounded LRU) so a single
  forDay()/calendar pass does not rescan the same previous/next new moon and full moon.

### Changed

- **Horas** default to the traditional scheme — 12 day Horas (sunrise→sunset ÷ 12) and 12
  night Horas (sunset→next sunrise ÷ 12), sequence unbroken across the night boundary.
  `getHoras()` now takes `(sunrise, sunset, nextSunrise, weekdayIndex, mode)`; the legacy
  24-equal-segment variant remains behind `Enum\HoraMode::EqualHours`. (8)
- **Shadbala partial components are detectable**: `ShadbalaValues::isPartial('kala')` /
  `isPartial('drik')` (and the `partialComponents` array) flag Kala Bala = Ayana Bala only
  and Drik Bala = 0 placeholder so they are not mistaken for real classical values.
- **Tithi enum cases renamed consistently** (Sanskrit names: `ShuklaDwitiya`,
  `ShuklaTritiya`, `ShuklaChaturthi`, `ShuklaPanchami`, `ShuklaShashthi`, `ShuklaSaptami`,
  `ShuklaNavami`, `ShuklaDashami`, `ShuklaEkadashi`, `ShuklaDwadashi`, `ShuklaTrayodashi`
  and the Krishna counterparts). The old `ShuklaD3`-style spellings remain as
  `@deprecated` class-constant aliases bound to the identical canonical cases (PHP enums
  forbid duplicate backing values); all 10 locale `tithi.php` tables gained the canonical
  keys.
- `FestivalRuleInterface` was redesigned from `isObserved(date, location, panchanga,
  context): bool` to `score(FestivalDayContext): float` (overlap fraction), and
  `ViddhaTithiRule` takes an `Enum\Kala` instead of a karmakala string + `MuhurtaCalculator`.

### Added

- `Enum\Kala` (Sunrise, Madhyahna, Aparahna, Pradosh, Nishita), `Enum\HoraMode`
  (Traditional, EqualHours), `Calendar\Lunation` value object,
  `Festivals\FestivalDayContext` + `Festivals\TithiTimeline`,
  `Festivals\Rules\TithiKalaRule` shared base.
- `LunarMonthCalculator::amantaLunation(newMoon)` — single-sourced lunation
  classification (month name, isAdhika, isKshaya) for a lunation starting at a given new
  moon.

### Fixed — round 2 (wiring + oracle findings)

- **Exact Samvat was not wired into `calendar()`**: `Panchang::calendar()` and
  `PanchangService::calendar()` silently used the approximate date-only Samvat. Both now
  take `?GeoLocation` (exact years with a location) and the result carries
  `samvatIsApproximate` so callers can tell. `PanchangResult` gained `gujaratiSamvat`
  (also in `toArray()` under `samvat.gujaratiSamvat`).
- **Samvat new-year day disagreed with the festival engine**: the shared
  `Festivals\NewYearResolver` now derives the new-year civil day with the same
  Shukla-Pratipada rule the festival engine uses (greater-overlap fallback included);
  the year changes at 00:00 local on that day. 2026-03-19 (Gudi Padwa) now carries VS
  2083, not 2082.
- **Mean obliquity ran ten times too fast** (caught by the new Swiss Ascendant oracle):
  the Laskar polynomial was evaluated at julian millennia instead of millennia/10 —
  −105″ off by 2025 and −445″ by 2100, skewing Ascendant/MC by up to ~0.2° at high
  latitudes and slightly shifting sunrise/sunset. Now matches IAU 2006 / Swiss to
  ~0.01″. Ephemeris-derived Panchang limbs (tithi/nakshatra/yoga/karana) are
  elongation-based and unaffected.
- Dead `$eventsToday` computation removed from `FestivalEngine::resolveYear()`.

### Added — round 2

- `Festivals\NewYearResolver` — shared lunar-new-year civil-day resolution used by the
  festival engine and the Samvat calculator.
- Swiss-Ephemeris **Ascendant/MC oracle**: `ascendant_positions.json` (200 random
  instant/location pairs, latitudes ±60°, 1950–2100) via `swe.houses_ex` with
  `SEFLG_SIDEREAL` + `SIDM_LAHIRI`; `AscendantOracleTest` (0.05° tolerance, `accuracy`
  group). 200/200 samples within tolerance.
- Vimshottari **closed-form regression test** (NOT an independent oracle — it shares
  the engine's year length and reporting conventions): `VimshottariClosedFormTest`
  computes expected Mahadasha/Antardasha boundaries in the test from the Swiss sidereal
  Moon (body_longitudes fixture) and an in-test copy of the 120-year table, 20 births,
  1-minute tolerance, plus two classic textbook-style worked examples.
- drikpanchang **festival oracle**: `festival_dates.json` — 40 independent dates (the 8
  catalog festivals for 2023–2027; each asserted for Ahmedabad and Delhi) with source
  URLs, per-festival conventions and per-year Purnima/Bhadra timings;
  `FestivalOracleTest` asserts exact equality (computing and printing the exact and
  divergent counts per city) and fails on any undocumented disagreement. After the
  tiered Raksha Bandhan rule: 37/40 exact, 3 documented convention divergences
  (Akshaya Tritiya 2027, Diwali 2024, Krishna Janmashtami 2027), explanations labeled
  as hypotheses where drik does not state its rule. The Janmashtami 2027 divergence is
  re-verified against the drik page: drik's Nishita puja (00:01-00:45 AM Aug 26) falls
  after their own Ashtami end (19:19 Aug 25) - a Rohini-combination judgment the
  mechanical Ashtami-at-Nishita rule cannot reproduce (the rule holds for 2023-2026).

### Changed — round 2

- Slow property/oracle/boundary/year-scan suites are tagged `#[Group('slow')]`;
  `composer test` excludes them (~2.4 min, inside Composer's 300 s timeout) and new
  `composer test:slow` / `test:all` run them; CI runs the slow group as its own job.
- Repository hygiene: dev scripts are untracked/ignored, `update_oracle.php` moved into
  `tools/`, assistant-workspace files get `export-ignore`, and `* text=auto eol=lf`
  normalizes line endings.
- `docs/`: deprecated `Tithi::ShuklaD<n>` spellings replaced with canonical names;
  `UPGRADE.md` gained the full "Upgrade to v3.0" migration section; `CODE_REVIEW_REPORT.md`
  regenerated with per-claim verification methods (oracle/property/code reading) and an
  explicit unreviewed-areas list.

### Known divergences (documented, not bugs)

- The festival oracle records 4 drikpanchang-vs-engine date divergences (Akshaya Tritiya
  2027, Raksha Bandhan 2023, Diwali 2024, Krishna Janmashtami 2027) — all cases where
  drik's vyapini/dominant-day selection differs from the catalog's documented
  greater-overlap convention. See `tests/fixtures/reference/festival_dates.json`
  (`known_divergences`).
- Vimshottari oracle coverage remains open: pyjhora was unavailable and no trusted
  reference was fabricated.

### Docs (round 2)

- `docs/api.md` documents the `calendar()` signature and `samvatIsApproximate`;
  `UPGRADE.md` the v3.0 migration; `CODE_REVIEW_REPORT.md` the verification methods.

## [2.6.0] - 2026-10-22

### Added
- Localization is now wired into the public API via `PanchangService`:
  - `translate(UnitEnum $enum, string $lang)` - translate a Panchang limb (Tithi, Nakshatra, Yoga,
    Karana, Vara, Paksha, Rashi, lunar/solar months) using the bundled `ArrayTranslator` datasets
    (bn, en, gu, hi, kn, ml, mr, sa, ta, te) or a registered custom translator.
  - `setTranslator(?TranslatorInterface $translator)` - inject a custom translator; pass `null`
    to restore the bundled default.
  - `translator()` - access the active translator.
  - `getForDateLocalized($date, $location, $lang)` - the JSON-ready daily Panchang array with all
    limb names localized.
- `Support\LruCache` - shared bounded LRU cache used by the astronomy engine and the service result
  cache, replacing three duplicated private implementations.

### Fixed
- `PurePhpAstronomyEngine::dailyMotion()` now advances UTC by exactly 86.4 s (0.001 days) instead
  of 86 s; the clock/JD delta coupling is documented.
- Sunrise fallback: the local-noon reference instant used when sunrise is undefined (polar
  day/night) is single-sourced in `Time\SunriseFallback` instead of being repeated three times.
- `.gitattributes`: `phpunit.xml.dist`, `.phpunit.result.cache`, `composer.lock` and `/memory` are
  now excluded from dist archives.

### Documented
- Shadbala is explicitly labeled partial: Drik Bala is always 0.0 and Kala Bala is approximated by
  Ayana Bala only (`ShadbalaCalculator` + public `shadbala()` docblocks).
- DignityCalculator is explicitly labeled partial: Friendly/Neutral/Enemy states return `null`.
- New "Localization" section in `docs/api.md`.

## [2.5.0] - 2026-10-11

### Added
- Accuracy validation harness that measures the engine against Swiss Ephemeris:
  - `tools/reference/generate_fixtures.py` (+ `requirements-dev.txt`) generates deterministic reference
    fixtures — 2000 random instants (1950–2100) of tropical/sidereal longitudes and ayanamsha, 300 limb
    transition records (sub-second, root-found), and sunrise/sunset/moonrise/moonset for 10 cities × 60 dates
    in two rise/set conventions — into `tests/fixtures/reference/`.
  - `tools/accuracy_report.php` renders a Markdown or JSON accuracy report (per body / limb / city / decade
    breakdowns, worst cases with inputs) and writes `docs/accuracy-report.md`.
  - PHPUnit `accuracy` group in `tests/Accuracy/` with configurable tolerances (`composer accuracy`),
    plus `composer accuracy:report`.
- `TransitionSearchException` — thrown when transition refinement cannot converge, instead of silently
  returning an unrefined (up to hours-off) time.
- New tests: transition-refinement regression + randomized boundary checks; lunar tests for DST transition
  days (23/25 h), UTC+14 (Kiritimati), high-latitude grazing windows, and skip-day nulls.
- `PanchangService` is now the complete API surface its docblock claims: 13 one-line pass-throughs to the
  shared `Panchang` facade — `day()`, `moment()`, `janmarashi()`, `festivals()`, `muhurta()`, `electional()`,
  `calendar()`, `ascendant()`, `kundali()`, `vimshottariDasha()`, `varga()`, `shadbala()`, `yogas()`. Parity
  tests assert each pass-through equals the direct facade call.
- `PanchangService::fromPanchang(Panchang)` factory and additive `Panchang::engine()` /
  `Panchang::calendarCalculator()` getters (object-identity sharing asserted by wiring tests).
- `PanchangService::clearCache()` — clears the service result cache plus the engine's in-memory caches;
  the PSR-16 persistent store is deliberately untouched.
- `PurePhpAstronomyEngine` accepts a `memoryCacheCapacity` constructor argument (default 512) to tune the
  bounded in-memory caches.
- `BatchMemoryTest` (bounded memory, flat across passes, warm-pass speedup) and
  `PurnimantaAgreementPropertyTest` (exhaustive shift-formula check, paksha-strategy agreement on 300
  random dates, tithi/elongation equivalence over 1000 instants).

### Fixed
- **Planet pipeline** — apparent planet longitudes were off by up to ~37′ (growing linearly from J2000,
  ~5100″ max at the extremes); now ≤ ~9″ worst case vs Swiss Ephemeris (≤ ~3″ with the ΔT model matched):
  - Removed the J2000→date precession step that double-transformed VSOP87D coordinates (the term series
    are already referred to the mean ecliptic and equinox of date).
  - Fixed the light-time correction, which built the emission instant via a UT conversion and therefore
    added ΔT a second time (up to ~30″ on Mercury/Venus by 2100).
  - Added the observer's annual aberration term (−20.4898″·cos(λ−⊙)/cos β).
- **TransitionFinder** — replaced the secant refinement that could stall and return the coarse scan bound
  (up to ~3.7 h late) with a bracketed secant refiner with forced-bisection safeguard, evaluated at
  fractional-JD precision, converging to 0.5 s; zero anomalies across all 1200 harness checks.
- **LunarEventCalculator** — moonrise/moonset now follow civil-date semantics (the first event whose local
  time falls in [00:00, 24:00) of the requested date; null only on true skip days; previously 344 of 1200
  records missed real events and 424 matched a neighbouring day); added a parabola-checked fine re-scan so
  brief (< 45 min) grazing windows at high latitudes are found instead of being missed entirely.
- Corrected three swapped rise/set labels in `LunarOracleTest` (verified against Swiss Ephemeris — the
  previous engine happened to match the swapped labels).
- `PanchangService::createDefault()` built a `Panchang`, discarded it, and hand-wired a second engine into
  a subset graph (~2× construction, wiring-drift risk). It now builds the facade graph once and shares the
  facade's own calculator instances. The raw 3-argument constructor remains supported; it builds the
  facade lazily on first astrology call.
- `composer.lock` content-hash resynced with `composer.json` (the lock committed at v2.4.0 was already
  stale; fresh clones saw a "lock file is not up to date" warning).

### Changed
- Composer scripts: `test` excludes the `accuracy` group; new `accuracy` and `accuracy:report` scripts;
  `analyse` now includes `tools/` (PHPStan level 8 stays green everywhere).
- Test hygiene: resolved 4 PHPStan level-8 findings and 3 risky tests in existing integration tests.
- **Caching**: the per-call `clearCache()` in `getForDate()` (the v2.4.0 memory-leak fix that defeated all
  cross-date memoization) is replaced by bounded LRU caches at both levels — engine position/ayanamsha
  caches (512 entries, geocentric keys are location-independent) and a service result cache (512 entries
  keyed by date, timezone, location and month system). Measured over 400 consecutive days: +2.33 MB total,
  6 MB process peak (budget 100 MB), zero growth between passes; a warm 30-day pass is served entirely
  from the result cache. Cold per-day cost vs unbounded cache is ~10% (98 vs 89 ms/day); tune
  `memoryCacheCapacity` if cold throughput matters more.
- The Purnimanta "+1 month in Krishna Paksha" rule is single-sourced in `PurnimantaMonthCalculator`;
  `HinduCalendarCalculator::derivePurnimantaMonth()` now only detects the paksha and delegates.
- Root hygiene: `ascendant.patch` removed (content already merged), `.gitattributes` no-op negation lines
  removed, assistant-workspace files gitignored.

### Removed
- `AdhikaMasaCalculator::findSankranti()` and its private `bisectSankranti()` helper — dead code with zero
  callers (sankranti logic is inlined and tested in `PanchangService::getAstronomyReport()` /
  `LunarMonthCalculator`).

### Notes
- The generated reference fixtures are committed under `tests/fixtures/reference/`, so a fresh clone
  runs `composer test`, `composer analyse` and `composer accuracy` without installing Python or
  `pyswisseph` (Python is only needed to regenerate fixtures via `tools/reference/generate_fixtures.py`).
- Documented comparator differences vs Swiss Ephemeris in `docs/accuracy.md`: the ΔT model divergence
  after ~2050 (engine Espenak–Meeus vs Swiss's flatter prediction — +18 s by 2050, ~+110 s by 2100;
  it dominates late-century residuals for the Moon and inner planets despite the ephemeris agreeing
  within ≈1″ when ΔT is matched), and horizon-convention differences at razor-graze latitudes.
- Lahiri ayanamsha reviewed (constant deliberately unchanged): the current polynomial sits ≈12″ below the
  IAE/Swiss mean value; recommendation recorded in `docs/accuracy.md`.
- Transition searches do more work per transition (≈2.3× per search, ≈12 ms per panchang day) in exchange
  for guaranteed convergence and fail-loud behavior.

## [2.4.0] - 2026-08-13

### Added
- Added `docs/algorithms.md` detailing the mathematical models, periodic truncations, and root-finding methodology used by the astronomical engine.
- Expanded `tests/Support/TestLocations.php` to include global major cities (Mumbai, Kolkata, Chennai, Bengaluru, New York, London, Tokyo, Sydney) for standardising oracle tests.

### Performance
- Fixed memory leaks in batch generation by capping `PanchangService` caching, keeping long-running 365-day loops strictly under `<50MB`.
- Replaced the initial 30-minute Bisection method in `TransitionFinder` with an adaptive step algorithm using Secant (linear) interpolation, drastically reducing the number of astronomical function evaluations.
- Inlined degrees-to-radians conversions (`0.01745...`) in `LunarPositionCalculator`, `SolarPositionCalculator`, and `NutationCalculator` inside high-frequency periodic calculation loops.
- Reduced overall batch runtime by 30%.

## [2.1.0] - 2026-08-07

### Added
- Phase 1 Core Foundation APIs for external integration.
- `PanchangService` class providing a composed engine for structured JSON API outputs (`getForDate()`, `getAstronomyReport()`).
- `AstronomyResult` and `PanchangResult` DTOs with JSON serialization support (`toJson()`, `toArray()`).
- `LunarEventCalculator` for accurate Moonrise/Moonset and transit calculations.
- `HinduCalendarCalculator` enhancements for Vikram Samvat, Shaka Samvat, and Gujarati calendar edge cases.
- Added extensive unit and integration tests against real-world references (USNO) and edge cases across multiple global locations.

## [2.0.0] - 2026-08-04

### Added
- Added `Body::Mercury`, `Body::Venus`, `Body::Mars`, `Body::Jupiter`, and `Body::Saturn` support in the astronomy engine, utilizing truncated VSOP87 theory to achieve highly accurate planetary positions without large data file dependencies.
- Added a shared `PlanetPositionCalculator` capable of computing apparent geocentric coordinates (with full light-time correction and precession/nutation) from the VSOP87 series. This lays the groundwork for remaining planets.
- Added `Body::RahuMean` and `Body::KetuMean` — mean lunar node positions,
  computed from the Ω term already used internally for nutation. Supported
  through the existing `AstronomyEngineInterface` (`position()`,
  `tropicalLongitude()`, `siderealLongitude()`) like any other body.
- Added `Astrology/DignityCalculator` to evaluate planetary strength (Exalted,
  Moolatrikona, Own Sign, Debilitated) and integrated it into the Kundali.
- Added `Astrology/AspectCalculator` to evaluate Planetary Aspects (Drishti).
  Integrated into the Kundali to calculate which houses a planet aspects.
- Added `Astrology/KundaliCalculator` to map planetary positions to Rashis
  (Zodiac signs) and calculate houses using the Whole-Sign House system.
- Added `Astrology/VimshottariDashaCalculator` to generate the 120-year sequence.
- Added `Astrology/ShadbalaCalculator` for computing the Six-fold Planetary
  Strength (Shadbala). Includes Naisargika (Natural), Dik (Directional), Sthana
  (Positional), Ayana (Equinoctial), and Chesta (Motional) Balas.
- Added a `YogaDetector` rules engine to scan birth charts for classical planetary
  combinations. Currently supports the Pancha Mahapurusha Yogas (Ruchaka, Bhadra,
  Hamsa, Malavya, Sasha) and Gajakesari Yoga.
- Exposed `shadbala()` and `yogas()` methods on the main `Panchang` facade.
- Expanded `AstronomyEngineInterface` with `equatorialPosition()` (Right Ascension/
  Declination) and `dailyMotion()` primitives.
- Added Divisional Charts (Vargas) generation (`Astrology/VargaCalculator`) with support for
  all 16 traditional Parashari charts (Shodashvargas): D1, D2, D3, D4, D7, D9, D10, D12,
  D16, D20, D24, D27, D30, D40, D45, and D60.
- Exposed a new `kundali()` method on the main `Panchang` facade for
  generating complete birth charts.
- Exposed a new `varga()` method on the main `Panchang` facade to get divisional charts.
- Exposed a new `vimshottariDasha()` method on the main `Panchang` facade.
- Added `Astronomy/Sidereal/SiderealTimeCalculator` (Greenwich/Local Mean
  Sidereal Time), extracted from a private method previously duplicated
  only inside `SolarEventCalculator`.
- Added `Astronomy/Coordinates/AscendantCalculator` for Ascendant (Lagna)
  longitude — first-house/whole-sign reference point for Kundali charts.
- Added `ValueObject\AscendantPosition` and `$panchang->ascendant(DateTimeImmutable $moment, GeoLocation $location): AscendantPosition`
  on the `Panchang` facade.

### Changed
- `SolarEventCalculator` now depends on the shared `SiderealTimeCalculator`
  instead of a private, duplicated GMST implementation. Behavior is
  unchanged (verified sunrise/sunset outputs identical before/after).

## [1.1.0] - 2026-08-01

### Added
- Added `.github/workflows/ci.yml` for automated testing and static analysis.
- Exposed `$panchang->calculator()` to retrieve the underlying `PanchangaCalculator`.
- Exposed `$panchang->festivals()` to initialize and return the `FestivalEngine` seeded with default festivals.
- Exposed `$panchang->muhurta()` to return a `MuhurtaCalculator`.
- Exposed `$panchang->electional()` to return an `ElectionalEvaluator`.
- Exposed `$panchang->calendar(DateTimeImmutable $date)` to return a `HinduCalendarResult` with Samvat and Adhika Masa details.
- Added comprehensive native-script localization files for 9 Indian languages (Hindi, Gujarati, Sanskrit, Marathi, Bengali, Tamil, Telugu, Kannada, Malayalam).
- Added localization support for Yoga, Karana, and Rashi components.

### Fixed
- Fixed inline FQCN for `janmarashi()` return type in `Panchang.php`.
- Fixed indentation in `SolarEventCalculator::refineEvent()`.
- Refined Sanskrit translations to use Devanagari script instead of IAST.
