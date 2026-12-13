<?php

declare(strict_types=1);

namespace App\Simulation;

final class ColonistSurvivalResolver
{
    public function resolve(ColonySimulationState $state, int $oxygenServed, int $waterServed, int $foodServed, int $foodDiversityBonus = 0): ColonistSurvivalResult
    {
        $colonists = $state->colonists();
        $count = count($colonists);
        $oxygenByColonist = $this->allocate($oxygenServed, $count, GameBalance::OXYGEN_UNITS_PER_COLONIST_PER_TURN, $state->tick);
        $waterByColonist = $this->allocate($waterServed, $count, GameBalance::WATER_DECILITERS_PER_COLONIST_PER_TURN, $state->tick);
        $foodByColonist = $this->allocate($foodServed, $count, GameBalance::FOOD_POINTS_PER_COLONIST_PER_TURN, $state->tick);
        $nextStates = [];
        $deaths = 0;

        foreach ($colonists as $index => $colonist) {
            $oxygenMissing = $oxygenByColonist[$index] === 0;
            $waterMissing = $waterByColonist[$index] === 0;
            $foodDeficit = GameBalance::FOOD_POINTS_PER_COLONIST_PER_TURN - $foodByColonist[$index];
            $healthLoss = ($oxygenMissing ? GameBalance::OXYGEN_SHORTAGE_HEALTH_DAMAGE : 0)
                + ($waterMissing ? GameBalance::WATER_SHORTAGE_HEALTH_DAMAGE : 0)
                + intdiv($foodDeficit + GameBalance::FOOD_HEALTH_DAMAGE_PER_MISSING_POINT_DIVISOR - 1, GameBalance::FOOD_HEALTH_DAMAGE_PER_MISSING_POINT_DIVISOR);
            $psychologicalLoss = ($oxygenMissing ? GameBalance::OXYGEN_SHORTAGE_PSYCHOLOGICAL_DAMAGE : 0)
                + ($waterMissing ? GameBalance::WATER_SHORTAGE_PSYCHOLOGICAL_DAMAGE : 0)
                + ($foodDeficit > 0 ? GameBalance::FOOD_SHORTAGE_PSYCHOLOGICAL_DAMAGE : 0);
            $psychologicalCondition = $healthLoss === 0
                ? min(100, $colonist->psychologicalCondition + GameBalance::PSYCHOLOGICAL_RECOVERY_PER_TURN + $foodDiversityBonus)
                : max(0, $colonist->psychologicalCondition - $psychologicalLoss);
            $health = max(0, $colonist->health - $healthLoss);
            $deaths += $health === 0 ? 1 : 0;
            $nextStates[] = new ColonistState(
                $colonist->key,
                $colonist->profession,
                $health,
                $psychologicalCondition,
            );
        }

        $livingColonists = array_filter($nextStates, static fn (ColonistState $colonist): bool => $colonist->health > 0);
        $population = count($livingColonists);
        $morale = $population === 0
            ? 0
            : intdiv(array_sum(array_map(static fn (ColonistState $colonist): int => $colonist->psychologicalCondition, $livingColonists)), $population);

        return new ColonistSurvivalResult($nextStates, $population, $morale, $deaths);
    }

    /** @return list<int> */
    private function allocate(int $available, int $count, int $needPerColonist, int $tick): array
    {
        if ($count === 0) {
            return [];
        }

        $allocations = array_fill(0, $count, min($needPerColonist, intdiv($available, $count)));
        $remaining = $available - array_sum($allocations);
        $start = $tick % $count;

        for ($offset = 0; $remaining > 0 && $offset < $count; ++$offset) {
            $index = ($start + $offset) % $count;

            if ($allocations[$index] < $needPerColonist) {
                ++$allocations[$index];
                --$remaining;
            }
        }

        return $allocations;
    }
}
