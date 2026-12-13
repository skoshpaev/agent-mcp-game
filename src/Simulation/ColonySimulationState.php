<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;
use App\Enum\ColonistProfession;
use InvalidArgumentException;

final readonly class ColonySimulationState
{
    /** @var array<string, ResourceState> */
    private array $resources;

    /** @var list<BuildingState> */
    private array $buildings;

    /** @var list<ColonistState> */
    private array $colonists;

    /**
     * @param list<mixed> $resources
     * @param list<mixed> $buildings
     * @param list<ColonistState>|null $colonists
     */
    public function __construct(
        public int $population,
        public int $morale,
        array $resources,
        array $buildings,
        public int $tick = 0,
        public int $starDistanceMilliAu = 1000,
        ?array $colonists = null,
        public ?MissionSettings $missionSettings = null,
        public string $worldKey = 'simulation',
    ) {
        if ($population < 0) {
            throw new InvalidArgumentException('Population cannot be negative.');
        }

        if ($morale < 0 || $morale > 100) {
            throw new InvalidArgumentException('Morale must be between 0 and 100.');
        }

        if ($tick < 0) {
            throw new InvalidArgumentException('Tick cannot be negative.');
        }

        if ($starDistanceMilliAu < 500 || $starDistanceMilliAu > 2000) {
            throw new InvalidArgumentException('Star distance must be between 500 and 2,000 milli-AU.');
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

        $buildingKeys = [];
        /** @var list<BuildingState> $validatedBuildings */
        $validatedBuildings = [];

        foreach ($buildings as $building) {
            if (!$building instanceof BuildingState) {
                throw new InvalidArgumentException('Every building must be a BuildingState.');
            }

            if (isset($buildingKeys[$building->key])) {
                throw new InvalidArgumentException(sprintf('Building key "%s" is duplicated.', $building->key));
            }

            $buildingKeys[$building->key] = true;
            $validatedBuildings[] = $building;
        }

        $this->resources = $resourceMap;
        $this->buildings = $validatedBuildings;

        if ($colonists === null) {
            $colonists = [];
            $professions = [
                ColonistProfession::BIOLOGIST,
                ColonistProfession::ENGINEER,
                ColonistProfession::MEDIC,
                ColonistProfession::WORKER,
                ColonistProfession::ENGINEER,
                ColonistProfession::GUARD,
                ColonistProfession::BIOLOGIST,
                ColonistProfession::WORKER,
                ColonistProfession::WORKER,
                ColonistProfession::MEDIC,
                ColonistProfession::GUARD,
                ColonistProfession::ENGINEER,
            ];

            for ($index = 1; $index <= $population; ++$index) {
                $colonists[] = new ColonistState(
                    sprintf('simulation-colonist-%d', $index),
                    $professions[($index - 1) % count($professions)],
                    100,
                    $morale,
                );
            }
        }

        foreach ($colonists as $colonist) {
            if ($colonist->health === 0) {
                throw new InvalidArgumentException('Only living colonists can enter the turn simulator.');
            }
        }

        if (count($colonists) !== $population) {
            throw new InvalidArgumentException('Population must match the living colonist states.');
        }

        usort($colonists, static fn (ColonistState $left, ColonistState $right): int => strcmp($left->key, $right->key));
        $this->colonists = $colonists;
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

    /** @return list<ColonistState> */
    public function colonists(): array
    {
        return $this->colonists;
    }
}
