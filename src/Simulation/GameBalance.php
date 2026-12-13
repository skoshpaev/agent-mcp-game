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
    public const int MINIMUM_HEALTH_FOR_WORK = 30;
    public const int MINIMUM_PSYCHOLOGICAL_CONDITION_FOR_WORK = 30;
    public const int CANTEEN_PSYCHOLOGICAL_RECOVERY_PER_TURN = 1;
    public const int DORM_PSYCHOLOGICAL_RECOVERY_PER_TURN = 1;
    public const int CABIN_PSYCHOLOGICAL_RECOVERY_PER_TURN = 2;
    public const int BAR_PSYCHOLOGICAL_RECOVERY_PER_TURN = 3;
    public const int MULTI_DOME_PSYCHOLOGICAL_RECOVERY_PER_TURN = 4;
    public const int MULTI_DOME_HEALTH_RECOVERY_PER_TURN = 1;
    public const int SICK_BAY_HEALTH_PER_MEDICAL_KIT = 10;
    public const int SPOILAGE_PERCENT_PER_DAY = 1;
    public const int HOURS_PER_GAME_DAY = 24;
    public const int STORM_WIND_TURBINE_MULTIPLIER = 3;
}
