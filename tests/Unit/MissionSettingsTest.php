<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Simulation\MissionSettings;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MissionSettingsTest extends TestCase
{
    public function testDefaultsDescribeCurrentBuildingAndWeatherBalance(): void
    {
        $settings = MissionSettings::defaults()->toArray();

        self::assertArrayNotHasKey('food', $settings['recipes']['greenhouse']['outputs']);
        self::assertSame(100, $settings['recipes']['greenhouse']['outputs']['medicinal_plants']);
        self::assertSame(20_000, $settings['recipes']['bio_dome']['outputs']['vegetables']);
        self::assertSame(20_000, $settings['recipes']['bio_dome']['outputs']['grain']);
        self::assertSame(4000, $settings['recipes']['lab']['outputs']['artificial_meat']);
        self::assertSame(100, $settings['weather']['storm_probability_percent']);
        self::assertSame(100, $settings['weather']['meteorite_probability_percent']);
        self::assertSame(1, $settings['building_condition_loss_per_turn']);
    }

    public function testBuildingConditionLossCanBeConfiguredWithinBounds(): void
    {
        $settings = MissionSettings::fromArray(['building_condition_loss_per_turn' => 8])->toArray();

        self::assertSame(8, $settings['building_condition_loss_per_turn']);
    }

    public function testItRejectsOutOfRangeBuildingConditionLoss(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MissionSettings::fromArray(['building_condition_loss_per_turn' => 101]);
    }

    public function testItAcceptsProductionAndWeatherOverrides(): void
    {
        $settings = MissionSettings::fromArray([
            'recipes' => [
                'greenhouse' => [
                    'outputs' => ['medicinal_plants' => 50],
                ],
            ],
            'weather' => [
                'storm_probability_percent' => 20,
                'meteorite_probability_percent' => 5,
            ],
        ])->toArray();

        self::assertSame(50, $settings['recipes']['greenhouse']['outputs']['medicinal_plants']);
        self::assertSame(20, $settings['weather']['storm_probability_percent']);
        self::assertSame(5, $settings['weather']['meteorite_probability_percent']);
        self::assertSame(15, $settings['recipes']['oxygen_generator']['energy_per_level']);
    }

    public function testItRejectsUnknownRecipeParameters(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MissionSettings::fromArray(['recipes' => ['greenhouse' => ['outputs' => ['credits' => 1]]]]);
    }

    public function testItRejectsOutOfRangeProbabilities(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MissionSettings::fromArray(['weather' => ['storm_probability_percent' => 101]]);
    }

    public function testStormMustFitInsideItsPeriod(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MissionSettings::fromArray(['weather' => [
            'storm_period_hours' => 10,
            'storm_start_hour' => 7,
            'storm_duration_hours' => 4,
        ]]);
    }
}
