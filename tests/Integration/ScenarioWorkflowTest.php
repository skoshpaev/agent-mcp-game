<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Scenario\ScenarioEvaluator;
use App\Application\Scenario\ScenarioReplayService;
use App\Application\Scenario\ScenarioSeeder;
use App\Command\AdvanceTurnCommand;
use App\Command\EvaluateColonyCommand;
use App\Command\ListScenariosCommand;
use App\Command\MissionControlStatusCommand;
use App\Command\ReplayScenarioCommand;
use App\Command\SeedScenarioCommand;
use App\Entity\Building;
use App\Enum\ResourceType;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use App\Tests\Fixture\LegacyPrototypeBuildingFixture;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class ScenarioWorkflowTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function testReplayProducesDeterministicPersistedTurnsAndIsIdempotent(): void
    {
        $replays = self::getContainer()->get(ScenarioReplayService::class);
        $first = $replays->replay('peaceful-start', 'replay-one', 3);
        $second = $replays->replay('peaceful-start', 'replay-two', 3);

        self::assertSame(3, $first['state']['world']['tick']);
        self::assertSame(3, $second['state']['world']['tick']);
        $firstTurnsForRetry = $first['turns'];
        $firstTurns = $first['turns'];
        $secondTurns = $second['turns'];
        foreach ($firstTurns as &$turn) {
            unset($turn['world']['key'], $turn['world']['name'], $turn['colony']['name']);
        }
        unset($turn);
        foreach ($secondTurns as &$turn) {
            unset($turn['world']['key'], $turn['world']['name'], $turn['colony']['name']);
        }
        unset($turn);
        self::assertSame($firstTurns, $secondTurns);
        $firstState = $first['state'];
        $secondState = $second['state'];
        unset($firstState['world']['key'], $firstState['world']['name'], $firstState['colony']['name']);
        unset($secondState['world']['key'], $secondState['world']['name'], $secondState['colony']['name']);
        self::assertSame($firstState, $secondState);

        $retry = $replays->replay('peaceful-start', 'replay-one', 3);
        self::assertFalse($retry['seeded']);
        self::assertSame(3, $retry['state']['world']['tick']);
        $retryTurns = $retry['turns'];
        foreach ($retryTurns as &$turn) {
            unset($turn['world']['key']);
        }
        unset($turn);
        foreach ($firstTurnsForRetry as &$turn) {
            unset($turn['world']['key']);
        }
        unset($turn);
        self::assertSame($firstTurnsForRetry, $retryTurns);
    }

    public function testEvaluationForecastsCrisisWithoutChangingPersistedTick(): void
    {
        $seed = self::getContainer()->get(ScenarioSeeder::class)->seed('oxygen-shortage', 'evaluate');
        $evaluation = self::getContainer()->get(ScenarioEvaluator::class)->evaluate($seed->worldKey, $seed->colonyKey);

        self::assertFalse($evaluation['passed']);
        self::assertSame(0, $evaluation['world']['tick']);
        self::assertFalse($evaluation['criteria'][0]['passed']);
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT current_tick FROM worlds WHERE world_key = :key', ['key' => $seed->worldKey]));
    }

    public function testConsoleCommandsShowPersistedMissionStateAndReplayResults(): void
    {
        $seed = self::getContainer()->get(ScenarioSeeder::class)->seed('peaceful-start', 'console');

        $statusCommand = new CommandTester(self::getContainer()->get(MissionControlStatusCommand::class));
        self::assertSame(0, $statusCommand->execute(['world-key' => $seed->worldKey, 'colony-key' => $seed->colonyKey]));
        self::assertStringContainsString('MISSION CONTROL', strtoupper($statusCommand->getDisplay()));
        self::assertStringContainsString('peaceful-start-console', $statusCommand->getDisplay());
        self::assertStringContainsString('864', $statusCommand->getDisplay());
        self::assertStringContainsString('1300', $statusCommand->getDisplay());

        $replayCommand = new CommandTester(self::getContainer()->get(ReplayScenarioCommand::class));
        self::assertSame(0, $replayCommand->execute([
            'scenario' => 'energy-crisis',
            'run-key' => 'command',
            '--turns' => '2',
        ]));
        $replayResult = json_decode($replayCommand->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(2, $replayResult['state']['world']['tick']);
        self::assertSame('energy-crisis-command', $replayResult['world_key']);

        $evaluateCommand = new CommandTester(self::getContainer()->get(EvaluateColonyCommand::class));
        self::assertSame(1, $evaluateCommand->execute([
            'world-key' => $seed->worldKey,
            'colony-key' => $seed->colonyKey,
        ]));
        self::assertStringContainsString('NOT PASSED', $evaluateCommand->getDisplay());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT current_tick FROM worlds WHERE world_key = :key', ['key' => $seed->worldKey]));

        $listCommand = new CommandTester(self::getContainer()->get(ListScenariosCommand::class));
        self::assertSame(0, $listCommand->execute([]));
        self::assertStringContainsString('solar-storm', $listCommand->getDisplay());

        $seedCommand = new CommandTester(self::getContainer()->get(SeedScenarioCommand::class));
        self::assertSame(0, $seedCommand->execute([
            'scenario' => 'oxygen-shortage',
            '--run-key' => 'command',
        ]));
        self::assertStringContainsString('oxygen-shortage-command', $seedCommand->getDisplay());
    }

    public function testConsoleCanRepairBuildingThroughTheSharedTurnService(): void
    {
        $seed = self::getContainer()->get(ScenarioSeeder::class)->seed('peaceful-start', 'console-repair');
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey($seed->worldKey);
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, $seed->colonyKey);
        self::assertNotNull($colony);
        LegacyPrototypeBuildingFixture::seed(self::getContainer()->get(EntityManagerInterface::class), $colony);
        $building = self::getContainer()->get(BuildingRepository::class)->findOneBy([
            'key' => 'oxygen-generator-alpha',
        ]);
        self::assertInstanceOf(Building::class, $building);
        $building->setOperations(true, 75, $building->getPriority(), $building->getLevel());
        $spareParts = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::SPARE_PARTS);
        self::assertNotNull($spareParts);
        $spareParts->setBalance(25, $spareParts->getCapacity());
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $command = new CommandTester(self::getContainer()->get(AdvanceTurnCommand::class));
        self::assertSame(0, $command->execute([
            'world-key' => $seed->worldKey,
            'colony-key' => $seed->colonyKey,
            'expected-version' => '0',
            'idempotency-key' => 'console-repair-1',
            'food-to-canteen' => '120',
            '--repair' => ['oxygen-generator-alpha'],
        ]));

        $result = json_decode($command->getDisplay(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(100, $result['buildings']['condition']['oxygen-generator-alpha']);
        self::assertSame(0, $result['resources']['metals']['consumption']);
        self::assertSame(25, $result['resources']['spare_parts']['consumption']);
        self::assertSame(1, $result['world']['tick']);
    }
}
