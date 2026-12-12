<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\ColonyReadService;
use App\Application\AgentActivity\AgentActionRecorder;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class ListColoniesTool
{
    public function __construct(private readonly ColonyReadService $reader, private readonly AgentActionRecorder $actions)
    {
    }

    /** @return array<string, mixed> */
    #[McpTool(
        name: 'list_colonies',
        title: 'List colonies',
        description: 'List colonies in a world using stable-key pagination without changing simulation state.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
    )]
    public function __invoke(
        #[Schema(description: 'Stable world key, for example peaceful-start.', minLength: 1, maxLength: 64)]
        string $world_key,
        #[Schema(description: 'Maximum number of colonies to return.', minimum: 1, maximum: 100)]
        int $limit = 25,
        #[Schema(description: 'Return colonies after this stable key.', minLength: 1, maxLength: 64)]
        ?string $after_key = null,
    ): array {
        return $this->actions->record('list_colonies', ['world_key' => $world_key, 'limit' => $limit, 'after_key' => $after_key], fn (): array => $this->reader->colonies($world_key, $limit, $after_key));
    }
}
