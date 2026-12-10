<?php

declare(strict_types=1);

namespace App\Application\Turn\TurnException;

use RuntimeException;

final class ColonyNotFound extends RuntimeException
{
    public function __construct(string $colonyKey)
    {
        parent::__construct(sprintf('Colony "%s" was not found in this world.', $colonyKey));
    }
}
