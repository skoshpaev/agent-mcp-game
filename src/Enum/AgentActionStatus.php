<?php

declare(strict_types=1);

namespace App\Enum;

enum AgentActionStatus: string
{
    case STARTED = 'started';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
}
