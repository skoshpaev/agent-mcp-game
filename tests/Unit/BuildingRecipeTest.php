<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Simulation\BuildingRecipe;
use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Simulation\BuildingRecipeBook;
use App\Simulation\MissionSettings;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BuildingRecipeTest extends TestCase
{
    public function testRecipeSupportsMultipleInputsAndOutputs(): void
    {
        $recipe = new BuildingRecipe(
            energyPerLevel: 7,
            inputs: ['iron_ore' => 4, 'starch' => 3],
            outputs: ['metals' => 4, 'bioplastic' => 3],
        );

        self::assertSame(7, $recipe->energyPerLevel);
        self::assertSame(['iron_ore' => 4, 'starch' => 3], $recipe->inputs);
        self::assertSame(['metals' => 4, 'bioplastic' => 3], $recipe->outputs);
    }

    public function testRecipeRejectsUnknownResourceTypes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new BuildingRecipe(energyPerLevel: 0, outputs: ['unknown_resource' => 1]);
    }

    public function testFirstExteriorRecipesUseDocumentedIntegerRates(): void
    {
        $recipes = new BuildingRecipeBook();

        self::assertSame(
            [ResourceType::ENERGY->value => 80],
            $recipes->for(BuildingType::WIND_TURBINE)->outputs,
        );
        self::assertSame(100, $recipes->for(BuildingType::POWER_COLLECTOR)->batteryTransferPerLevel);
        self::assertSame(15, $recipes->for(BuildingType::WATER_EXTRACTOR)->energyPerLevel);
        self::assertSame(
            [ResourceType::WATER->value => 40],
            $recipes->for(BuildingType::WATER_EXTRACTOR)->outputs,
        );
        self::assertSame([], $recipes->for(BuildingType::WATER_TANK)->outputs);
        self::assertSame([], $recipes->for(BuildingType::STORAGE)->outputs);
    }

    public function testOxygenGeneratorConsumesWaterAtTheDocumentedRate(): void
    {
        $recipe = (new BuildingRecipeBook())->for(BuildingType::OXYGEN_GENERATOR);

        self::assertSame(15, $recipe->energyPerLevel);
        self::assertSame([ResourceType::WATER->value => 10], $recipe->inputs);
        self::assertSame([ResourceType::OXYGEN->value => 20], $recipe->outputs);
    }

    public function testFactoryProducesOnlySpareParts(): void
    {
        $recipe = (new BuildingRecipeBook())->for(BuildingType::FACTORY);

        self::assertSame(
            [ResourceType::SPARE_PARTS->value => 2],
            $recipe->outputs,
        );
    }

    public function testMiningFacilityProducesIronOreInsteadOfRefinedMetal(): void
    {
        $recipe = (new BuildingRecipeBook())->for(BuildingType::MINING_FACILITY);

        self::assertSame(20, $recipe->energyPerLevel);
        self::assertSame([], $recipe->inputs);
        self::assertSame([ResourceType::IRON_ORE->value => 10], $recipe->outputs);
    }

    public function testEveryBuildingTypeHasARecipe(): void
    {
        $recipes = new BuildingRecipeBook();

        foreach (BuildingType::cases() as $type) {
            self::assertInstanceOf(BuildingRecipe::class, $recipes->for($type), $type->value);
        }
    }

    public function testMissionRecipeOverridesReplaceRateAndResourceFlows(): void
    {
        $settings = MissionSettings::fromArray([
            'recipes' => ['greenhouse' => ['energy_per_level' => 7, 'outputs' => ['medicinal_plants' => 1]]],
        ]);
        $recipe = (new BuildingRecipeBook())->for(BuildingType::GREENHOUSE, $settings);

        self::assertSame(7, $recipe->energyPerLevel);
        self::assertSame(['water' => 20], $recipe->inputs);
        self::assertSame(['medicinal_plants' => 1], $recipe->outputs);
    }

    public function testMissionSettingsCanSetProductionAndConsumptionToZero(): void
    {
        $settings = MissionSettings::fromArray([
            'recipes' => ['greenhouse' => ['inputs' => ['water' => 0], 'outputs' => ['medicinal_plants' => 0]]],
        ]);
        $recipe = (new BuildingRecipeBook())->for(BuildingType::GREENHOUSE, $settings);

        self::assertSame(['water' => 0], $recipe->inputs);
        self::assertSame(['medicinal_plants' => 0], $recipe->outputs);
    }
}
