<?php

declare(strict_types=1);

namespace App\Application\Scenario;

use App\Application\Query\ColonyReadService;
use App\Application\Turn\AdvanceTurn;
use App\Simulation\GameBalance;
use App\Simulation\TurnPlan;
use InvalidArgumentException;

final class ScenarioReplayService
{
    public function __construct(
        private readonly ScenarioCatalog $catalog,
        private readonly ScenarioSeeder $seeder,
        private readonly AdvanceTurn $advanceTurn,
        private readonly ColonyReadService $reader,
        private readonly ScenarioEvaluator $evaluator,
    ) {
    }

    /** @return array<string, mixed> */
    public function replay(string $scenarioKey, string $runKey, int $turns): array
    {
        if ($turns < 1 || $turns > 24) {
            throw new InvalidArgumentException('Replay turns must be between 1 and 24.');
        }

        $scenario = $this->catalog->get($scenarioKey);
        $seed = $this->seeder->seed($scenarioKey, $runKey);
        $turnResults = [];
        $plan = new TurnPlan($scenario->population * GameBalance::FOOD_POINTS_PER_COLONIST_PER_TURN);

        for ($turn = 1; $turn <= $turns; ++$turn) {
            $turnResults[] = $this->advanceTurn->advance(
                $seed->worldKey,
                $seed->colonyKey,
                $turn - 1,
                sprintf('scenario-%s-%s-turn-%d', $scenarioKey, $runKey, $turn),
                $plan,
            )->toArray();
        }

        return [
            'scenario' => [
                'key' => $scenario->key,
                'name' => $scenario->name,
                'objective' => $scenario->objective,
            ],
            'seeded' => $seed->created,
            'world_key' => $seed->worldKey,
            'colony_key' => $seed->colonyKey,
            'target_tick' => $turns,
            'turns' => $turnResults,
            'state' => $this->reader->state($seed->worldKey, $seed->colonyKey),
            'evaluation' => $this->evaluator->evaluate($seed->worldKey, $seed->colonyKey),
        ];
    }
}
