<?php

declare(strict_types=1);

namespace App\Simulation;

use InvalidArgumentException;

final readonly class MissionSettings
{
    private const array DEFAULT_WEATHER = [
        'storm_probability_percent' => 100,
        'storm_period_hours' => WeatherSchedule::STORM_PERIOD_HOURS,
        'storm_start_hour' => WeatherSchedule::STORM_START_HOUR,
        'storm_duration_hours' => WeatherSchedule::STORM_DURATION_HOURS,
        'storm_wind_multiplier' => GameBalance::STORM_WIND_TURBINE_MULTIPLIER,
        'meteorite_probability_percent' => 100,
        'meteorite_period_hours' => WeatherSchedule::METEORITE_PERIOD_HOURS,
        'first_meteorite_hour' => WeatherSchedule::FIRST_METEORITE_HOUR,
    ];

    /**
     * @param array<string, array{energy_per_level: int, inputs: array<string, int>, outputs: array<string, int>, battery_transfer_per_level: int}> $recipes
     * @param array{storm_probability_percent: int, storm_period_hours: int, storm_start_hour: int, storm_duration_hours: int, storm_wind_multiplier: int, meteorite_probability_percent: int, meteorite_period_hours: int, first_meteorite_hour: int} $weather
     */
    private function __construct(
        public array $recipes,
        public array $weather,
        public int $buildingConditionLossPerTurn,
    ) {
    }

    public static function defaults(): self
    {
        return new self((new BuildingRecipeBook())->configuration(), self::DEFAULT_WEATHER, 1);
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        $defaults = self::defaults();
        self::assertKeys($values, ['recipes', 'weather', 'building_condition_loss_per_turn'], 'settings');

        $recipes = $defaults->recipes;

        if (isset($values['recipes'])) {
            if (!is_array($values['recipes'])) {
                throw new InvalidArgumentException('settings.recipes must be an object.');
            }

            self::assertKeys($values['recipes'], array_keys($recipes), 'settings.recipes');

            foreach ($values['recipes'] as $building => $recipe) {
                if (!is_array($recipe)) {
                    throw new InvalidArgumentException(sprintf('settings.recipes.%s must be an object.', $building));
                }

                self::assertKeys($recipe, ['energy_per_level', 'inputs', 'outputs', 'battery_transfer_per_level'], sprintf('settings.recipes.%s', $building));
                $defaultsForBuilding = $recipes[$building];

                foreach (['energy_per_level', 'battery_transfer_per_level'] as $field) {
                    if (array_key_exists($field, $recipe)) {
                        $recipes[$building][$field] = self::integer($recipe[$field], sprintf('settings.recipes.%s.%s', $building, $field), 0, 1_000_000);
                    }
                }

                foreach (['inputs', 'outputs'] as $flow) {
                    if (!array_key_exists($flow, $recipe)) {
                        continue;
                    }

                    if (!is_array($recipe[$flow])) {
                        throw new InvalidArgumentException(sprintf('settings.recipes.%s.%s must be an object.', $building, $flow));
                    }

                    self::assertKeys($recipe[$flow], array_keys($defaultsForBuilding[$flow]), sprintf('settings.recipes.%s.%s', $building, $flow));

                    foreach ($recipe[$flow] as $resource => $amount) {
                        $recipes[$building][$flow][$resource] = self::integer($amount, sprintf('settings.recipes.%s.%s.%s', $building, $flow, $resource), 0, 1_000_000);
                    }
                }
            }
        }

        $weather = $defaults->weather;

        if (isset($values['weather'])) {
            if (!is_array($values['weather'])) {
                throw new InvalidArgumentException('settings.weather must be an object.');
            }

            self::assertKeys($values['weather'], array_keys($weather), 'settings.weather');

            foreach ($values['weather'] as $key => $value) {
                $maximum = str_ends_with($key, '_probability_percent') ? 100 : 1_000_000;
                $minimum = str_ends_with($key, '_period_hours') || $key === 'storm_duration_hours' ? 1 : 0;
                $weather[$key] = self::integer($value, sprintf('settings.weather.%s', $key), $minimum, $maximum);
            }
        }

        if ($weather['storm_start_hour'] + $weather['storm_duration_hours'] > $weather['storm_period_hours']) {
            throw new InvalidArgumentException('Storm start hour plus duration must fit inside the storm period.');
        }

        if ($weather['storm_wind_multiplier'] < 1) {
            throw new InvalidArgumentException('Storm wind multiplier must be at least 1.');
        }

        $conditionLoss = array_key_exists('building_condition_loss_per_turn', $values)
            ? self::integer($values['building_condition_loss_per_turn'], 'settings.building_condition_loss_per_turn', 0, 100)
            : $defaults->buildingConditionLossPerTurn;

        return new self($recipes, $weather, $conditionLoss);
    }

    /** @return array{recipes: array<string, array{energy_per_level: int, inputs: array<string, int>, outputs: array<string, int>, battery_transfer_per_level: int}>, weather: array<string, int>, building_condition_loss_per_turn: int} */
    public function toArray(): array
    {
        return [
            'recipes' => $this->recipes,
            'weather' => $this->weather,
            'building_condition_loss_per_turn' => $this->buildingConditionLossPerTurn,
        ];
    }

    private static function integer(mixed $value, string $field, int $minimum, int $maximum): int
    {
        if (!is_int($value) || $value < $minimum || $value > $maximum) {
            throw new InvalidArgumentException(sprintf('%s must be an integer between %d and %d.', $field, $minimum, $maximum));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $values
     * @param list<string> $allowed
     */
    private static function assertKeys(array $values, array $allowed, string $field): void
    {
        $unknown = array_diff(array_keys($values), $allowed);

        if ($unknown !== []) {
            throw new InvalidArgumentException(sprintf('%s contains unsupported fields: %s.', $field, implode(', ', $unknown)));
        }
    }
}
