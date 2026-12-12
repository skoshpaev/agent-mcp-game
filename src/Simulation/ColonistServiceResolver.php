<?php

declare(strict_types=1);

namespace App\Simulation;

use App\Enum\BuildingType;

final class ColonistServiceResolver
{
    /**
     * @param list<ColonistState> $colonists
     * @param array<string, int> $activeLevels
     */
    public function resolve(array $colonists, array $activeLevels, int $availableMedicalKits): ColonistServiceOutcome
    {
        $psychologicalRecovery = ($activeLevels[BuildingType::CANTEEN->value] ?? 0) * GameBalance::CANTEEN_PSYCHOLOGICAL_RECOVERY_PER_TURN
            + ($activeLevels[BuildingType::DORM->value] ?? 0) * GameBalance::DORM_PSYCHOLOGICAL_RECOVERY_PER_TURN
            + ($activeLevels[BuildingType::CABIN->value] ?? 0) * GameBalance::CABIN_PSYCHOLOGICAL_RECOVERY_PER_TURN
            + ($activeLevels[BuildingType::BAR->value] ?? 0) * GameBalance::BAR_PSYCHOLOGICAL_RECOVERY_PER_TURN
            + ($activeLevels[BuildingType::MULTI_DOME->value] ?? 0) * GameBalance::MULTI_DOME_PSYCHOLOGICAL_RECOVERY_PER_TURN;
        $multiDomeHealthRecovery = ($activeLevels[BuildingType::MULTI_DOME->value] ?? 0) * GameBalance::MULTI_DOME_HEALTH_RECOVERY_PER_TURN;
        $sickBayCapacity = $activeLevels[BuildingType::SICK_BAY->value] ?? 0;
        $treatedColonists = [];
        $availableTargets = array_filter($colonists, static fn (ColonistState $colonist): bool => $colonist->health > 0 && $colonist->health < 100);
        usort($availableTargets, static fn (ColonistState $left, ColonistState $right): int =>
            $left->health <=> $right->health ?: strcmp($left->key, $right->key));
        $treatmentCount = min($sickBayCapacity, $availableMedicalKits, count($availableTargets));

        for ($index = 0; $index < $treatmentCount; ++$index) {
            $treatedColonists[$availableTargets[$index]->key] = true;
        }

        $result = [];

        foreach ($colonists as $colonist) {
            if ($colonist->health === 0) {
                $result[] = $colonist;

                continue;
            }

            $health = min(100, $colonist->health + $multiDomeHealthRecovery);

            if (isset($treatedColonists[$colonist->key])) {
                $health = min(100, $health + GameBalance::SICK_BAY_HEALTH_PER_MEDICAL_KIT);
            }

            $result[] = new ColonistState(
                $colonist->key,
                $colonist->profession,
                $health,
                min(100, $colonist->psychologicalCondition + $psychologicalRecovery),
            );
        }

        $livingColonists = array_filter($result, static fn (ColonistState $colonist): bool => $colonist->health > 0);
        $population = count($livingColonists);
        $morale = $population === 0
            ? 0
            : intdiv(array_sum(array_map(static fn (ColonistState $colonist): int => $colonist->psychologicalCondition, $livingColonists)), $population);

        return new ColonistServiceOutcome($result, $treatmentCount, $population, $morale);
    }
}
