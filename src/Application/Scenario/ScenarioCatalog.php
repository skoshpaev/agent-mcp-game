<?php

declare(strict_types=1);

namespace App\Application\Scenario;

use App\Enum\ResourceType;
use App\Simulation\GameBalance;
use InvalidArgumentException;

final class ScenarioCatalog
{
    private const int INITIAL_POPULATION = 12;
    private const int STARTING_FOOD_RUNWAY_TURNS = 72;

    /** @var array<string, ScenarioDefinition> */
    private array $scenarios;

    public function __construct()
    {
        $this->scenarios = [
            'peaceful-start' => new ScenarioDefinition(
                key: 'peaceful-start',
                name: 'Peaceful Start',
                briefing: 'Twelve colonists have just arrived with limited supplies and no built structures.',
                objective: 'Build life support and food production before supplies run out, then construct a Starport.',
                population: self::INITIAL_POPULATION,
                morale: 75,
                resourceQuantities: self::stocks(
                    1800,
                    3000,
                    self::startingFoodStock(self::INITIAL_POPULATION),
                    1000,
                    600,
                ),
                seedPrototypeBuildings: false,
            ),
            'energy-crisis' => new ScenarioDefinition(
                'energy-crisis',
                'Energy Crisis',
                'The battery is empty and a damaged solar array cannot power every active building.',
                'Restore enough power for life support without allowing a critical shortage.',
                12,
                55,
                self::stocks(1200, 3000, 8000, 0, 600),
                ['solar-array-alpha' => ['condition' => 40]],
                starDistanceMilliAu: 1500,
            ),
            'oxygen-shortage' => new ScenarioDefinition(
                'oxygen-shortage',
                'Oxygen Shortage',
                'The oxygen stock is empty and the oxygen generator is disabled.',
                'Restore oxygen production and prevent a critical oxygen shortage.',
                12,
                45,
                self::stocks(0, 3000, 8000, 1000, 600),
                ['oxygen-generator-alpha' => ['enabled' => false]],
            ),
            'solar-storm' => new ScenarioDefinition(
                'solar-storm',
                'Solar Storm',
                'A storm-damaged solar array provides only a fraction of its rated output.',
                'Maintain life support through the reduced solar output and depleted battery reserve.',
                12,
                50,
                self::stocks(1200, 3000, 8000, 0, 600),
                ['solar-array-alpha' => ['condition' => 20]],
            ),
            'infrastructure-breakdown' => new ScenarioDefinition(
                'infrastructure-breakdown',
                'Infrastructure Breakdown',
                'The oxygen generator and water extractor are inoperative and both life-support stocks are low.',
                'Restore oxygen and water supply before shortages reduce morale further.',
                12,
                35,
                self::stocks(6, 6, 3000, 1000, 1000),
                [
                    'oxygen-generator-alpha' => ['condition' => 0],
                    'water-extractor-alpha' => ['condition' => 0],
                ],
            ),
        ];
    }

    /** @return list<ScenarioDefinition> */
    public function all(): array
    {
        return array_values($this->scenarios);
    }

    public function get(string $key): ScenarioDefinition
    {
        return $this->scenarios[$key] ?? throw new InvalidArgumentException(sprintf('Unknown scenario "%s".', $key));
    }

    /** @return array<string, int> */
    private static function stocks(int $oxygen, int $water, int $food, int $energy, int $metals): array
    {
        return [
            ResourceType::OXYGEN->value => $oxygen,
            ResourceType::WATER->value => $water,
            ResourceType::FOOD->value => $food,
            ResourceType::ENERGY->value => $energy,
            ResourceType::METALS->value => $metals,
            ResourceType::VEGETABLES->value => 0,
            ResourceType::GRAIN->value => 0,
            ResourceType::ARTIFICIAL_MEAT->value => 0,
            ResourceType::STARCH->value => 0,
            ResourceType::IRON_ORE->value => 0,
            ResourceType::BIOPLASTIC->value => 0,
            ResourceType::SPARE_PARTS->value => 0,
            ResourceType::SEMICONDUCTORS->value => 0,
            ResourceType::WEAPONS->value => 0,
            ResourceType::MEDICINAL_PLANTS->value => 0,
            ResourceType::MEDICAL_KITS->value => 0,
            ResourceType::ROBOTS->value => 0,
        ];
    }

    private static function startingFoodStock(int $population): int
    {
        return $population * GameBalance::FOOD_POINTS_PER_COLONIST_PER_TURN * self::STARTING_FOOD_RUNWAY_TURNS;
    }
}
