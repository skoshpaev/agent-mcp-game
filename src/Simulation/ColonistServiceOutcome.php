<?php

declare(strict_types=1);

namespace App\Simulation;

final readonly class ColonistServiceOutcome
{
    /**
     * @param list<ColonistState> $colonists
     */
    public function __construct(
        public array $colonists,
        public int $medicalKitsConsumed,
        public int $population,
        public int $morale,
    ) {
    }
}
