<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\ResourceType;
use InvalidArgumentException;

final readonly class ResourceState
{
    public function __construct(
        public ResourceType $type,
        public int $quantity,
        public int $capacity,
    ) {
        if ($quantity < 0 || $capacity < 0 || $quantity > $capacity) {
            throw new InvalidArgumentException('Resource quantity must be between zero and its non-negative capacity.');
        }
    }
}
