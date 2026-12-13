<?php

declare(strict_types=1);

namespace App\Simulation;

enum SimulationEventType: string
{
    case AIRLOCK_REQUIRED = 'airlock_required';
    case POWER_SHORTAGE = 'power_shortage';
    case BUILDING_INPUT_SHORTAGE = 'building_input_shortage';
    case FOOD_SHORTAGE = 'food_shortage';
    case OXYGEN_SHORTAGE = 'oxygen_shortage';
    case WATER_SHORTAGE = 'water_shortage';
    case STORAGE_OVERFLOW = 'storage_overflow';
    case COLONIST_DIED = 'colonist_died';
    case BUILDING_DESTROYED = 'building_destroyed';
    case STOCK_SPOILED = 'stock_spoiled';
    case STORM_STARTED = 'storm_started';
    case STORM_ENDED = 'storm_ended';
    case LIGHTNING_STRIKE = 'lightning_strike';
    case METEORITE_STRIKE = 'meteorite_strike';
    case METEORITE_INTERCEPTED = 'meteorite_intercepted';
}
