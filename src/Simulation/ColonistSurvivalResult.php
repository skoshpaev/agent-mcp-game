<?php

declare(strict_types=1);

namespace App\Simulation;

final readonly class ColonistSurvivalResult
{
    /**
     * @param list<ColonistState> $colonists
     */
    public function __construct(
        public array $colonists,
        public int $population,
        public int $morale,
        public int $deaths,
    ) {
    }
}
