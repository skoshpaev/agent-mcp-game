<?php

declare(strict_types=1);

namespace App\Application\Turn;

use App\Enum\BuildingType;
use App\Simulation\TurnBuildingCommand;
use App\Simulation\TurnPlan;
use InvalidArgumentException;

final class TurnPlanFactory
{
    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): TurnPlan
    {
        self::rejectUnknownKeys($data, ['food_to_canteen', 'buildings'], 'turn plan');

        if (!isset($data['food_to_canteen']) || !is_int($data['food_to_canteen'])) {
            throw new InvalidArgumentException('food_to_canteen must be a non-negative integer.');
        }

        $rawCommands = $data['buildings'] ?? [];

        if (!is_array($rawCommands) || !array_is_list($rawCommands)) {
            throw new InvalidArgumentException('buildings must be a JSON array.');
        }

        $commands = [];

        foreach ($rawCommands as $index => $rawCommand) {
            if (!is_array($rawCommand) || array_is_list($rawCommand)) {
                throw new InvalidArgumentException(sprintf('Building command %d must be a JSON object.', $index));
            }

            self::rejectUnknownKeys($rawCommand, ['key', 'enabled', 'priority', 'type', 'level', 'repair'], sprintf('building command %d', $index));

            if (!isset($rawCommand['key']) || !is_string($rawCommand['key'])) {
                throw new InvalidArgumentException(sprintf('Building command %d requires a string key.', $index));
            }

            $enabled = $rawCommand['enabled'] ?? null;

            if ($enabled !== null && !is_bool($enabled)) {
                throw new InvalidArgumentException(sprintf('Building command %d enabled must be a boolean.', $index));
            }

            $priority = $rawCommand['priority'] ?? null;

            if ($priority !== null && !is_int($priority)) {
                throw new InvalidArgumentException(sprintf('Building command %d priority must be an integer.', $index));
            }

            $constructionType = null;

            if (array_key_exists('type', $rawCommand)) {
                if (!is_string($rawCommand['type']) || ($constructionType = BuildingType::tryFrom($rawCommand['type'])) === null || !$constructionType->hasImplementedRecipe()) {
                    throw new InvalidArgumentException(sprintf('Building command %d type must be a supported building type.', $index));
                }
            }

            $level = $rawCommand['level'] ?? 1;

            if (!is_int($level)) {
                throw new InvalidArgumentException(sprintf('Building command %d level must be an integer.', $index));
            }

            $repair = array_key_exists('repair', $rawCommand) ? $rawCommand['repair'] : false;

            if (!is_bool($repair)) {
                throw new InvalidArgumentException(sprintf('Building command %d repair must be a boolean.', $index));
            }

            $commands[] = new TurnBuildingCommand($rawCommand['key'], $enabled, $priority, $constructionType, $level, $repair);
        }

        return new TurnPlan($data['food_to_canteen'], $commands);
    }

    /** @param array<string, mixed> $data
     *  @param list<string> $allowedKeys
     */
    private static function rejectUnknownKeys(array $data, array $allowedKeys, string $label): void
    {
        $unknownKeys = array_diff(array_keys($data), $allowedKeys);

        if ($unknownKeys !== []) {
            throw new InvalidArgumentException(sprintf('%s contains unsupported fields: %s.', $label, implode(', ', $unknownKeys)));
        }
    }
}
