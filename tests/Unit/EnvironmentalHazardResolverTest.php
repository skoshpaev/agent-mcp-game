<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Simulation\BuildingState;
use App\Simulation\EnvironmentalHazardResolver;
use App\Simulation\SimulationEventType;
use PHPUnit\Framework\TestCase;

final class EnvironmentalHazardResolverTest extends TestCase
{
    public function testMeteoriteDisablesOneExteriorBuildingWithoutHurtingColonists(): void
    {
        $buildings = [
            new BuildingState('inside-canteen', BuildingType::CANTEEN, true, 100, 1, 1),
            new BuildingState('outside-mine', BuildingType::MINE, true, 100, 2, 1),
            new BuildingState('outside-turbine', BuildingType::WIND_TURBINE, true, 100, 3, 1),
        ];

        $outcome = (new EnvironmentalHazardResolver())->resolve(360, $buildings, ['inside-canteen', 'outside-mine', 'outside-turbine']);

        self::assertSame(['outside-mine'], $outcome->disabledBuildingKeys);
        self::assertSame(SimulationEventType::METEORITE_STRIKE, $outcome->events[0]->type);
        self::assertSame('outside-mine', $outcome->events[0]->buildingKey);
    }

    public function testOperatingControlCenterAndLaserProtectTheWholeColony(): void
    {
        $buildings = [
            new BuildingState('control-room', BuildingType::CONTROL_CENTER, true, 100, 1, 1),
            new BuildingState('defense-laser', BuildingType::ANTI_METEOR_LASER, true, 100, 2, 1),
            new BuildingState('wind-turbine', BuildingType::WIND_TURBINE, true, 100, 3, 1),
        ];

        $outcome = (new EnvironmentalHazardResolver())->resolve(360, $buildings, ['control-room', 'defense-laser', 'wind-turbine']);

        self::assertSame([], $outcome->disabledBuildingKeys);
        self::assertSame(SimulationEventType::METEORITE_INTERCEPTED, $outcome->events[0]->type);
    }

    public function testLightningRodRoutesEnergyToTheCollectorsAndProtectsExteriorBuildings(): void
    {
        $buildings = [
            new BuildingState('lightning-rod', BuildingType::LIGHTNING_ROD, true, 100, 1, 2),
            new BuildingState('power-collector', BuildingType::POWER_COLLECTOR, true, 100, 2, 1),
            new BuildingState('wind-turbine', BuildingType::WIND_TURBINE, true, 100, 3, 1),
        ];

        $outcome = (new EnvironmentalHazardResolver())->resolve(99, $buildings, ['lightning-rod', 'power-collector', 'wind-turbine']);

        self::assertSame(100, $outcome->lightningEnergy);
        self::assertSame([], $outcome->disabledBuildingKeys);
        self::assertSame(SimulationEventType::LIGHTNING_STRIKE, $outcome->events[0]->type);
        self::assertSame(100, $outcome->events[0]->amount);
        self::assertSame(ResourceType::ENERGY, $outcome->events[0]->resource);
    }

    public function testLightningWithoutRodDisablesAnExteriorBuilding(): void
    {
        $buildings = [
            new BuildingState('inside-canteen', BuildingType::CANTEEN, true, 100, 1, 1),
            new BuildingState('outside-mine', BuildingType::MINE, true, 100, 2, 1),
        ];

        $outcome = (new EnvironmentalHazardResolver())->resolve(99, $buildings, ['inside-canteen', 'outside-mine']);

        self::assertSame(['outside-mine'], $outcome->disabledBuildingKeys);
        self::assertSame(SimulationEventType::LIGHTNING_STRIKE, $outcome->events[0]->type);
        self::assertSame('outside-mine', $outcome->events[0]->buildingKey);
    }

    public function testStormTransitionsEmitOnlyStartAndEndEvents(): void
    {
        $resolver = new EnvironmentalHazardResolver();

        $started = $resolver->resolve(97, [], []);
        $ended = $resolver->resolve(103, [], []);

        self::assertSame([SimulationEventType::STORM_STARTED], array_map(static fn ($event): SimulationEventType => $event->type, $started->events));
        self::assertSame([SimulationEventType::STORM_ENDED], array_map(static fn ($event): SimulationEventType => $event->type, $ended->events));
    }

    public function testMeteoriteProtectionNeedsBothControlCenterAndLaserPowered(): void
    {
        $buildings = [
            new BuildingState('control-room', BuildingType::CONTROL_CENTER, true, 100, 1, 1),
            new BuildingState('defense-laser', BuildingType::ANTI_METEOR_LASER, true, 100, 2, 1),
            new BuildingState('wind-turbine', BuildingType::WIND_TURBINE, true, 100, 3, 1),
        ];
        $resolver = new EnvironmentalHazardResolver();

        foreach ([['control-room'], ['defense-laser']] as $poweredBuildings) {
            $outcome = $resolver->resolve(360, $buildings, $poweredBuildings);

            self::assertSame(SimulationEventType::METEORITE_STRIKE, $outcome->events[0]->type);
            self::assertCount(1, $outcome->disabledBuildingKeys);
        }
    }
}
