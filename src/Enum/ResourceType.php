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
    case VEGETABLES = 'vegetables';
    case GRAIN = 'grain';
    case ARTIFICIAL_MEAT = 'artificial_meat';
    case STARCH = 'starch';
    case IRON_ORE = 'iron_ore';
    case BIOPLASTIC = 'bioplastic';
    case SPARE_PARTS = 'spare_parts';
    case SEMICONDUCTORS = 'semiconductors';
    case WEAPONS = 'weapons';
    case MEDICINAL_PLANTS = 'medicinal_plants';
    case MEDICAL_KITS = 'medical_kits';
    case ROBOTS = 'robots';
}
