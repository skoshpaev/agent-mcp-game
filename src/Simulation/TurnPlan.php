<?php

declare(strict_types=1);

namespace App\Simulation;

use InvalidArgumentException;

final readonly class TurnPlan
{
    public int $foodToCanteen;

    /** @var list<TurnBuildingCommand> */
    public array $buildingCommands;

    /** @param list<mixed> $buildingCommands */
    public function __construct(int $foodToCanteen, array $buildingCommands = [])
    {
        if ($foodToCanteen < 0) {
            throw new InvalidArgumentException('Food allocated to the canteen cannot be negative.');
        }

        if (count($buildingCommands) > 16) {
            throw new InvalidArgumentException('A turn plan can contain at most 16 building commands.');
        }

        /** @var list<TurnBuildingCommand> $validatedCommands */
        $validatedCommands = [];

        foreach ($buildingCommands as $command) {
            if (!$command instanceof TurnBuildingCommand) {
                throw new InvalidArgumentException('Every building command must be a TurnBuildingCommand.');
            }

            $validatedCommands[] = $command;
        }

        usort($validatedCommands, static fn (TurnBuildingCommand $left, TurnBuildingCommand $right): int => strcmp($left->key, $right->key));
        $buildingKeys = [];

        foreach ($validatedCommands as $command) {
            if (isset($buildingKeys[$command->key])) {
                throw new InvalidArgumentException(sprintf('Building key "%s" appears more than once in the turn plan.', $command->key));
            }

            $buildingKeys[$command->key] = true;
        }

        $this->foodToCanteen = $foodToCanteen;
        $this->buildingCommands = $validatedCommands;
    }

    public function constructionMetalRequirement(): int
    {
        return array_sum(array_map(static fn (TurnBuildingCommand $command): int => $command->constructionMetalRequirement(), $this->buildingCommands));
    }

    /** @return array<string, int> */
    public function constructionResourceRequirements(): array
    {
        $requirements = [];

        foreach ($this->buildingCommands as $command) {
            foreach ($command->constructionResourceRequirements() as $resource => $quantity) {
                $requirements[$resource] = ($requirements[$resource] ?? 0) + $quantity;
            }
        }

        return $requirements;
    }

    /** @return array{food_to_canteen: int, buildings: list<array{key: string, enabled: ?bool, priority: ?int, type: ?string, level: int, repair?: true}>} */
    public function toArray(): array
    {
        return [
            'food_to_canteen' => $this->foodToCanteen,
            'buildings' => array_map(static fn (TurnBuildingCommand $command): array => $command->toArray(), $this->buildingCommands),
        ];
    }
}
