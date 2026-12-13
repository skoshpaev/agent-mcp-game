<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Application\Scenario\InitialColonySeeder;
use App\Enum\BuildingType;
use App\Entity\Building;
use App\Enum\ResourceType;
use App\Repository\BuildingRepository;
use App\Repository\ColonyRepository;
use App\Repository\ResourceStockRepository;
use App\Repository\WorldRepository;
use App\Tests\Fixture\LegacyPrototypeBuildingFixture;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class McpApiTest extends WebTestCase
{
    private KernelBrowser $client;
    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = static::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
        static::getContainer()->get(InitialColonySeeder::class)->seed();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $world = static::getContainer()->get(WorldRepository::class)->findOneByKey('peaceful-start');
        self::assertNotNull($world);
        $colony = static::getContainer()->get(ColonyRepository::class)->findOneByWorldAndKey($world, 'outpost-7');
        self::assertNotNull($colony);
        LegacyPrototypeBuildingFixture::seed($entityManager, $colony);
        $spareParts = static::getContainer()->get(ResourceStockRepository::class)->findOneByColonyAndType($colony, ResourceType::SPARE_PARTS);
        self::assertNotNull($spareParts);
        $spareParts->setBalance(10, $spareParts->getCapacity());
        $entityManager->flush();
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function testClientCanInitializeDiscoverAndInvokeColonyStatusTool(): void
    {
        $initialize = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-11-25',
                'capabilities' => new \stdClass(),
                'clientInfo' => ['name' => 'colony-zero-functional-test', 'version' => '1.0.0'],
            ],
        ]);
        self::assertContains($initialize['message']['result']['protocolVersion'], ['2025-11-25', '2026-07-28']);
        self::assertSame('Colony Zero', $initialize['message']['result']['serverInfo']['name']);

        $this->postMessage([
            'jsonrpc' => '2.0',
            'method' => 'notifications/initialized',
        ], $initialize['session_id'], $initialize['protocol_version']);

        $tools = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
            'params' => new \stdClass(),
        ], $initialize['session_id'], $initialize['protocol_version']);
        $toolDefinitions = $tools['message']['result']['tools'];
        $toolNames = array_column($toolDefinitions, 'name');
        self::assertEqualsCanonicalizing([
            'advance_colony_turn',
            'get_colony_status',
            'list_worlds',
            'list_colonies',
            'get_colony_events',
            'get_colony_history',
            'forecast_colony_turn',
        ], $toolNames);
        $statusTool = array_values(array_filter($toolDefinitions, static fn (array $tool): bool => $tool['name'] === 'get_colony_status'))[0];
        self::assertSame(['world_key', 'colony_key'], array_keys($statusTool['inputSchema']['properties']));
        self::assertTrue($statusTool['annotations']['readOnlyHint']);
        $advanceTool = array_values(array_filter($toolDefinitions, static fn (array $tool): bool => $tool['name'] === 'advance_colony_turn'))[0];
        self::assertSame(16, $advanceTool['inputSchema']['properties']['buildings']['maxItems']);
        self::assertSame('boolean', $advanceTool['inputSchema']['properties']['buildings']['items']['properties']['repair']['type']);
        $buildingTypeEnum = $advanceTool['inputSchema']['properties']['buildings']['items']['properties']['type']['enum'];
        self::assertEqualsCanonicalizing(
            array_map(static fn (BuildingType $type): string => $type->value, BuildingType::cases()),
            $buildingTypeEnum,
        );
        self::assertContains('wind_turbine', $buildingTypeEnum);
        self::assertContains('power_collector', $buildingTypeEnum);
        self::assertContains('water_tank', $buildingTypeEnum);
        self::assertContains('storage', $buildingTypeEnum);
        self::assertContains('solar_panel', $buildingTypeEnum);
        self::assertTrue($advanceTool['annotations']['idempotentHint']);

        $worlds = $this->toolData($this->callTool($initialize, 3, 'list_worlds', []));
        self::assertSame('peaceful-start', $worlds['items'][0]['key']);

        $colonies = $this->toolData($this->callTool($initialize, 4, 'list_colonies', ['world_key' => 'peaceful-start']));
        self::assertSame('outpost-7', $colonies['items'][0]['key']);

        $status = $this->callTool($initialize, 5, 'get_colony_status', [
            'world_key' => 'peaceful-start',
            'colony_key' => 'outpost-7',
        ]);
        $statusData = $this->toolData($status);
        self::assertSame(0, $statusData['world']['tick']);
        self::assertSame(['storm_active' => false], $statusData['world']['environment']);
        self::assertCount(12, $statusData['colonists']);
        self::assertContains('ava-chen', array_column($statusData['colonists'], 'key'));

        $greenhouse = static::getContainer()->get(BuildingRepository::class)->findOneBy(['key' => 'greenhouse-alpha']);
        self::assertInstanceOf(Building::class, $greenhouse);
        $greenhouse->setOperations(true, 95, $greenhouse->getPriority(), $greenhouse->getLevel());
        static::getContainer()->get(EntityManagerInterface::class)->flush();

        $forecast = $this->toolData($this->callTool($initialize, 12, 'forecast_colony_turn', [
            'world_key' => 'peaceful-start',
            'colony_key' => 'outpost-7',
            'food_to_canteen' => 120,
        ]));
        self::assertSame(1, $forecast['forecast']['tick']);
        self::assertSame(120, $forecast['forecast']['food']['served']);
        self::assertSame(94, $forecast['forecast']['buildings']['condition']['greenhouse-alpha']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));

        $resources = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 13,
            'method' => 'resources/list',
            'params' => new \stdClass(),
        ], $initialize['session_id'], $initialize['protocol_version']);
        self::assertSame('colony://rulebook', $resources['message']['result']['resources'][0]['uri']);

        $rulebook = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 14,
            'method' => 'resources/read',
            'params' => ['uri' => 'colony://rulebook'],
        ], $initialize['session_id'], $initialize['protocol_version']);
        self::assertStringContainsString('## Resources and production', $rulebook['message']['result']['contents'][0]['text']);
        self::assertStringContainsString('Starport', $rulebook['message']['result']['contents'][0]['text']);

        $resourceTemplates = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 20,
            'method' => 'resources/templates/list',
            'params' => new \stdClass(),
        ], $initialize['session_id'], $initialize['protocol_version']);
        self::assertSame(
            'colony://worlds/{world_key}/colonies/{colony_key}/status',
            $resourceTemplates['message']['result']['resourceTemplates'][0]['uriTemplate'],
        );

        $colonyResource = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 21,
            'method' => 'resources/read',
            'params' => ['uri' => 'colony://worlds/peaceful-start/colonies/outpost-7/status'],
        ], $initialize['session_id'], $initialize['protocol_version']);
        self::assertSame('application/json', $colonyResource['message']['result']['contents'][0]['mimeType']);
        $colonyState = json_decode($colonyResource['message']['result']['contents'][0]['text'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('outpost-7', $colonyState['colony']['key']);
        self::assertSame(0, $colonyState['world']['tick']);

        $prompts = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 15,
            'method' => 'prompts/list',
            'params' => new \stdClass(),
        ], $initialize['session_id'], $initialize['protocol_version']);
        self::assertEqualsCanonicalizing([
            'colony_commander',
            'colony_engineer',
            'colony_resource_manager',
            'colony_crisis_manager',
            'colony_evaluator',
        ], array_column($prompts['message']['result']['prompts'], 'name'));

        $commanderPrompt = null;
        $engineerPrompt = null;
        foreach (array_column($prompts['message']['result']['prompts'], 'name') as $index => $promptName) {
            $prompt = $this->postMessage([
                'jsonrpc' => '2.0',
                'id' => 16 + $index,
                'method' => 'prompts/get',
                'params' => [
                    'name' => $promptName,
                    'arguments' => ['world_key' => 'peaceful-start', 'colony_key' => 'outpost-7'],
                ],
            ], $initialize['session_id'], $initialize['protocol_version']);
            self::assertNotEmpty($prompt['message']['result']['messages']);

            if ($promptName === 'colony_commander') {
                $commanderPrompt = $prompt;
            }

            if ($promptName === 'colony_engineer') {
                $engineerPrompt = $prompt;
            }
        }
        self::assertNotNull($commanderPrompt);
        $commanderInstructions = $commanderPrompt['message']['result']['messages'][0]['content']['text'];
        self::assertStringContainsString('get_colony_status', $commanderInstructions);
        self::assertStringContainsString('current MCP schemas', $commanderInstructions);
        self::assertNotNull($engineerPrompt);
        $engineerInstructions = $engineerPrompt['message']['result']['messages'][0]['content']['text'];
        self::assertStringContainsString('visual placement coordinates', $engineerInstructions);
        self::assertStringNotContainsString('100 kilograms of metals per level', $engineerInstructions);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));

        $invalid = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => 6,
            'method' => 'tools/call',
            'params' => ['name' => 'list_worlds', 'arguments' => ['limit' => 101]],
        ], $initialize['session_id'], $initialize['protocol_version']);
        self::assertSame(-32602, $invalid['message']['error']['code']);

        $plan = [
            'world_key' => 'peaceful-start',
            'colony_key' => 'outpost-7',
            'expected_version' => 0,
            'idempotency_key' => 'mcp-turn-1',
            'food_to_canteen' => 0,
            'buildings' => [['key' => 'greenhouse-alpha', 'priority' => 1, 'repair' => true]],
        ];
        $unauthorized = $this->callTool($initialize, 7, 'advance_colony_turn', $plan, expectSuccess: false);
        self::assertTrue($unauthorized['isError']);
        self::assertSame(0, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));

        $token = $_SERVER['COLONY_COMMAND_TOKEN'] ?? $_ENV['COLONY_COMMAND_TOKEN'] ?? getenv('COLONY_COMMAND_TOKEN');
        self::assertIsString($token);
        self::assertNotSame('', $token);

        $advanced = $this->callTool($initialize, 8, 'advance_colony_turn', $plan, $token);
        $advanceData = $this->toolData($advanced);
        self::assertSame(1, $advanceData['world']['tick']);
        self::assertSame(1, $advanceData['world']['version']);
        self::assertSame(100, $advanceData['buildings']['condition']['greenhouse-alpha']);
        self::assertTrue($advanceData['plan']['buildings'][0]['repair']);

        $replayed = $this->callTool($initialize, 9, 'advance_colony_turn', $plan, $token);
        self::assertSame($advanceData, $this->toolData($replayed));

        $events = $this->toolData($this->callTool($initialize, 10, 'get_colony_events', [
            'world_key' => 'peaceful-start',
            'colony_key' => 'outpost-7',
            'limit' => 5,
        ]));
        self::assertNotEmpty($events['items']);

        $history = $this->toolData($this->callTool($initialize, 11, 'get_colony_history', [
            'world_key' => 'peaceful-start',
            'colony_key' => 'outpost-7',
            'limit' => 5,
        ]));
        self::assertSame(1, $history['items'][0]['tick']);
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT current_tick FROM worlds WHERE world_key = 'peaceful-start'"));

        self::assertSame(7, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM agent_action_logs WHERE world_key = 'peaceful-start' AND colony_key = 'outpost-7'"));
        self::assertSame(9, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM agent_action_logs'));
        self::assertSame(1, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM agent_action_logs WHERE tool_name = 'advance_colony_turn' AND status = 'failed'"));
        self::assertSame(2, (int) $this->connection->fetchOne("SELECT COUNT(*) FROM agent_action_logs WHERE tool_name = 'advance_colony_turn' AND status = 'succeeded'"));
        self::assertSame(
            'Advanced one tick; the colony is now at tick 1.',
            $this->connection->fetchOne("SELECT result_description FROM agent_action_logs WHERE tool_name = 'advance_colony_turn' AND status = 'succeeded' ORDER BY id ASC LIMIT 1"),
        );

        $this->client->request('GET', '/api/v1/worlds/peaceful-start/colonies/outpost-7/agent-actions?limit=2');
        self::assertResponseIsSuccessful();
        $actions = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(2, $actions['items']);
        self::assertTrue($actions['page']['has_more']);
        self::assertSame('get_colony_history', $actions['items'][0]['tool']);
        self::assertStringContainsString('Read turn history', $actions['items'][0]['description']);
        self::assertNotEmpty($actions['items'][0]['result_description']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{12}$/', $actions['items'][0]['client_session']);
        self::assertStringNotContainsString('authorization', json_encode($actions, JSON_THROW_ON_ERROR));
    }

    /**
     * @param array{session_id: ?string, protocol_version: string} $session
     * @param array<string, mixed> $arguments
     * @return array<string, mixed>
     */
    private function callTool(
        array $session,
        int $id,
        string $name,
        array $arguments,
        ?string $authorization = null,
        bool $expectSuccess = true,
    ): array {
        $response = $this->postMessage([
            'jsonrpc' => '2.0',
            'id' => $id,
            'method' => 'tools/call',
            'params' => [
                'name' => $name,
                'arguments' => $arguments,
            ],
        ], $session['session_id'], $session['protocol_version'], $authorization);

        if (!$expectSuccess) {
            self::assertArrayHasKey('result', $response['message']);

            return $response['message']['result'];
        }

        self::assertFalse($response['message']['result']['isError'] ?? false);

        return $response['message']['result'];
    }

    /** @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function toolData(array $result): array
    {
        return json_decode(implode("\n", array_column($result['content'], 'text')), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $message
     * @return array{message: array<string, mixed>, session_id: ?string, protocol_version: string}
     */
    private function postMessage(
        array $message,
        ?string $sessionId = null,
        string $protocolVersion = '2025-11-25',
        ?string $authorization = null,
    ): array {
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_HOST' => 'localhost',
        ];

        if ($sessionId !== null) {
            $server['HTTP_MCP_SESSION_ID'] = $sessionId;
            $server['HTTP_MCP_PROTOCOL_VERSION'] = $protocolVersion;
        }

        if ($authorization !== null) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$authorization;
        }

        $this->client->request('POST', '/mcp', [], [], $server, json_encode($message, JSON_THROW_ON_ERROR));
        $response = $this->client->getResponse();
        self::assertTrue($response->isSuccessful() || $response->getStatusCode() === Response::HTTP_ACCEPTED);
        $body = (string) $response->getContent();

        if (str_contains(strtolower($response->headers->get('Content-Type', '')), 'text/event-stream')) {
            preg_match('/^data:\s*(\{.*\})\s*$/m', $body, $matches);
            self::assertArrayHasKey(1, $matches, $body);
            $body = $matches[1];
        }

        $decoded = $body === '' ? [] : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $sessionId = $response->headers->get('Mcp-Session-Id') ?? $sessionId;

        return [
            'message' => $decoded,
            'session_id' => $sessionId,
            'protocol_version' => $decoded['result']['protocolVersion'] ?? $protocolVersion,
        ];
    }
}
