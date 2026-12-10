<?php

declare(strict_types=1);

namespace App\Enum;

enum ResourceType: string
{
    case OXYGEN = 'oxygen';
    case WATER = 'water';
    case FOOD = 'food';
    case ENERGY = 'energy';
    case METALS = 'metals';
}
