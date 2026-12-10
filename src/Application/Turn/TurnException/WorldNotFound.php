<?php

declare(strict_types=1);

namespace App\Application\Turn\TurnException;

use RuntimeException;

final class WorldNotFound extends RuntimeException
{
    public function __construct(string $worldKey)
    {
        parent::__construct(sprintf('World "%s" was not found.', $worldKey));
    }
}
