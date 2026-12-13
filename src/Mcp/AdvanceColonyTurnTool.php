<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Turn\AdvanceTurn;
use App\Application\AgentActivity\AgentActionRecorder;
use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\IdempotencyConflict;
use App\Application\Turn\TurnException\WorldNotFound;
use App\Application\Turn\TurnException\WorldNotRunning;
use App\Application\Turn\TurnException\WorldVersionConflict;
use App\Application\Turn\TurnPlanFactory;
use App\Security\CommandTokenVerifier;
use InvalidArgumentException;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;
use Symfony\Component\HttpFoundation\RequestStack;

final class AdvanceColonyTurnTool
{
    public function __construct(
        private readonly AdvanceTurn $turns,
        private readonly CommandTokenVerifier $commandTokens,
        private readonly RequestStack $requests,
        private readonly AgentActionRecorder $actions,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $buildings
     *
     * @return array<string, mixed>
     */
    #[McpTool(
        name: 'advance_colony_turn',
        title: 'Advance colony by one turn',
        description: 'Apply an authorized, versioned management plan, including building repairs and construction, and resolve one fictional hour.',
        annotations: new ToolAnnotations(readOnlyHint: false, destructiveHint: true, idempotentHint: true, openWorldHint: false),
    )]
    #[Schema(additionalProperties: false)]
    public function __invoke(
        #[Schema(description: 'Stable world key, for example peaceful-start.', minLength: 1, maxLength: 64)]
        string $world_key,
        #[Schema(description: 'Stable colony key, for example outpost-7.', minLength: 1, maxLength: 64)]
        string $colony_key,
        #[Schema(description: 'Current world version returned by get_colony_status.', minimum: 0)]
        int $expected_version,
        #[Schema(description: 'Unique safe ASCII key for this intended action; reuse it only to retry the exact same plan.', minLength: 1, maxLength: 64, pattern: '^[A-Za-z0-9._:-]{1,64}$')]
        string $idempotency_key,
        #[Schema(description: 'Food-point serving target for the canteen. The server automatically composes fresh meals from available vegetables, grain, and artificial meat, then uses stored food points for any remaining allocation.', minimum: 0)]
        int $food_to_canteen,
        #[Schema(definition: [
            'type' => 'array',
            'maxItems' => 16,
            'items' => [
                'type' => 'object',
                'properties' => [
                    'key' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                    'enabled' => ['type' => 'boolean'],
                    'priority' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100],
                    'repair' => ['type' => 'boolean'],
                    'type' => ['type' => 'string', 'enum' => [
                        'habitat',
                        'solar_array',
                        'battery_storage',
                        'airlock',
                        'connection',
                        'oxygen_generator',
                        'canteen',
                        'bio_dome',
                        'dorm',
                        'cabin',
                        'sick_bay',
                        'storage',
                        'processing_plant',
                        'factory',
                        'lab',
                        'control_center',
                        'bar',
                        'multi_dome',
                        'solar_panel',
                        'wind_turbine',
                        'power_collector',
                        'water_extractor',
                        'water_tank',
                        'mine',
                        'landing_pad',
                        'starport',
                        'radio_antenna',
                        'anti_meteor_laser',
                        'lightning_rod',
                        'greenhouse',
                        'mining_facility',
                        'maintenance_workshop',
                    ]],
                    'level' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5],
                ],
                'required' => ['key'],
                'additionalProperties' => false,
            ],
        ])]
        array $buildings = [],
    ): array {
        return $this->actions->record('advance_colony_turn', [
            'world_key' => $world_key,
            'colony_key' => $colony_key,
            'expected_version' => $expected_version,
            'idempotency_key' => $idempotency_key,
            'food_to_canteen' => $food_to_canteen,
            'buildings' => $buildings,
        ], function () use ($world_key, $colony_key, $expected_version, $idempotency_key, $food_to_canteen, $buildings): array {
            $authorization = $this->requests->getCurrentRequest()?->headers->get('Authorization');

            if (!$this->commandTokens->isAuthorized($authorization)) {
                throw new ToolCallException('A valid bearer token is required to advance a colony turn.');
            }

            try {
                $plan = TurnPlanFactory::fromArray([
                    'food_to_canteen' => $food_to_canteen,
                    'buildings' => $buildings,
                ]);

                return $this->turns
                    ->advance($world_key, $colony_key, $expected_version, $idempotency_key, $plan)
                    ->toArray();
            } catch (InvalidArgumentException|ColonyNotFound|IdempotencyConflict|WorldNotFound|WorldNotRunning|WorldVersionConflict $exception) {
                throw new ToolCallException($exception->getMessage(), previous: $exception);
            }
        });
    }
}
