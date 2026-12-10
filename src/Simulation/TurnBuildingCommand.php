<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use InvalidArgumentException;

final readonly class TurnBuildingCommand
{
    public string $key;

    public function __construct(
        string $key,
        public ?bool $enabled = null,
        public ?int $priority = null,
        public ?BuildingType $constructionType = null,
        public int $level = 1,
    ) {
        $key = trim($key);

        if ($key === '' || mb_strlen($key) > 64) {
            throw new InvalidArgumentException('Building command key must contain between 1 and 64 characters.');
        }

        if ($priority !== null && ($priority < 1 || $priority > 100)) {
            throw new InvalidArgumentException('Building priority must be between 1 and 100.');
        }

        if ($constructionType === null && $enabled === null && $priority === null) {
            throw new InvalidArgumentException('A building command must change settings or construct a building.');
        }

        if ($constructionType === null && $level !== 1) {
            throw new InvalidArgumentException('Building level can only be set while constructing a building.');
        }

        if ($constructionType !== null && ($level < 1 || $level > 5)) {
            throw new InvalidArgumentException('Constructed building level must be between 1 and 5.');
        }

        $this->key = $key;
    }

    public function isConstruction(): bool
    {
        return $this->constructionType !== null;
    }

    public function constructionMetalCost(): int
    {
        return $this->constructionType === null ? 0 : $this->level * 100;
    }

    /** @return array{key: string, enabled: ?bool, priority: ?int, type: ?string, level: int} */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'enabled' => $this->enabled,
            'priority' => $this->priority,
            'type' => $this->constructionType?->value,
            'level' => $this->level,
        ];
    }
}
