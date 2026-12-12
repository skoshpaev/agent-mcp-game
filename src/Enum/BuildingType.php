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
    case AIRLOCK = 'airlock';
    case CONNECTION = 'connection';
    case CANTEEN = 'canteen';
    case BIO_DOME = 'bio_dome';
    case DORM = 'dorm';
    case CABIN = 'cabin';
    case SICK_BAY = 'sick_bay';
    case STORAGE = 'storage';
    case PROCESSING_PLANT = 'processing_plant';
    case FACTORY = 'factory';
    case LAB = 'lab';
    case CONTROL_CENTER = 'control_center';
    case ROBOTICS_FACILITY = 'robotics_facility';
    case BAR = 'bar';
    case MULTI_DOME = 'multi_dome';
    case SOLAR_PANEL = 'solar_panel';
    case WIND_TURBINE = 'wind_turbine';
    case POWER_COLLECTOR = 'power_collector';
    case WATER_TANK = 'water_tank';
    case MINE = 'mine';
    case LANDING_PAD = 'landing_pad';
    case STARPORT = 'starport';
    case RADIO_ANTENNA = 'radio_antenna';
    case TELESCOPE = 'telescope';
    case ANTI_METEOR_LASER = 'anti_meteor_laser';
    case LIGHTNING_ROD = 'lightning_rod';

    /** @return list<self> */
    public static function planetbaseTypes(): array
    {
        return [
            self::AIRLOCK,
            self::CONNECTION,
            self::OXYGEN_GENERATOR,
            self::CANTEEN,
            self::BIO_DOME,
            self::DORM,
            self::CABIN,
            self::SICK_BAY,
            self::STORAGE,
            self::PROCESSING_PLANT,
            self::FACTORY,
            self::LAB,
            self::CONTROL_CENTER,
            self::ROBOTICS_FACILITY,
            self::BAR,
            self::MULTI_DOME,
            self::SOLAR_PANEL,
            self::WIND_TURBINE,
            self::POWER_COLLECTOR,
            self::WATER_EXTRACTOR,
            self::WATER_TANK,
            self::MINE,
            self::LANDING_PAD,
            self::STARPORT,
            self::RADIO_ANTENNA,
            self::TELESCOPE,
            self::ANTI_METEOR_LASER,
            self::LIGHTNING_ROD,
        ];
    }

    public function hasImplementedRecipe(): bool
    {
        return $this !== self::SOLAR_PANEL;
    }

    public function constructionMetalCostPerLevel(): int
    {
        return match ($this) {
            self::HABITAT,
            self::SOLAR_ARRAY,
            self::BATTERY_STORAGE,
            self::OXYGEN_GENERATOR,
            self::WATER_EXTRACTOR,
            self::GREENHOUSE,
            self::MINING_FACILITY,
            self::MAINTENANCE_WORKSHOP,
            self::POWER_COLLECTOR,
            self::WATER_TANK,
            self::AIRLOCK,
            self::CABIN,
            self::SOLAR_PANEL,
            self::RADIO_ANTENNA,
            self::LIGHTNING_ROD => 100,
            self::CONNECTION => 50,
            self::DORM,
            self::CANTEEN,
            self::BAR,
            self::BIO_DOME,
            self::SICK_BAY,
            self::LAB,
            self::MINE,
            self::TELESCOPE => 150,
            self::WIND_TURBINE => 150,
            self::STORAGE => 200,
            self::PROCESSING_PLANT,
            self::MULTI_DOME => 250,
            self::FACTORY,
            self::CONTROL_CENTER,
            self::ROBOTICS_FACILITY,
            self::LANDING_PAD => 300,
            self::ANTI_METEOR_LASER => 350,
            self::STARPORT => 600,
            default => throw new \InvalidArgumentException(sprintf('Construction cost is not defined for building type "%s".', $this->value)),
        };
    }
}
