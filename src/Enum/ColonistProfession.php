<?php

declare(strict_types=1);

namespace App\Enum;

enum ColonistProfession: string
{
    case WORKER = 'worker';
    case BIOLOGIST = 'biologist';
    case ENGINEER = 'engineer';
    case MEDIC = 'medic';
    case GUARD = 'guard';
    case ROBOTICIST = 'roboticist';
}
