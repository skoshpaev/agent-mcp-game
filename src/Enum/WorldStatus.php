<?php

declare(strict_types=1);

namespace App\Enum;

enum WorldStatus: string
{
    case RUNNING = 'running';
    case PAUSED = 'paused';
    case COMPLETED = 'completed';
    case DEFEATED = 'defeated';
}
