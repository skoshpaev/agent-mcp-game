<?php

declare(strict_types=1);

namespace App\Controller;

use InvalidArgumentException;

final class InvalidQueryParameter extends InvalidArgumentException
{
    public function __construct(string $name, string $rule)
    {
        parent::__construct(sprintf('Query parameter "%s" %s.', $name, $rule));
    }
}
