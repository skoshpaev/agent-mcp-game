<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Simulation\WeatherSchedule;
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
}
