<?php

declare(strict_types=1);

namespace App\Simulation;

final readonly class EnvironmentalHazardOutcome
{
    /** @param list<string> $disabledBuildingKeys
     *  @param list<SimulationEvent> $events
     */
    public function __construct(
        public int $lightningEnergy,
        public array $disabledBuildingKeys,
        public array $events,
    ) {
    }
}
