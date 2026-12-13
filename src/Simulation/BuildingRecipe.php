<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;
use InvalidArgumentException;

final readonly class BuildingRecipe
{
    /**
     * @param array<string, int> $inputs
     * @param array<string, int> $outputs
     */
    public function __construct(
        public int $energyPerLevel,
        public array $inputs = [],
        public array $outputs = [],
        public int $batteryTransferPerLevel = 0,
    ) {
        if ($energyPerLevel < 0 || $batteryTransferPerLevel < 0) {
            throw new InvalidArgumentException('Building recipe values cannot be negative.');
        }

        foreach ([$inputs, $outputs] as $flows) {
            foreach ($flows as $resource => $amount) {
                if (ResourceType::tryFrom($resource) === null || $amount < 0) {
                    throw new InvalidArgumentException('Building recipe flows require a supported resource and non-negative integer amount.');
                }
            }
        }
    }
}
