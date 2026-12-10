<?php

declare(strict_types=1);

namespace App\Enum;

enum BuildingType: string
{
    case HABITAT = 'habitat';
    case SOLAR_ARRAY = 'solar_array';
    case BATTERY_STORAGE = 'battery_storage';
    case OXYGEN_GENERATOR = 'oxygen_generator';
    case WATER_EXTRACTOR = 'water_extractor';
    case GREENHOUSE = 'greenhouse';
    case MINING_FACILITY = 'mining_facility';
    case MAINTENANCE_WORKSHOP = 'maintenance_workshop';
}
