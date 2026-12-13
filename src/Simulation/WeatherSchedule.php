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

    public function isStorm(int $tick, ?MissionSettings $settings = null, string $worldKey = 'simulation'): bool
    {
        $weather = ($settings ?? MissionSettings::defaults())->weather;
        $period = $weather['storm_period_hours'];
        $hourInCycle = $tick % $period;
        $cycle = intdiv($tick, $period);

        return $hourInCycle >= $weather['storm_start_hour']
            && $hourInCycle < $weather['storm_start_hour'] + $weather['storm_duration_hours']
            && $this->occurs($worldKey, 'storm', $cycle, $weather['storm_probability_percent']);
    }

    public function startsStorm(int $tick, ?MissionSettings $settings = null, string $worldKey = 'simulation'): bool
    {
        return $this->isStorm($tick, $settings, $worldKey) && !$this->isStorm($tick - 1, $settings, $worldKey);
    }

    public function endsStorm(int $tick, ?MissionSettings $settings = null, string $worldKey = 'simulation'): bool
    {
        return !$this->isStorm($tick, $settings, $worldKey) && $this->isStorm($tick - 1, $settings, $worldKey);
    }

    public function hasLightningStrike(int $tick, ?MissionSettings $settings = null, string $worldKey = 'simulation'): bool
    {
        $weather = ($settings ?? MissionSettings::defaults())->weather;

        return $this->isStorm($tick, $settings, $worldKey)
            && $tick % $weather['storm_period_hours'] === $weather['storm_start_hour'] + min(self::LIGHTNING_HOUR_IN_STORM - 1, $weather['storm_duration_hours'] - 1);
    }

    public function hasMeteoriteStrike(int $tick, ?MissionSettings $settings = null, string $worldKey = 'simulation'): bool
    {
        $weather = ($settings ?? MissionSettings::defaults())->weather;

        if ($tick < $weather['first_meteorite_hour']
            || ($tick - $weather['first_meteorite_hour']) % $weather['meteorite_period_hours'] !== 0) {
            return false;
        }

        $cycle = intdiv($tick - $weather['first_meteorite_hour'], $weather['meteorite_period_hours']);

        return $this->occurs($worldKey, 'meteorite', $cycle, $weather['meteorite_probability_percent']);
    }

    private function occurs(string $worldKey, string $event, int $cycle, int $probability): bool
    {
        if ($probability === 0) {
            return false;
        }

        if ($probability === 100) {
            return true;
        }

        $bucket = hexdec(substr(hash('sha256', $worldKey.'|'.$event.'|'.$cycle), 0, 8)) % 100;

        return $bucket < $probability;
    }
}
