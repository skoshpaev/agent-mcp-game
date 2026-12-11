<?php

declare(strict_types=1);

namespace App\Application\Scenario;

use App\Application\Query\ColonyForecastService;
use App\Application\Query\ColonyReadService;
use App\Simulation\GameBalance;

final class ScenarioEvaluator
{
    public function __construct(
        private readonly ColonyReadService $reader,
        private readonly ColonyForecastService $forecasts,
    ) {
    }

    /** @return array<string, mixed> */
    public function evaluate(string $worldKey, string $colonyKey): array
    {
        $state = $this->reader->state($worldKey, $colonyKey);
        $foodDemand = $state['colony']['population'] * GameBalance::FOOD_POINTS_PER_COLONIST_PER_TURN;
        $foodAllocation = min($foodDemand, $state['resources']['food']['quantity']);
        $forecast = $this->forecasts->nextTurn($worldKey, $colonyKey, $foodAllocation)['forecast'];
        $events = [];

        foreach ($forecast['events'] as $event) {
            $events[$event['type']] = $event['amount'];
        }

        $criteria = [
            [
                'name' => 'oxygen demand met',
                'passed' => !isset($events['oxygen_shortage']),
                'detail' => isset($events['oxygen_shortage']) ? sprintf('%d oxygen units short', $events['oxygen_shortage']) : 'forecast covers population demand',
            ],
            [
                'name' => 'water demand met',
                'passed' => !isset($events['water_shortage']),
                'detail' => isset($events['water_shortage']) ? sprintf('%d liters short', $events['water_shortage']) : 'forecast covers population demand',
            ],
            [
                'name' => 'food demand met',
                'passed' => !isset($events['food_shortage']),
                'detail' => isset($events['food_shortage']) ? sprintf('%d food points short', $events['food_shortage']) : 'forecast covers population demand',
            ],
            [
                'name' => 'power demand met',
                'passed' => !isset($events['power_shortage']),
                'detail' => isset($events['power_shortage']) ? sprintf('%d energy units unmet', $events['power_shortage']) : 'forecast supplies all enabled loads',
            ],
            [
                'name' => 'morale at least 50',
                'passed' => $forecast['morale'] >= 50,
                'detail' => sprintf('forecast morale %d', $forecast['morale']),
            ],
        ];

        return [
            'world' => $state['world'],
            'colony' => $state['colony'],
            'forecast_tick' => $forecast['tick'],
            'passed' => count(array_filter($criteria, static fn (array $criterion): bool => !$criterion['passed'])) === 0,
            'criteria' => $criteria,
            'forecast' => $forecast,
        ];
    }
}
