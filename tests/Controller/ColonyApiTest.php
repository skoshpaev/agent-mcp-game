<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Application\Scenario\InitialColonySeeder;
use App\Application\Turn\AdvanceTurn;
use App\Entity\Colony;
use App\Entity\World;
use App\Enum\ResourceType;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use App\Simulation\TurnPlan;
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

        self::assertSame(['key' => 'peaceful-start', 'name' => 'Peaceful Start', 'status' => 'running', 'tick' => 0, 'version' => 0], $data['world']);
        self::assertSame(['key' => 'outpost-7', 'name' => 'Outpost 7', 'population' => 12, 'morale' => 75], $data['colony']);
        self::assertSame(8000, $data['resources']['food']['quantity']);
        self::assertSame(15000, $data['resources']['food']['capacity']);
        self::assertCount(8, $data['buildings']);
        self::assertSame('habitat-alpha', $data['buildings'][0]['key']);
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
        self::assertSame('outpost-8', $this->responseData()['items'][0]['key']);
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

    /** @return array<string, mixed> */
    private function responseData(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
