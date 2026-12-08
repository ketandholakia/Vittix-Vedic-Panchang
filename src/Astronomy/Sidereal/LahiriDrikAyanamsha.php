<?php

declare(strict_types=1);

namespace Vittix\Panchang\Astronomy\Sidereal;

use Vittix\Panchang\Astronomy\Contracts\AppliedAsIsAyanamshaInterface;
use Vittix\Panchang\ValueObject\AstroInstant;

/**
 * Lahiri ayanamsha as applied by Drik Panchang (drikpanchang.com).
 *
 * Empirical variant: sidereal longitude = apparent tropical longitude minus
 * (mean Swiss-anchored Lahiri + offset), with no nutation term. The offset is
 * 20.66″ in 2024 (11 Drik Sankranti moments, residual sd 0.95″) and ≈23.6″ in
 * 2000 (12 moments), i.e. it drifts by {@see self::RATE_ARCSEC_PER_CENTURY}
 * per century. Both years are tested in DrikSankrantiTest; Drik's own
 * precession rate is not documented, so times far outside 2000–2024 are an
 * extrapolation and should be treated as indicative.
 *
 * Effect relative to {@see LahiriAyanamsha}: Sankranti and other Sun-sidereal
 * events come ≈10 minutes later; nakshatra and yoga end times shift ≈45 s.
 * Tithi and karana depend only on the Moon–Sun elongation and do not change.
 */
final class LahiriDrikAyanamsha implements AppliedAsIsAyanamshaInterface
{
    /** Offset above the Swiss-anchored mean Lahiri at {@see self::EPOCH_CENTURIES}, in arcseconds. */
    public const OFFSET_ARCSEC = 20.66;

    /** Offset drift in arcseconds per Julian century (fitted: Drik 2000 vs 2024 Sankranti). */
    public const RATE_ARCSEC_PER_CENTURY = -12.05;

    /** Calibration epoch, 2024.0, in Julian centuries from J2000.0. */
    public const EPOCH_CENTURIES = 0.24;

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
        $t = $instant->julianCenturiesTt();
        $offset = self::OFFSET_ARCSEC + self::RATE_ARCSEC_PER_CENTURY * ($t - self::EPOCH_CENTURIES);

        return $this->lahiri->calculate($instant) + $offset / 3600.0;
    }
}
