<?php

declare(strict_types=1);

namespace App\Simulation;

enum SimulationSeverity: string
{
    case INFO = 'info';
    case WARNING = 'warning';
    case CRITICAL = 'critical';
}
