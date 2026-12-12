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
        description: 'Observe the colony and use only currently exposed, versioned management actions.',
    )]
    public function commander(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony commander for this world and colony. Read the rulebook resource and get_colony_status first. Inspect colonist health and psychological status, stocks, buildings, and recent events before recommending an action. Use the current world version and a fresh idempotency key for each intended turn. Inspect current forecast and action schemas before using them. The server calculates authoritative game effects.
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
        description: 'Review available building types, condition, power, and affordable actions.',
    )]
    public function engineer(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony engineer. Inspect the current building list and resource stocks. Identify power bottlenecks, disabled or damaged buildings, and visible input shortages. Recommend operation changes, repairs, or construction only for building types and actions present in the current MCP schema. Do not invent resource requirements, assume unsupported buildings, or request visual placement coordinates.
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
        description: 'Assess essential stocks, production, consumption, and shortages from observed state.',
    )]
    public function resourceManager(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony resource manager. Compare observed stocks, capacities, production, and consumption. Prioritize life-support risks and explain any shortage from measured values. Use only allocation fields currently required by the advertised MCP schema; do not assume a food-transfer action exists in the target rules. Never invent stock, production, or resource units.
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
        description: 'Assess events and colonist condition, then recommend a supported recovery action.',
    )]
    public function crisisManager(string $world_key, string $colony_key): array
    {
        return $this->message($world_key, $colony_key, <<<'PROMPT'
            Act as the colony crisis manager. Inspect current status, individual colonist condition, and recent warning or critical events. Identify the immediate threat, affected people or building, and supporting evidence. Compare a recovery plan with the forecast when its current schema supports the plan. Submit at most one validated turn at a time, using the latest version and an idempotency key. If an action is not exposed, report it as unavailable.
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
            Act as an independent colony evaluator. Use current status, individual colonist condition, event history, and saved snapshots to assess survival support and measured trends. Separate observed facts from target rules that are not yet implemented, report the tick and world version used, and identify missing evidence. This prompt is read-only; do not call the turn action tool.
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

        $toolBoundary = 'Use only actions exposed by the current MCP schemas. The rulebook describes the target rules, so report any unexposed action or building as unavailable instead of guessing. The base has no visual placement coordinates.';

        return [
            'user' => sprintf("World: %s\nColony: %s\n\n%s\n\n%s", $worldKey, $colonyKey, $instructions, $toolBoundary),
        ];
    }
}
