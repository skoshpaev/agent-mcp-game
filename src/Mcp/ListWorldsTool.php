<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\ColonyReadService;
use App\Application\AgentActivity\AgentActionRecorder;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class ListWorldsTool
{
    public function __construct(private readonly ColonyReadService $reader, private readonly AgentActionRecorder $actions)
    {
    }

    /** @return array<string, mixed> */
    #[McpTool(
        name: 'list_worlds',
        title: 'List worlds',
        description: 'List worlds using stable-key pagination without changing simulation state.',
        annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
    )]
    public function __invoke(
        #[Schema(description: 'Maximum number of worlds to return.', minimum: 1, maximum: 100)]
        int $limit = 25,
        #[Schema(description: 'Return worlds after this stable key.', minLength: 1, maxLength: 64)]
        ?string $after_key = null,
    ): array {
        return $this->actions->record('list_worlds', ['limit' => $limit, 'after_key' => $after_key], fn (): array => $this->reader->worlds($limit, $after_key));
    }
}
