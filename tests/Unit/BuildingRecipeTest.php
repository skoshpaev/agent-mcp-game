<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Simulation\BuildingRecipe;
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
}
