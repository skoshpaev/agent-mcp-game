<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\ColonyReadService;
use App\Application\AgentActivity\AgentActionRecorder;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class ColonyHistoryTool
{
    public function __construct(private readonly ColonyReadService $reader, private readonly AgentActionRecorder $actions)
    {
    }

    /** @return array<string, mixed> */
    #[McpTool(
        name: 'get_colony_history',
        title: 'Get colony history',
        description: 'Read saved colony snapshots with an exclusive previous-tick cursor.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
    )]
    public function __invoke(
        #[Schema(description: 'Stable world key, for example peaceful-start.', minLength: 1, maxLength: 64)]
        string $world_key,
        #[Schema(description: 'Stable colony key, for example outpost-7.', minLength: 1, maxLength: 64)]
        string $colony_key,
        #[Schema(description: 'Maximum number of snapshots to return.', minimum: 1, maximum: 100)]
        int $limit = 25,
        #[Schema(description: 'Return snapshots with a tick lower than this value.', minimum: 1)]
        ?int $before_tick = null,
    ): array {
        return $this->actions->record('get_colony_history', ['world_key' => $world_key, 'colony_key' => $colony_key, 'limit' => $limit, 'before_tick' => $before_tick], fn (): array => $this->reader->snapshots($world_key, $colony_key, $limit, $before_tick));
    }
}
