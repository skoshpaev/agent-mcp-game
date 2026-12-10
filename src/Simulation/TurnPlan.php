<?php

declare(strict_types=1);

namespace App\Simulation;

use InvalidArgumentException;

final readonly class TurnPlan
{
    public function __construct(public int $foodToCanteen)
    {
        if ($foodToCanteen < 0) {
            throw new InvalidArgumentException('Food allocated to the canteen cannot be negative.');
        }
    }
}
