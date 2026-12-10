<?php

declare(strict_types=1);

namespace App\Application\Scenario;

final readonly class ScenarioSeedResult
{
    public function __construct(
        public ScenarioDefinition $scenario,
        public string $worldKey,
        public string $colonyKey,
        public bool $created,
    ) {
    }
}
