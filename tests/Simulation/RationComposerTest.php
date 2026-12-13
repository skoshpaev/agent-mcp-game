<?php

declare(strict_types=1);

namespace App\Tests\Simulation;

use App\Enum\ResourceType;
use App\Simulation\RationComposer;
use App\Simulation\ResourceState;
use PHPUnit\Framework\TestCase;

final class RationComposerTest extends TestCase
{
    public function testThreeIngredientsMakeAFullDiversityRation(): void
    {
        $composition = (new RationComposer())->compose(100, $this->resources([
            'vegetables' => 100,
            'grain' => 100,
            'artificial_meat' => 100,
        ]));

        self::assertSame(100, $composition->foodServed);
        self::assertSame(100, $composition->freshFoodServed);
        self::assertSame(2, $composition->diversityBonus);
        self::assertSame(['vegetables' => 100, 'grain' => 100, 'artificial_meat' => 100], $composition->ingredientConsumption);
    }

    public function testTwoIngredientRationHasOnePointDiversityBonus(): void
    {
        $composition = (new RationComposer())->compose(100, $this->resources([
            'vegetables' => 100,
            'grain' => 100,
        ]));

        self::assertSame(100, $composition->foodServed);
        self::assertSame(1, $composition->diversityBonus);
        self::assertSame(0, $composition->ingredientConsumption['artificial_meat']);
    }

    public function testSingleIngredientRationHasNoDiversityBonus(): void
    {
        $composition = (new RationComposer())->compose(100, $this->resources(['vegetables' => 100]));

        self::assertSame(100, $composition->foodServed);
        self::assertSame(0, $composition->diversityBonus);
        self::assertSame(['vegetables' => 100, 'grain' => 0, 'artificial_meat' => 0], $composition->ingredientConsumption);
    }

    public function testStoredRationsCoverFreshIngredientShortfallWithoutDiversityBonus(): void
    {
        $composition = (new RationComposer())->compose(100, $this->resources([
            'vegetables' => 80,
            'grain' => 80,
            'artificial_meat' => 80,
            'food' => 20,
        ]));

        self::assertSame(100, $composition->foodServed);
        self::assertSame(80, $composition->freshFoodServed);
        self::assertSame(20, $composition->storedFoodConsumed);
        self::assertSame(1, $composition->diversityBonus);
    }

    /** @param array<string, int> $quantities
     *  @return array<string, ResourceState>
     */
    private function resources(array $quantities = []): array
    {
        $resources = [];

        foreach (ResourceType::cases() as $type) {
            $capacity = in_array($type, [ResourceType::VEGETABLES, ResourceType::GRAIN, ResourceType::ARTIFICIAL_MEAT], true)
                ? 5_000_000
                : 15_000;
            $resources[$type->value] = new ResourceState($type, $quantities[$type->value] ?? 0, $capacity);
        }

        return $resources;
    }
}
