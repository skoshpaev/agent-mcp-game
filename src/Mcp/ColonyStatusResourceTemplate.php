<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\ColonyReadService;
use Mcp\Capability\Attribute\McpResourceTemplate;

final class ColonyStatusResourceTemplate
{
    public function __construct(private readonly ColonyReadService $reader)
    {
    }

    /** @return array<string, mixed> */
    #[McpResourceTemplate(
        uriTemplate: 'colony://worlds/{world_key}/colonies/{colony_key}/status',
        name: 'colony_status',
        title: 'Colony status',
        description: 'Current persisted world, colony, resources, and buildings.',
        mimeType: 'application/json',
    )]
    public function status(string $world_key, string $colony_key): array
    {
        return $this->reader->state($world_key, $colony_key);
    }
}
