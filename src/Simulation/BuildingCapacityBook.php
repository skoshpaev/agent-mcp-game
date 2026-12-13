<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;

final class BuildingCapacityBook
{
    /** @var list<ResourceType> */
    private const array STORAGE_RESOURCES = [
        ResourceType::FOOD,
        ResourceType::METALS,
        ResourceType::VEGETABLES,
        ResourceType::GRAIN,
        ResourceType::ARTIFICIAL_MEAT,
        ResourceType::STARCH,
        ResourceType::IRON_ORE,
        ResourceType::BIOPLASTIC,
        ResourceType::SPARE_PARTS,
        ResourceType::SEMICONDUCTORS,
        ResourceType::MEDICINAL_PLANTS,
        ResourceType::MEDICAL_KITS,
    ];

    /**
     * @param list<BuildingState> $buildings
     * @return array<string, int>
     */
    public function additionalCapacity(array $buildings): array
    {
        $capacity = array_fill_keys(array_map(static fn (ResourceType $type): string => $type->value, ResourceType::cases()), 0);

        foreach ($buildings as $building) {
            match ($building->type) {
                BuildingType::POWER_COLLECTOR => $capacity[ResourceType::ENERGY->value] += 1000 * $building->level,
                BuildingType::WATER_TANK => $capacity[ResourceType::WATER->value] += 2500 * $building->level,
                BuildingType::STORAGE => $this->addStorageCapacity($capacity, $building->level),
                default => null,
            };
        }

        return $capacity;
    }

    /** @param array<string, int> $capacity */
    private function addStorageCapacity(array &$capacity, int $level): void
    {
        foreach (self::STORAGE_RESOURCES as $resourceType) {
            $perLevel = in_array($resourceType, [ResourceType::MEDICINAL_PLANTS, ResourceType::VEGETABLES, ResourceType::GRAIN, ResourceType::ARTIFICIAL_MEAT], true)
                ? 1_000_000
                : 1000;
            $capacity[$resourceType->value] += $perLevel * $level;
        }
    }
}
