<?php

declare(strict_types=1);

namespace App\Mcp;

use Mcp\Capability\Attribute\McpResource;

final class ColonyRulebookResource
{
    #[McpResource(
        uri: 'colony://rulebook',
        name: 'rulebook',
        title: 'Colony Zero rulebook',
        description: 'Implemented colony units, buildings, turn order, resource rules, and agent boundaries.',
        mimeType: 'text/markdown',
    )]
    public function __invoke(): string
    {
        $path = dirname(__DIR__, 2).'/docs/game-design.md';
        $rulebook = file_get_contents($path);

        if ($rulebook === false) {
            throw new \RuntimeException('The Colony Zero rulebook is unavailable.');
        }

        return $rulebook;
    }
}
