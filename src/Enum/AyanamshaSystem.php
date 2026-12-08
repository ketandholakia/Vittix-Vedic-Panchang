<?php

declare(strict_types=1);

namespace Vittix\Panchang\Enum;

/**
 * Supported Ayanamsha (precession) systems.
 */
enum AyanamshaSystem: string
{
    /** Lahiri / Chitrapaksha Ayanamsha (Standard Indian Govt) */
    case Lahiri = 'lahiri';

    /**
     * Lahiri as applied by Drik Panchang: reproduces drikpanchang.com
     * Sankranti and nakshatra/yoga times (≈10 min later Sankranti than
     * `Lahiri`, which matches Swiss Ephemeris). Calibrated on 2024 data;
     * see LahiriDrikAyanamsha.
     */
    case LahiriDrik = 'lahiri_drik';

    /** Raman Ayanamsha (B.V. Raman) */
    case Raman = 'raman';

    /** Krishnamurti (KP) Ayanamsha */
    case Krishnamurti = 'krishnamurti';
}
