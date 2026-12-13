<?php

declare(strict_types=1);

namespace App\Simulation;

final readonly class BuildingStaffingOutcome
{
    /**
     * @param array<string, int> $staffedLevels
     * @param array<string, list<string>> $assignments
     * @param array<string, int> $productivityPoints Health percentages summed across assigned levels
     * @param list<string> $unstaffedBuildingKeys
     */
    public function __construct(
        public array $staffedLevels,
        public array $assignments,
        public array $productivityPoints,
        public array $unstaffedBuildingKeys,
    ) {
    }
}
