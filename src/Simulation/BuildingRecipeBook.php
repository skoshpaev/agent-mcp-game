<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;

final class BuildingRecipeBook
{
    public function for(BuildingType $type): BuildingRecipe
    {
        return match ($type) {
            BuildingType::HABITAT => new BuildingRecipe(energyPerLevel: 15),
            BuildingType::SOLAR_ARRAY => new BuildingRecipe(
                energyPerLevel: 0,
                outputType: ResourceType::ENERGY,
                outputPerLevel: 120,
            ),
            BuildingType::BATTERY_STORAGE => new BuildingRecipe(
                energyPerLevel: 0,
                batteryTransferPerLevel: 100,
            ),
            BuildingType::OXYGEN_GENERATOR => new BuildingRecipe(
                energyPerLevel: 15,
                outputType: ResourceType::OXYGEN,
                outputPerLevel: 20,
            ),
            BuildingType::WATER_EXTRACTOR => new BuildingRecipe(
                energyPerLevel: 15,
                outputType: ResourceType::WATER,
                outputPerLevel: 40,
            ),
            BuildingType::GREENHOUSE => new BuildingRecipe(
                energyPerLevel: 30,
                outputType: ResourceType::FOOD,
                outputPerLevel: 150,
                inputType: ResourceType::WATER,
                inputPerLevel: 20,
            ),
            BuildingType::MINING_FACILITY => new BuildingRecipe(
                energyPerLevel: 20,
                outputType: ResourceType::METALS,
                outputPerLevel: 10,
            ),
            BuildingType::MAINTENANCE_WORKSHOP => new BuildingRecipe(energyPerLevel: 10),
        };
    }
}
