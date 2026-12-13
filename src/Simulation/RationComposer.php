<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;

final class RationComposer
{
    /** @var list<ResourceType> */
    private const array INGREDIENTS = [
        ResourceType::VEGETABLES,
        ResourceType::GRAIN,
        ResourceType::ARTIFICIAL_MEAT,
    ];

    /**
     * Each food point represents one gram of each ingredient used in the meal.
     * Ingredients are composed in descending variety tiers before stored rations.
     *
     * @param array<string, ResourceState> $resources
     */
    public function compose(int $requestedFood, array $resources): RationComposition
    {
        $remaining = max(0, $requestedFood);
        $consumption = array_fill_keys(array_map(static fn (ResourceType $type): string => $type->value, self::INGREDIENTS), 0);
        $diversityPoints = 0;

        $threeIngredientServings = min($remaining, ...array_map(
            static fn (ResourceType $type): int => $resources[$type->value]->quantity,
            self::INGREDIENTS,
        ));

        if ($threeIngredientServings > 0) {
            foreach (self::INGREDIENTS as $type) {
                $consumption[$type->value] += $threeIngredientServings;
            }
            $remaining -= $threeIngredientServings;
            $diversityPoints += $threeIngredientServings * 2;
        }

        while ($remaining > 0) {
            $available = [];
            foreach (self::INGREDIENTS as $type) {
                $available[$type->value] = $resources[$type->value]->quantity - $consumption[$type->value];
            }
            arsort($available, SORT_NUMERIC);
            $ranked = array_keys($available);
            $first = $ranked[0];
            $second = $ranked[1];
            $pairServings = min($remaining, $available[$second]);

            if ($pairServings > 0) {
                $consumption[$first] += $pairServings;
                $consumption[$second] += $pairServings;
                $remaining -= $pairServings;
                $diversityPoints += $pairServings;
                continue;
            }

            $singleServings = min($remaining, $available[$first]);
            if ($singleServings === 0) {
                break;
            }

            $consumption[$first] += $singleServings;
            $remaining -= $singleServings;
        }

        $freshFoodServed = $requestedFood - $remaining;
        $storedFoodConsumed = min($remaining, $resources[ResourceType::FOOD->value]->quantity);
        $foodServed = $freshFoodServed + $storedFoodConsumed;
        $diversityBonus = $foodServed === 0 ? 0 : intdiv($diversityPoints, $foodServed);

        return new RationComposition($foodServed, $freshFoodServed, min(2, $diversityBonus), $consumption, $storedFoodConsumed);
    }
}
