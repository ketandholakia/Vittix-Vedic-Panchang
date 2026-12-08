<?php

declare(strict_types=1);

namespace Vittix\Panchang\Tests\Integration\Astronomy;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Vittix\Panchang\Astronomy\Engine\EngineFactory;
use Vittix\Panchang\Enum\AyanamshaSystem;
use Vittix\Panchang\Enum\Body;
use Vittix\Panchang\Math\Angle;
use Vittix\Panchang\Panchanga\TransitionFinder;
use Vittix\Panchang\Time\AstroTimeFactory;
use Vittix\Panchang\Time\JulianDay;

/**
 * The LahiriDrik ayanamsha must reproduce the Sankranti moments published by
 * Drik Panchang (New Delhi, IST) for 2024 — the data it was calibrated on.
 *
 * Source: https://www.drikpanchang.com/sankranti/sankranti.html?year=2024
 * (Kanya Sankranti, 16 Sep, is missing: the page text could not be parsed.)
 * Drik prints whole minutes, so ±30 s of each reference is rounding; the
 * tolerance below allows for that plus the calibration spread.
 */
final class DrikSankrantiTest extends TestCase
{
    /** Allowed |engine − Drik| in seconds (rounding ±30 s; measured max 40 s). */
    private const TOLERANCE_SECONDS = 60;

    /**
     * @return array<string, array{string, string}>
     */
    public static function drikMoments(): array
    {
        return [
            'Makara'     => ['2024-01-15 02:54', 'Makara'],
            'Kumbha'     => ['2024-02-13 15:54', 'Kumbha'],
            'Meena'      => ['2024-03-14 12:46', 'Meena'],
            'Mesha'      => ['2024-04-13 21:15', 'Mesha'],
            'Vrishabha'  => ['2024-05-14 18:04', 'Vrishabha'],
            'Mithuna'    => ['2024-06-15 00:38', 'Mithuna'],
            'Karka'      => ['2024-07-16 11:29', 'Karka'],
            'Simha'      => ['2024-08-16 19:54', 'Simha'],
            'Tula'       => ['2024-10-17 07:52', 'Tula'],
            'Vrishchika' => ['2024-11-16 07:41', 'Vrishchika'],
            'Dhanu'      => ['2024-12-15 22:19', 'Dhanu'],
        ];
    }

    #[DataProvider('drikMoments')]
    public function testSankrantiMatchesDrikPanchang(string $drikLocal, string $name): void
    {
        $tz = new DateTimeZone('Asia/Kolkata');
        $engine = EngineFactory::createPurePhpEngine(AyanamshaSystem::LahiriDrik);
        $factory = new AstroTimeFactory();
        $drik = new DateTimeImmutable($drikLocal, $tz);

        $result = (new TransitionFinder($engine))->find(
            $factory->fromDateTime($drik->modify('-26 hours')),
            $factory->fromDateTime($drik->modify('+26 hours')),
            static fn ($instant): int => (int) floor(
                Angle::normalize($engine->siderealLongitude(Body::Sun, $instant)) / 30.0
            ),
        );

        self::assertNotNull($result, "No Sankranti found near {$drikLocal}");

        $diff = abs(JulianDay::toUtc($result->julianDayUt)->getTimestamp() - $drik->getTimestamp());
        self::assertLessThanOrEqual(
            self::TOLERANCE_SECONDS,
            $diff,
            sprintf('%s Sankranti is %d s from Drik (%s IST).', $name, $diff, $drikLocal)
        );
    }

    public function testStandardLahiriStaysOnSwissAndDiffersFromDrik(): void
    {
        $tz = new DateTimeZone('Asia/Kolkata');
        $factory = new AstroTimeFactory();
        $drik = new DateTimeImmutable('2024-04-13 21:15', $tz);
        $swiss = EngineFactory::createPurePhpEngine(AyanamshaSystem::Lahiri);

        $result = (new TransitionFinder($swiss))->find(
            $factory->fromDateTime($drik->modify('-26 hours')),
            $factory->fromDateTime($drik->modify('+26 hours')),
            static fn ($instant): int => (int) floor(
                Angle::normalize($swiss->siderealLongitude(Body::Sun, $instant)) / 30.0
            ),
        );

        self::assertNotNull($result);
        $diff = $drik->getTimestamp() - JulianDay::toUtc($result->julianDayUt)->getTimestamp();

        // Swiss-matching Lahiri is ≈ 10–11 minutes earlier than Drik.
        self::assertGreaterThan(540, $diff);
        self::assertLessThan(720, $diff);
    }
}
