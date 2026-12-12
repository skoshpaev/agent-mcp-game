<?php

declare(strict_types=1);

namespace App\Simulation;

final class GameBalance
{
    public const int FOOD_POINTS_PER_COLONIST_PER_TURN = 10;
    public const int OXYGEN_UNITS_PER_COLONIST_PER_TURN = 1;
    public const int WATER_DECILITERS_PER_COLONIST_PER_TURN = 1;
    public const int OXYGEN_SHORTAGE_HEALTH_DAMAGE = 50;
    public const int WATER_SHORTAGE_HEALTH_DAMAGE = 15;
    public const int FOOD_HEALTH_DAMAGE_PER_MISSING_POINT_DIVISOR = 2;
    public const int OXYGEN_SHORTAGE_PSYCHOLOGICAL_DAMAGE = 20;
    public const int WATER_SHORTAGE_PSYCHOLOGICAL_DAMAGE = 5;
    public const int FOOD_SHORTAGE_PSYCHOLOGICAL_DAMAGE = 5;
    public const int PSYCHOLOGICAL_RECOVERY_PER_TURN = 1;
}
