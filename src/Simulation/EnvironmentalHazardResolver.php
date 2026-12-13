<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ResourceType;

final class EnvironmentalHazardResolver
{
    public const int LIGHTNING_ENERGY_PER_ROD_LEVEL = 100;

    public function __construct(private readonly WeatherSchedule $schedule = new WeatherSchedule())
    {
    }

    /**
     * @param list<BuildingState> $buildings
     * @param list<string> $poweredBuildingKeys
     */
    public function resolve(
        int $tick,
        array $buildings,
        array $poweredBuildingKeys,
        ?MissionSettings $settings = null,
        string $worldKey = 'simulation',
    ): EnvironmentalHazardOutcome {
        $powered = array_fill_keys($poweredBuildingKeys, true);
        $events = [];
        $disabledBuildingKeys = [];

        if ($this->schedule->startsStorm($tick, $settings, $worldKey)) {
            $events[] = new SimulationEvent(SimulationEventType::STORM_STARTED, SimulationSeverity::WARNING, 0);
        } elseif ($this->schedule->endsStorm($tick, $settings, $worldKey)) {
            $events[] = new SimulationEvent(SimulationEventType::STORM_ENDED, SimulationSeverity::INFO, 0);
        }

        $lightningEnergy = 0;

        if ($this->schedule->hasLightningStrike($tick, $settings, $worldKey)) {
            $rodLevels = 0;
            $collectorTransferLimit = 0;

            foreach ($buildings as $building) {
                if (!isset($powered[$building->key])) {
                    continue;
                }

                if ($building->type === BuildingType::LIGHTNING_ROD) {
                    $rodLevels += intdiv($building->level * $building->condition, 100);
                } elseif ($building->type === BuildingType::POWER_COLLECTOR) {
                    $collectorTransferLimit += intdiv($building->level * $building->condition * 100, 100);
                }
            }

            if ($rodLevels > 0) {
                $lightningEnergy = min($rodLevels * self::LIGHTNING_ENERGY_PER_ROD_LEVEL, $collectorTransferLimit);
                $events[] = new SimulationEvent(
                    SimulationEventType::LIGHTNING_STRIKE,
                    SimulationSeverity::INFO,
                    $lightningEnergy,
                    ResourceType::ENERGY,
                    buildingKey: null,
                );
            } else {
                $target = $this->selectExteriorTarget($buildings, $tick);

                if ($target !== null) {
                    $disabledBuildingKeys[] = $target->key;
                }

                $events[] = new SimulationEvent(
                    SimulationEventType::LIGHTNING_STRIKE,
                    SimulationSeverity::WARNING,
                    0,
                    buildingKey: $target?->key,
                );
            }
        }

        if ($this->schedule->hasMeteoriteStrike($tick, $settings, $worldKey)) {
            $hasPoweredControlCenter = false;
            $hasPoweredLaser = false;

            foreach ($buildings as $building) {
                if (!isset($powered[$building->key])) {
                    continue;
                }

                $hasPoweredControlCenter = $hasPoweredControlCenter || $building->type === BuildingType::CONTROL_CENTER;
                $hasPoweredLaser = $hasPoweredLaser || $building->type === BuildingType::ANTI_METEOR_LASER;
            }

            if ($hasPoweredControlCenter && $hasPoweredLaser) {
                $events[] = new SimulationEvent(SimulationEventType::METEORITE_INTERCEPTED, SimulationSeverity::INFO, 0);
            } else {
                $target = $this->selectExteriorTarget($buildings, $tick);

                if ($target !== null) {
                    $disabledBuildingKeys[] = $target->key;
                }

                $events[] = new SimulationEvent(
                    SimulationEventType::METEORITE_STRIKE,
                    SimulationSeverity::CRITICAL,
                    0,
                    buildingKey: $target?->key,
                );
            }
        }

        sort($disabledBuildingKeys, SORT_STRING);

        return new EnvironmentalHazardOutcome($lightningEnergy, array_values(array_unique($disabledBuildingKeys)), $events);
    }

    /** @param list<BuildingState> $buildings */
    private function selectExteriorTarget(array $buildings, int $tick): ?BuildingState
    {
        $eligible = array_values(array_filter(
            $buildings,
            static fn (BuildingState $building): bool => $building->type->isExterior() && $building->enabled && $building->condition > 0,
        ));
        usort($eligible, static fn (BuildingState $left, BuildingState $right): int => strcmp($left->key, $right->key));

        if ($eligible === []) {
            return null;
        }

        return $eligible[$tick % count($eligible)];
    }
}
