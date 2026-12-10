<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;
use InvalidArgumentException;

final class DeterministicTurnSimulator
{
    public function __construct(private readonly BuildingRecipeBook $recipes)
    {
    }

    public function resolve(ColonySimulationState $state, TurnPlan $plan): SimulationOutcome
    {
        $resources = $state->resources();
        $buildingMap = [];

        foreach ($state->buildings() as $building) {
            $buildingMap[$building->key] = $building;
        }

        $repairedBuildingSet = [];
        $repairCost = 0;

        foreach ($plan->buildingCommands as $command) {
            if (!$command->repair) {
                continue;
            }

            $building = $buildingMap[$command->key] ?? null;

            if ($building === null) {
                throw new InvalidArgumentException(sprintf('Building "%s" does not exist and cannot be repaired.', $command->key));
            }

            if ($building->condition === 100) {
                throw new InvalidArgumentException(sprintf('Building "%s" is already at full condition.', $command->key));
            }

            $repairCost += $command->repairMetalCost($building->condition, $building->level);
            $repairedBuildingSet[$command->key] = true;
            $buildingMap[$command->key] = new BuildingState(
                $building->key,
                $building->type,
                $building->enabled,
                100,
                $building->priority,
                $building->level,
            );
        }

        $buildings = array_values($buildingMap);
        usort($buildings, static fn (BuildingState $left, BuildingState $right): int =>
            $left->priority <=> $right->priority ?: strcmp($left->key, $right->key));

        $production = $this->emptyResourceMap();
        $consumption = $this->emptyResourceMap();
        $overflow = $this->emptyResourceMap();
        $events = [];
        $solarGeneration = 0;
        $batteryDischargeLimit = 0;
        $batteryChargeLimit = 0;
        $constructionCost = $plan->constructionMetalCost();
        $actionCost = $constructionCost + $repairCost;
        $metalStock = $resources[ResourceType::METALS->value];

        if ($actionCost > $metalStock->quantity) {
            throw new InvalidArgumentException('Building actions exceed the available metal stock.');
        }

        if ($actionCost > 0) {
            $resources[ResourceType::METALS->value] = new ResourceState(
                ResourceType::METALS,
                $metalStock->quantity - $actionCost,
                $metalStock->capacity,
            );
            $consumption[ResourceType::METALS->value] = $actionCost;
        }

        foreach ($buildings as $building) {
            if (!$building->enabled || $building->condition === 0) {
                continue;
            }

            $recipe = $this->recipes->for($building->type);

            if ($building->type === BuildingType::SOLAR_ARRAY) {
                $solarGeneration += $this->conditionAdjusted($recipe->outputPerLevel, $building);
            }

            if ($building->type === BuildingType::BATTERY_STORAGE) {
                $transferLimit = $this->conditionAdjusted($recipe->batteryTransferPerLevel, $building);
                $batteryDischargeLimit += $transferLimit;
                $batteryChargeLimit += $transferLimit;
            }
        }

        $production[ResourceType::ENERGY->value] = $solarGeneration;
        $energyStock = $resources[ResourceType::ENERGY->value];
        $availablePower = $solarGeneration + min($energyStock->quantity, $batteryDischargeLimit);
        $poweredBuildingKeys = [];
        $unpoweredBuildingKeys = [];
        $poweredBuildingSet = [];
        $poweredEnergyUse = 0;
        $unmetPower = 0;

        foreach ($buildings as $building) {
            if (!$building->enabled || $building->condition === 0) {
                $unpoweredBuildingKeys[] = $building->key;

                continue;
            }

            if (in_array($building->type, [BuildingType::SOLAR_ARRAY, BuildingType::BATTERY_STORAGE], true)) {
                $poweredBuildingKeys[] = $building->key;
                $poweredBuildingSet[$building->key] = true;

                continue;
            }

            $energyRequired = $this->recipes->for($building->type)->energyPerLevel * $building->level;

            if ($availablePower >= $energyRequired) {
                $availablePower -= $energyRequired;
                $poweredEnergyUse += $energyRequired;
                $poweredBuildingKeys[] = $building->key;
                $poweredBuildingSet[$building->key] = true;

                continue;
            }

            $unpoweredBuildingKeys[] = $building->key;
            $unmetPower += $energyRequired - $availablePower;
        }

        if ($unmetPower > 0) {
            $events[] = new SimulationEvent(
                SimulationEventType::POWER_SHORTAGE,
                SimulationSeverity::WARNING,
                $unmetPower,
                ResourceType::ENERGY,
            );
        }

        $batteryDischarged = min(
            max(0, $poweredEnergyUse - $solarGeneration),
            $energyStock->quantity,
            $batteryDischargeLimit,
        );
        $energyAfterDischarge = $energyStock->quantity - $batteryDischarged;
        $solarSurplus = max(0, $solarGeneration - $poweredEnergyUse);
        $batteryCharged = min(
            $solarSurplus,
            $batteryChargeLimit,
            $energyStock->capacity - $energyAfterDischarge,
        );
        $overflow[ResourceType::ENERGY->value] = $solarSurplus - $batteryCharged;
        $consumption[ResourceType::ENERGY->value] = $poweredEnergyUse;

        $generatedByBuildings = $this->emptyResourceMap();
        $recipeConsumption = $this->emptyResourceMap();

        foreach ($buildings as $building) {
            if (!isset($poweredBuildingSet[$building->key]) || $building->type === BuildingType::SOLAR_ARRAY) {
                continue;
            }

            $recipe = $this->recipes->for($building->type);

            if ($recipe->outputType === null) {
                continue;
            }

            if ($recipe->inputType !== null) {
                $inputKey = $recipe->inputType->value;
                $inputRequired = $recipe->inputPerLevel * $building->level;
                $inputAvailable = $resources[$inputKey]->quantity - $recipeConsumption[$inputKey];

                if ($inputAvailable < $inputRequired) {
                    $events[] = new SimulationEvent(
                        SimulationEventType::BUILDING_INPUT_SHORTAGE,
                        SimulationSeverity::WARNING,
                        $inputRequired - $inputAvailable,
                        $recipe->inputType,
                        $building->key,
                    );

                    continue;
                }

                $recipeConsumption[$inputKey] += $inputRequired;
                $consumption[$inputKey] += $inputRequired;
            }

            $outputKey = $recipe->outputType->value;
            $generatedByBuildings[$outputKey] += $this->conditionAdjusted($recipe->outputPerLevel, $building);
        }

        foreach (ResourceType::cases() as $resourceType) {
            $resourceKey = $resourceType->value;

            if ($resourceType === ResourceType::ENERGY) {
                continue;
            }

            $availableBeforePopulation = $resources[$resourceKey]->quantity
                - $recipeConsumption[$resourceKey]
                + $generatedByBuildings[$resourceKey];
            $acceptedProduction = min(
                $generatedByBuildings[$resourceKey],
                $resources[$resourceKey]->capacity - ($resources[$resourceKey]->quantity - $recipeConsumption[$resourceKey]),
            );
            $overflow[$resourceKey] = $generatedByBuildings[$resourceKey] - $acceptedProduction;
            $production[$resourceKey] = $generatedByBuildings[$resourceKey];
            $quantityAfterProduction = min($resources[$resourceKey]->capacity, $availableBeforePopulation);

            if ($overflow[$resourceKey] > 0) {
                $events[] = new SimulationEvent(
                    SimulationEventType::STORAGE_OVERFLOW,
                    SimulationSeverity::WARNING,
                    $overflow[$resourceKey],
                    $resourceType,
                );
            }

            $resources[$resourceKey] = new ResourceState(
                $resourceType,
                $quantityAfterProduction,
                $resources[$resourceKey]->capacity,
            );
        }

        $foodDemand = $state->population * 10;
        $foodAvailable = $resources[ResourceType::FOOD->value]->quantity;

        if ($plan->foodToCanteen > $foodAvailable) {
            throw new InvalidArgumentException('Food allocated to the canteen exceeds the available post-production stock.');
        }

        $foodServed = min($plan->foodToCanteen, $foodDemand);
        $demands = [
            ResourceType::OXYGEN->value => $state->population,
            ResourceType::WATER->value => $state->population,
            ResourceType::FOOD->value => $foodServed,
        ];
        $shortages = [];

        foreach ($demands as $resourceKey => $demand) {
            $resource = $resources[$resourceKey];
            $consumed = min($resource->quantity, $demand);
            $shortage = $demand - $consumed;
            $consumption[$resourceKey] += $consumed;
            $resources[$resourceKey] = new ResourceState(
                $resource->type,
                $resource->quantity - $consumed,
                $resource->capacity,
            );

            if ($resourceKey === ResourceType::FOOD->value) {
                $shortage = $foodDemand - $foodServed;
            }

            if ($shortage > 0) {
                $shortages[$resourceKey] = $shortage;
            }
        }

        $moraleChange = 0;

        foreach ($shortages as $resourceKey => $shortage) {
            [$eventType, $severity, $penalty] = match ($resourceKey) {
                ResourceType::OXYGEN->value => [SimulationEventType::OXYGEN_SHORTAGE, SimulationSeverity::CRITICAL, 15],
                ResourceType::WATER->value => [SimulationEventType::WATER_SHORTAGE, SimulationSeverity::WARNING, 5],
                ResourceType::FOOD->value => [SimulationEventType::FOOD_SHORTAGE, SimulationSeverity::WARNING, 5],
            };
            $moraleChange -= $penalty;
            $events[] = new SimulationEvent($eventType, $severity, $shortage, ResourceType::from($resourceKey));
        }

        if ($shortages === []) {
            $moraleChange = 1;
        }

        if ($overflow[ResourceType::ENERGY->value] > 0) {
            $events[] = new SimulationEvent(
                SimulationEventType::STORAGE_OVERFLOW,
                SimulationSeverity::WARNING,
                $overflow[ResourceType::ENERGY->value],
                ResourceType::ENERGY,
            );
        }

        $resources[ResourceType::ENERGY->value] = new ResourceState(
            ResourceType::ENERGY,
            $energyAfterDischarge + $batteryCharged,
            $energyStock->capacity,
        );
        $consumption[ResourceType::ENERGY->value] = $poweredEnergyUse;
        $buildingConditions = [];

        foreach ($buildings as $building) {
            $buildingConditions[$building->key] = isset($poweredBuildingSet[$building->key]) && !isset($repairedBuildingSet[$building->key])
                ? max(0, $building->condition - 1)
                : $building->condition;
        }
        ksort($buildingConditions, SORT_STRING);

        return new SimulationOutcome(
            max(0, min(100, $state->morale + $moraleChange)),
            $resources,
            $production,
            $consumption,
            $overflow,
            $poweredBuildingKeys,
            $unpoweredBuildingKeys,
            $buildingConditions,
            $foodDemand,
            $foodServed,
            $events,
        );
    }

    /** @return array<string, int> */
    private function emptyResourceMap(): array
    {
        $resources = [];

        foreach (ResourceType::cases() as $resourceType) {
            $resources[$resourceType->value] = 0;
        }

        return $resources;
    }

    private function conditionAdjusted(int $baseOutput, BuildingState $building): int
    {
        return intdiv($baseOutput * $building->level * $building->condition, 100);
    }
}
