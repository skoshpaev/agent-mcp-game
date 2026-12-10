<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;

final readonly class SimulationEvent
{
    public function __construct(
        public SimulationEventType $type,
        public SimulationSeverity $severity,
        public int $amount,
        public ?ResourceType $resource = null,
        public ?string $buildingKey = null,
    ) {
    }
}
