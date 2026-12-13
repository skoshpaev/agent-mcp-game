<?php

declare(strict_types=1);

namespace App\Application\Query;

use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\WorldNotFound;
use App\Entity\Building;
use App\Entity\Colonist;
use App\Entity\Colony;
use App\Entity\ResourceStock;
use App\Enum\ResourceType;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ColonistRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use App\Simulation\BuildingState;
use App\Simulation\ColonistState;
use App\Simulation\ColonySimulationState;
use App\Simulation\DeterministicTurnSimulator;
use App\Simulation\MissionSettings;
use App\Simulation\ResourceState;
use App\Simulation\SimulationOutcome;
use App\Simulation\TurnPlan;

final class ColonyForecastService
{
    public function __construct(
        private readonly WorldRepository $worlds,
        private readonly ColonyRepository $colonies,
        private readonly ResourceStockRepository $stocks,
        private readonly BuildingRepository $buildings,
        private readonly ColonistRepository $colonists,
        private readonly DeterministicTurnSimulator $simulator,
    ) {
    }

    /** @return array<string, mixed> */
    public function nextTurn(string $worldKey, string $colonyKey, int $foodToCanteen): array
    {
        $world = $this->worlds->findOneByKey($worldKey);

        if ($world === null) {
            throw new WorldNotFound($worldKey);
        }

        $colony = $this->colonies->findOneByWorldAndKey($world, $colonyKey);

        if ($colony === null) {
            throw new ColonyNotFound($colonyKey);
        }

        $resources = array_map(
            static fn (ResourceStock $stock): ResourceState => new ResourceState($stock->getType(), $stock->getQuantity(), $stock->getBaseCapacity()),
            $this->stocks->findBy(['colony' => $colony]),
        );
        $buildings = array_map(
            static fn (Building $building): BuildingState => new BuildingState(
                $building->getKey(),
                $building->getType(),
                $building->isEnabled(),
                $building->getCondition(),
                $building->getPriority(),
                $building->getLevel(),
            ),
            $this->buildings->findBy(['colony' => $colony]),
        );
        $colonistStates = array_map(
            static fn (Colonist $colonist): ColonistState => new ColonistState(
                $colonist->getKey(),
                $colonist->getProfession(),
                $colonist->getHealth(),
                $colonist->getPsychologicalCondition(),
            ),
            array_values(array_filter(
                $this->colonists->findByWorldAndColonyKeys($worldKey, $colonyKey),
                static fn (Colonist $colonist): bool => $colonist->isAlive(),
            )),
        );
        $outcome = $this->simulator->resolve(
            new ColonySimulationState(
                $colony->getPopulation(),
                $colony->getMorale(),
                $resources,
                $buildings,
                $world->getCurrentTick(),
                $world->getStarDistanceMilliAu(),
                $colonistStates,
                MissionSettings::fromArray($world->getGameSettings()),
                $world->getKey(),
            ),
            new TurnPlan($foodToCanteen),
        );

        return [
            'world' => [
                'key' => $world->getKey(),
                'tick' => $world->getCurrentTick(),
                'version' => $world->getVersion(),
                'star_distance_milli_au' => $world->getStarDistanceMilliAu(),
                'game_settings' => $world->getGameSettings(),
            ],
            'colony' => [
                'key' => $colony->getKey(),
                'population' => $outcome->population,
                'morale' => $colony->getMorale(),
            ],
            'forecast' => self::outcomeView($outcome, $foodToCanteen, $world->getCurrentTick() + 1),
        ];
    }

    /** @return array<string, mixed> */
    private static function outcomeView(SimulationOutcome $outcome, int $foodToCanteen, int $nextTick): array
    {
        $resources = [];

        foreach (ResourceType::cases() as $type) {
            $resource = $outcome->resource($type);
            $resources[$type->value] = [
                'quantity' => $resource->quantity,
                'capacity' => $resource->capacity,
                'production' => $outcome->produced($type),
                'consumption' => $outcome->consumed($type),
                'overflow' => $outcome->overflowed($type),
            ];
            if (in_array($type, [ResourceType::VEGETABLES, ResourceType::GRAIN, ResourceType::ARTIFICIAL_MEAT], true)) {
                $resources[$type->value]['unit'] = 'grams';
            }
        }

        return [
            'tick' => $nextTick,
            'morale' => $outcome->morale,
            'population' => $outcome->population,
            'food' => [
                'demand' => $outcome->foodDemand,
                'allocated' => $foodToCanteen,
                'served' => $outcome->foodServed,
                'diversity_bonus' => $outcome->foodDiversityBonus,
            ],
            'resources' => $resources,
            'buildings' => [
                'powered' => $outcome->poweredBuildingKeys,
                'unpowered' => $outcome->unpoweredBuildingKeys,
                'condition' => $outcome->buildingConditions,
                'staffing' => $outcome->staffing,
                'unstaffed' => $outcome->unstaffedBuildingKeys,
                'disabled' => $outcome->disabledBuildingKeys,
                'destroyed' => $outcome->destroyedBuildingKeys,
            ],
            'events' => array_map(static fn ($event): array => [
                'type' => $event->type->value,
                'severity' => $event->severity->value,
                'amount' => $event->amount,
                'resource' => $event->resource?->value,
                'building_key' => $event->buildingKey,
            ], $outcome->events),
        ];
    }
}
