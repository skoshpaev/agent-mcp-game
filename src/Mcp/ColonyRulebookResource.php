<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Application\Query\RulebookReadService;
use Mcp\Capability\Attribute\McpResource;

final class ColonyRulebookResource
{
    public function __construct(private readonly RulebookReadService $rulebook)
    {
    }

    #[McpResource(
        uri: 'colony://rulebook',
        name: 'rulebook',
        title: 'Colony Zero rulebook',
        description: 'Current colony rules, building recipes, implementation behavior, and agent boundaries.',
        mimeType: 'text/markdown',
    )]
    public function __invoke(): string
    {
        return $this->rulebook->read();
    }
}
