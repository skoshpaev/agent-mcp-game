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
use App\Simulation\MissionSettings;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

final class ScenarioSeeder
{
    private const RESOURCE_CAPACITIES = [
        'oxygen' => 5000,
        'water' => 10000,
        'food' => 15000,
        'energy' => 3000,
        'metals' => 5000,
        'vegetables' => 5_000_000,
        'grain' => 5_000_000,
        'artificial_meat' => 5_000_000,
        'starch' => 5000,
        'iron_ore' => 5000,
        'bioplastic' => 5000,
        'spare_parts' => 5000,
        'semiconductors' => 5000,
        'medicinal_plants' => 5000000,
        'medical_kits' => 5000,
    ];

    private const BUILDINGS = [
        ['key' => 'habitat-alpha', 'type' => BuildingType::HABITAT, 'priority' => 1],
        ['key' => 'oxygen-generator-alpha', 'type' => BuildingType::OXYGEN_GENERATOR, 'priority' => 2],
        ['key' => 'water-extractor-alpha', 'type' => BuildingType::WATER_EXTRACTOR, 'priority' => 3],
        ['key' => 'greenhouse-alpha', 'type' => BuildingType::GREENHOUSE, 'priority' => 4],
        ['key' => 'battery-alpha', 'type' => BuildingType::BATTERY_STORAGE, 'priority' => 5],
        ['key' => 'maintenance-workshop-alpha', 'type' => BuildingType::MAINTENANCE_WORKSHOP, 'priority' => 6],
        ['key' => 'mining-facility-alpha', 'type' => BuildingType::MINING_FACILITY, 'priority' => 10],
        ['key' => 'solar-array-alpha', 'type' => BuildingType::SOLAR_ARRAY, 'priority' => 50],
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WorldRepository $worlds,
        private readonly ScenarioCatalog $catalog,
        private readonly InitialColonistRoster $colonistRoster,
    ) {
    }

    /** @param array<string, mixed> $gameSettings */
    public function seed(string $scenarioKey, ?string $runKey = null, array $gameSettings = []): ScenarioSeedResult
    {
        $scenario = $this->catalog->get($scenarioKey);
        $settings = MissionSettings::fromArray($gameSettings)->toArray();
        $worldKey = $this->worldKey($scenarioKey, $runKey);
        $colonyKey = 'outpost-7';

        $created = $this->entityManager->wrapInTransaction(function (EntityManagerInterface $entityManager) use ($scenario, $worldKey, $colonyKey, $settings): bool {
            if ($this->worlds->findOneByKey($worldKey) !== null) {
                return false;
            }

            $world = new World($worldKey, $scenario->name, starDistanceMilliAu: $scenario->starDistanceMilliAu, gameSettings: $settings);
            $colony = new Colony($world, $colonyKey, 'Outpost 7', $scenario->population, $scenario->morale);
            $entityManager->persist($world);
            $entityManager->persist($colony);

            foreach ($this->colonistRoster->create($colony, $scenario->population) as $colonist) {
                $entityManager->persist($colonist);
            }

            foreach (ResourceType::cases() as $type) {
                $entityManager->persist(new ResourceStock(
                    $colony,
                    $type,
                    $scenario->resourceQuantities[$type->value],
                    self::RESOURCE_CAPACITIES[$type->value],
                ));
            }

            if ($scenario->seedPrototypeBuildings) {
                foreach (self::BUILDINGS as $definition) {
                    $overrides = $scenario->buildingOverrides[$definition['key']] ?? [];
                    $entityManager->persist(new Building(
                        $colony,
                        $definition['key'],
                        $definition['type'],
                        $overrides['enabled'] ?? true,
                        $overrides['condition'] ?? 100,
                        $overrides['priority'] ?? $definition['priority'],
                    ));
                }
            }

            $entityManager->flush();

            return true;
        });

        return new ScenarioSeedResult($scenario, $worldKey, $colonyKey, $created);
    }

    private function worldKey(string $scenarioKey, ?string $runKey): string
    {
        if ($runKey === null) {
            return $scenarioKey;
        }

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $runKey) !== 1 || mb_strlen($runKey) > 32) {
            throw new InvalidArgumentException('Run key must be a lowercase slug of at most 32 characters.');
        }

        $worldKey = $scenarioKey.'-'.$runKey;

        if (mb_strlen($worldKey) > 64) {
            throw new InvalidArgumentException('Scenario and run key combined exceed the 64-character world key limit.');
        }

        return $worldKey;
    }
}
