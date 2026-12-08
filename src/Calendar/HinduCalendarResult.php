<?php

declare(strict_types=1);

namespace Vittix\Panchang\Calendar;

use DateTimeImmutable;
use Vittix\Panchang\Enum\LunarMonth;
use Vittix\Panchang\Enum\SolarMonth;

/**
 * Result of a Hindu calendar calculation for a given moment.
 */
final readonly class HinduCalendarResult
{
    public function __construct(
        public readonly ?LunarMonth         $amantaMonth,
        public readonly ?LunarMonth         $purnimantaMonth,
        public readonly bool                $isAdhikaMasa,
        public readonly bool                $purnimantaIsAdhikaMasa,
        public readonly ?DateTimeImmutable  $previousNewMoon,
        public readonly ?DateTimeImmutable  $nextNewMoon,
        public readonly ?DateTimeImmutable  $nextFullMoon,
        public readonly int                 $vikramSamvat,
        public readonly int                 $shakaSamvat,
        public readonly int                 $gujaratiSamvat,
        public readonly ?SolarMonth         $solarMonth,
        /**
         * True when the Samvat years above come from the documented
         * calendar-month approximations rather than the exact lunar
         * new-year resolution (no location was supplied, or the
         * SamvatCalculator has no lunar support).
         */
        public readonly bool                $samvatIsApproximate = false,
    ) {
    }
}
