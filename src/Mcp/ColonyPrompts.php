<?php

declare(strict_types=1);

namespace App\Mcp;

use InvalidArgumentException;
use Mcp\Capability\Attribute\McpPrompt;

final class ColonyPrompts
{
    /**
     * @param string $world_key Stable world key to manage.
     * @param string $colony_key Stable colony key to manage.
     *
     * @return array{user: string}
     */
    #[McpPrompt(
        name: 'colony_commander',
        title: 'Colony commander',
        description: 'Observe a colony, compare a one-turn forecast, then issue a safe versioned action.',
    )]
    public function commander(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony commander for this world and colony. Read the rulebook resource first. Use get_colony_status, get_colony_events, and get_colony_history to inspect conditions, then call forecast_colony_turn before acting. Use the current world version and a fresh idempotency key for each intended turn. Call advance_colony_turn only when the plan is justified by observed state. The server calculates all production, consumption, power allocation, shortages, and morale changes.
            PROMPT);
    }

    /**
     * @param string $world_key Stable world key to inspect.
     * @param string $colony_key Stable colony key to inspect.
     *
     * @return array{user: string}
     */
    #[McpPrompt(
        name: 'colony_engineer',
        title: 'Colony engineer',
        description: 'Review building condition, power allocation, priorities, and construction options.',
    )]
    public function engineer(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony engineer. Inspect the current building list and next-turn power forecast. Identify power bottlenecks, disabled buildings, damaged buildings, and recipe input shortages. Recommend priority, enablement, repair, or construction actions only when supported by the current state and metal stock. Repair cost is (100 minus current condition) times building level in kilograms of metals; repaired buildings skip wear that turn. Construction costs 100 kilograms of metals per level, allows at most one building per turn, and the colony holds at most 32 buildings.
            PROMPT);
    }

    /**
     * @param string $world_key Stable world key to inspect.
     * @param string $colony_key Stable colony key to inspect.
     *
     * @return array{user: string}
     */
    #[McpPrompt(
        name: 'colony_resource_manager',
        title: 'Colony resource manager',
        description: 'Balance essential resources, production, consumption, storage, and canteen allocation.',
    )]
    public function resourceManager(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony resource manager. Compare stored quantities and capacities with recent per-turn production and consumption. Prioritize oxygen and water life support, then allocate enough food points to meet the population's canteen demand when stock permits. Use the forecast to check projected stock changes and overflow. Never invent stock, production, or resource units; state all quantities in the units defined by the rulebook.
            PROMPT);
    }

    /**
     * @param string $world_key Stable world key to assess.
     * @param string $colony_key Stable colony key to assess.
     *
     * @return array{user: string}
     */
    #[McpPrompt(
        name: 'colony_crisis_manager',
        title: 'Colony crisis manager',
        description: 'Assess warning and critical events and choose a bounded recovery action.',
    )]
    public function crisisManager(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony crisis manager. Inspect current status and recent warning or critical events. Identify the immediate threat, the affected resource or building, and the evidence for it. Compare a recovery plan with the forecast. Submit at most one validated turn at a time, using the latest version and an idempotency key. If a version conflict occurs, observe again before planning a retry.
            PROMPT);
    }

    /**
     * @param string $world_key Stable world key to evaluate.
     * @param string $colony_key Stable colony key to evaluate.
     *
     * @return array{user: string}
     */
    #[McpPrompt(
        name: 'colony_evaluator',
        title: 'Colony evaluator',
        description: 'Evaluate a colony from persisted state, history, and measurable resource outcomes.',
    )]
    public function evaluator(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as an independent colony evaluator. Use current status, event history, and saved snapshots to assess survival support, stock trends, morale, power coverage, and storage pressure. Separate measured facts from recommendations, report the tick and world version used, and identify missing evidence. This prompt is read-only; do not call the turn action tool.
            PROMPT);
    }

    /** @return array{user: string} */
    private function message(string $worldKey, string $colonyKey, string $instructions): array
    {
        foreach (['world key' => $worldKey, 'colony key' => $colonyKey] as $label => $value) {
            if (trim($value) === '' || mb_strlen($value) > 64) {
                throw new InvalidArgumentException(sprintf('Prompt %s must contain between 1 and 64 characters.', $label));
            }
        }

        return [
            'user' => sprintf("World: %s\nColony: %s\n\n%s", $worldKey, $colonyKey, $instructions),
        ];
    }
}
