<?php

declare(strict_types=1);

namespace App\Application\Query;

final class RulebookReadService
{
    public function read(): string
    {
        $path = dirname(__DIR__, 3).'/docs/game-design.md';
        $rulebook = file_get_contents($path);

        if ($rulebook === false) {
            throw new \RuntimeException('The Colony Zero rulebook is unavailable.');
        }

        return $rulebook;
    }
}
