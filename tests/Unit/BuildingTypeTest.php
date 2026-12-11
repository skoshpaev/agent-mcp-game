<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use PHPUnit\Framework\TestCase;

final class BuildingTypeTest extends TestCase
{
    public function testPlanetbaseCatalogueContainsTheRequestedTwentyEightTypes(): void
    {
        $values = array_map(static fn (BuildingType $type): string => $type->value, BuildingType::planetbaseTypes());

        self::assertSame([
            'airlock',
            'connection',
            'oxygen_generator',
            'canteen',
            'bio_dome',
            'dorm',
            'cabin',
            'sick_bay',
            'storage',
            'processing_plant',
            'factory',
            'lab',
            'control_center',
            'robotics_facility',
            'bar',
            'multi_dome',
            'solar_panel',
            'wind_turbine',
            'power_collector',
            'water_extractor',
            'water_tank',
            'mine',
            'landing_pad',
            'starport',
            'radio_antenna',
            'telescope',
            'anti_meteor_laser',
            'lightning_rod',
        ], $values);
    }
}
