<?php

declare(strict_types=1);

namespace Vittix\Panchang\Astronomy\Contracts;

/**
 * Marker for ayanamsha calculators whose value must be subtracted from the
 * apparent tropical longitude exactly as returned, i.e. WITHOUT the engine
 * adding nutation in longitude (Δψ).
 *
 * By default the engine treats an {@see AyanamshaCalculatorInterface} value as
 * a *mean* ayanamsha and adds Δψ, which keeps the sidereal zodiac fixed to the
 * stars (what Swiss Ephemeris does). A calculator implementing this interface
 * opts out — used to reproduce almanacs that subtract a nutation-free value
 * from apparent longitudes.
 */
interface AppliedAsIsAyanamshaInterface extends AyanamshaCalculatorInterface
{
}
