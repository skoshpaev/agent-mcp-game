<?php

declare(strict_types=1);

namespace App\Simulation;

final class SolarPanelOutput
{
    private const int BASE_OUTPUT_PER_LEVEL = 120;
    private const int REFERENCE_DISTANCE_MILLI_AU = 1000;

    public function perLevel(int $tick, int $starDistanceMilliAu, int $baseOutputPerLevel = self::BASE_OUTPUT_PER_LEVEL): int
    {
        $hour = $tick % 24;

        if ($hour < 6 || $hour >= 18) {
            return 0;
        }

        return intdiv(
            $baseOutputPerLevel * self::REFERENCE_DISTANCE_MILLI_AU ** 2,
            $starDistanceMilliAu ** 2,
        );
    }
}
