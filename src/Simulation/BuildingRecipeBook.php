<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;
use InvalidArgumentException;

final class BuildingRecipeBook
{
    public function for(BuildingType $type): BuildingRecipe
    {
        return match ($type) {
            BuildingType::HABITAT => new BuildingRecipe(energyPerLevel: 15),
            BuildingType::SOLAR_ARRAY => new BuildingRecipe(
                energyPerLevel: 0,
                outputs: [ResourceType::ENERGY->value => 120],
            ),
            BuildingType::WIND_TURBINE => new BuildingRecipe(
                energyPerLevel: 0,
                outputs: [ResourceType::ENERGY->value => 80],
            ),
            BuildingType::BATTERY_STORAGE => new BuildingRecipe(
                energyPerLevel: 0,
                batteryTransferPerLevel: 100,
            ),
            BuildingType::POWER_COLLECTOR => new BuildingRecipe(
                energyPerLevel: 0,
                batteryTransferPerLevel: 100,
            ),
            BuildingType::WATER_TANK,
            BuildingType::STORAGE => new BuildingRecipe(energyPerLevel: 0),
            BuildingType::OXYGEN_GENERATOR => new BuildingRecipe(
                energyPerLevel: 15,
                inputs: [ResourceType::WATER->value => 10],
                outputs: [ResourceType::OXYGEN->value => 20],
            ),
            BuildingType::WATER_EXTRACTOR => new BuildingRecipe(
                energyPerLevel: 15,
                outputs: [ResourceType::WATER->value => 40],
            ),
            BuildingType::GREENHOUSE => new BuildingRecipe(
                energyPerLevel: 30,
                inputs: [ResourceType::WATER->value => 20],
                outputs: [ResourceType::FOOD->value => 150],
            ),
            BuildingType::MINING_FACILITY => new BuildingRecipe(
                energyPerLevel: 20,
                outputs: [ResourceType::METALS->value => 10],
            ),
            BuildingType::MAINTENANCE_WORKSHOP => new BuildingRecipe(energyPerLevel: 10),
            default => throw new InvalidArgumentException(sprintf('No simulation recipe is implemented for building type "%s".', $type->value)),
        };
    }
}
