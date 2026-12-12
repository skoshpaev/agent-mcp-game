<?php

declare(strict_types=1);

namespace App\Application\Scenario;

use InvalidArgumentException;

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
        public int $starDistanceMilliAu = 1000,
    ) {
        if ($starDistanceMilliAu < 500 || $starDistanceMilliAu > 2000) {
            throw new InvalidArgumentException('Star distance must be between 500 and 2,000 milli-AU.');
        }
    }
}
