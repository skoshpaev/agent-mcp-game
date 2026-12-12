<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use App\Simulation\TurnBuildingCommand;
use App\Simulation\TurnPlan;
use PHPUnit\Framework\TestCase;

final class BuildingTypeTest extends TestCase
{
    public function testPlanetbaseCatalogueContainsTheRequestedTwentyEightTypes(): void
    {
        $values = array_map(static fn (BuildingType $type): string => $type->value, BuildingType::planetbaseTypes());

        self::assertSame([
            'airlock',
            'connection',
            'oxygen_generator',
            'canteen',
            'bio_dome',
            'dorm',
            'cabin',
            'sick_bay',
            'storage',
            'processing_plant',
            'factory',
            'lab',
            'control_center',
            'robotics_facility',
            'bar',
            'multi_dome',
            'solar_panel',
            'wind_turbine',
            'power_collector',
            'water_extractor',
            'water_tank',
            'mine',
            'landing_pad',
            'starport',
            'radio_antenna',
            'telescope',
            'anti_meteor_laser',
            'lightning_rod',
        ], $values);
    }

    public function testFirstPlanetbaseOperatingBuildingsHaveConstructionCosts(): void
    {
        self::assertTrue(BuildingType::WIND_TURBINE->hasImplementedRecipe());
        self::assertTrue(BuildingType::POWER_COLLECTOR->hasImplementedRecipe());
        self::assertTrue(BuildingType::WATER_EXTRACTOR->hasImplementedRecipe());
        self::assertTrue(BuildingType::WATER_TANK->hasImplementedRecipe());
        self::assertTrue(BuildingType::STORAGE->hasImplementedRecipe());
        self::assertFalse(BuildingType::SOLAR_PANEL->hasImplementedRecipe());

        self::assertSame(150, BuildingType::WIND_TURBINE->constructionMetalCostPerLevel());
        self::assertSame(100, BuildingType::POWER_COLLECTOR->constructionMetalCostPerLevel());
        self::assertSame(100, BuildingType::WATER_EXTRACTOR->constructionMetalCostPerLevel());
        self::assertSame(100, BuildingType::WATER_TANK->constructionMetalCostPerLevel());
        self::assertSame(200, BuildingType::STORAGE->constructionMetalCostPerLevel());
        self::assertSame(100, BuildingType::SOLAR_PANEL->constructionMetalCostPerLevel());
        foreach (BuildingType::planetbaseTypes() as $type) {
            self::assertGreaterThan(0, $type->constructionMetalCostPerLevel());
        }
        self::assertSame(300, (new TurnPlan(0, [new TurnBuildingCommand(
            'wind-turbine-alpha',
            constructionType: BuildingType::WIND_TURBINE,
            level: 2,
        )]))->constructionMetalCost());
    }

}
