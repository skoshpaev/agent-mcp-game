<?php

declare(strict_types=1);

namespace App\Application\Scenario;

final class InitialColonySeeder
{
    public function __construct(private readonly ScenarioSeeder $scenarios)
    {
    }

    public function seed(): bool
    {
        return $this->scenarios->seed('peaceful-start')->created;
    }
}
