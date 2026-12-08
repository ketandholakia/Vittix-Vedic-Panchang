<?php

declare(strict_types=1);

namespace Vittix\Panchang\Tests\Unit\Time;

use PHPUnit\Framework\TestCase;
use Vittix\Panchang\Time\DeltaT;

final class DeltaTTest extends TestCase
{
    public function testObservedValueIsUsedUpToTheForecastAnchor(): void
    {
        self::assertEqualsWithDelta(69.36, DeltaT::forYear(2020.0), 1e-9);
        self::assertEqualsWithDelta(69.00, DeltaT::forYear(2026.0), 1e-9);
    }

    public function testForecastIsContinuousAtTheAnchor(): void
    {
        $just = 2026.0 - 1e-9;

        self::assertEqualsWithDelta(DeltaT::forYear($just), DeltaT::forYear(2026.0), 1e-6);
    }

    public function testForecastDoesNotJumpAtTheLaterSegmentBoundaries(): void
    {
        foreach ([2150.0, 2050.0] as $boundary) {
            self::assertEqualsWithDelta(
                DeltaT::forYear($boundary - 1e-9),
                DeltaT::forYear($boundary),
                1e-3,
                "ΔT jumps at {$boundary}"
            );
        }
    }

    public function testForecastGrowsMonotonicallyAfterTheAnchor(): void
    {
        $previous = DeltaT::forYear(2026.0);
        for ($year = 2027.0; $year <= 2200.0; $year += 1.0) {
            $value = DeltaT::forYear($year);
            self::assertGreaterThan($previous, $value, "ΔT must increase at {$year}");
            $previous = $value;
        }
    }

    public function testForecastStaysNearTheObservedTrend(): void
    {
        // Observed ΔT has been flat at ≈69 s since 2015; a forecast of
        // 73+ s in 2026 (the old Espenak polynomial) overshoots by ~5 s.
        self::assertEqualsWithDelta(72.0, DeltaT::forYear(2040.0), 1.0);
    }
}
