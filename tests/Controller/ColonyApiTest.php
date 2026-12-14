<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Application\Scenario\InitialColonySeeder;
use App\Application\Turn\AdvanceTurn;
use App\Application\Turn\TurnPlanFactory;
use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\Colonist;
use App\Entity\World;
use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Enum\WorldStatus;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use App\Simulation\TurnPlan;
use App\Tests\Fixture\LegacyPrototypeBuildingFixture;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ColonyApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->connection = $this->entityManager->getConnection();
        $this->connection->beginTransaction();
        static::getContainer()->get(InitialColonySeeder::class)->seed();
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = static::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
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

    public function testColonyStateReturnsPersistedWorldResourcesAndBuildings(): void
    {
        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('content-type', 'application/json');
        $data = $this->responseData();

        self::assertSame('peaceful-start', $data['world']['key']);
        self::assertSame('running', $data['world']['status']);
        self::assertSame(100, $data['world']['game_settings']['weather']['storm_probability_percent']);
        self::assertSame(['storm_active' => false], $data['world']['environment']);
        self::assertSame(['key' => 'outpost-7', 'name' => 'Outpost 7', 'population' => 12, 'morale' => 75], $data['colony']);
        self::assertCount(12, $data['colonists']);
        $ava = array_values(array_filter($data['colonists'], static fn (array $row): bool => $row['key'] === 'ava-chen'))[0];
        self::assertSame('Ava Chen', $ava['name']);
        self::assertSame('biologist', $ava['profession']);
        self::assertSame('stable', $ava['psychological_status']);
        self::assertSame(8640, $data['resources']['food']['quantity']);
        self::assertSame(15000, $data['resources']['food']['capacity']);
        self::assertCount(10, $data['buildings']);
        self::assertSame('habitat-alpha', $data['buildings'][0]['key']);
    }

    public function testColonyPopulationAndPsychologicalStatusUseLivingColonistRecords(): void
    {
        $colonist = static::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Colonist::class)
            ->findOneBy(['key' => 'ava-chen']);
        self::assertInstanceOf(Colonist::class, $colonist);
        $colonist->setCondition(0, 10);
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7');

        self::assertResponseIsSuccessful();
        $data = $this->responseData();
        self::assertSame(11, $data['colony']['population']);

        $deceased = array_values(array_filter($data['colonists'], static fn (array $row): bool => $row['key'] === 'ava-chen'))[0];
        self::assertSame('deceased', $deceased['psychological_status']);
        self::assertFalse($deceased['alive']);
    }

    public function testColonyStateExposesActiveDeterministicStorm(): void
    {
        $this->connection->executeStatement("UPDATE worlds SET current_tick = 97 WHERE world_key = 'peaceful-start'");

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7');

        self::assertResponseIsSuccessful();
        self::assertSame(['storm_active' => true], $this->responseData()['world']['environment']);
    }

    public function testWorldAndColonyListsExposeStableKeys(): void
    {
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $this->entityManager->persist(new World('zeta-world', 'Zeta World'));
        $this->entityManager->persist(new Colony($world, 'outpost-8', 'Outpost 8', 3, 50));
        $this->entityManager->flush();

        $this->client->request('GET', '/api/v1/worlds?limit=1');
        self::assertResponseIsSuccessful();
        $worlds = $this->responseData();
        self::assertSame('peaceful-start', $worlds['items'][0]['key']);
        self::assertTrue($worlds['page']['has_more']);
        self::assertSame('peaceful-start', $worlds['page']['next_cursor']);

        $this->client->request('GET', '/api/v1/worlds?limit=1&after=peaceful-start');
        self::assertSame('zeta-world', $this->responseData()['items'][0]['key']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies?limit=1');
        self::assertResponseIsSuccessful();
        $colonies = $this->responseData();
        self::assertSame('outpost-7', $colonies['items'][0]['key']);
        self::assertTrue($colonies['page']['has_more']);
        self::assertSame('outpost-7', $colonies['page']['next_cursor']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies?limit=1&after=outpost-7');
        $nextColony = $this->responseData()['items'][0];
        self::assertSame('outpost-8', $nextColony['key']);
        self::assertSame(0, $nextColony['population']);
    }

    public function testColonyStateExposesBothTerminalWorldStatuses(): void
    {
        foreach ([WorldStatus::COMPLETED, WorldStatus::DEFEATED] as $status) {
            $worldKey = 'terminal-'.$status->value;
            $world = new World($worldKey, $worldKey, $status);
            $this->entityManager->persist($world);
            $this->entityManager->persist(new Colony($world, 'outpost-7', 'Outpost 7', 0, 0));
        }
        $this->entityManager->flush();

        foreach ([WorldStatus::COMPLETED, WorldStatus::DEFEATED] as $status) {
            $this->client->request('GET', '/api/v1/worlds/terminal-'.$status->value.'/colonies/outpost-7');

            self::assertResponseIsSuccessful();
            self::assertSame($status->value, $this->responseData()['world']['status']);
        }
    }

    public function testUnknownWorldReturnsStructuredNotFoundError(): void
    {
        $this->client->request('GET', '/api/v1/worlds/missing-world/colonies/outpost-7');

        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertSame('world_not_found', $this->responseData()['error']['code']);
    }

    public function testInvalidHistoryLimitReturnsStructuredBadRequest(): void
    {
        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/events?limit=101');

        self::assertResponseStatusCodeSame(400);
        self::assertSame('invalid_query_parameter', $this->responseData()['error']['code']);
    }

    public function testEventsAndSnapshotsUseBoundedStablePagination(): void
    {
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = static::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $water = static::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::WATER);
        self::assertNotNull($water);
        $water->setBalance(10, $water->getCapacity());
        $this->entityManager->flush();

        $turns = static::getContainer()->get(AdvanceTurn::class);
        $turns->advance('peaceful-start', 'outpost-7', 0, 'api-history-1', new TurnPlan(120));
        $water->setBalance(10, $water->getCapacity());
        $this->entityManager->flush();
        $turns->advance('peaceful-start', 'outpost-7', 1, 'api-history-2', new TurnPlan(120));

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/events?limit=1');
        self::assertResponseIsSuccessful();
        $eventsPage = $this->responseData();
        self::assertCount(1, $eventsPage['items']);
        self::assertSame(2, $eventsPage['items'][0]['tick']);
        self::assertSame('building_input_shortage', $eventsPage['items'][0]['type']);
        self::assertTrue($eventsPage['page']['has_more']);
        $eventCursor = $eventsPage['page']['next_cursor'];

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/events?limit=1&before_id='.$eventCursor);
        $previousEventsPage = $this->responseData();
        self::assertCount(1, $previousEventsPage['items']);
        self::assertSame(1, $previousEventsPage['items'][0]['tick']);
        self::assertFalse($previousEventsPage['page']['has_more']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/snapshots?limit=1');
        $snapshotsPage = $this->responseData();
        self::assertSame(2, $snapshotsPage['items'][0]['tick']);
        self::assertSame(2, $snapshotsPage['page']['next_cursor']);
        self::assertTrue($snapshotsPage['page']['has_more']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/snapshots?limit=1&before_tick=2');
        $previousSnapshotsPage = $this->responseData();
        self::assertSame(1, $previousSnapshotsPage['items'][0]['tick']);
        self::assertFalse($previousSnapshotsPage['page']['has_more']);
    }

    public function testTurnCommandsRequireBearerTokenAndDoNotAdvanceWhenUnauthorized(): void
    {
        $this->client->request('POST', '/api/v1/worlds/peaceful-start/colonies/outpost-7/turns', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'expected_version' => 0,
            'idempotency_key' => 'unauthorized-1',
            'food_to_canteen' => 120,
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('www-authenticate', 'Bearer');
        self::assertSame('unauthorized', $this->responseData()['error']['code']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
    }

    public function testMissionStartRequiresExplicitAgentSessionClearConfirmation(): void
    {
        $this->client->request('POST', '/api/v1/operator/missions', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'scenario' => 'peaceful-start',
            'run_key' => 'agent-forbidden',
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(422);
        self::assertSame('invalid_mission_request', $this->responseData()['error']['code']);
        self::assertStringContainsString('clear their previous sessions', $this->responseData()['error']['message']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM worlds WHERE world_key = 'peaceful-start-agent-forbidden'"));
    }

    public function testMissionSettingsAreAvailableWithoutASecretToken(): void
    {
        $this->client->request('GET', '/api/v1/operator/settings');

        self::assertResponseIsSuccessful();
        self::assertArrayNotHasKey('food', $this->responseData()['settings']['recipes']['greenhouse']['outputs']);
        self::assertSame(20_000, $this->responseData()['settings']['recipes']['bio_dome']['outputs']['vegetables']);
        self::assertSame(100, $this->responseData()['settings']['weather']['storm_probability_percent']);
        self::assertSame(1, $this->responseData()['settings']['building_condition_loss_per_turn']);
    }

    public function testOperatorMissionSettingsHaveABoundedButSufficientRequestLimit(): void
    {
        $this->client->request('POST', '/api/v1/operator/missions', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], str_repeat(' ', 16385));

        self::assertResponseStatusCodeSame(413);
        self::assertSame('request_too_large', $this->responseData()['error']['code']);
    }

    public function testOperatorCanStartAnIsolatedFreshMissionIdempotently(): void
    {
        $request = json_encode([
            'scenario' => 'peaceful-start',
            'run_key' => 'operator-restart-1',
            'agent_sessions_cleared' => true,
            'settings' => [
                'recipes' => ['greenhouse' => ['outputs' => ['medicinal_plants' => 1]]],
                'weather' => ['storm_probability_percent' => 25],
                'building_condition_loss_per_turn' => 8,
            ],
        ], JSON_THROW_ON_ERROR);
        $headers = ['CONTENT_TYPE' => 'application/json'];

        $this->client->request('POST', '/api/v1/operator/missions', [], [], $headers, $request);

        self::assertResponseStatusCodeSame(201);
        self::assertSame([
            'created' => true,
            'world_key' => 'peaceful-start-operator-restart-1',
            'colony_key' => 'outpost-7',
            'scenario' => 'peaceful-start',
        ], $this->responseData());
        self::assertSame('running', $this->connection->fetchOne("SELECT status FROM worlds WHERE world_key = 'peaceful-start-operator-restart-1'"));
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM buildings b INNER JOIN colonies c ON c.id = b.colony_id INNER JOIN worlds w ON w.id = c.world_id WHERE w.world_key = 'peaceful-start-operator-restart-1'"));
        self::assertSame(8640, (int) $this->connection->fetchOne("SELECT stock.quantity FROM resource_stocks stock INNER JOIN colonies c ON c.id = stock.colony_id INNER JOIN worlds w ON w.id = c.world_id WHERE w.world_key = 'peaceful-start-operator-restart-1' AND stock.resource_type = 'food'"));
        $storedSettings = json_decode((string) $this->connection->fetchOne("SELECT game_settings::text FROM worlds WHERE world_key = 'peaceful-start-operator-restart-1'"), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['medicinal_plants' => 1], $storedSettings['recipes']['greenhouse']['outputs']);
        self::assertSame(25, $storedSettings['weather']['storm_probability_percent']);
        self::assertSame(8, $storedSettings['building_condition_loss_per_turn']);

        $this->client->request('POST', '/api/v1/operator/missions', [], [], $headers, $request);

        self::assertResponseIsSuccessful();
        self::assertSame(false, $this->responseData()['created']);
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM worlds WHERE world_key = 'peaceful-start-operator-restart-1'"));
    }

    public function testTurnCommandRejectsMalformedJsonAndUnsupportedMediaType(): void
    {
        $this->client->request('POST', '/api/v1/worlds/peaceful-start/colonies/outpost-7/turns', [], [], [
            'CONTENT_TYPE' => 'application/jsonp',
            'HTTP_AUTHORIZATION' => 'Bearer '.(getenv('COLONY_COMMAND_TOKEN') ?: 'test-agent-token'),
        ], '{"expected_version":0');

        self::assertResponseStatusCodeSame(415);
        self::assertSame('unsupported_media_type', $this->responseData()['error']['code']);

        $this->client->request('POST', '/api/v1/worlds/peaceful-start/colonies/outpost-7/turns', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.(getenv('COLONY_COMMAND_TOKEN') ?: 'test-agent-token'),
        ], '{"expected_version":0');

        self::assertResponseStatusCodeSame(400);
        self::assertSame('invalid_json', $this->responseData()['error']['code']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
    }

    public function testTurnCommandRejectsOversizedRequestBodies(): void
    {
        $this->client->request('POST', '/api/v1/worlds/peaceful-start/colonies/outpost-7/turns', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.(getenv('COLONY_COMMAND_TOKEN') ?: 'test-agent-token'),
        ], str_repeat(' ', 65537));

        self::assertResponseStatusCodeSame(413);
        self::assertSame('request_too_large', $this->responseData()['error']['code']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
    }

    public function testAuthenticatedTurnUpdatesBuildingAndReturnsRepeatableResult(): void
    {
        $payload = [
            'expected_version' => 0,
            'idempotency_key' => 'agent-building-1',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'greenhouse-alpha', 'enabled' => false, 'priority' => 1, 'repair' => true],
            ],
        ];

        $greenhouse = static::getContainer()->get(BuildingRepository::class)->findOneBy(['key' => 'greenhouse-alpha']);
        self::assertInstanceOf(Building::class, $greenhouse);
        $greenhouse->setOperations(true, 90, $greenhouse->getPriority(), $greenhouse->getLevel());
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = static::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $spareParts = static::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::SPARE_PARTS);
        self::assertNotNull($spareParts);
        $spareParts->setBalance(10, $spareParts->getCapacity());
        $this->entityManager->flush();

        $this->requestTurn($payload);
        self::assertResponseIsSuccessful();
        $firstResult = $this->responseData();
        self::assertSame(1, $firstResult['world']['version']);
        self::assertSame(false, $firstResult['plan']['buildings'][0]['enabled']);
        self::assertTrue($firstResult['plan']['buildings'][0]['repair']);
        self::assertSame(0, $firstResult['resources']['metals']['consumption']);
        self::assertSame(10, $firstResult['resources']['spare_parts']['consumption']);
        self::assertSame(100, $firstResult['buildings']['condition']['greenhouse-alpha']);

        $this->requestTurn($payload);
        self::assertResponseIsSuccessful();
        self::assertSame($firstResult, $this->responseData());
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7');
        $state = $this->responseData();
        $greenhouse = array_values(array_filter($state['buildings'], static fn (array $building): bool => $building['key'] === 'greenhouse-alpha'))[0];
        self::assertFalse($greenhouse['enabled']);
        self::assertSame(1, $greenhouse['priority']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/snapshots');
        $snapshot = $this->responseData()['items'][0];
        $snapshotGreenhouse = array_values(array_filter($snapshot['buildings'], static fn (array $building): bool => $building['key'] === 'greenhouse-alpha'))[0];
        self::assertFalse($snapshotGreenhouse['enabled']);
        self::assertSame(1, $snapshotGreenhouse['priority']);
        self::assertSame(100, $snapshotGreenhouse['condition']);
    }

    public function testAuthenticatedTurnCanConstructAndChargeMetals(): void
    {
        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-build-1',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'solar-array-beta', 'type' => 'solar_array', 'level' => 2],
            ],
        ]);

        self::assertResponseIsSuccessful();
        $result = $this->responseData();
        self::assertSame(200, $result['resources']['metals']['consumption']);
        self::assertSame(1100, $result['resources']['metals']['quantity']);
        self::assertSame(11, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM buildings'));

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/snapshots');
        $snapshot = $this->responseData()['items'][0];
        $newBuilding = array_values(array_filter($snapshot['buildings'], static fn (array $building): bool => $building['key'] === 'solar-array-beta'))[0];
        self::assertSame('solar_array', $newBuilding['type']);
        self::assertSame(2, $newBuilding['level']);
    }

    public function testAuthenticatedTurnCanConstructWindTurbineWithItsMetalRequirement(): void
    {
        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-wind-turbine-1',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'wind-turbine-alpha', 'type' => 'wind_turbine'],
            ],
        ]);

        self::assertResponseIsSuccessful();
        $result = $this->responseData();
        self::assertSame(150, $result['resources']['metals']['consumption']);
        self::assertSame(200, $result['resources']['energy']['production']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/snapshots');
        $buildings = $this->responseData()['items'][0]['buildings'];
        $windTurbine = array_values(array_filter(
            $buildings,
            static fn (array $building): bool => $building['key'] === 'wind-turbine-alpha',
        ))[0];
        self::assertSame('wind_turbine', $windTurbine['type']);
    }

    public function testSolarPanelCanBeConstructedAndTheWorldDistanceIsObserved(): void
    {
        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-solar-panel-1',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'solar-panel-alpha', 'type' => 'solar_panel'],
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(100, $this->responseData()['resources']['metals']['consumption']);

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7');
        self::assertResponseIsSuccessful();
        self::assertSame(1000, $this->responseData()['world']['star_distance_milli_au']);
        $solarPanel = array_values(array_filter(
            $this->responseData()['buildings'],
            static fn (array $building): bool => $building['key'] === 'solar-panel-alpha',
        ))[0];
        self::assertSame('solar_panel', $solarPanel['type']);
    }

    public function testWaterTankRaisesAndPersistsWaterCapacityWithoutAccumulating(): void
    {
        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-water-tank-1',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'water-tank-alpha', 'type' => 'water_tank'],
            ],
        ]);

        self::assertResponseIsSuccessful();
        $firstResult = $this->responseData();
        self::assertSame(100, $firstResult['resources']['metals']['consumption']);
        self::assertSame(12500, $firstResult['resources']['water']['capacity']);

        $forecast = static::getContainer()
            ->get(\App\Application\Query\ColonyForecastService::class)
            ->nextTurn('peaceful-start', 'outpost-7', 120);
        self::assertSame(12500, $forecast['forecast']['resources']['water']['capacity']);

        $this->requestTurn([
            'expected_version' => 1,
            'idempotency_key' => 'agent-water-tank-2',
            'food_to_canteen' => 120,
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(12500, $this->responseData()['resources']['water']['capacity']);
    }

    public function testStorageAddsCapacityToResourceStocksOnly(): void
    {
        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-storage-1',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'storage-alpha', 'type' => 'storage'],
            ],
        ]);

        self::assertResponseIsSuccessful();
        $resources = $this->responseData()['resources'];
        self::assertSame(200, $resources['metals']['consumption']);
        self::assertSame(6000, $resources['metals']['capacity']);
        self::assertSame(16000, $resources['food']['capacity']);
        self::assertSame(5000, $resources['oxygen']['capacity']);
        self::assertSame(10000, $resources['water']['capacity']);
    }

    public function testInsufficientMetalsRejectsConstructionWithoutPartialMutation(): void
    {
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = static::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $metals = static::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::METALS);
        self::assertNotNull($metals);
        $metals->setBalance(50, $metals->getCapacity());
        $this->entityManager->flush();

        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-build-rejected',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'solar-array-beta', 'type' => 'solar_array'],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('invalid_turn_command', $this->responseData()['error']['code']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
        self::assertSame(10, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM buildings'));
        self::assertSame(50, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'metals'"));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_snapshots'));
    }

    public function testInsufficientSparePartsRejectRepairAndRollBackSettings(): void
    {
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = static::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        $oxygenGenerator = static::getContainer()->get(BuildingRepository::class)->findOneBy([
            'colony' => $colony,
            'key' => 'oxygen-generator-alpha',
        ]);
        self::assertInstanceOf(Building::class, $oxygenGenerator);
        $oxygenGenerator->setOperations(true, 40, $oxygenGenerator->getPriority(), 2);
        $spareParts = static::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::SPARE_PARTS);
        self::assertNotNull($spareParts);
        $spareParts->setBalance(100, $spareParts->getCapacity());
        $this->entityManager->flush();

        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-repair-rejected',
            'food_to_canteen' => 120,
            'buildings' => [
                ['key' => 'oxygen-generator-alpha', 'enabled' => false, 'repair' => true],
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('invalid_turn_command', $this->responseData()['error']['code']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
        self::assertSame(100, (int) $this->connection->fetchOne("SELECT quantity FROM resource_stocks WHERE resource_type = 'spare_parts'"));
        self::assertSame(40, (int) $this->connection->fetchOne("SELECT condition_percent FROM buildings WHERE building_key = 'oxygen-generator-alpha'"));
        self::assertTrue((bool) $this->connection->fetchOne("SELECT is_enabled FROM buildings WHERE building_key = 'oxygen-generator-alpha'"));
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM turn_snapshots'));
    }

    public function testStaleAgentCommandReturnsConflict(): void
    {
        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-current-1',
            'food_to_canteen' => 120,
        ]);
        self::assertResponseIsSuccessful();

        $this->requestTurn([
            'expected_version' => 0,
            'idempotency_key' => 'agent-stale-1',
            'food_to_canteen' => 120,
        ]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame('turn_conflict', $this->responseData()['error']['code']);
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));
    }

    public function testTurnPlanFactoryRejectsUnsupportedFields(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TurnPlanFactory::fromArray(['food_to_canteen' => 120, 'population' => 100]);
    }

    public function testTurnPlanFactoryAcceptsEveryPlanetbaseConstructionType(): void
    {
        foreach (BuildingType::planetbaseTypes() as $type) {
            $plan = TurnPlanFactory::fromArray([
                'food_to_canteen' => 0,
                'buildings' => [['key' => $type->value.'-test', 'type' => $type->value]],
            ]);

            self::assertSame($type, $plan->buildingCommands[0]->constructionType);
        }
    }

    public function testTurnPlanFactoryRejectsNonBooleanRepairFlag(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TurnPlanFactory::fromArray([
            'food_to_canteen' => 120,
            'buildings' => [['key' => 'oxygen-generator-alpha', 'repair' => 'yes']],
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function requestTurn(array $payload): void
    {
        $commandToken = getenv('COLONY_COMMAND_TOKEN') ?: 'test-agent-token';

        $this->client->request(
            'POST',
            '/api/v1/worlds/peaceful-start/colonies/outpost-7/turns',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => 'Bearer '.$commandToken,
            ],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    /** @return array<string, mixed> */
    private function responseData(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
