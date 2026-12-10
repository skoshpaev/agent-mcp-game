<?php

declare(strict_types=1);

namespace App\Application\Turn\TurnException;

use RuntimeException;

final class IdempotencyConflict extends RuntimeException
{
    public function __construct(string $idempotencyKey)
    {
        parent::__construct(sprintf('Idempotency key "%s" was already used for a different turn request.', $idempotencyKey));
    }
}
