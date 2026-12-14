<?php

declare(strict_types=1);

namespace App\Tests\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Enum\ColonistProfession;
use App\Simulation\BuildingRecipeBook;
use App\Simulation\BuildingCapacityBook;
use App\Simulation\BuildingState;
use App\Simulation\ColonistState;
use App\Simulation\ColonySimulationState;
use App\Simulation\DeterministicTurnSimulator;
use App\Simulation\MissionSettings;
use App\Simulation\ResourceState;
use App\Simulation\SimulationEventType;
use App\Simulation\SimulationOutcome;
use App\Simulation\TurnBuildingCommand;
use App\Simulation\TurnPlan;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeterministicTurnSimulatorTest extends TestCase
{
    public function testBuildingsStayInertUntilTheColonyHasAnAirlock(): void
    {
        $windTurbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 1, 1);
        $waterExtractor = new BuildingState('water-extractor-alpha', BuildingType::WATER_EXTRACTOR, true, 100, 2, 1);
        $waterTank = new BuildingState('water-tank-alpha', BuildingType::WATER_TANK, true, 100, 3, 1);
        $colonists = [new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75)];
        $withoutAirlock = $this->emptyState(
            [$windTurbine, $waterExtractor, $waterTank],
            quantityOverrides: ['energy' => 20],
            population: 1,
            colonists: $colonists,
            withAirlock: false,
        );

        $lockedOutcome = $this->simulator()->resolve($withoutAirlock, new TurnPlan(0));

        self::assertSame(0, $lockedOutcome->produced(ResourceType::ENERGY));
        self::assertSame(0, $lockedOutcome->produced(ResourceType::WATER));
        self::assertSame(0, $lockedOutcome->consumed(ResourceType::ENERGY));
        self::assertSame(20, $lockedOutcome->resource(ResourceType::ENERGY)->quantity);
        self::assertSame(5000, $lockedOutcome->resource(ResourceType::WATER)->capacity);
        self::assertSame([], $lockedOutcome->staffing['water-extractor-alpha']);
        self::assertContains('wind-turbine-alpha', $lockedOutcome->unpoweredBuildingKeys);
        self::assertSame(SimulationEventType::AIRLOCK_REQUIRED, $lockedOutcome->events[0]->type);
        self::assertSame(3, $lockedOutcome->events[0]->amount);

        $unlockedOutcome = $this->simulator()->resolve(
            $this->emptyState(
                [$windTurbine, $waterExtractor, $waterTank, new BuildingState('airlock-alpha', BuildingType::AIRLOCK, true, 100, 4, 1)],
                quantityOverrides: ['energy' => 20],
                population: 1,
                colonists: $colonists,
            ),
            new TurnPlan(0),
        );

        self::assertSame(40, $unlockedOutcome->produced(ResourceType::WATER));
        self::assertSame(7500, $unlockedOutcome->resource(ResourceType::WATER)->capacity);
        self::assertContains('water-extractor-alpha', $unlockedOutcome->poweredBuildingKeys);
    }

    public function testBalancedTurnResolvesAllProductionAndPopulationNeeds(): void
    {
        $state = $this->state();
        $plan = new TurnPlan(foodToCanteen: 120);
        $simulator = $this->simulator();

        $outcome = $simulator->resolve($state, $plan);

        self::assertSame(77, $outcome->morale);
        self::assertSame(120, $outcome->foodDemand);
        self::assertSame(120, $outcome->foodServed);
        self::assertSame(['habitat-alpha', 'oxygen-generator-alpha', 'water-extractor-alpha', 'greenhouse-alpha', 'battery-alpha', 'maintenance-workshop-alpha', 'canteen-alpha', 'mining-facility-alpha', 'solar-array-alpha', 'airlock-alpha'], $outcome->poweredBuildingKeys);
        self::assertSame([], $outcome->unpoweredBuildingKeys);
        self::assertSame(array_fill_keys([
            'airlock-alpha',
            'battery-alpha',
            'canteen-alpha',
            'greenhouse-alpha',
            'habitat-alpha',
            'maintenance-workshop-alpha',
            'mining-facility-alpha',
            'oxygen-generator-alpha',
            'solar-array-alpha',
            'water-extractor-alpha',
        ], 99), $outcome->buildingConditions);
        self::assertSame(1005, $outcome->resource(ResourceType::ENERGY)->quantity);
        self::assertSame(1808, $outcome->resource(ResourceType::OXYGEN)->quantity);
        self::assertSame(2998, $outcome->resource(ResourceType::WATER)->quantity);
        self::assertSame(7880, $outcome->resource(ResourceType::FOOD)->quantity);
        self::assertSame(100, $outcome->produced(ResourceType::MEDICINAL_PLANTS));
        self::assertSame(600, $outcome->resource(ResourceType::METALS)->quantity);
        self::assertSame(10, $outcome->produced(ResourceType::IRON_ORE));
        self::assertSame(120, $outcome->produced(ResourceType::ENERGY));
        self::assertSame(115, $outcome->consumed(ResourceType::ENERGY));
        self::assertSame(42, $outcome->consumed(ResourceType::WATER));
        self::assertEquals($outcome, $simulator->resolve($state, $plan));
    }

    public function testConfiguredConditionLossAppliesToOperatingBuildings(): void
    {
        $state = $this->state(
            enabledOverrides: ['solar-array-alpha' => false],
            missionSettings: MissionSettings::fromArray(['building_condition_loss_per_turn' => 8]),
        );

        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 120));

        self::assertSame(92, $outcome->buildingConditions['oxygen-generator-alpha']);
        self::assertSame(100, $outcome->buildingConditions['solar-array-alpha']);
    }

    public function testWindTurbineOutputScalesWithLevel(): void
    {
        $windTurbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 1, 2);
        $outcome = $this->simulator()->resolve($this->emptyState([$windTurbine]), new TurnPlan(0));

        self::assertSame(160, $outcome->produced(ResourceType::ENERGY));
        self::assertSame(160, $outcome->overflowed(ResourceType::ENERGY));
    }

    public function testStormBoostsWindAndSuspendsExteriorExtraction(): void
    {
        $workers = [
            new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75),
            new ColonistState('worker-beta', ColonistProfession::WORKER, 100, 75),
        ];
        $buildings = [
            new BuildingState('mine-alpha', BuildingType::MINE, true, 100, 1, 1),
            new BuildingState('turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 2, 2),
            new BuildingState('water-extractor-alpha', BuildingType::WATER_EXTRACTOR, true, 100, 3, 1),
        ];

        $state = $this->emptyState($buildings, tick: 96, population: 2, colonists: $workers);
        $plan = new TurnPlan(0);
        $simulator = $this->simulator();
        $outcome = $simulator->resolve($state, $plan);

        self::assertSame(480, $outcome->produced(ResourceType::ENERGY));
        self::assertSame(0, $outcome->produced(ResourceType::IRON_ORE));
        self::assertSame(0, $outcome->produced(ResourceType::WATER));
        self::assertContains('mine-alpha', $outcome->unpoweredBuildingKeys);
        self::assertContains('water-extractor-alpha', $outcome->unpoweredBuildingKeys);
        self::assertContains(
            SimulationEventType::STORM_STARTED,
            array_map(static fn ($event): SimulationEventType => $event->type, $outcome->events),
        );
        self::assertEquals($outcome, $simulator->resolve($state, $plan));
    }

    public function testLightningRodChargesCollectorsDuringStorm(): void
    {
        $buildings = [
            new BuildingState('rod-alpha', BuildingType::LIGHTNING_ROD, true, 100, 1, 2),
            new BuildingState('collector-alpha', BuildingType::POWER_COLLECTOR, true, 100, 2, 1),
        ];
        $outcome = $this->simulator()->resolve(
            $this->emptyState($buildings, tick: 98, quantityOverrides: ['energy' => 100]),
            new TurnPlan(0),
        );

        self::assertSame(200, $outcome->resource(ResourceType::ENERGY)->quantity);
        self::assertSame(100, $outcome->produced(ResourceType::ENERGY));
        self::assertSame(0, $outcome->overflowed(ResourceType::ENERGY));
        self::assertSame(SimulationEventType::LIGHTNING_STRIKE, $outcome->events[0]->type);
        self::assertSame(100, $outcome->events[0]->amount);
    }

    public function testExteriorRepairsAreRejectedDuringAStorm(): void
    {
        $state = $this->state(conditionOverrides: ['water-extractor-alpha' => 80]);
        $plan = new TurnPlan(0, [new TurnBuildingCommand('water-extractor-alpha', repair: true)]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be repaired during a storm');
        $this->simulator()->resolve(new ColonySimulationState(
            $state->population,
            $state->morale,
            array_values($state->resources()),
            $state->buildings(),
            tick: 96,
            colonists: $state->colonists(),
        ), $plan);
    }

    public function testWaterAndAllocatedFoodAreInaccessibleWithoutAnOperatingCanteen(): void
    {
        $colonist = new ColonistState('colonist-alpha', ColonistProfession::WORKER, 100, 75);
        $state = $this->emptyState(
            quantityOverrides: ['oxygen' => 10, 'water' => 10, 'food' => 10],
            population: 1,
            colonists: [$colonist],
        );

        $outcome = $this->simulator()->resolve($state, new TurnPlan(10));

        self::assertSame(0, $outcome->foodServed);
        self::assertSame(0, $outcome->consumed(ResourceType::WATER));
        self::assertSame(10, $outcome->resource(ResourceType::WATER)->quantity);
        self::assertSame(0, $outcome->consumed(ResourceType::FOOD));
        self::assertSame(10, $outcome->resource(ResourceType::FOOD)->quantity);
    }

    public function testDisabledExtractorDoesNotTakeWorkerAwayFromCanteen(): void
    {
        $colonists = [
            new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75),
            new ColonistState('worker-beta', ColonistProfession::WORKER, 100, 75),
        ];
        $buildings = [
            new BuildingState('water-extractor-alpha', BuildingType::WATER_EXTRACTOR, true, 100, 3, 1),
            new BuildingState('water-extractor-beta', BuildingType::WATER_EXTRACTOR, false, 100, 4, 1),
            new BuildingState('canteen-alpha', BuildingType::CANTEEN, true, 100, 7, 1),
            new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 50, 1),
        ];
        $outcome = $this->simulator()->resolve(
            $this->emptyState(
                $buildings,
                quantityOverrides: ['food' => 100],
                population: 2,
                colonists: $colonists,
            ),
            new TurnPlan(20),
        );

        self::assertSame(['worker-beta'], $outcome->staffing['canteen-alpha']);
        self::assertSame([], $outcome->staffing['water-extractor-beta']);
        self::assertContains('canteen-alpha', $outcome->poweredBuildingKeys);
        self::assertSame(20, $outcome->foodServed);
        self::assertSame(20, $outcome->consumed(ResourceType::FOOD));
    }

    public function testSolarPanelOnlyProducesDuringDaylightAndScalesWithStarDistance(): void
    {
        $panel = new BuildingState('solar-panel-alpha', BuildingType::SOLAR_PANEL, true, 100, 1, 1);

        $night = $this->simulator()->resolve($this->emptyState([$panel], tick: 5), new TurnPlan(0));
        $near = $this->simulator()->resolve($this->emptyState([$panel], tick: 6, starDistanceMilliAu: 500), new TurnPlan(0));
        $reference = $this->simulator()->resolve($this->emptyState([$panel], tick: 12), new TurnPlan(0));
        $far = $this->simulator()->resolve($this->emptyState([$panel], tick: 12, starDistanceMilliAu: 1500), new TurnPlan(0));
        $sunset = $this->simulator()->resolve($this->emptyState([$panel], tick: 18), new TurnPlan(0));

        self::assertSame(0, $night->produced(ResourceType::ENERGY));
        self::assertSame(480, $near->produced(ResourceType::ENERGY));
        self::assertSame(120, $reference->produced(ResourceType::ENERGY));
        self::assertSame(53, $far->produced(ResourceType::ENERGY));
        self::assertSame(0, $sunset->produced(ResourceType::ENERGY));
    }

    public function testProcessingPlantConvertsDocumentedInputs(): void
    {
        $plant = new BuildingState('processing-plant-alpha', BuildingType::PROCESSING_PLANT, true, 100, 1, 1);
        $turbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 2, 1);
        $state = $this->emptyState(
            [$plant, $turbine],
            quantityOverrides: ['iron_ore' => 4, 'starch' => 3],
            population: 1,
            colonists: [new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75)],
        );

        $outcome = $this->simulator()->resolve($state, new TurnPlan(0));

        self::assertSame(4, $outcome->produced(ResourceType::METALS));
        self::assertSame(3, $outcome->produced(ResourceType::BIOPLASTIC));
        self::assertSame(4, $outcome->consumed(ResourceType::IRON_ORE));
        self::assertSame(3, $outcome->consumed(ResourceType::STARCH));
    }

    public function testBioDomeUsesWaterToGrowCropsWithoutProducingPackagedFood(): void
    {
        $dome = new BuildingState('bio-dome-alpha', BuildingType::BIO_DOME, true, 100, 1, 1);
        $turbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 2, 1);
        $outcome = $this->simulator()->resolve(
            $this->emptyState(
                [$dome, $turbine],
                quantityOverrides: ['water' => 20],
                population: 1,
                colonists: [new ColonistState('biologist-alpha', ColonistProfession::BIOLOGIST, 100, 75)],
            ),
            new TurnPlan(0),
        );

        self::assertSame(0, $outcome->produced(ResourceType::FOOD));
        self::assertSame(20_000, $outcome->produced(ResourceType::VEGETABLES));
        self::assertSame(20_000, $outcome->produced(ResourceType::GRAIN));
        self::assertSame(10, $outcome->produced(ResourceType::STARCH));
        self::assertSame(20, $outcome->consumed(ResourceType::WATER));
    }

    public function testNewlyMinedOreCannotBeProcessedInTheSameTurn(): void
    {
        $mine = new BuildingState('mine-alpha', BuildingType::MINE, true, 100, 1, 1);
        $plant = new BuildingState('processing-plant-alpha', BuildingType::PROCESSING_PLANT, true, 100, 2, 1);
        $turbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 3, 1);
        $outcome = $this->simulator()->resolve(
            $this->emptyState(
                [$mine, $plant, $turbine],
                quantityOverrides: ['starch' => 3],
                population: 2,
                colonists: [
                    new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75),
                    new ColonistState('worker-beta', ColonistProfession::WORKER, 100, 75),
                ],
            ),
            new TurnPlan(0),
        );

        self::assertSame(10, $outcome->produced(ResourceType::IRON_ORE));
        self::assertSame(0, $outcome->produced(ResourceType::METALS));
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::BUILDING_INPUT_SHORTAGE, 4));
    }

    public function testPowerCollectorStoresExistingWindGeneration(): void
    {
        $windTurbine = new BuildingState('wind-turbine-existing', BuildingType::WIND_TURBINE, true, 100, 1, 1);
        $powerCollector = new BuildingState('power-collector-existing', BuildingType::POWER_COLLECTOR, true, 100, 2, 1);
        $outcome = $this->simulator()->resolve(
            $this->emptyState([$windTurbine, $powerCollector]),
            new TurnPlan(0),
        );

        self::assertSame(80, $outcome->produced(ResourceType::ENERGY));
        self::assertSame(80, $outcome->resource(ResourceType::ENERGY)->quantity);
        self::assertSame(0, $outcome->overflowed(ResourceType::ENERGY));
    }

    public function testWaterExtractorUsesWindPowerAtItsDocumentedWaterRate(): void
    {
        $windTurbine = new BuildingState('wind-turbine-existing', BuildingType::WIND_TURBINE, true, 100, 1, 1);
        $waterExtractor = new BuildingState('water-extractor-existing', BuildingType::WATER_EXTRACTOR, true, 100, 2, 1);
        $outcome = $this->simulator()->resolve(
            $this->emptyState(
                [$windTurbine, $waterExtractor],
                population: 1,
                colonists: [new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75)],
            ),
            new TurnPlan(0),
        );

        self::assertSame(80, $outcome->produced(ResourceType::ENERGY));
        self::assertSame(15, $outcome->consumed(ResourceType::ENERGY));
        self::assertSame(40, $outcome->produced(ResourceType::WATER));
        self::assertSame(40, $outcome->resource(ResourceType::WATER)->quantity);
        self::assertSame(65, $outcome->overflowed(ResourceType::ENERGY));
    }

    public function testStorageBuildingsAddPersistentPerResourceCapacityWithoutStacking(): void
    {
        $state = $this->emptyState([
            new BuildingState('airlock-alpha', BuildingType::AIRLOCK, true, 100, 1, 1),
            new BuildingState('power-collector-disabled', BuildingType::POWER_COLLECTOR, false, 100, 2, 2),
            new BuildingState('storage-damaged', BuildingType::STORAGE, true, 50, 3, 1),
            new BuildingState('water-tank-disabled', BuildingType::WATER_TANK, false, 100, 4, 3),
        ]);
        $simulator = $this->simulator();

        $first = $simulator->resolve($state, new TurnPlan(0));
        $second = $simulator->resolve($state, new TurnPlan(0));

        self::assertSame(7000, $first->resource(ResourceType::ENERGY)->capacity);
        self::assertSame(12500, $first->resource(ResourceType::WATER)->capacity);
        self::assertSame(6000, $first->resource(ResourceType::FOOD)->capacity);
        self::assertSame(6000, $first->resource(ResourceType::METALS)->capacity);
        self::assertSame(6000000, $first->resource(ResourceType::MEDICINAL_PLANTS)->capacity);
        self::assertSame(5000, $first->resource(ResourceType::OXYGEN)->capacity);
        self::assertEquals($first, $second);
    }

    public function testBatteryDischargePreservesHigherPriorityLoads(): void
    {
        $state = $this->state(enabledOverrides: ['solar-array-alpha' => false]);
        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 120));

        self::assertSame(905, $outcome->resource(ResourceType::ENERGY)->quantity);
        self::assertSame(95, $outcome->consumed(ResourceType::ENERGY));
        self::assertSame(['mining-facility-alpha', 'solar-array-alpha'], $outcome->unpoweredBuildingKeys);
        self::assertSame(100, $outcome->buildingConditions['mining-facility-alpha']);
        self::assertSame(100, $outcome->buildingConditions['solar-array-alpha']);
        self::assertSame(99, $outcome->buildingConditions['habitat-alpha']);
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::POWER_SHORTAGE, 15));
    }

    public function testGreenhouseCannotUseWaterProducedInTheSameTurn(): void
    {
        $state = $this->state(
            quantityOverrides: ['water' => 0],
        );
        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 120));

        self::assertSame(0, $outcome->produced(ResourceType::FOOD));
        self::assertSame(40, $outcome->produced(ResourceType::WATER));
        self::assertSame(28, $outcome->resource(ResourceType::WATER)->quantity);
        self::assertSame(0, $outcome->produced(ResourceType::OXYGEN));
        self::assertSame(12, $outcome->consumed(ResourceType::WATER));
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::BUILDING_INPUT_SHORTAGE, 10));
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::BUILDING_INPUT_SHORTAGE, 20));
    }

    public function testIngredientOverflowIsDiscardedAtStorageCapacity(): void
    {
        $dome = new BuildingState('bio-dome-alpha', BuildingType::BIO_DOME, true, 100, 1, 1);
        $turbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 2, 1);
        $state = $this->emptyState(
            [$dome, $turbine],
            quantityOverrides: ['water' => 20, 'vegetables' => 5_000_000],
            population: 1,
            colonists: [new ColonistState('biologist-alpha', ColonistProfession::BIOLOGIST, 100, 75)],
        );
        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 120));

        self::assertSame(20_000, $outcome->overflowed(ResourceType::VEGETABLES));
        self::assertSame(5_000_000, $outcome->resource(ResourceType::VEGETABLES)->quantity);
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::STORAGE_OVERFLOW, 20_000));
    }

    public function testBuildingConditionAndLevelScaleOutputUsingIntegerArithmetic(): void
    {
        $state = $this->state(
            conditionOverrides: ['greenhouse-alpha' => 99],
            levelOverrides: ['greenhouse-alpha' => 2],
        );
        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 120));

        self::assertSame(0, $outcome->produced(ResourceType::FOOD));
        self::assertSame(198, $outcome->produced(ResourceType::MEDICINAL_PLANTS));
        self::assertSame(7880, $outcome->resource(ResourceType::FOOD)->quantity);
    }

    public function testRepairRestoresConditionAndChargesSparePartsBeforeProduction(): void
    {
        $state = $this->state(
            quantityOverrides: ['spare_parts' => 120],
            conditionOverrides: ['oxygen-generator-alpha' => 40],
            levelOverrides: ['oxygen-generator-alpha' => 2],
        );
        $plan = new TurnPlan(120, [new TurnBuildingCommand('oxygen-generator-alpha', repair: true)]);

        self::assertArrayHasKey('repair', $plan->toArray()['buildings'][0]);

        $outcome = $this->simulator()->resolve($state, $plan);

        self::assertSame(100, $outcome->buildingConditions['oxygen-generator-alpha']);
        self::assertSame(0, $outcome->consumed(ResourceType::METALS));
        self::assertSame(600, $outcome->resource(ResourceType::METALS)->quantity);
        self::assertSame(120, $outcome->consumed(ResourceType::SPARE_PARTS));
        self::assertSame(0, $outcome->resource(ResourceType::SPARE_PARTS)->quantity);
        self::assertSame(1828, $outcome->resource(ResourceType::OXYGEN)->quantity);
    }

    public function testNonRepairPlanSerializationPreservesExistingIdempotencyPayloads(): void
    {
        $plan = new TurnPlan(120, [new TurnBuildingCommand('habitat-alpha', enabled: false)]);

        self::assertSame([
            'key' => 'habitat-alpha',
            'enabled' => false,
            'priority' => null,
            'type' => null,
            'level' => 1,
        ], $plan->toArray()['buildings'][0]);
    }

    public function testRepairingAnUnchangedBuildingIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->simulator()->resolve(
            $this->state(),
            new TurnPlan(120, [new TurnBuildingCommand('oxygen-generator-alpha', repair: true)]),
        );
    }

    public function testDestroyedZeroConditionBuildingCannotBeRepaired(): void
    {
        $state = $this->state(
            quantityOverrides: ['spare_parts' => 100],
            conditionOverrides: ['oxygen-generator-alpha' => 0],
        );
        $plan = new TurnPlan(120, [new TurnBuildingCommand('oxygen-generator-alpha', repair: true)]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('has been destroyed and cannot be repaired');
        $this->simulator()->resolve($state, $plan);
    }

    public function testConstructionUsesMetalsAndRepairsUseSparePartsIndependently(): void
    {
        $state = $this->state(
            quantityOverrides: ['metals' => 150, 'spare_parts' => 120],
            conditionOverrides: ['oxygen-generator-alpha' => 40],
            levelOverrides: ['oxygen-generator-alpha' => 2],
        );
        $plan = new TurnPlan(120, [
            new TurnBuildingCommand('oxygen-generator-alpha', repair: true),
            new TurnBuildingCommand('wind-turbine-beta', constructionType: BuildingType::WIND_TURBINE),
        ]);

        $outcome = $this->simulator()->resolve($state, $plan);

        self::assertSame(150, $outcome->consumed(ResourceType::METALS));
        self::assertSame(120, $outcome->consumed(ResourceType::SPARE_PARTS));
        self::assertSame(0, $outcome->resource(ResourceType::METALS)->quantity);
        self::assertSame(0, $outcome->resource(ResourceType::SPARE_PARTS)->quantity);
    }

    public function testStarportConstructionCannotUseMetalsInPlaceOfBioplastic(): void
    {
        $state = $this->state(quantityOverrides: [
            'metals' => 5000,
            'bioplastic' => 999,
        ]);

        $this->expectExceptionMessage('Building construction exceeds the available bioplastic stock.');
        $this->simulator()->resolve($state, new TurnPlan(0, [
            new TurnBuildingCommand('starport-alpha', constructionType: BuildingType::STARPORT),
        ]));
    }

    public function testRepairWithoutEnoughSparePartsIsRejectedEvenWhenMetalsAreAvailable(): void
    {
        $state = $this->state(
            quantityOverrides: ['metals' => 600, 'spare_parts' => 119],
            conditionOverrides: ['oxygen-generator-alpha' => 40],
            levelOverrides: ['oxygen-generator-alpha' => 2],
        );

        $this->expectExceptionMessage('Building repairs exceed the available spare-parts stock.');
        $this->simulator()->resolve(
            $state,
            new TurnPlan(120, [new TurnBuildingCommand('oxygen-generator-alpha', repair: true)]),
        );
    }

    public function testShortagesReduceMoraleWithoutMakingStocksNegative(): void
    {
        $state = $this->state(
            quantityOverrides: ['oxygen' => 0, 'water' => 0, 'food' => 0],
            enabledOverrides: [
                'oxygen-generator-alpha' => false,
                'water-extractor-alpha' => false,
                'greenhouse-alpha' => false,
            ],
        );
        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 0));

        self::assertSame(0, $outcome->morale);
        self::assertSame(0, $outcome->colonists[0]->health);
        self::assertSame(45, $outcome->colonists[0]->psychologicalCondition);
        self::assertSame(0, $outcome->population);
        self::assertSame(12, count(array_filter($outcome->colonists, static fn (ColonistState $colonist): bool => $colonist->health === 0)));
        self::assertSame(0, $outcome->resource(ResourceType::OXYGEN)->quantity);
        self::assertSame(0, $outcome->resource(ResourceType::WATER)->quantity);
        self::assertSame(0, $outcome->resource(ResourceType::FOOD)->quantity);
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::OXYGEN_SHORTAGE, 12));
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::WATER_SHORTAGE, 12));
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::FOOD_SHORTAGE, 120));
    }

    public function testAColonistDiesWhenHealthReachesZero(): void
    {
        $resources = array_map(
            static fn (ResourceType $type): ResourceState => new ResourceState(
                $type,
                $type === ResourceType::FOOD ? 20 : ($type === ResourceType::OXYGEN ? 0 : 10),
                5000,
            ),
            ResourceType::cases(),
        );
        $colonist = new \App\Simulation\ColonistState('injured-colonist', \App\Enum\ColonistProfession::WORKER, 40, 70);
        $state = new ColonySimulationState(1, 70, $resources, [], colonists: [$colonist]);

        $outcome = $this->simulator()->resolve($state, new TurnPlan(10));

        self::assertSame(0, $outcome->population);
        self::assertSame(0, $outcome->colonists[0]->health);
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::COLONIST_DIED, 1));
    }

    public function testCanteenServesAvailableRationStockAndReportsFoodShortage(): void
    {
        $state = $this->state(
            quantityOverrides: ['food' => 0, 'water' => 0],
            enabledOverrides: ['greenhouse-alpha' => false, 'water-extractor-alpha' => false],
        );

        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 1));

        self::assertSame(0, $outcome->foodServed);
        self::assertTrue($this->hasEvent($outcome, SimulationEventType::FOOD_SHORTAGE, 120));
    }

    public function testDiverseFreshMealAddsItsBonusToPsychologicalRecovery(): void
    {
        $canteen = new BuildingState('canteen-alpha', BuildingType::CANTEEN, true, 100, 1, 1);
        $turbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 2, 1);
        $state = $this->emptyState(
            [$canteen, $turbine],
            quantityOverrides: [
                'oxygen' => 1,
                'water' => 1,
                'vegetables' => 10,
                'grain' => 10,
                'artificial_meat' => 10,
            ],
            population: 1,
            colonists: [new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75)],
        );

        $outcome = $this->simulator()->resolve($state, new TurnPlan(foodToCanteen: 10));

        self::assertSame(2, $outcome->foodDiversityBonus);
        self::assertSame(79, $outcome->colonists[0]->psychologicalCondition);
    }

    public function testColonistBelowFortyHealthCannotStaffIngredientProduction(): void
    {
        $bioDome = new BuildingState('bio-dome-alpha', BuildingType::BIO_DOME, true, 100, 1, 1);
        $turbine = new BuildingState('wind-turbine-alpha', BuildingType::WIND_TURBINE, true, 100, 2, 1);
        $simulator = $this->simulator();
        $unableToWork = $simulator->resolve(
            $this->emptyState(
                [$bioDome, $turbine],
                quantityOverrides: ['water' => 20],
                population: 1,
                colonists: [new ColonistState('biologist-alpha', ColonistProfession::BIOLOGIST, 39, 75)],
            ),
            new TurnPlan(0),
        );
        $atThreshold = $simulator->resolve(
            $this->emptyState(
                [$bioDome, $turbine],
                quantityOverrides: ['water' => 20],
                population: 1,
                colonists: [new ColonistState('biologist-alpha', ColonistProfession::BIOLOGIST, 40, 75)],
            ),
            new TurnPlan(0),
        );

        self::assertSame(0, $unableToWork->produced(ResourceType::VEGETABLES));
        self::assertSame(8_000, $atThreshold->produced(ResourceType::VEGETABLES));

        $atSixtyHealth = $simulator->resolve(
            $this->emptyState(
                [$bioDome, $turbine],
                quantityOverrides: ['water' => 20],
                population: 1,
                colonists: [new ColonistState('biologist-alpha', ColonistProfession::BIOLOGIST, 60, 75)],
            ),
            new TurnPlan(0),
        );

        self::assertSame(12_000, $atSixtyHealth->produced(ResourceType::VEGETABLES));
    }

    /**
     * @param array<string, int> $quantityOverrides
     * @param array<string, bool> $enabledOverrides
     * @param array<string, int> $conditionOverrides
     * @param array<string, int> $levelOverrides
     */
    private function state(
        array $quantityOverrides = [],
        array $enabledOverrides = [],
        array $conditionOverrides = [],
        array $levelOverrides = [],
        ?MissionSettings $missionSettings = null,
    ): ColonySimulationState {
        $resourceDefaults = [
            [ResourceType::OXYGEN, 1800, 5000],
            [ResourceType::WATER, 3000, 10000],
            [ResourceType::FOOD, 8000, 15000],
            [ResourceType::ENERGY, 1000, 3000],
            [ResourceType::METALS, 600, 5000],
            [ResourceType::VEGETABLES, 0, 5_000_000],
            [ResourceType::GRAIN, 0, 5_000_000],
            [ResourceType::ARTIFICIAL_MEAT, 0, 5_000_000],
            [ResourceType::STARCH, 0, 5000],
            [ResourceType::IRON_ORE, 0, 5000],
            [ResourceType::BIOPLASTIC, 0, 5000],
            [ResourceType::SPARE_PARTS, 0, 5000],
            [ResourceType::MEDICINAL_PLANTS, 0, 5000000],
            [ResourceType::MEDICAL_KITS, 0, 5000],
        ];
        $resources = array_map(
            static fn (array $definition): ResourceState => new ResourceState(
                $definition[0],
                $quantityOverrides[$definition[0]->value] ?? $definition[1],
                $definition[2],
            ),
            $resourceDefaults,
        );
        $buildingDefaults = [
            ['habitat-alpha', BuildingType::HABITAT, 1],
            ['oxygen-generator-alpha', BuildingType::OXYGEN_GENERATOR, 2],
            ['water-extractor-alpha', BuildingType::WATER_EXTRACTOR, 3],
            ['greenhouse-alpha', BuildingType::GREENHOUSE, 4],
            ['battery-alpha', BuildingType::BATTERY_STORAGE, 5],
            ['maintenance-workshop-alpha', BuildingType::MAINTENANCE_WORKSHOP, 6],
            ['canteen-alpha', BuildingType::CANTEEN, 7],
            ['mining-facility-alpha', BuildingType::MINING_FACILITY, 10],
            ['solar-array-alpha', BuildingType::SOLAR_ARRAY, 50],
            ['airlock-alpha', BuildingType::AIRLOCK, 100],
        ];
        $buildings = array_map(
            static fn (array $definition): BuildingState => new BuildingState(
                $definition[0],
                $definition[1],
                $enabledOverrides[$definition[0]] ?? true,
                $conditionOverrides[$definition[0]] ?? 100,
                $definition[2],
                $levelOverrides[$definition[0]] ?? 1,
            ),
            $buildingDefaults,
        );

        return new ColonySimulationState(12, 75, $resources, $buildings, missionSettings: $missionSettings);
    }

    /**
     * @param list<BuildingState> $buildings
     * @param array<string, int> $quantityOverrides
     * @param list<ColonistState> $colonists
     */
    private function emptyState(
        array $buildings = [],
        int $tick = 0,
        int $starDistanceMilliAu = 1000,
        array $quantityOverrides = [],
        int $population = 0,
        array $colonists = [],
        bool $withAirlock = true,
    ): ColonySimulationState {
        $resources = array_map(
            static fn (ResourceType $type): ResourceState => new ResourceState(
                $type,
                $quantityOverrides[$type->value] ?? ($type === ResourceType::METALS ? 600 : 0),
                in_array($type, [ResourceType::MEDICINAL_PLANTS, ResourceType::VEGETABLES, ResourceType::GRAIN, ResourceType::ARTIFICIAL_MEAT], true) ? 5_000_000 : 5000,
            ),
            ResourceType::cases(),
        );

        if ($withAirlock && $buildings !== [] && !array_any($buildings, static fn (BuildingState $building): bool => $building->type === BuildingType::AIRLOCK)) {
            $buildings[] = new BuildingState('airlock-alpha', BuildingType::AIRLOCK, true, 100, 100, 1);
        }

        return new ColonySimulationState($population, 75, $resources, $buildings, $tick, $starDistanceMilliAu, $colonists);
    }

    private function simulator(): DeterministicTurnSimulator
    {
        return new DeterministicTurnSimulator(new BuildingRecipeBook(), new BuildingCapacityBook());
    }

    private function hasEvent(SimulationOutcome $outcome, SimulationEventType $type, int $amount): bool
    {
        foreach ($outcome->events as $event) {
            if ($event->type === $type && $event->amount === $amount) {
                return true;
            }
        }

        return false;
    }
}
