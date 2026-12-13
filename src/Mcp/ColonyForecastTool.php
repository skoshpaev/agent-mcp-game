<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\ColonyForecastService;
use App\Application\AgentActivity\AgentActionRecorder;
use App\Application\Turn\TurnException\ColonyNotFound;
use App\Application\Turn\TurnException\WorldNotFound;
use InvalidArgumentException;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Exception\ToolCallException;
use Mcp\Schema\ToolAnnotations;

final class ColonyForecastTool
{
    public function __construct(private readonly ColonyForecastService $forecasts, private readonly AgentActionRecorder $actions)
    {
    }

    /** @return array<string, mixed> */
    #[McpTool(
        name: 'forecast_colony_turn',
        title: 'Forecast next colony turn',
        description: 'Simulate one hour with the current building settings and proposed canteen allocation without persisting changes.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
    )]
    #[Schema(additionalProperties: false)]
    public function __invoke(
        #[Schema(description: 'Stable world key, for example peaceful-start.', minLength: 1, maxLength: 64)]
        string $world_key,
        #[Schema(description: 'Stable colony key, for example outpost-7.', minLength: 1, maxLength: 64)]
        string $colony_key,
        #[Schema(description: 'Food-point serving target for the canteen. The server automatically composes fresh meals from available vegetables, grain, and artificial meat, then uses stored food points for any remaining allocation.', minimum: 0)]
        int $food_to_canteen,
    ): array {
        return $this->actions->record('forecast_colony_turn', ['world_key' => $world_key, 'colony_key' => $colony_key, 'food_to_canteen' => $food_to_canteen], function () use ($world_key, $colony_key, $food_to_canteen): array {
            try {
                return $this->forecasts->nextTurn($world_key, $colony_key, $food_to_canteen);
            } catch (InvalidArgumentException|ColonyNotFound|WorldNotFound $exception) {
                throw new ToolCallException($exception->getMessage(), previous: $exception);
            }
        });
    }
}
