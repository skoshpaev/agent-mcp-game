<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;
use InvalidArgumentException;

final readonly class BuildingRecipe
{
    public function __construct(
        public int $energyPerLevel,
        public ?ResourceType $outputType = null,
        public int $outputPerLevel = 0,
        public ?ResourceType $inputType = null,
        public int $inputPerLevel = 0,
        public int $batteryTransferPerLevel = 0,
    ) {
        if ($energyPerLevel < 0 || $outputPerLevel < 0 || $inputPerLevel < 0 || $batteryTransferPerLevel < 0) {
            throw new InvalidArgumentException('Building recipe values cannot be negative.');
        }

        if ($outputType === null && $outputPerLevel !== 0) {
            throw new InvalidArgumentException('An output amount requires an output resource type.');
        }

        if ($inputType === null && $inputPerLevel !== 0) {
            throw new InvalidArgumentException('An input amount requires an input resource type.');
        }
    }
}
