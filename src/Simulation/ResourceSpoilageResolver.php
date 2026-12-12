<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;

final class ResourceSpoilageResolver
{
    /** @var list<ResourceType> */
    private const array PERISHABLE_RESOURCES = [
        ResourceType::FOOD,
        ResourceType::VEGETABLES,
        ResourceType::GRAIN,
        ResourceType::ARTIFICIAL_MEAT,
        ResourceType::MEDICINAL_PLANTS,
    ];

    /**
     * @param array<string, ResourceState> $resources
     * @param list<BuildingState> $buildings
     */
    public function resolve(array $resources, array $buildings, int $tick): ResourceSpoilageOutcome
    {
        if (($tick + 1) % GameBalance::HOURS_PER_GAME_DAY !== 0) {
            return new ResourceSpoilageOutcome($resources, []);
        }

        foreach ($buildings as $building) {
            if ($building->type === BuildingType::STORAGE) {
                return new ResourceSpoilageOutcome($resources, []);
            }
        }

        $events = [];

        foreach (self::PERISHABLE_RESOURCES as $type) {
            $resource = $resources[$type->value];

            if ($resource->quantity === 0) {
                continue;
            }

            $spoiled = intdiv(
                $resource->quantity * GameBalance::SPOILAGE_PERCENT_PER_DAY + 100 - 1,
                100,
            );
            $resources[$type->value] = new ResourceState(
                $type,
                $resource->quantity - $spoiled,
                $resource->capacity,
            );
            $events[] = new SimulationEvent(
                SimulationEventType::STOCK_SPOILED,
                SimulationSeverity::WARNING,
                $spoiled,
                $type,
            );
        }

        return new ResourceSpoilageOutcome($resources, $events);
    }
}
