<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use InvalidArgumentException;

final readonly class BuildingState
{
    public function __construct(
        public string $key,
        public BuildingType $type,
        public bool $enabled,
        public int $condition,
        public int $priority,
        public int $level,
    ) {
        if (trim($key) === '' || mb_strlen($key) > 64) {
            throw new InvalidArgumentException('Building key must contain between 1 and 64 characters.');
        }

        if ($condition < 0 || $condition > 100) {
            throw new InvalidArgumentException('Building condition must be between 0 and 100.');
        }

        if ($priority < 1 || $priority > 100) {
            throw new InvalidArgumentException('Building priority must be between 1 and 100.');
        }

        if ($level < 1) {
            throw new InvalidArgumentException('Building level must be positive.');
        }
    }
}
