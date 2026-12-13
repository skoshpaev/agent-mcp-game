<?php

declare(strict_types=1);

namespace App\Tests\Fixture;

use App\Entity\Building;
use App\Entity\Colony;
use App\Enum\BuildingType;
use Doctrine\ORM\EntityManagerInterface;

final class LegacyPrototypeBuildingFixture
{
    public static function seed(EntityManagerInterface $entityManager, Colony $colony): void
    {
        $buildings = [
            ['habitat-alpha', BuildingType::HABITAT, 1],
            ['oxygen-generator-alpha', BuildingType::OXYGEN_GENERATOR, 2],
            ['water-extractor-alpha', BuildingType::WATER_EXTRACTOR, 3],
            ['greenhouse-alpha', BuildingType::GREENHOUSE, 4],
            ['battery-alpha', BuildingType::BATTERY_STORAGE, 5],
            ['maintenance-workshop-alpha', BuildingType::MAINTENANCE_WORKSHOP, 6],
            ['canteen-alpha', BuildingType::CANTEEN, 7],
            ['mining-facility-alpha', BuildingType::MINING_FACILITY, 10],
            ['solar-array-alpha', BuildingType::SOLAR_ARRAY, 50],
            ['airlock-alpha', BuildingType::AIRLOCK, 100],
        ];

        foreach ($buildings as [$key, $type, $priority]) {
            $entityManager->persist(new Building($colony, $key, $type, priority: $priority));
        }

        $entityManager->flush();
    }
}
