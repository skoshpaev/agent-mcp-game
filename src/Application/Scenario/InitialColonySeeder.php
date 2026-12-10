<?php

declare(strict_types=1);

namespace App\Application\Scenario;

use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\ResourceStock;
use App\Entity\World;
use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Repository\WorldRepository;
use Doctrine\ORM\EntityManagerInterface;

final class InitialColonySeeder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WorldRepository $worlds,
    ) {
    }

    public function seed(): bool
    {
        return $this->entityManager->wrapInTransaction(function (EntityManagerInterface $entityManager): bool {
            if ($this->worlds->findOneByKey('peaceful-start') !== null) {
                return false;
            }

            $world = new World('peaceful-start', 'Peaceful Start');
            $colony = new Colony($world, 'outpost-7', 'Outpost 7', 12, 75);

            $entityManager->persist($world);
            $entityManager->persist($colony);

            foreach ($this->initialStocks($colony) as $stock) {
                $entityManager->persist($stock);
            }

            foreach ($this->initialBuildings($colony) as $building) {
                $entityManager->persist($building);
            }

            $entityManager->flush();

            return true;
        });
    }

    /** @return list<ResourceStock> */
    private function initialStocks(Colony $colony): array
    {
        return [
            new ResourceStock($colony, ResourceType::OXYGEN, 1800, 5000),
            new ResourceStock($colony, ResourceType::WATER, 3000, 10000),
            new ResourceStock($colony, ResourceType::FOOD, 8000, 15000),
            new ResourceStock($colony, ResourceType::ENERGY, 1000, 3000),
            new ResourceStock($colony, ResourceType::METALS, 600, 5000),
        ];
    }

    /** @return list<Building> */
    private function initialBuildings(Colony $colony): array
    {
        $definitions = [
            ['key' => 'habitat-alpha', 'type' => BuildingType::HABITAT, 'priority' => 1],
            ['key' => 'oxygen-generator-alpha', 'type' => BuildingType::OXYGEN_GENERATOR, 'priority' => 2],
            ['key' => 'water-extractor-alpha', 'type' => BuildingType::WATER_EXTRACTOR, 'priority' => 3],
            ['key' => 'greenhouse-alpha', 'type' => BuildingType::GREENHOUSE, 'priority' => 4],
            ['key' => 'battery-alpha', 'type' => BuildingType::BATTERY_STORAGE, 'priority' => 5],
            ['key' => 'maintenance-workshop-alpha', 'type' => BuildingType::MAINTENANCE_WORKSHOP, 'priority' => 6],
            ['key' => 'mining-facility-alpha', 'type' => BuildingType::MINING_FACILITY, 'priority' => 10],
            ['key' => 'solar-array-alpha', 'type' => BuildingType::SOLAR_ARRAY, 'priority' => 50],
        ];

        return array_map(
            static fn (array $definition): Building => new Building(
                $colony,
                $definition['key'],
                $definition['type'],
                true,
                100,
                $definition['priority'],
            ),
            $definitions,
        );
    }
}
