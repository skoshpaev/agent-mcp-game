<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Simulation\WeatherSchedule;
use App\Simulation\MissionSettings;
use PHPUnit\Framework\TestCase;

final class WeatherScheduleTest extends TestCase
{
    public function testStormsAreRareFixedSixHourPeriodsAndRepeatExactly(): void
    {
        $schedule = new WeatherSchedule();

        self::assertFalse($schedule->isStorm(96));
        self::assertTrue($schedule->startsStorm(97));
        self::assertTrue($schedule->isStorm(102));
        self::assertTrue($schedule->endsStorm(103));
        self::assertTrue($schedule->startsStorm(337));
        self::assertTrue($schedule->isStorm(337 + 5));
        self::assertTrue($schedule->endsStorm(337 + 6));
        self::assertTrue($schedule->hasLightningStrike(99));
        self::assertFalse($schedule->hasLightningStrike(98));
    }

    public function testMeteoriteStrikesRepeatEveryThirtyDays(): void
    {
        $schedule = new WeatherSchedule();

        self::assertFalse($schedule->hasMeteoriteStrike(359));
        self::assertTrue($schedule->hasMeteoriteStrike(360));
        self::assertTrue($schedule->hasMeteoriteStrike(1080));
        self::assertFalse($schedule->hasMeteoriteStrike(361));
    }

    public function testMissionWeatherSettingsAreDeterministicAndCanDisableEvents(): void
    {
        $schedule = new WeatherSchedule();
        $settings = MissionSettings::fromArray([
            'weather' => ['storm_probability_percent' => 0, 'meteorite_probability_percent' => 0],
        ]);

        self::assertFalse($schedule->isStorm(97, $settings, 'custom-world'));
        self::assertFalse($schedule->hasMeteoriteStrike(360, $settings, 'custom-world'));

        $probabilisticSettings = MissionSettings::fromArray([
            'weather' => ['storm_probability_percent' => 47, 'meteorite_probability_percent' => 53],
        ]);
        self::assertSame(
            $schedule->isStorm(97, $probabilisticSettings, 'custom-world'),
            $schedule->isStorm(97, $probabilisticSettings, 'custom-world'),
        );
        self::assertSame(
            $schedule->hasMeteoriteStrike(360, $probabilisticSettings, 'custom-world'),
            $schedule->hasMeteoriteStrike(360, $probabilisticSettings, 'custom-world'),
        );
    }
}
