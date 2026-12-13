<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;

final readonly class SimulationOutcome
{
    /**
     * @param array<string, ResourceState> $resources
     * @param array<string, int> $production
     * @param array<string, int> $consumption
     * @param array<string, int> $overflow
     * @param list<string> $poweredBuildingKeys
     * @param list<string> $unpoweredBuildingKeys
     * @param array<string, int> $buildingConditions
     * @param list<SimulationEvent> $events
     * @param list<ColonistState> $colonists
     * @param array<string, list<string>> $staffing
     * @param list<string> $unstaffedBuildingKeys
     * @param list<string> $disabledBuildingKeys
     * @param list<string> $destroyedBuildingKeys
     */
    public function __construct(
        public int $morale,
        public array $resources,
        public array $production,
        public array $consumption,
        public array $overflow,
        public array $poweredBuildingKeys,
        public array $unpoweredBuildingKeys,
        public array $buildingConditions,
        public int $foodDemand,
        public int $foodServed,
        public int $foodDiversityBonus,
        public array $events,
        public array $colonists,
        public int $population,
        public array $staffing,
        public array $unstaffedBuildingKeys,
        public array $disabledBuildingKeys,
        public array $destroyedBuildingKeys,
    ) {
    }

    public function resource(ResourceType $type): ResourceState
    {
        return $this->resources[$type->value];
    }

    public function produced(ResourceType $type): int
    {
        return $this->production[$type->value];
    }

    public function consumed(ResourceType $type): int
    {
        return $this->consumption[$type->value];
    }

    public function overflowed(ResourceType $type): int
    {
        return $this->overflow[$type->value];
    }
}
