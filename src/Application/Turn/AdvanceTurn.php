<?php

declare(strict_types=1);

namespace App\Application\Turn;

use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\IdempotencyConflict;
use App\Application\Turn\TurnException\WorldNotFound;
use App\Application\Turn\TurnException\WorldNotRunning;
use App\Application\Turn\TurnException\WorldVersionConflict;
use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\ResourceStock;
use App\Entity\SimulationEventRecord;
use App\Entity\TurnCommand;
use App\Entity\TurnSnapshot;
use App\Enum\ResourceType;
use App\Enum\BuildingType;
use App\Enum\WorldStatus;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ColonistRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\TurnCommandRepository;
use App\Repository\WorldRepository;
use App\Simulation\BuildingState;
use App\Simulation\ColonistState;
use App\Simulation\ColonySimulationState;
use App\Simulation\DeterministicTurnSimulator;
use App\Simulation\MissionSettings;
use App\Simulation\ResourceState;
use App\Simulation\SimulationEvent;
use App\Simulation\TurnPlan;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Throwable;

final class AdvanceTurn
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WorldRepository $worlds,
        private readonly ColonyRepository $colonies,
        private readonly ResourceStockRepository $stocks,
        private readonly BuildingRepository $buildings,
        private readonly ColonistRepository $colonists,
        private readonly TurnCommandRepository $commands,
        private readonly DeterministicTurnSimulator $simulator,
    ) {
    }

    public function advance(
        string $worldKey,
        string $colonyKey,
        int $expectedVersion,
        string $idempotencyKey,
        TurnPlan $plan,
    ): TurnResult {
        if ($expectedVersion < 0) {
            throw new InvalidArgumentException('Expected world version cannot be negative.');
        }

        $payloadHash = hash('sha256', json_encode([
            'world' => $worldKey,
            'colony' => $colonyKey,
            'expected_version' => $expectedVersion,
            'plan' => $plan->toArray(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        try {
            return $this->entityManager->getConnection()->transactional(function () use (
                $worldKey,
                $colonyKey,
                $expectedVersion,
                $idempotencyKey,
                $payloadHash,
                $plan,
            ): TurnResult {
                $world = $this->worlds->findOneByKeyForUpdate($worldKey);

                if ($world === null) {
                    throw new WorldNotFound($worldKey);
                }

                $previousCommand = $this->commands->findOneByWorldAndKey($world, $idempotencyKey);

                if ($previousCommand !== null) {
                    if (!hash_equals($previousCommand->getPayloadHash(), $payloadHash)) {
                        throw new IdempotencyConflict($idempotencyKey);
                    }

                    return new TurnResult($previousCommand->getResult());
                }

                if ($world->getStatus() !== WorldStatus::RUNNING) {
                    throw new WorldNotRunning($worldKey);
                }

                if ($world->getVersion() !== $expectedVersion) {
                    throw new WorldVersionConflict($expectedVersion, $world->getVersion());
                }

                $colony = $this->colonies->findOneByWorldAndKey($world, $colonyKey);

                if ($colony === null) {
                    throw new ColonyNotFound($colonyKey);
                }

                $buildingMap = $this->applyBuildingCommands($colony, $plan);
                [$resourceStates, $stockMap] = $this->resourceStates($colony);
                $buildingStates = $this->buildingStates($buildingMap);
                $colonistMap = [];
                $colonistStates = [];

                foreach ($this->colonists->findByWorldAndColonyKeys($worldKey, $colonyKey) as $colonist) {
                    if (!$colonist->isAlive()) {
                        continue;
                    }

                    $colonistMap[$colonist->getKey()] = $colonist;
                    $colonistStates[] = new ColonistState(
                        $colonist->getKey(),
                        $colonist->getProfession(),
                        $colonist->getHealth(),
                        $colonist->getPsychologicalCondition(),
                    );
                }
                $outcome = $this->simulator->resolve(
                    new ColonySimulationState(
                        $colony->getPopulation(),
                        $colony->getMorale(),
                        $resourceStates,
                        $buildingStates,
                        $world->getCurrentTick(),
                        $world->getStarDistanceMilliAu(),
                        $colonistStates,
                        MissionSettings::fromArray($world->getGameSettings()),
                        $world->getKey(),
                    ),
                    $plan,
                );

                foreach ($outcome->buildingConditions as $key => $condition) {
                    $building = $buildingMap[$key];

                    if ($condition === 0) {
                        $this->entityManager->remove($building);
                        unset($buildingMap[$key]);

                        continue;
                    }

                    $building->setOperations(
                        $building->isEnabled(),
                        $condition,
                        $building->getPriority(),
                        $building->getLevel(),
                    );
                }

                foreach ($outcome->colonists as $colonistState) {
                    $colonistMap[$colonistState->key]->setCondition(
                        $colonistState->health,
                        $colonistState->psychologicalCondition,
                    );
                }

                $world->advanceOneTurn();
                $hasStarport = array_any(
                    $buildingMap,
                    static fn (Building $building): bool => $building->getType() === BuildingType::STARPORT,
                ) || $this->buildings->hasStarportInWorldExceptColony($world, $colony);
                if ($hasStarport) {
                    $world->finish(WorldStatus::COMPLETED);
                } elseif ($outcome->population === 0 && $this->colonists->countLivingByWorldExceptColony($world, $colony) === 0) {
                    $world->finish(WorldStatus::DEFEATED);
                }
                $colony->setPopulation($outcome->population);
                $colony->setMorale($outcome->morale);
                $tick = $world->getCurrentTick();
                $version = $world->getVersion();
                $snapshotResources = [];

                foreach (ResourceType::cases() as $resourceType) {
                    $resourceKey = $resourceType->value;
                    $state = $outcome->resource($resourceType);
                    $production = $outcome->produced($resourceType);
                    $consumption = $outcome->consumed($resourceType);
                    $overflow = $outcome->overflowed($resourceType);
                    $stockMap[$resourceKey]->applyTurnResult($state, $production, $consumption);
                    $snapshotResources[$resourceKey] = [
                        'quantity' => $state->quantity,
                        'capacity' => $state->capacity,
                        'production' => $production,
                        'consumption' => $consumption,
                        'overflow' => $overflow,
                    ];
                }

                foreach ($outcome->events as $event) {
                    $this->entityManager->persist(new SimulationEventRecord($colony, $tick, $event));
                }

                $snapshot = new TurnSnapshot(
                    $colony,
                    $tick,
                    $version,
                    $outcome->population,
                    $outcome->morale,
                    $snapshotResources,
                    $this->buildingSnapshot($buildingMap),
                );
                $this->entityManager->persist($snapshot);

                $result = new TurnResult([
                    'world' => ['key' => $world->getKey(), 'tick' => $tick, 'version' => $version, 'status' => $world->getStatus()->value],
                    'colony' => [
                        'key' => $colony->getKey(),
                        'population' => $outcome->population,
                        'morale' => $outcome->morale,
                    ],
                    'plan' => $plan->toArray(),
                    'food' => ['demand' => $outcome->foodDemand, 'served' => $outcome->foodServed, 'diversity_bonus' => $outcome->foodDiversityBonus],
                    'resources' => $snapshotResources,
                    'buildings' => [
                        'powered' => $outcome->poweredBuildingKeys,
                        'unpowered' => $outcome->unpoweredBuildingKeys,
                        'condition' => $outcome->buildingConditions,
                        'staffing' => $outcome->staffing,
                        'unstaffed' => $outcome->unstaffedBuildingKeys,
                        'disabled' => $outcome->disabledBuildingKeys,
                        'destroyed' => $outcome->destroyedBuildingKeys,
                    ],
                    'events' => array_map(static fn (SimulationEvent $event): array => [
                        'type' => $event->type->value,
                        'severity' => $event->severity->value,
                        'amount' => $event->amount,
                        'resource' => $event->resource?->value,
                        'building_key' => $event->buildingKey,
                    ], $outcome->events),
                ]);

                $this->entityManager->persist(new TurnCommand(
                    $world,
                    $idempotencyKey,
                    $payloadHash,
                    $tick,
                    $version,
                    $result->toArray(),
                ));
                $this->entityManager->flush();

                return $result;
            });
        } catch (Throwable $exception) {
            $this->entityManager->clear();
            throw $exception;
        }
    }

    /** @return array{list<ResourceState>, array<string, ResourceStock>} */
    private function resourceStates(Colony $colony): array
    {
        $stocks = $this->stocks->findBy(['colony' => $colony]);
        $stockMap = [];
        $states = [];

        foreach ($stocks as $stock) {
            $key = $stock->getType()->value;
            $stockMap[$key] = $stock;
            $states[] = new ResourceState($stock->getType(), $stock->getQuantity(), $stock->getBaseCapacity());
        }

        foreach (ResourceType::cases() as $resourceType) {
            if (!isset($stockMap[$resourceType->value])) {
                throw new InvalidArgumentException(sprintf('Colony is missing the "%s" resource stock.', $resourceType->value));
            }
        }

        return [$states, $stockMap];
    }

    /** @return array<string, Building> */
    private function applyBuildingCommands(Colony $colony, TurnPlan $plan): array
    {
        $buildingMap = [];

        foreach ($this->buildings->findBy(['colony' => $colony], ['priority' => 'ASC', 'key' => 'ASC']) as $building) {
            $buildingMap[$building->getKey()] = $building;
        }

        $constructions = 0;

        foreach ($plan->buildingCommands as $command) {
            if ($command->isConstruction()) {
                if (isset($buildingMap[$command->key])) {
                    throw new InvalidArgumentException(sprintf('Building key "%s" already exists in this colony.', $command->key));
                }

                if (count($buildingMap) >= 32) {
                    throw new InvalidArgumentException('A colony cannot contain more than 32 buildings.');
                }

                if (++$constructions > 1) {
                    throw new InvalidArgumentException('Only one building can be constructed per turn.');
                }

                $building = new Building(
                    $colony,
                    $command->key,
                    $command->constructionType ?? throw new InvalidArgumentException('A new building requires a supported type.'),
                    $command->enabled ?? true,
                    100,
                    $command->priority ?? 100,
                    $command->level,
                );
                $buildingMap[$command->key] = $building;
                $this->entityManager->persist($building);

                continue;
            }

            $building = $buildingMap[$command->key] ?? null;

            if ($building === null) {
                throw new InvalidArgumentException(sprintf('Building "%s" does not exist in this colony.', $command->key));
            }

            $building->setOperations(
                $command->enabled ?? $building->isEnabled(),
                $building->getCondition(),
                $command->priority ?? $building->getPriority(),
                $building->getLevel(),
            );
        }

        return $buildingMap;
    }

    /** @param array<string, Building> $buildingMap
     *  @return list<BuildingState>
     */
    private function buildingStates(array $buildingMap): array
    {
        return array_map(
            static fn (Building $building): BuildingState => new BuildingState(
                $building->getKey(),
                $building->getType(),
                $building->isEnabled(),
                $building->getCondition(),
                $building->getPriority(),
                $building->getLevel(),
            ),
            array_values($buildingMap),
        );
    }

    /** @param array<string, Building> $buildingMap
     *  @return list<array{key: string, type: string, enabled: bool, condition: int, priority: int, level: int}>
     */
    private function buildingSnapshot(array $buildingMap): array
    {
        $buildings = array_values($buildingMap);
        usort($buildings, static fn (Building $left, Building $right): int =>
            $left->getPriority() <=> $right->getPriority() ?: strcmp($left->getKey(), $right->getKey()));

        return array_map(static fn (Building $building): array => [
            'key' => $building->getKey(),
            'type' => $building->getType()->value,
            'enabled' => $building->isEnabled(),
            'condition' => $building->getCondition(),
            'priority' => $building->getPriority(),
            'level' => $building->getLevel(),
        ], $buildings);
    }
}
