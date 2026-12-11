<?php

declare(strict_types=1);

namespace App\Application\Scenario;

final readonly class ScenarioDefinition
{
    /**
     * @param array<string, int> $resourceQuantities
     * @param array<string, array{enabled?: bool, condition?: int, priority?: int}> $buildingOverrides
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $briefing,
        public string $objective,
        public int $population,
        public int $morale,
        public array $resourceQuantities,
        public array $buildingOverrides = [],
        public bool $seedPrototypeBuildings = true,
    ) {
    }
}
