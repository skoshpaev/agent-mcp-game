<?php

declare(strict_types=1);

namespace App\Application\Turn\TurnException;

use RuntimeException;

final class WorldNotRunning extends RuntimeException
{
    public function __construct(string $worldKey)
    {
        parent::__construct(sprintf('World "%s" is not running.', $worldKey));
    }
}
