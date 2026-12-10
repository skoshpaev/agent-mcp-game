<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\ResourceStock;
use App\Entity\World;
use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Enum\WorldStatus;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DoctrinePersistenceTest extends KernelTestCase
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

    public function testColonyStateRoundTripsThroughRepositories(): void
    {
        $worldKey = 'integration-'.bin2hex(random_bytes(6));
        $world = new World($worldKey, 'Integration World');
        $colony = new Colony($world, 'outpost-7', 'Outpost 7', 12, 75);
        $food = new ResourceStock($colony, ResourceType::FOOD, 8000, 12000);
        $food->setTurnFlow(40, 120);
        $alpha = new Building($colony, 'greenhouse-alpha', BuildingType::GREENHOUSE, true, 92, 5);
        $zeta = new Building($colony, 'greenhouse-zeta', BuildingType::GREENHOUSE, true, 88, 5);
        $disabled = new Building($colony, 'solar-array-offline', BuildingType::SOLAR_ARRAY, false, 100, 1);

        foreach ([$world, $colony, $food, $alpha, $zeta, $disabled] as $entity) {
            $this->entityManager->persist($entity);
        }

        $this->entityManager->flush();
        $this->entityManager->clear();

        $worldRepository = self::getContainer()->get(WorldRepository::class);
        $colonyRepository = self::getContainer()->get(ColonyRepository::class);
        $stockRepository = self::getContainer()->get(ResourceStockRepository::class);
        $buildingRepository = self::getContainer()->get(BuildingRepository::class);

        $storedWorld = $worldRepository->findOneByKey($worldKey);

        self::assertNotNull($storedWorld);
        self::assertSame(WorldStatus::RUNNING, $storedWorld->getStatus());
        self::assertSame(0, $storedWorld->getCurrentTick());
        self::assertSame(0, $storedWorld->getVersion());

        $storedColony = $colonyRepository->findOneByWorldAndKey($storedWorld, 'outpost-7');

        self::assertNotNull($storedColony);
        self::assertSame(12, $storedColony->getPopulation());
        self::assertSame(75, $storedColony->getMorale());

        $storedFood = $stockRepository->findOneByColonyAndType($storedColony, ResourceType::FOOD);

        self::assertNotNull($storedFood);
        self::assertSame(8000, $storedFood->getQuantity());
        self::assertSame(12000, $storedFood->getCapacity());
        self::assertSame(40, $storedFood->getProductionPerTick());
        self::assertSame(120, $storedFood->getConsumptionPerTick());
        self::assertSame(['greenhouse-alpha', 'greenhouse-zeta'], array_map(
            static fn (Building $building): string => $building->getKey(),
            $buildingRepository->findEnabledByColonyInOperatingOrder($storedColony),
        ));
    }

    public function testPostgresRejectsAnInvalidResourceQuantity(): void
    {
        $world = new World('constraint-'.bin2hex(random_bytes(6)), 'Constraint World');
        $colony = new Colony($world, 'constraint-test', 'Constraint Test', 1);
        $this->entityManager->persist($world);
        $this->entityManager->persist($colony);
        $this->entityManager->flush();

        $this->expectException(DriverException::class);
        $this->expectExceptionMessage('chk_resource_stocks_quantity');
        $this->connection->insert('resource_stocks', [
            'colony_id' => $colony->getId(),
            'resource_type' => ResourceType::FOOD->value,
            'quantity' => -1,
            'capacity' => 100,
            'production_per_tick' => 0,
            'consumption_per_tick' => 0,
        ]);
    }
}
