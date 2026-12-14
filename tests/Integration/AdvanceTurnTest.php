<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Scenario\InitialColonySeeder;
use App\Application\Turn\AdvanceTurn;
use App\Application\Turn\TurnException\IdempotencyConflict;
use App\Application\Turn\TurnException\WorldVersionConflict;
use App\Entity\Building;
use App\Entity\Colonist;
use App\Enum\WorldStatus;
use App\Repository\ColonistRepository;
use App\Enum\ResourceType;
use App\Repository\ColonyRepository;
use App\Repository\BuildingRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\SimulationEventRecordRepository;
use App\Repository\TurnCommandRepository;
use App\Repository\TurnSnapshotRepository;
use App\Repository\WorldRepository;
use App\Simulation\SimulationEventType;
use App\Simulation\TurnBuildingCommand;
use App\Simulation\TurnPlan;
use App\Tests\Fixture\LegacyPrototypeBuildingFixture;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AdvanceTurnTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->connection->beginTransaction();
        self::getContainer()->get(InitialColonySeeder::class)->seed();
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        LegacyPrototypeBuildingFixture::seed($this->entityManager, $colony);
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function testAdvancePersistsResourcesEventsAndSnapshotAsOneTurn(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $water = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::WATER);
        self::assertNotNull($water);
        $water->setBalance(10, $water->getCapacity());
        $this->entityManager->flush();

        $result = self::getContainer()->get(AdvanceTurn::class)->advance(
            'peaceful-start',
            'outpost-7',
            0,
            'agent-turn-1',
            new TurnPlan(120),
        );

        self::assertSame(['key' => 'peaceful-start', 'tick' => 1, 'version' => 1, 'status' => 'running'], $result->toArray()['world']);
        self::assertSame(76, $result->toArray()['colony']['morale']);
        self::assertSame(8520, $result->toArray()['resources']['food']['quantity']);
        self::assertSame(28, $result->toArray()['resources']['water']['quantity']);
        self::assertSame(22, $result->toArray()['resources']['water']['consumption']);
        self::assertSame(20, $result->toArray()['resources']['oxygen']['production']);
        self::assertSame(0, $result->toArray()['resources']['food']['production']);
        self::assertSame(120, $result->toArray()['resources']['food']['consumption']);

        $this->entityManager->clear();
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        self::assertSame(1, $world->getCurrentTick());
        self::assertSame(1, $world->getVersion());
        self::assertSame(76, $colony->getMorale());

        $snapshot = self::getContainer()->get(TurnSnapshotRepository::class)->findOneByColonyAndTick($colony, 1);
        self::assertNotNull($snapshot);
        self::assertSame(1, $snapshot->getWorldVersion());
        self::assertSame(8520, $snapshot->getResources()['food']['quantity']);
        self::assertSame(99, $snapshot->getBuildings()[0]['condition']);
        self::assertSame(99, $result->toArray()['buildings']['condition']['oxygen-generator-alpha']);

        $events = self::getContainer()->get(SimulationEventRecordRepository::class)->findByColonyAndTick($colony, 1);
        self::assertCount(1, $events);
        self::assertSame(SimulationEventType::BUILDING_INPUT_SHORTAGE, $events[0]->getType());
        self::assertSame(ResourceType::WATER, $events[0]->getResource());
        self::assertSame(20, $events[0]->getAmount());
    }

    public function testBuildingsStayInactiveUntilTheAirlockIsConstructed(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $airlock = self::getContainer()->get(BuildingRepository::class)->findOneBy(['colony' => $colony, 'key' => 'airlock-alpha']);
        self::assertInstanceOf(Building::class, $airlock);
        $this->entityManager->remove($airlock);
        $this->entityManager->flush();

        $forecast = self::getContainer()->get(\App\Application\Query\ColonyForecastService::class)->nextTurn('peaceful-start', 'outpost-7', 120);
        self::assertSame(0, $forecast['forecast']['resources']['energy']['production']);
        self::assertSame(0, $forecast['forecast']['resources']['water']['production']);
        self::assertSame('airlock_required', $forecast['forecast']['events'][0]['type']);
        self::assertSame(0, $world->getCurrentTick());

        $service = self::getContainer()->get(AdvanceTurn::class);
        $locked = $service->advance('peaceful-start', 'outpost-7', 0, 'airlock-lock-1', new TurnPlan(120));

        self::assertSame(0, $locked->toArray()['resources']['energy']['production']);
        self::assertSame(0, $locked->toArray()['resources']['water']['production']);
        self::assertSame(0, $locked->toArray()['resources']['food']['production']);
        $events = self::getContainer()->get(SimulationEventRecordRepository::class)->findByColonyAndTick($colony, 1);
        self::assertSame(SimulationEventType::AIRLOCK_REQUIRED, $events[0]->getType());

        $unlocked = $service->advance(
            'peaceful-start',
            'outpost-7',
            1,
            'airlock-lock-2',
            new TurnPlan(120, [new TurnBuildingCommand('airlock-alpha', constructionType: \App\Enum\BuildingType::AIRLOCK)]),
        );

        self::assertGreaterThan(0, $unlocked->toArray()['resources']['water']['production']);
        self::assertGreaterThan(0, $unlocked->toArray()['resources']['medicinal_plants']['production']);
        self::assertNotContains('water-extractor-alpha', $unlocked->toArray()['buildings']['unpowered']);
    }

    public function testOxygenShortageImmediatelyKillsTheColony(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $oxygen = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::OXYGEN);
        self::assertNotNull($oxygen);
        $oxygen->setBalance(0, $oxygen->getCapacity());
        $generator = self::getContainer()->get(BuildingRepository::class)->findOneBy(['colony' => $colony, 'key' => 'oxygen-generator-alpha']);
        self::assertNotNull($generator);
        $generator->setOperations(false, $generator->getCondition(), $generator->getPriority(), $generator->getLevel());
        $this->entityManager->flush();

        $result = self::getContainer()->get(AdvanceTurn::class)->advance(
            'peaceful-start',
            'outpost-7',
            0,
            'agent-life-support-failure',
            new TurnPlan(120),
        );

        $this->entityManager->clear();
        $colonist = $this->entityManager->getRepository(Colonist::class)->findOneBy(['key' => 'ava-chen']);

        self::assertNotNull($colonist);
        self::assertSame(0, $colonist->getHealth());
        self::assertSame(63, $colonist->getPsychologicalCondition());
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT population FROM colonies WHERE colony_key = 'outpost-7'"));
        self::assertSame('defeated', $result->toArray()['world']['status']);
        self::assertSame(12, (int) $this->connection->fetchOne("SELECT amount FROM simulation_events WHERE event_type = 'colonist_died'"));
    }

    public function testStarportConstructionWinsAndTerminalWorldRejectsNewTurns(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $metals = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::METALS);
        $bioplastic = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::BIOPLASTIC);
        self::assertNotNull($metals);
        self::assertNotNull($bioplastic);
        $metals->setBalance(2000, $metals->getCapacity());
        $bioplastic->setBalance(1000, $bioplastic->getCapacity());
        $this->entityManager->flush();

        $service = self::getContainer()->get(AdvanceTurn::class);
        $result = $service->advance(
            'peaceful-start',
            'outpost-7',
            0,
            'agent-starport-victory',
            new TurnPlan(120, [new TurnBuildingCommand('starport-alpha', constructionType: \App\Enum\BuildingType::STARPORT)]),
        );

        self::assertSame('completed', $result->toArray()['world']['status']);
        self::assertSame(2000, $result->toArray()['resources']['metals']['consumption']);
        self::assertSame(1000, $result->toArray()['resources']['bioplastic']['consumption']);

        $this->expectException(\App\Application\Turn\TurnException\WorldNotRunning::class);
        $service->advance('peaceful-start', 'outpost-7', 1, 'agent-after-victory', new TurnPlan(120));
    }

    public function testFreshMissionCannotWinWithItsStartingResourceReserve(): void
    {
        $service = self::getContainer()->get(AdvanceTurn::class);

        try {
            $service->advance(
                'peaceful-start',
                'outpost-7',
                0,
                'agent-early-starport',
                new TurnPlan(0, [new TurnBuildingCommand('starport-alpha', constructionType: \App\Enum\BuildingType::STARPORT)]),
            );
            self::fail('A fresh mission must not have enough resources to construct a Starport.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Building construction exceeds the available metals stock.', $exception->getMessage());
        }

        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM buildings WHERE building_key = 'starport-alpha'"));
        self::assertSame(1300, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'metals'"));
    }

    public function testColonyDefeatIsPersistedWhenTheLastColonistsDie(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        foreach (self::getContainer()->get(ColonistRepository::class)->findBy(['colony' => $colony]) as $colonist) {
            $colonist->setCondition(50, $colonist->getPsychologicalCondition());
        }
        $oxygen = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::OXYGEN);
        self::assertNotNull($oxygen);
        $oxygen->setBalance(0, $oxygen->getCapacity());
        $generator = self::getContainer()->get(BuildingRepository::class)->findOneBy(['colony' => $colony, 'key' => 'oxygen-generator-alpha']);
        self::assertNotNull($generator);
        $generator->setOperations(false, $generator->getCondition(), $generator->getPriority(), $generator->getLevel());
        $this->entityManager->flush();

        $result = self::getContainer()->get(AdvanceTurn::class)->advance(
            'peaceful-start',
            'outpost-7',
            0,
            'agent-last-breath',
            new TurnPlan(120),
        );

        self::assertSame('defeated', $result->toArray()['world']['status']);
        self::assertSame(0, $result->toArray()['colony']['population']);

        $this->entityManager->clear();
        self::assertSame(WorldStatus::DEFEATED, self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start')?->getStatus());
    }

    public function testRepeatWithSameKeyAndPayloadDoesNotAdvanceTwice(): void
    {
        $service = self::getContainer()->get(AdvanceTurn::class);
        $plan = new TurnPlan(120);

        $first = $service->advance('peaceful-start', 'outpost-7', 0, 'agent-retry-1', $plan);
        $retry = $service->advance('peaceful-start', 'outpost-7', 0, 'agent-retry-1', $plan);

        self::assertSame($first->toArray(), $retry->toArray());
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_commands'));
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_snapshots'));
    }

    public function testSameIdempotencyKeyCannotRepresentDifferentPayloads(): void
    {
        $service = self::getContainer()->get(AdvanceTurn::class);
        $service->advance('peaceful-start', 'outpost-7', 0, 'agent-conflict-1', new TurnPlan(120));

        try {
            $service->advance('peaceful-start', 'outpost-7', 0, 'agent-conflict-1', new TurnPlan(121));
            self::fail('A conflicting idempotency key should be rejected.');
        } catch (IdempotencyConflict) {
            self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
            self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_commands'));
        }
    }

    public function testStaleWorldVersionDoesNotMutateState(): void
    {
        $service = self::getContainer()->get(AdvanceTurn::class);
        $service->advance('peaceful-start', 'outpost-7', 0, 'agent-stale-1', new TurnPlan(120));

        try {
            $service->advance('peaceful-start', 'outpost-7', 0, 'agent-stale-2', new TurnPlan(120));
            self::fail('A stale world version should be rejected.');
        } catch (WorldVersionConflict $exception) {
            self::assertSame(0, $exception->expectedVersion);
            self::assertSame(1, $exception->currentVersion);
            self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
            self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_commands'));
        }
    }

    public function testFoodAllocationIsCappedAtDemandAndUsesAvailableStock(): void
    {
        $result = self::getContainer()->get(AdvanceTurn::class)->advance(
            'peaceful-start',
            'outpost-7',
            0,
            'agent-food-target-cap',
            new TurnPlan(10000),
        );

        self::assertSame(120, $result->toArray()['food']['served']);
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
        self::assertSame(8520, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'food'"));
    }

    public function testFailedConstructionDoesNotAdvanceScheduledMeteoriteTurn(): void
    {
        $this->connection->executeStatement("UPDATE worlds SET current_tick = 359 WHERE world_key = 'peaceful-start'");
        $this->entityManager->clear();
        $service = self::getContainer()->get(AdvanceTurn::class);

        try {
            $service->advance('peaceful-start', 'outpost-7', 0, 'meteorite-failed', new TurnPlan(120, [
                new TurnBuildingCommand('starport-alpha', constructionType: \App\Enum\BuildingType::STARPORT, level: 2),
            ]));
            self::fail('Construction above the available metal stock should be rejected.');
        } catch (InvalidArgumentException) {
            self::assertSame(359, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
            self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM simulation_events WHERE tick = 360'));
            self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM buildings WHERE building_key = 'mining-facility-alpha' AND is_enabled = TRUE"));
        }

        $result = $service->advance('peaceful-start', 'outpost-7', 0, 'meteorite-retry', new TurnPlan(0));
        $retry = $service->advance('peaceful-start', 'outpost-7', 0, 'meteorite-retry', new TurnPlan(0));

        self::assertSame($result->toArray(), $retry->toArray());
        self::assertSame([], $result->toArray()['buildings']['disabled']);
        self::assertSame(['mining-facility-alpha'], $result->toArray()['buildings']['destroyed']);
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM simulation_events WHERE tick = 360 AND event_type = 'meteorite_strike'"));
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM simulation_events WHERE tick = 360 AND event_type = 'building_destroyed' AND building_key = 'mining-facility-alpha'"));
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM buildings WHERE building_key = 'mining-facility-alpha'"));
    }

    public function testNextFreshTurnCanUseTheIncrementedVersion(): void
    {
        $service = self::getContainer()->get(AdvanceTurn::class);
        $service->advance('peaceful-start', 'outpost-7', 0, 'agent-sequence-1', new TurnPlan(120));
        $second = $service->advance('peaceful-start', 'outpost-7', 1, 'agent-sequence-2', new TurnPlan(120));

        self::assertSame(['key' => 'peaceful-start', 'tick' => 2, 'version' => 2, 'status' => 'running'], $second->toArray()['world']);
        self::assertSame(2, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
        self::assertSame(2, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_commands'));
        self::assertSame(2, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_snapshots'));
    }

    public function testRepairPersistsConditionAndChargesTheVersionedIdempotentTurn(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $building = self::getContainer()->get(BuildingRepository::class)->findOneBy([
            'colony' => $colony,
            'key' => 'oxygen-generator-alpha',
        ]);
        self::assertInstanceOf(Building::class, $building);
        $building->setOperations(true, 40, $building->getPriority(), 2);
        $spareParts = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::SPARE_PARTS);
        self::assertNotNull($spareParts);
        $spareParts->setBalance(120, $spareParts->getCapacity());
        $this->entityManager->flush();

        $service = self::getContainer()->get(AdvanceTurn::class);
        $plan = new TurnPlan(120, [new TurnBuildingCommand('oxygen-generator-alpha', repair: true)]);
        $first = $service->advance('peaceful-start', 'outpost-7', 0, 'repair-turn-1', $plan);
        $retry = $service->advance('peaceful-start', 'outpost-7', 0, 'repair-turn-1', $plan);

        self::assertSame($first->toArray(), $retry->toArray());
        self::assertSame(0, $first->toArray()['resources']['metals']['consumption']);
        self::assertSame(120, $first->toArray()['resources']['spare_parts']['consumption']);
        self::assertSame(0, $first->toArray()['resources']['spare_parts']['quantity']);

        $this->entityManager->clear();
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $building = self::getContainer()->get(BuildingRepository::class)->findOneBy([
            'colony' => $colony,
            'key' => 'oxygen-generator-alpha',
        ]);
        self::assertInstanceOf(Building::class, $building);
        self::assertSame(100, $building->getCondition());

        $snapshot = self::getContainer()->get(TurnSnapshotRepository::class)->findOneByColonyAndTick($colony, 1);
        self::assertNotNull($snapshot);
        $oxygenGenerator = array_values(array_filter(
            $snapshot->getBuildings(),
            static fn (array $building): bool => $building['key'] === 'oxygen-generator-alpha',
        ))[0];
        self::assertSame(100, $oxygenGenerator['condition']);
        self::assertSame(1300, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'metals'"));
        self::assertSame(10, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'iron_ore'"));
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'spare_parts'"));
    }

    public function testRepairWithoutEnoughSparePartsRollsBackBuildingAndTurnChanges(): void
    {
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $building = self::getContainer()->get(BuildingRepository::class)->findOneBy([
            'colony' => $colony,
            'key' => 'oxygen-generator-alpha',
        ]);
        self::assertInstanceOf(Building::class, $building);
        $building->setOperations(true, 40, $building->getPriority(), 2);
        $spareParts = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::SPARE_PARTS);
        self::assertNotNull($spareParts);
        $spareParts->setBalance(100, $spareParts->getCapacity());
        $this->entityManager->flush();

        try {
            self::getContainer()->get(AdvanceTurn::class)->advance(
                'peaceful-start',
                'outpost-7',
                0,
                'repair-rejected-1',
                new TurnPlan(120, [new TurnBuildingCommand('oxygen-generator-alpha', repair: true)]),
            );
            self::fail('An unaffordable repair should be rejected.');
        } catch (InvalidArgumentException) {
            self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
            self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_commands'));
            self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_snapshots'));
            self::assertSame(100, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'spare_parts'"));
            self::assertSame(40, (int) $this->connection->fetchOne("SELECT condition_percent FROM buildings WHERE building_key = 'oxygen-generator-alpha'"));
        }
    }
}
