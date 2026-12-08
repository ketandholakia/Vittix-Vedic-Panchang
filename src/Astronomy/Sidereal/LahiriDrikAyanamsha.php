<?php

declare(strict_types=1);

namespace Vittix\Panchang\Astronomy\Sidereal;

use Vittix\Panchang\Astronomy\Contracts\AppliedAsIsAyanamshaInterface;
use Vittix\Panchang\ValueObject\AstroInstant;

/**
 * Lahiri ayanamsha as applied by Drik Panchang (drikpanchang.com).
 *
 * Empirical variant: sidereal longitude = apparent tropical longitude minus
 * (mean Swiss-anchored Lahiri + {@see self::OFFSET_ARCSEC}), with no
 * nutation term. Calibrated against the 11 Sankranti moments Drik published
 * for New Delhi in 2024 (offset 20.66″, residual sd 0.95″ ≈ 23 s, consistent
 * with their one-minute rounding). The match is tested in
 * DrikSankrantiTest; outside ≈2020–2030 the offset is an extrapolation
 * (Drik's own precession rate is not documented), so treat times further
 * from 2024 as indicative.
 *
 * Effect relative to {@see LahiriAyanamsha}: Sankranti and other Sun-sidereal
 * events come ≈10 minutes later; nakshatra and yoga end times shift ≈45 s.
 * Tithi and karana depend only on the Moon–Sun elongation and do not change.
 */
final class LahiriDrikAyanamsha implements AppliedAsIsAyanamshaInterface
{
    /** Offset above the Swiss-anchored mean Lahiri, in arcseconds (2024 calibration). */
    public const OFFSET_ARCSEC = 20.66;

    private readonly LahiriAyanamsha $lahiri;

    public function __construct(?LahiriAyanamsha $lahiri = null)
    {
        $this->lahiri = $lahiri ?? new LahiriAyanamsha();
    }

    public function id(): string
    {
        return 'lahiri_drik';
    }

    public function calculate(AstroInstant $instant): float
    {
        return $this->lahiri->calculate($instant) + self::OFFSET_ARCSEC / 3600.0;
    }
}
