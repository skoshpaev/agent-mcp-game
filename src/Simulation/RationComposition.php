<?php

declare(strict_types=1);

namespace App\Simulation;

final readonly class RationComposition
{
    /**
     * @param array<string, int> $ingredientConsumption
     */
    public function __construct(
        public int $foodServed,
        public int $freshFoodServed,
        public int $diversityBonus,
        public array $ingredientConsumption,
        public int $storedFoodConsumed,
    ) {
    }
}
