<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use App\Simulation\TurnBuildingCommand;
use App\Simulation\TurnPlan;
use PHPUnit\Framework\TestCase;

final class BuildingTypeTest extends TestCase
{
    public function testActivePlanetbaseCatalogueContainsTwentySixSupportedTypes(): void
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
            'anti_meteor_laser',
            'lightning_rod',
        ], $values);
    }

    public function testEveryBuildingHasDocumentedConstructionResourceRequirements(): void
    {
        self::assertSame(150, BuildingType::WIND_TURBINE->constructionMetalRequirementPerLevel());
        self::assertSame(100, BuildingType::POWER_COLLECTOR->constructionMetalRequirementPerLevel());
        self::assertSame(100, BuildingType::WATER_EXTRACTOR->constructionMetalRequirementPerLevel());
        self::assertSame(100, BuildingType::WATER_TANK->constructionMetalRequirementPerLevel());
        self::assertSame(200, BuildingType::STORAGE->constructionMetalRequirementPerLevel());
        self::assertSame(100, BuildingType::SOLAR_PANEL->constructionMetalRequirementPerLevel());
        foreach (BuildingType::planetbaseTypes() as $type) {
            self::assertGreaterThan(0, $type->constructionMetalRequirementPerLevel());
        }
        self::assertSame(300, (new TurnPlan(0, [new TurnBuildingCommand(
            'wind-turbine-alpha',
            constructionType: BuildingType::WIND_TURBINE,
            level: 2,
        )]))->constructionMetalRequirement());
    }

    public function testStarportConstructionRequiresMetalAndBioplasticPerLevel(): void
    {
        self::assertSame([
            'metals' => 2000,
            'bioplastic' => 1000,
        ], (new TurnPlan(0, [new TurnBuildingCommand(
            'starport-alpha',
            constructionType: BuildingType::STARPORT,
        )]))->constructionResourceRequirements());

        self::assertSame([
            'metals' => 4000,
            'bioplastic' => 2000,
        ], (new TurnPlan(0, [new TurnBuildingCommand(
            'starport-alpha',
            constructionType: BuildingType::STARPORT,
            level: 2,
        )]))->constructionResourceRequirements());
    }

}
