<?php

declare(strict_types=1);

namespace App\Enum;

enum BuildingType: string
{
    private const array CONSTRUCTION_METAL_REQUIREMENTS = [
        'habitat' => 100,
        'solar_array' => 100,
        'battery_storage' => 100,
        'oxygen_generator' => 100,
        'water_extractor' => 100,
        'greenhouse' => 100,
        'mining_facility' => 100,
        'maintenance_workshop' => 100,
        'airlock' => 100,
        'connection' => 50,
        'canteen' => 150,
        'bio_dome' => 150,
        'dorm' => 150,
        'cabin' => 100,
        'sick_bay' => 150,
        'storage' => 200,
        'processing_plant' => 250,
        'factory' => 300,
        'lab' => 150,
        'control_center' => 300,
        'bar' => 150,
        'multi_dome' => 250,
        'solar_panel' => 100,
        'wind_turbine' => 150,
        'power_collector' => 100,
        'water_tank' => 100,
        'mine' => 150,
        'landing_pad' => 300,
        'starport' => 2000,
        'radio_antenna' => 100,
        'anti_meteor_laser' => 350,
        'lightning_rod' => 100,
    ];

    private const array CONSTRUCTION_BIOPLASTIC_REQUIREMENTS = [
        'starport' => 1000,
    ];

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
            self::ANTI_METEOR_LASER,
            self::LIGHTNING_ROD,
        ];
    }

    public function constructionMetalRequirementPerLevel(): int
    {
        return self::CONSTRUCTION_METAL_REQUIREMENTS[$this->value];
    }

    /** @return array<string, int> */
    public function constructionResourceRequirementsPerLevel(): array
    {
        $requirements = [ResourceType::METALS->value => $this->constructionMetalRequirementPerLevel()];
        $bioplastic = self::CONSTRUCTION_BIOPLASTIC_REQUIREMENTS[$this->value] ?? 0;

        if ($bioplastic > 0) {
            $requirements[ResourceType::BIOPLASTIC->value] = $bioplastic;
        }

        return $requirements;
    }

    public function isExterior(): bool
    {
        return in_array($this, [
            self::SOLAR_ARRAY,
            self::WATER_EXTRACTOR,
            self::MINING_FACILITY,
            self::SOLAR_PANEL,
            self::WIND_TURBINE,
            self::POWER_COLLECTOR,
            self::WATER_TANK,
            self::MINE,
            self::LANDING_PAD,
            self::STARPORT,
            self::RADIO_ANTENNA,
            self::ANTI_METEOR_LASER,
            self::LIGHTNING_ROD,
        ], true);
    }

    public function isExteriorExtractor(): bool
    {
        return in_array($this, [self::WATER_EXTRACTOR, self::MINING_FACILITY, self::MINE], true);
    }
}
