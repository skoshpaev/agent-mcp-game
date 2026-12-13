<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;
use App\Enum\ColonistProfession;

final class BuildingStaffingBook
{
    /** @var array<string, list<list<ColonistProfession>>> */
    private const array REQUIREMENTS = [
        'oxygen_generator' => [[ColonistProfession::ENGINEER]],
        'canteen' => [[ColonistProfession::WORKER]],
        'bio_dome' => [[ColonistProfession::BIOLOGIST]],
        'sick_bay' => [[ColonistProfession::MEDIC]],
        'processing_plant' => [[ColonistProfession::WORKER]],
        'factory' => [[ColonistProfession::ENGINEER]],
        'lab' => [[ColonistProfession::BIOLOGIST]],
        'control_center' => [[ColonistProfession::ENGINEER]],
        'bar' => [[ColonistProfession::WORKER]],
        'multi_dome' => [[ColonistProfession::WORKER]],
        'water_extractor' => [[ColonistProfession::WORKER]],
        'mine' => [[ColonistProfession::WORKER]],
        'landing_pad' => [[ColonistProfession::WORKER]],
        'radio_antenna' => [[ColonistProfession::ENGINEER]],
        'anti_meteor_laser' => [[ColonistProfession::GUARD]],
    ];

    /**
     * @param list<BuildingState> $buildings
     * @param list<ColonistState> $colonists
     */
    public function assign(array $buildings, array $colonists): BuildingStaffingOutcome
    {
        usort($buildings, static fn (BuildingState $left, BuildingState $right): int =>
            $left->priority <=> $right->priority ?: strcmp($left->key, $right->key));
        usort($colonists, static fn (ColonistState $left, ColonistState $right): int => strcmp($left->key, $right->key));
        $availableColonists = [];

        foreach ($colonists as $colonist) {
            if ($colonist->health < GameBalance::MINIMUM_HEALTH_FOR_WORK
                || $colonist->psychologicalCondition < GameBalance::MINIMUM_PSYCHOLOGICAL_CONDITION_FOR_WORK) {
                continue;
            }

            $availableColonists[$colonist->key] = $colonist;
        }

        $staffedLevels = [];
        $assignments = [];
        $productivityPoints = [];
        $unstaffedBuildingKeys = [];

        foreach ($buildings as $building) {
            if (!$building->enabled || $building->condition === 0) {
                $staffedLevels[$building->key] = 0;
                $assignments[$building->key] = [];
                $productivityPoints[$building->key] = 0;

                continue;
            }

            $requirements = self::REQUIREMENTS[$building->type->value] ?? [];
            $assigned = [];
            $staffedLevel = $requirements === [] ? $building->level : 0;
            $buildingProductivityPoints = $requirements === [] ? $building->level * 100 : 0;

            for ($level = 0; $level < $building->level && $requirements !== []; ++$level) {
                $eligibleProfessions = $requirements[$level % count($requirements)];
                $colonistKey = null;

                foreach ($availableColonists as $candidateKey => $candidate) {
                    if (in_array($candidate->profession, $eligibleProfessions, true)) {
                        $colonistKey = $candidateKey;
                        break;
                    }
                }

                if ($colonistKey === null) {
                    break;
                }

                $assigned[] = $colonistKey;
                $buildingProductivityPoints += $availableColonists[$colonistKey]->health;
                unset($availableColonists[$colonistKey]);
                ++$staffedLevel;
            }

            $staffedLevels[$building->key] = $staffedLevel;
            $assignments[$building->key] = $assigned;
            $productivityPoints[$building->key] = $buildingProductivityPoints;

            if ($staffedLevel < $building->level) {
                $unstaffedBuildingKeys[] = $building->key;
            }
        }

        ksort($staffedLevels, SORT_STRING);
        ksort($assignments, SORT_STRING);
        ksort($productivityPoints, SORT_STRING);
        sort($unstaffedBuildingKeys, SORT_STRING);

        return new BuildingStaffingOutcome($staffedLevels, $assignments, $productivityPoints, $unstaffedBuildingKeys);
    }
}
