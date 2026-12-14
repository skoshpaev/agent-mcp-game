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
        public bool $repair = false,
    ) {
        $key = trim($key);

        if ($key === '' || mb_strlen($key) > 64) {
            throw new InvalidArgumentException('Building command key must contain between 1 and 64 characters.');
        }

        if ($priority !== null && ($priority < 1 || $priority > 100)) {
            throw new InvalidArgumentException('Building priority must be between 1 and 100.');
        }

        if ($constructionType === null && $enabled === null && $priority === null && !$repair) {
            throw new InvalidArgumentException('A building command must change settings, repair, or construct a building.');
        }

        if ($constructionType !== null && $repair) {
            throw new InvalidArgumentException('A building cannot be constructed and repaired in the same command.');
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

    public function constructionMetalRequirement(): int
    {
        return $this->constructionType === null ? 0 : $this->level * $this->constructionType->constructionMetalRequirementPerLevel();
    }

    /** @return array<string, int> */
    public function constructionResourceRequirements(): array
    {
        if ($this->constructionType === null) {
            return [];
        }

        $requirements = [];

        foreach ($this->constructionType->constructionResourceRequirementsPerLevel() as $resource => $quantity) {
            $requirements[$resource] = $this->level * $quantity;
        }

        return $requirements;
    }

    public function repairSparePartsRequirement(int $condition, int $level): int
    {
        return $this->repair ? (100 - $condition) * $level : 0;
    }

    /** @return array{key: string, enabled: ?bool, priority: ?int, type: ?string, level: int, repair?: true} */
    public function toArray(): array
    {
        $command = [
            'key' => $this->key,
            'enabled' => $this->enabled,
            'priority' => $this->priority,
            'type' => $this->constructionType?->value,
            'level' => $this->level,
        ];

        if ($this->repair) {
            $command['repair'] = true;
        }

        return $command;
    }
}
