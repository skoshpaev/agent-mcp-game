<?php

declare(strict_types=1);

namespace App\Application\Turn\TurnException;

use RuntimeException;

final class WorldVersionConflict extends RuntimeException
{
    public function __construct(public readonly int $expectedVersion, public readonly int $currentVersion)
    {
        parent::__construct(sprintf('World version conflict: expected %d, current version is %d.', $expectedVersion, $currentVersion));
    }
}
