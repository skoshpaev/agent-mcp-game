<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\ColonyReadService;
use App\Application\AgentActivity\AgentActionRecorder;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class ColonyStatusTool
{
    public function __construct(private readonly ColonyReadService $reader, private readonly AgentActionRecorder $actions)
    {
    }

    /** @return array<string, mixed> */
    #[McpTool(
        name: 'get_colony_status',
        title: 'Get colony status',
        description: 'Return the current world and weather, colony, colonist profiles, resources, and buildings without advancing time.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
    )]
    public function __invoke(
        #[Schema(description: 'Stable world key, for example peaceful-start.', minLength: 1, maxLength: 64)]
        string $world_key,
        #[Schema(description: 'Stable colony key, for example outpost-7.', minLength: 1, maxLength: 64)]
        string $colony_key,
    ): array {
        return $this->actions->record('get_colony_status', ['world_key' => $world_key, 'colony_key' => $colony_key], fn (): array => $this->reader->state($world_key, $colony_key));
    }
}
