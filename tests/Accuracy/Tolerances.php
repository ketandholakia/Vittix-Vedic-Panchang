<?php

declare(strict_types=1);

namespace Vittix\Panchang\Tests\Accuracy;

/**
 * Central, configurable tolerances for the accuracy test group.
 *
 * Philosophy (see docs/accuracy.md):
 *   • The *_MAX_* constants are the assertions the suite enforces today.
 *     They are calibrated to the current measured worst case (fixture set of
 *     2026-09-29, Swiss Ephemeris 2.10.03 / Moshier) with a deliberate
 *     headroom of ≥ ≈1.5× (counts get a small absolute slack) so the tests
 *     do not flake on float/platform or toolchain variation.
 *   • The *_TARGET_* values are documented goals, not asserted yet.
 *
 * Recalibrating after regenerating fixtures or fixing the engine:
 *   composer accuracy:report   (see docs/accuracy.md § Validation)
 * then bump the constants to measured max × ≈1.5.
 *
 * Units: arcseconds for longitudes, seconds for times.
 */
final class Tolerances
{
    // ---------------------------------------------------------------------
    // Longitudes (arcseconds) — measured max |error| on 2000 samples
    // ---------------------------------------------------------------------

    /**
     * Asserted: max |error| of apparent tropical longitudes, per body.
     * Measured (Dec 2026): sun 0.4, moon 11.5, rahu_mean 0.2, planets ≤ 1.8.
     * History: sun 34.3, moon 74.2, rahu_mean 18.8, planets ≤ 9.1 before the
     * VSOP87 Sun, nutation-on-node and anchored-ΔT fixes. Ceilings sit ≈ 2× above the measured max.
     *
     * @var array<string, float>
     */
    public const LONGITUDE_TROPICAL_MAX_ARCSEC = [
        'sun' => 1.0,           // measured 0.39 (was 34.3)
        'moon' => 20.0,         // measured 11.5 (was 74.2)
        'mercury' => 2.5,       // measured 1.0
        'venus' => 4.0,         // measured 1.75
        'mars' => 2.5,          // measured 0.9
        'jupiter' => 3.5,       // measured 1.6
        'saturn' => 2.5,        // measured 1.1
        'rahu_mean' => 0.5,     // measured 0.20 (was 18.8)
        'default' => 20.0,
    ];

    /**
     * Asserted: max |error| of Lahiri sidereal longitudes, per body.
     * Measured (Dec 2026): sun 0.3, moon 11.4, rahu_mean 0.1, planets ≤ 1.7.
     * History: sun 62.0, moon 91.8, planets ≤ 36.9 before the ayanamsha anchor
     * and true-ayanamsha (mean + Δψ) fixes.
     *
     * @var array<string, float>
     */
    public const LONGITUDE_SIDEREAL_MAX_ARCSEC = [
        'sun' => 1.0,           // measured 0.27 (was 62.0)
        'moon' => 20.0,         // measured 11.4 (was 91.8)
        'mercury' => 2.5,       // measured 0.8
        'venus' => 4.0,         // measured 1.7
        'mars' => 2.5,          // measured 1.05
        'jupiter' => 3.5,       // measured 1.4
        'saturn' => 2.5,        // measured 1.0
        'rahu_mean' => 0.5,     // measured 0.11 (was 12.1)
        'default' => 20.0,
    ];

    /** Asserted: max |error| vs Swiss mean (geometric) Lahiri ayanamsha. Measured 12.19″ before the J2000 anchor fix; ≤ 0.24″ after (Node replication on the fixtures). Target 2″. */
    public const AYANAMSHA_MEAN_MAX_ARCSEC = 0.5;

    /** Asserted: max |error| vs Swiss true (nutation-included) Lahiri ayanamsha. Measured 30.66″ while the engine returned the mean value; the true value (mean + Δψ) matches to ≈ 0.5″. */
    public const AYANAMSHA_TRUE_MAX_ARCSEC = 0.5;

    // ---------------------------------------------------------------------
    // Transitions (seconds) — measured on 300 start instants × 4 limbs
    // ---------------------------------------------------------------------

    /**
     * A transition error beyond this many seconds is treated as an anomaly
     * (solver artifact / boundary race) rather than a pointing error;
     * such cases are counted and reported separately.
     * Measured pointing-only tail: ≤ 206 s (yoga), so the cutoff sits above it.
     */
    public const TRANSITION_ANOMALY_SECONDS = 250.0;

    /** Asserted: max |error| of transition times after excluding anomalies. Measured 22.2 s (was 206.0 s for yoga). */
    public const TRANSITION_MAX_SECONDS = 60.0;

    /**
     * Asserted: max number of anomalous comparisons per limb.
     * Was tithi 3, yoga 2, karana 4 before the TransitionFinder fix;
     * measured 0 after it. Keep at zero.
     */
    public const TRANSITION_MAX_ANOMALIES = 0;

    // ---------------------------------------------------------------------
    // Sun / Moon events (seconds) — measured on 600 city-dates
    // ---------------------------------------------------------------------

    /**
     * Which fixture convention the tests assert against. The report compares
     * both; the engine matches the upper-limb + standard-refraction
     * convention (as documented in its own interface).
     */
    public const SUN_EVENT_CONVENTION = 'upper_limb_refraction';
    public const MOON_EVENT_CONVENTION = 'upper_limb_refraction';

    /** Asserted: max |error| of sunrise/sunset vs upper-limb refraction. Measured 24.5 s (London; Delhi 15.7 s): a constant ≈ 12.8 s bias, see docs/accuracy.md. */
    public const SUN_EVENT_MAX_SECONDS = 35.0;

    /** Asserted: max |error| of same-day-matched moonrise/moonset. Measured 29.3 s. */
    public const MOON_EVENT_MAX_SECONDS = 40.0;

    /** Asserted: max count of sun events where the engine returned null. Measured 0. */
    public const SUN_EVENT_MAX_MISSED = 0;

    /** Asserted: max count of sun events with no reference candidate within the match window. Measured 0. */
    public const SUN_EVENT_MAX_UNMATCHED = 0;

    /**
     * Asserted: max count of moon events where the engine returned null but the
     * reference has an event on that local date. Was 344 before the
     * LunarEventCalculator local-date fix; measured 0 after it (engine nulls
     * match the reference's skip days exactly). Slack of 2 covers razor-edge
     * local-midnight cases.
     */
    public const MOON_EVENT_MAX_MISSED = 2;

    /**
     * Asserted: max count of moon events the engine placed outside the ±2h
     * match window (a neighbouring day's event). Was 424 before the
     * local-date fix; measured 0 after it.
     */
    public const MOON_EVENT_MAX_SELECTION_MISMATCH = 2;

    /**
     * Asserted: max count of moon events that matched a neighbouring day's
     * event *within* the match window (flagged "moved"). Measured 0.
     */
    public const MOON_EVENT_MAX_MOVED = 2;
}
