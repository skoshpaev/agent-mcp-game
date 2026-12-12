<?php

declare(strict_types=1);

namespace App\Simulation;

final readonly class ResourceSpoilageOutcome
{
    /**
     * @param array<string, ResourceState> $resources
     * @param list<SimulationEvent> $events
     */
    public function __construct(
        public array $resources,
        public array $events,
    ) {
    }
}
