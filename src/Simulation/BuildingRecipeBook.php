<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;

final class BuildingRecipeBook
{
    /** @var array<string, array{energy: int, inputs: array<string, int>, outputs: array<string, int>, battery: int}> */
    private const array RECIPES = [
        'habitat' => ['energy' => 15, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'solar_array' => ['energy' => 0, 'inputs' => [], 'outputs' => ['energy' => 120], 'battery' => 0],
        'battery_storage' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 100],
        'oxygen_generator' => ['energy' => 15, 'inputs' => ['water' => 10], 'outputs' => ['oxygen' => 20], 'battery' => 0],
        'water_extractor' => ['energy' => 15, 'inputs' => [], 'outputs' => ['water' => 40], 'battery' => 0],
        'greenhouse' => ['energy' => 30, 'inputs' => ['water' => 20], 'outputs' => ['food' => 150, 'medicinal_plants' => 100], 'battery' => 0],
        'mining_facility' => ['energy' => 20, 'inputs' => [], 'outputs' => ['metals' => 10], 'battery' => 0],
        'maintenance_workshop' => ['energy' => 10, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'airlock' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'connection' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'canteen' => ['energy' => 10, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'bio_dome' => ['energy' => 30, 'inputs' => ['water' => 20], 'outputs' => ['food' => 150, 'vegetables' => 20, 'grain' => 20, 'starch' => 10], 'battery' => 0],
        'dorm' => ['energy' => 5, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'cabin' => ['energy' => 5, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'sick_bay' => ['energy' => 15, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'storage' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'processing_plant' => ['energy' => 20, 'inputs' => ['iron_ore' => 4, 'starch' => 3], 'outputs' => ['metals' => 4, 'bioplastic' => 3], 'battery' => 0],
        'factory' => ['energy' => 30, 'inputs' => ['metals' => 4, 'bioplastic' => 2], 'outputs' => ['spare_parts' => 2, 'semiconductors' => 2], 'battery' => 0],
        'lab' => ['energy' => 15, 'inputs' => ['medicinal_plants' => 2000], 'outputs' => ['artificial_meat' => 4, 'medical_kits' => 1], 'battery' => 0],
        'control_center' => ['energy' => 20, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'bar' => ['energy' => 10, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'multi_dome' => ['energy' => 40, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'solar_panel' => ['energy' => 0, 'inputs' => [], 'outputs' => ['energy' => 120], 'battery' => 0],
        'wind_turbine' => ['energy' => 0, 'inputs' => [], 'outputs' => ['energy' => 80], 'battery' => 0],
        'power_collector' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 100],
        'water_tank' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'mine' => ['energy' => 20, 'inputs' => [], 'outputs' => ['iron_ore' => 10], 'battery' => 0],
        'landing_pad' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'starport' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'radio_antenna' => ['energy' => 10, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'anti_meteor_laser' => ['energy' => 25, 'inputs' => [], 'outputs' => [], 'battery' => 0],
        'lightning_rod' => ['energy' => 0, 'inputs' => [], 'outputs' => [], 'battery' => 0],
    ];

    public function for(BuildingType $type, ?MissionSettings $settings = null): BuildingRecipe
    {
        $recipe = self::RECIPES[$type->value];
        $override = $settings?->recipes[$type->value] ?? null;

        return new BuildingRecipe(
            energyPerLevel: $override['energy_per_level'] ?? $recipe['energy'],
            inputs: $override['inputs'] ?? $recipe['inputs'],
            outputs: $override['outputs'] ?? $recipe['outputs'],
            batteryTransferPerLevel: $override['battery_transfer_per_level'] ?? $recipe['battery'],
        );
    }

    /** @return array<string, array{energy_per_level: int, inputs: array<string, int>, outputs: array<string, int>, battery_transfer_per_level: int}> */
    public function configuration(): array
    {
        $configuration = [];

        foreach (self::RECIPES as $type => $recipe) {
            $configuration[$type] = [
                'energy_per_level' => $recipe['energy'],
                'inputs' => $recipe['inputs'],
                'outputs' => $recipe['outputs'],
                'battery_transfer_per_level' => $recipe['battery'],
            ];
        }

        return $configuration;
    }
}
