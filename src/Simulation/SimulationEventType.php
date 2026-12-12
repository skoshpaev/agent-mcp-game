<?php

declare(strict_types=1);

namespace App\Simulation;

enum SimulationEventType: string
{
    case POWER_SHORTAGE = 'power_shortage';
    case BUILDING_INPUT_SHORTAGE = 'building_input_shortage';
    case FOOD_SHORTAGE = 'food_shortage';
    case OXYGEN_SHORTAGE = 'oxygen_shortage';
    case WATER_SHORTAGE = 'water_shortage';
    case STORAGE_OVERFLOW = 'storage_overflow';
    case COLONIST_DIED = 'colonist_died';
    case STOCK_SPOILED = 'stock_spoiled';
}
