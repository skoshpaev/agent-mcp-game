<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Query\ColonyReadService;
use App\Application\Scenario\ScenarioCatalog;
use App\Application\Scenario\ScenarioSeeder;
use App\Entity\Colonist;
use App\Enum\ColonistProfession;
use App\Enum\ResourceType;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ScenarioSeederTest extends KernelTestCase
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

    public function testAllScenariosSeedIsolatedDocumentedStartingStates(): void
    {
        $catalog = self::getContainer()->get(ScenarioCatalog::class);
        $seeder = self::getContainer()->get(ScenarioSeeder::class);
        $reader = self::getContainer()->get(ColonyReadService::class);
        $scenarios = $catalog->all();

        self::assertSame([
            'peaceful-start',
            'energy-crisis',
            'oxygen-shortage',
            'solar-storm',
            'infrastructure-breakdown',
        ], array_map(static fn ($scenario): string => $scenario->key, $scenarios));

        foreach ($scenarios as $scenario) {
            $seed = $seeder->seed($scenario->key, 'integration');
            self::assertTrue($seed->created);
            self::assertSame($scenario->key.'-integration', $seed->worldKey);
            $state = $reader->state($seed->worldKey, $seed->colonyKey);
            self::assertSame(0, $state['world']['tick']);
            self::assertSame($scenario->starDistanceMilliAu, $state['world']['star_distance_milli_au']);
            self::assertSame($scenario->population, $state['colony']['population']);

            $world = self::getContainer()->get(WorldRepository::class)->findOneByKey($seed->worldKey);
            self::assertNotNull($world);
            $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, $seed->colonyKey);
            self::assertNotNull($colony);
            $colonists = $this->entityManager->getRepository(Colonist::class)->findBy(['colony' => $colony], ['key' => 'ASC']);
            self::assertCount($scenario->population, $colonists);
            $ava = $this->entityManager->getRepository(Colonist::class)->findOneBy(['colony' => $colony, 'key' => 'ava-chen']);
            self::assertInstanceOf(Colonist::class, $ava);
            self::assertSame(ColonistProfession::BIOLOGIST, $ava->getProfession());
            self::assertNotSame('', $ava->getProfile());
            self::assertNotSame('', $ava->getBackstory());

            foreach ($scenario->resourceQuantities as $resource => $quantity) {
                self::assertSame($quantity, $state['resources'][$resource]['quantity']);
            }

            self::assertCount(count(ResourceType::cases()), $state['resources']);
            self::assertSame(0, $state['resources'][ResourceType::IRON_ORE->value]['quantity']);
            self::assertSame(5000, $state['resources'][ResourceType::IRON_ORE->value]['capacity']);

            $buildings = array_column($state['buildings'], null, 'key');
            if ($scenario->key === 'peaceful-start') {
                self::assertSame([], $state['buildings']);
                self::assertSame(8640, $state['resources'][ResourceType::FOOD->value]['quantity']);
            } else {
                self::assertCount(8, $state['buildings']);
            }

            if ($scenario->key === 'energy-crisis') {
                self::assertSame(40, $buildings['solar-array-alpha']['condition']);
            } elseif ($scenario->key === 'oxygen-shortage') {
                self::assertFalse($buildings['oxygen-generator-alpha']['enabled']);
            } elseif ($scenario->key === 'solar-storm') {
                self::assertSame(20, $buildings['solar-array-alpha']['condition']);
            } elseif ($scenario->key === 'infrastructure-breakdown') {
                self::assertSame(0, $buildings['oxygen-generator-alpha']['condition']);
                self::assertSame(0, $buildings['water-extractor-alpha']['condition']);
            }
        }
    }

    public function testScenarioSeedIsIdempotentAndPreservesExistingChanges(): void
    {
        $seeder = self::getContainer()->get(ScenarioSeeder::class);
        $first = $seeder->seed('energy-crisis', 'preserve');
        self::assertTrue($first->created);

        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey($first->worldKey);
        self::assertNotNull($world);
        $colony = self::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, $first->colonyKey);
        self::assertNotNull($colony);
        $energy = self::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::ENERGY);
        self::assertNotNull($energy);
        $energy->setBalance(123, 3000);
        $colonist = $this->entityManager->getRepository(Colonist::class)->findOneBy(['colony' => $colony, 'key' => 'ava-chen']);
        self::assertInstanceOf(Colonist::class, $colonist);
        $colonist->setCondition(80, 44);
        $this->entityManager->flush();

        $retry = $seeder->seed('energy-crisis', 'preserve');
        self::assertFalse($retry->created);
        self::assertSame(123, self::getContainer()->get(ColonyReadService::class)->state($first->worldKey, $first->colonyKey)['resources']['energy']['quantity']);
        self::assertSame(80, $colonist->getHealth());
        self::assertSame(44, $colonist->getPsychologicalCondition());
    }

    public function testCustomMissionSettingsArePersistedWithTheWorld(): void
    {
        $settings = [
            'recipes' => ['greenhouse' => ['outputs' => ['food' => 123, 'medicinal_plants' => 1]]],
            'weather' => ['storm_probability_percent' => 25, 'meteorite_probability_percent' => 10],
        ];

        $seed = self::getContainer()->get(ScenarioSeeder::class)->seed('peaceful-start', 'custom-settings', $settings);
        $world = self::getContainer()->get(WorldRepository::class)->findOneByKey($seed->worldKey);

        self::assertNotNull($world);
        self::assertSame(123, $world->getGameSettings()['recipes']['greenhouse']['outputs']['food']);
        self::assertSame(1, $world->getGameSettings()['recipes']['greenhouse']['outputs']['medicinal_plants']);
        self::assertSame(25, $world->getGameSettings()['weather']['storm_probability_percent']);
        self::assertSame(10, $world->getGameSettings()['weather']['meteorite_probability_percent']);
    }

    public function testScenarioRunKeysAreValidatedBeforeWorldCreation(): void
    {
        $seeder = self::getContainer()->get(ScenarioSeeder::class);

        try {
            $seeder->seed('peaceful-start', 'Not A Slug');
            self::fail('Expected an invalid run key to be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('Run key', $exception->getMessage());
        }

        self::assertNull(self::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start-Not A Slug'));
    }
}
