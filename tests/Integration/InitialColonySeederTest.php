<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Scenario\InitialColonySeeder;
use App\Entity\Building;
use App\Entity\ResourceStock;
use App\Enum\ResourceType;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class InitialColonySeederTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function testSeedCreatesACompleteStableColony(): void
    {
        $seeder = self::getContainer()->get(InitialColonySeeder::class);

        self::assertTrue($seeder->seed());
        self::assertFalse($seeder->seed());

        $this->entityManager->clear();

        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');

        self::assertNotNull($world);
        self::assertSame(0, $world->getCurrentTick());

        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');

        self::assertNotNull($colony);
        self::assertSame(12, $colony->getPopulation());
        self::assertSame(75, $colony->getMorale());

        $stocks = self::getContainer()->get(ResourceStockRepository::class)->findBy(['colony' => $colony]);
        $stockState = array_map(static fn (ResourceStock $stock): array => [
            'type' => $stock->getType()->value,
            'quantity' => $stock->getQuantity(),
            'capacity' => $stock->getCapacity(),
        ], $stocks);
        usort($stockState, static fn (array $left, array $right): int => $left['type'] <=> $right['type']);

        self::assertSame([
            ['type' => 'artificial_meat', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'bioplastic', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'energy', 'quantity' => 1000, 'capacity' => 3000],
            ['type' => 'food', 'quantity' => 8000, 'capacity' => 15000],
            ['type' => 'grain', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'iron_ore', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'medical_kits', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'medicinal_plants', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'metals', 'quantity' => 600, 'capacity' => 5000],
            ['type' => 'oxygen', 'quantity' => 1800, 'capacity' => 5000],
            ['type' => 'robots', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'semiconductors', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'spare_parts', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'starch', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'vegetables', 'quantity' => 0, 'capacity' => 5000],
            ['type' => 'water', 'quantity' => 3000, 'capacity' => 10000],
            ['type' => 'weapons', 'quantity' => 0, 'capacity' => 5000],
        ], $stockState);

        $buildings = self::getContainer()->get(BuildingRepository::class)->findBy(['colony' => $colony], ['key' => 'ASC']);
        $buildingState = array_map(static fn (Building $building): array => [
            'key' => $building->getKey(),
            'type' => $building->getType()->value,
            'priority' => $building->getPriority(),
        ], $buildings);

        self::assertSame([
            ['key' => 'battery-alpha', 'type' => 'battery_storage', 'priority' => 5],
            ['key' => 'greenhouse-alpha', 'type' => 'greenhouse', 'priority' => 4],
            ['key' => 'habitat-alpha', 'type' => 'habitat', 'priority' => 1],
            ['key' => 'maintenance-workshop-alpha', 'type' => 'maintenance_workshop', 'priority' => 6],
            ['key' => 'mining-facility-alpha', 'type' => 'mining_facility', 'priority' => 10],
            ['key' => 'oxygen-generator-alpha', 'type' => 'oxygen_generator', 'priority' => 2],
            ['key' => 'solar-array-alpha', 'type' => 'solar_array', 'priority' => 50],
            ['key' => 'water-extractor-alpha', 'type' => 'water_extractor', 'priority' => 3],
        ], $buildingState);

        $food = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::FOOD);

        self::assertNotNull($food);
        self::assertSame(8000, $food->getQuantity());
    }

    public function testRepeatedSeedDoesNotOverwriteExistingState(): void
    {
        $seeder = self::getContainer()->get(InitialColonySeeder::class);
        self::assertTrue($seeder->seed());

        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);

        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);

        $food = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::FOOD);
        self::assertNotNull($food);
        $food->setBalance(123, 15000);
        $this->entityManager->flush();

        self::assertFalse($seeder->seed());
        $this->entityManager->clear();

        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $food = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::FOOD);

        self::assertNotNull($food);
        self::assertSame(123, $food->getQuantity());
    }
}
