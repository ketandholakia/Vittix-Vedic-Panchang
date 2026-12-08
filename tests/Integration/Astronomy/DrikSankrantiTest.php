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

            // https://www.drikpanchang.com/sankranti/sankranti.html?year=2000
            'Makara 2000'     => ['2000-01-14 23:14', 'Makara'],
            'Kumbha 2000'     => ['2000-02-13 12:14', 'Kumbha'],
            'Meena 2000'      => ['2000-03-14 09:07', 'Meena'],
            'Mesha 2000'      => ['2000-04-13 17:38', 'Mesha'],
            'Vrishabha 2000'  => ['2000-05-14 14:31', 'Vrishabha'],
            'Mithuna 2000'    => ['2000-06-14 21:08', 'Mithuna'],
            'Karka 2000'      => ['2000-07-16 08:02', 'Karka'],
            'Simha 2000'      => ['2000-08-16 16:29', 'Simha'],
            'Kanya 2000'      => ['2000-09-16 16:27', 'Kanya'],
            'Tula 2000'       => ['2000-10-17 04:24', 'Tula'],
            'Vrishchika 2000' => ['2000-11-16 04:10', 'Vrishchika'],
            'Dhanu 2000'      => ['2000-12-15 18:46', 'Dhanu'],
            // https://www.drikpanchang.com/sankranti/sankranti.html?year=2012
            'Makara 2012'     => ['2012-01-15 01:00', 'Makara'],
            'Kumbha 2012'     => ['2012-02-13 14:00', 'Kumbha'],
            'Meena 2012'      => ['2012-03-14 10:53', 'Meena'],
            'Mesha 2012'      => ['2012-04-13 19:23', 'Mesha'],
            'Vrishabha 2012'  => ['2012-05-14 16:14', 'Vrishabha'],
            'Mithuna 2012'    => ['2012-06-14 22:48', 'Mithuna'],
            'Karka 2012'      => ['2012-07-16 09:39', 'Karka'],
            'Simha 2012'      => ['2012-08-16 18:02', 'Simha'],
            'Kanya 2012'      => ['2012-09-16 17:58', 'Kanya'],
            'Tula 2012'       => ['2012-10-17 05:54', 'Tula'],
            'Vrishchika 2012' => ['2012-11-16 05:41', 'Vrishchika'],
            'Dhanu 2012'      => ['2012-12-15 20:18', 'Dhanu'],
            // https://www.drikpanchang.com/sankranti/sankranti.html?year=2030 (a forecast, not used in the fit)
            'Makara 2030'     => ['2030-01-14 15:36', 'Makara'],
            'Kumbha 2030'     => ['2030-02-13 04:37', 'Kumbha'],
            'Meena 2030'      => ['2030-03-15 01:30', 'Meena'],
            'Mesha 2030'      => ['2030-04-14 09:59', 'Mesha'],
            'Vrishabha 2030'  => ['2030-05-15 06:50', 'Vrishabha'],
            'Mithuna 2030'    => ['2030-06-15 13:24', 'Mithuna'],
            'Karka 2030'      => ['2030-07-17 00:16', 'Karka'],
            'Simha 2030'      => ['2030-08-17 08:43', 'Simha'],
            'Kanya 2030'      => ['2030-09-17 08:42', 'Kanya'],
            'Tula 2030'       => ['2030-10-17 20:42', 'Tula'],
            'Vrishchika 2030' => ['2030-11-16 20:32', 'Vrishchika'],
            'Dhanu 2030'      => ['2030-12-16 11:10', 'Dhanu'],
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
