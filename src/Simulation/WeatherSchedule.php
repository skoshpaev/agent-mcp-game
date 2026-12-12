<?php

declare(strict_types=1);

namespace App\Simulation;

final class WeatherSchedule
{
    public const int STORM_PERIOD_HOURS = 240;
    public const int STORM_START_HOUR = 97;
    public const int STORM_DURATION_HOURS = 6;
    public const int LIGHTNING_HOUR_IN_STORM = 3;
    public const int METEORITE_PERIOD_HOURS = 720;
    public const int FIRST_METEORITE_HOUR = 360;

    public function isStorm(int $tick): bool
    {
        $hourInCycle = $tick % self::STORM_PERIOD_HOURS;

        return $hourInCycle >= self::STORM_START_HOUR
            && $hourInCycle < self::STORM_START_HOUR + self::STORM_DURATION_HOURS;
    }

    public function startsStorm(int $tick): bool
    {
        return $this->isStorm($tick) && !$this->isStorm($tick - 1);
    }

    public function endsStorm(int $tick): bool
    {
        return !$this->isStorm($tick) && $this->isStorm($tick - 1);
    }

    public function hasLightningStrike(int $tick): bool
    {
        return $this->isStorm($tick)
            && $tick % self::STORM_PERIOD_HOURS === self::STORM_START_HOUR + self::LIGHTNING_HOUR_IN_STORM - 1;
    }

    public function hasMeteoriteStrike(int $tick): bool
    {
        return $tick >= self::FIRST_METEORITE_HOUR
            && ($tick - self::FIRST_METEORITE_HOUR) % self::METEORITE_PERIOD_HOURS === 0;
    }
}
