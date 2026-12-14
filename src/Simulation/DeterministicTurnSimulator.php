<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;
use InvalidArgumentException;

final class DeterministicTurnSimulator
{
    public function __construct(
        private readonly BuildingRecipeBook $recipes,
        private readonly BuildingCapacityBook $capacities,
        private readonly SolarPanelOutput $solarPanelOutput = new SolarPanelOutput(),
        private readonly ColonistSurvivalResolver $survivalResolver = new ColonistSurvivalResolver(),
        private readonly BuildingStaffingBook $staffingBook = new BuildingStaffingBook(),
        private readonly ColonistServiceResolver $colonistServiceResolver = new ColonistServiceResolver(),
        private readonly ResourceSpoilageResolver $resourceSpoilageResolver = new ResourceSpoilageResolver(),
        private readonly WeatherSchedule $weatherSchedule = new WeatherSchedule(),
        private readonly EnvironmentalHazardResolver $hazardResolver = new EnvironmentalHazardResolver(),
        private readonly RationComposer $rationComposer = new RationComposer(),
    ) {
    }

    public function resolve(ColonySimulationState $state, TurnPlan $plan): SimulationOutcome
    {
        $nextTick = $state->tick + 1;
        $settings = $state->missionSettings ?? MissionSettings::defaults();
        $storm = $this->weatherSchedule->isStorm($nextTick, $settings, $state->worldKey);
        $resources = $state->resources();
        $events = [];
        $buildingMap = [];

        foreach ($state->buildings() as $building) {
            $buildingMap[$building->key] = $building;
        }

        $repairedBuildingSet = [];
        $repairSparePartsRequirement = 0;

        foreach ($plan->buildingCommands as $command) {
            if (!$command->repair) {
                continue;
            }

            $building = $buildingMap[$command->key] ?? null;

            if ($building === null) {
                throw new InvalidArgumentException(sprintf('Building "%s" does not exist and cannot be repaired.', $command->key));
            }

            if ($building->condition === 0) {
                throw new InvalidArgumentException(sprintf('Building "%s" has been destroyed and cannot be repaired.', $command->key));
            }

            if ($building->condition === 100) {
                throw new InvalidArgumentException(sprintf('Building "%s" is already at full condition.', $command->key));
            }

            if ($storm && $building->type->isExterior()) {
                throw new InvalidArgumentException(sprintf('Exterior building "%s" cannot be repaired during a storm.', $command->key));
            }

            $repairSparePartsRequirement += $command->repairSparePartsRequirement($building->condition, $building->level);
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
        $intactBuildings = array_values(array_filter($buildings, static fn (BuildingState $building): bool => $building->condition > 0));
        $hasAirlock = array_any($intactBuildings, static fn (BuildingState $building): bool => $building->type === BuildingType::AIRLOCK);
        $capacityAdditions = $this->capacities->additionalCapacity($hasAirlock ? $intactBuildings : []);

        foreach ($resources as $resourceKey => $resource) {
            $resources[$resourceKey] = new ResourceState(
                $resource->type,
                $resource->quantity,
                $resource->capacity + $capacityAdditions[$resourceKey],
            );
        }

        $blockedBuildingCount = 0;

        if (!$hasAirlock) {
            foreach ($buildings as $key => $building) {
                if ($building->type === BuildingType::AIRLOCK) {
                    continue;
                }

                ++$blockedBuildingCount;
                $buildings[$key] = new BuildingState(
                    $building->key,
                    $building->type,
                    false,
                    $building->condition,
                    $building->priority,
                    $building->level,
                );
            }

            $events[] = new SimulationEvent(
                SimulationEventType::AIRLOCK_REQUIRED,
                SimulationSeverity::WARNING,
                $blockedBuildingCount,
            );
        }

        usort($buildings, static fn (BuildingState $left, BuildingState $right): int =>
            $left->priority <=> $right->priority ?: strcmp($left->key, $right->key));
        $staffing = $this->staffingBook->assign($buildings, $state->colonists());
        $staffedBuildings = [];

        foreach ($buildings as $building) {
            if (!$building->enabled || $building->condition === 0) {
                $staffedBuildings[] = $building;

                continue;
            }

            $staffedLevel = $staffing->staffedLevels[$building->key];

            if ($staffedLevel === 0) {
                continue;
            }

            $staffedBuildings[] = new BuildingState(
                $building->key,
                $building->type,
                $building->enabled,
                $building->condition,
                $building->priority,
                $staffedLevel,
            );
        }
        $buildings = $staffedBuildings;

        $production = $this->emptyResourceMap();
        $consumption = $this->emptyResourceMap();
        $overflow = $this->emptyResourceMap();
        $powerGeneration = 0;
        $batteryDischargeLimit = 0;
        $batteryChargeLimit = 0;
        foreach ($plan->constructionResourceRequirements() as $resourceKey => $requirement) {
            $stock = $resources[$resourceKey];

            if ($requirement > $stock->quantity) {
                throw new InvalidArgumentException(sprintf('Building construction exceeds the available %s stock.', str_replace('_', '-', $resourceKey)));
            }
        }

        foreach ($plan->constructionResourceRequirements() as $resourceKey => $requirement) {
            if ($requirement === 0) {
                continue;
            }

            $resourceType = ResourceType::from($resourceKey);
            $stock = $resources[$resourceKey];
            $resources[$resourceKey] = new ResourceState(
                $resourceType,
                $stock->quantity - $requirement,
                $stock->capacity,
            );
            $consumption[$resourceKey] = $requirement;
        }

        $sparePartsStock = $resources[ResourceType::SPARE_PARTS->value];

        if ($repairSparePartsRequirement > $sparePartsStock->quantity) {
            throw new InvalidArgumentException('Building repairs exceed the available spare-parts stock.');
        }

        if ($repairSparePartsRequirement > 0) {
            $resources[ResourceType::SPARE_PARTS->value] = new ResourceState(
                ResourceType::SPARE_PARTS,
                $sparePartsStock->quantity - $repairSparePartsRequirement,
                $sparePartsStock->capacity,
            );
            $consumption[ResourceType::SPARE_PARTS->value] = $repairSparePartsRequirement;
        }

        foreach ($buildings as $building) {
            if (!$building->enabled || $building->condition === 0) {
                continue;
            }

            $recipe = $this->recipes->for($building->type, $settings);

            $generatedPower = $building->type === BuildingType::SOLAR_PANEL
                ? $this->solarPanelOutput->perLevel($state->tick, $state->starDistanceMilliAu, $recipe->outputs[ResourceType::ENERGY->value] ?? 0)
                : ($recipe->outputs[ResourceType::ENERGY->value] ?? 0);

            if ($storm && $building->type === BuildingType::WIND_TURBINE) {
                $generatedPower *= $settings->weather['storm_wind_multiplier'];
            }

            if ($generatedPower > 0) {
                $powerGeneration += $this->conditionAdjusted($generatedPower, $building);
            }

            if ($recipe->batteryTransferPerLevel > 0) {
                $transferLimit = $this->conditionAdjusted($recipe->batteryTransferPerLevel, $building);
                $batteryDischargeLimit += $transferLimit;
                $batteryChargeLimit += $transferLimit;
            }
        }

        $production[ResourceType::ENERGY->value] = $powerGeneration;
        $energyStock = $resources[ResourceType::ENERGY->value];
        $availablePower = $powerGeneration + min($energyStock->quantity, $batteryDischargeLimit);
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

            if ($storm && $building->type->isExteriorExtractor()) {
                $unpoweredBuildingKeys[] = $building->key;

                continue;
            }

            $recipe = $this->recipes->for($building->type, $settings);

            if (($recipe->outputs[ResourceType::ENERGY->value] ?? 0) > 0 || $recipe->batteryTransferPerLevel > 0) {
                $poweredBuildingKeys[] = $building->key;
                $poweredBuildingSet[$building->key] = true;

                continue;
            }

            $energyRequired = $recipe->energyPerLevel * $building->level;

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

        $canteenOperational = false;

        foreach ($buildings as $building) {
            if ($building->type === BuildingType::CANTEEN && isset($poweredBuildingSet[$building->key])) {
                $canteenOperational = true;
                break;
            }
        }

        $batteryDischarged = min(
            max(0, $poweredEnergyUse - $powerGeneration),
            $energyStock->quantity,
            $batteryDischargeLimit,
        );
        $energyAfterDischarge = $energyStock->quantity - $batteryDischarged;
        $powerSurplus = max(0, $powerGeneration - $poweredEnergyUse);
        $batteryCharged = min(
            $powerSurplus,
            $batteryChargeLimit,
            $energyStock->capacity - $energyAfterDischarge,
        );
        $generationBatteryCharge = $batteryCharged;
        $hazards = $this->hazardResolver->resolve($nextTick, array_values($buildingMap), $poweredBuildingKeys, $settings, $state->worldKey);
        $lightningEnergy = min(
            $hazards->lightningEnergy,
            max(0, $batteryChargeLimit - $batteryCharged),
            max(0, $energyStock->capacity - $energyAfterDischarge - $batteryCharged),
        );
        $batteryCharged += $lightningEnergy;
        $overflow[ResourceType::ENERGY->value] = $powerSurplus - $generationBatteryCharge;
        $consumption[ResourceType::ENERGY->value] = $poweredEnergyUse;

        $generatedByBuildings = $this->emptyResourceMap();
        $recipeConsumption = $this->emptyResourceMap();

        foreach ($buildings as $building) {
            if (!isset($poweredBuildingSet[$building->key])) {
                continue;
            }

            $recipe = $this->recipes->for($building->type, $settings);

            if ($recipe->inputs === [] && $recipe->outputs === []) {
                continue;
            }

            $hasInputShortage = false;

            foreach ($recipe->inputs as $inputKey => $inputPerLevel) {
                $inputRequired = $this->healthAdjustedInput($inputPerLevel, $staffing->productivityPoints[$building->key]);
                $inputAvailable = $resources[$inputKey]->quantity - $recipeConsumption[$inputKey];

                if ($inputAvailable < $inputRequired) {
                    $events[] = new SimulationEvent(
                        SimulationEventType::BUILDING_INPUT_SHORTAGE,
                        SimulationSeverity::WARNING,
                        $inputRequired - $inputAvailable,
                        ResourceType::from($inputKey),
                        $building->key,
                    );

                    $hasInputShortage = true;
                }
            }

            if ($hasInputShortage) {
                continue;
            }

            foreach ($recipe->inputs as $inputKey => $inputPerLevel) {
                $inputRequired = $this->healthAdjustedInput($inputPerLevel, $staffing->productivityPoints[$building->key]);
                $recipeConsumption[$inputKey] += $inputRequired;
                $consumption[$inputKey] += $inputRequired;
            }

            foreach ($recipe->outputs as $outputKey => $outputPerLevel) {
                if ($outputKey === ResourceType::ENERGY->value) {
                    continue;
                }

                $generatedByBuildings[$outputKey] += $this->healthAndConditionAdjusted(
                    $outputPerLevel,
                    $building,
                    $staffing->productivityPoints[$building->key],
                );
            }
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

        $foodDemand = $state->population * GameBalance::FOOD_POINTS_PER_COLONIST_PER_TURN;
        $ration = $this->rationComposer->compose(
            $canteenOperational ? min($plan->foodToCanteen, $foodDemand) : 0,
            $resources,
        );
        $foodServed = $ration->foodServed;
        $demands = [
            ResourceType::OXYGEN->value => $state->population * GameBalance::OXYGEN_UNITS_PER_COLONIST_PER_TURN,
            ResourceType::WATER->value => $state->population * GameBalance::WATER_DECILITERS_PER_COLONIST_PER_TURN,
        ];
        $shortages = [];
        $servedNeeds = [];

        foreach ($demands as $resourceKey => $demand) {
            $resource = $resources[$resourceKey];
            $canAccessNeed = $resourceKey !== ResourceType::WATER->value || $canteenOperational;
            $consumed = $canAccessNeed ? min($resource->quantity, $demand) : 0;
            $shortage = $demand - $consumed;
            $consumption[$resourceKey] += $consumed;
            $servedNeeds[$resourceKey] = $consumed;
            $resources[$resourceKey] = new ResourceState(
                $resource->type,
                $resource->quantity - $consumed,
                $resource->capacity,
            );

            if ($shortage > 0) {
                $shortages[$resourceKey] = $shortage;
            }
        }

        foreach ($ration->ingredientConsumption as $resourceKey => $amount) {
            if ($amount === 0) {
                continue;
            }
            $resource = $resources[$resourceKey];
            $resources[$resourceKey] = new ResourceState($resource->type, $resource->quantity - $amount, $resource->capacity);
            $consumption[$resourceKey] += $amount;
        }

        if ($ration->storedFoodConsumed > 0) {
            $food = $resources[ResourceType::FOOD->value];
            $resources[ResourceType::FOOD->value] = new ResourceState(
                ResourceType::FOOD,
                $food->quantity - $ration->storedFoodConsumed,
                $food->capacity,
            );
            $consumption[ResourceType::FOOD->value] += $ration->storedFoodConsumed;
        }

        if ($foodDemand > $foodServed) {
            $shortages[ResourceType::FOOD->value] = $foodDemand - $foodServed;
        }

        foreach ($shortages as $resourceKey => $shortage) {
            [$eventType, $severity] = match ($resourceKey) {
                ResourceType::OXYGEN->value => [SimulationEventType::OXYGEN_SHORTAGE, SimulationSeverity::CRITICAL],
                ResourceType::WATER->value => [SimulationEventType::WATER_SHORTAGE, SimulationSeverity::WARNING],
                ResourceType::FOOD->value => [SimulationEventType::FOOD_SHORTAGE, SimulationSeverity::WARNING],
            };
            $events[] = new SimulationEvent($eventType, $severity, $shortage, ResourceType::from($resourceKey));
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
        $production[ResourceType::ENERGY->value] += $lightningEnergy;
        $consumption[ResourceType::ENERGY->value] = $poweredEnergyUse;
        $buildingConditions = [];
        $disabledBuildingSet = array_fill_keys($hazards->disabledBuildingKeys, true);

        foreach ($buildingMap as $building) {
            $buildingConditions[$building->key] = isset($disabledBuildingSet[$building->key])
                ? 0
                : (isset($poweredBuildingSet[$building->key]) && !isset($repairedBuildingSet[$building->key])
                    ? max(0, $building->condition - $settings->buildingConditionLossPerTurn)
                    : $building->condition);
        }
        ksort($buildingConditions, SORT_STRING);
        $destroyedBuildingKeys = [];

        foreach ($buildingConditions as $key => $condition) {
            if ($condition !== 0) {
                continue;
            }

            $destroyedBuildingKeys[] = $key;
            $events[] = new SimulationEvent(
                SimulationEventType::BUILDING_DESTROYED,
                SimulationSeverity::CRITICAL,
                1,
                buildingKey: $key,
            );
        }

        $survival = $this->survivalResolver->resolve(
            $state,
            $servedNeeds[ResourceType::OXYGEN->value],
            $servedNeeds[ResourceType::WATER->value],
            $foodServed,
            $ration->diversityBonus,
        );
        $activeServiceLevels = [];

        foreach ($buildings as $building) {
            if (!isset($poweredBuildingSet[$building->key])) {
                continue;
            }

            if (in_array($building->type, [
                BuildingType::CANTEEN,
                BuildingType::DORM,
                BuildingType::CABIN,
                BuildingType::SICK_BAY,
                BuildingType::BAR,
                BuildingType::MULTI_DOME,
            ], true)) {
                $activeServiceLevels[$building->type->value] = ($activeServiceLevels[$building->type->value] ?? 0) + $building->level;
            }
        }

        $services = $this->colonistServiceResolver->resolve(
            $survival->colonists,
            $activeServiceLevels,
            $state->resource(ResourceType::MEDICAL_KITS)->quantity,
        );

        if ($services->medicalKitsConsumed > 0) {
            $medicalKits = $resources[ResourceType::MEDICAL_KITS->value];
            $resources[ResourceType::MEDICAL_KITS->value] = new ResourceState(
                ResourceType::MEDICAL_KITS,
                $medicalKits->quantity - $services->medicalKitsConsumed,
                $medicalKits->capacity,
            );
            $consumption[ResourceType::MEDICAL_KITS->value] += $services->medicalKitsConsumed;
        }

        $spoilage = $this->resourceSpoilageResolver->resolve($resources, $hasAirlock ? $buildings : [], $state->tick);
        $resources = $spoilage->resources;
        array_push($events, ...$spoilage->events);

        foreach ($hazards->events as $event) {
            if ($event->type === SimulationEventType::LIGHTNING_STRIKE && $hazards->lightningEnergy > 0) {
                $events[] = new SimulationEvent($event->type, $event->severity, $lightningEnergy, $event->resource, $event->buildingKey);

                continue;
            }

            $events[] = $event;
        }

        if ($survival->deaths > 0) {
            $events[] = new SimulationEvent(
                SimulationEventType::COLONIST_DIED,
                SimulationSeverity::CRITICAL,
                $survival->deaths,
            );
        }

        return new SimulationOutcome(
            $services->morale,
            $resources,
            $production,
            $consumption,
            $overflow,
            $poweredBuildingKeys,
            $unpoweredBuildingKeys,
            $buildingConditions,
            $foodDemand,
            $foodServed,
            $ration->diversityBonus,
            $events,
            $services->colonists,
            $services->population,
            $staffing->assignments,
            $staffing->unstaffedBuildingKeys,
            array_values(array_diff($hazards->disabledBuildingKeys, $destroyedBuildingKeys)),
            $destroyedBuildingKeys,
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

    private function healthAdjustedInput(int $inputPerLevel, int $productivityPoints): int
    {
        return intdiv($inputPerLevel * $productivityPoints + 99, 100);
    }

    private function healthAndConditionAdjusted(int $outputPerLevel, BuildingState $building, int $productivityPoints): int
    {
        return intdiv($outputPerLevel * $productivityPoints * $building->condition, 10_000);
    }
}
