<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;
use InvalidArgumentException;

final readonly class ColonySimulationState
{
    /** @var array<string, ResourceState> */
    private array $resources;

    /** @var list<BuildingState> */
    private array $buildings;

    /**
     * @param list<ResourceState> $resources
     * @param list<BuildingState> $buildings
     */
    public function __construct(
        public int $population,
        public int $morale,
        array $resources,
        array $buildings,
    ) {
        if ($population < 0) {
            throw new InvalidArgumentException('Population cannot be negative.');
        }

        if ($morale < 0 || $morale > 100) {
            throw new InvalidArgumentException('Morale must be between 0 and 100.');
        }

        $resourceMap = [];

        foreach ($resources as $resource) {
            if (!$resource instanceof ResourceState) {
                throw new InvalidArgumentException('Every resource must be a ResourceState.');
            }

            if (isset($resourceMap[$resource->type->value])) {
                throw new InvalidArgumentException(sprintf('Resource "%s" is duplicated.', $resource->type->value));
            }

            $resourceMap[$resource->type->value] = $resource;
        }

        foreach (ResourceType::cases() as $resourceType) {
            if (!isset($resourceMap[$resourceType->value])) {
                throw new InvalidArgumentException(sprintf('Resource "%s" is missing.', $resourceType->value));
            }
        }

        if (count($resourceMap) !== count(ResourceType::cases())) {
            throw new InvalidArgumentException('The simulation state contains an unsupported resource.');
        }

        $buildingKeys = [];

        foreach ($buildings as $building) {
            if (!$building instanceof BuildingState) {
                throw new InvalidArgumentException('Every building must be a BuildingState.');
            }

            if (isset($buildingKeys[$building->key])) {
                throw new InvalidArgumentException(sprintf('Building key "%s" is duplicated.', $building->key));
            }

            $buildingKeys[$building->key] = true;
        }

        $this->resources = $resourceMap;
        $this->buildings = array_values($buildings);
    }

    public function resource(ResourceType $type): ResourceState
    {
        return $this->resources[$type->value];
    }

    /** @return array<string, ResourceState> */
    public function resources(): array
    {
        return $this->resources;
    }

    /** @return list<BuildingState> */
    public function buildings(): array
    {
        return $this->buildings;
    }
}
