<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use App\Enum\ColonistProfession;
use App\Simulation\ColonistServiceResolver;
use App\Simulation\ColonistState;
use PHPUnit\Framework\TestCase;

final class ColonistServiceResolverTest extends TestCase
{
    public function testPoweredServicesRestoreHealthAndPsychologicalCondition(): void
    {
        $outcome = (new ColonistServiceResolver())->resolve(
            [
                new ColonistState('injured-alpha', ColonistProfession::WORKER, 50, 40),
                new ColonistState('injured-beta', ColonistProfession::WORKER, 80, 60),
            ],
            [
                BuildingType::CANTEEN->value => 1,
                BuildingType::BAR->value => 1,
                BuildingType::MULTI_DOME->value => 1,
                BuildingType::SICK_BAY->value => 1,
            ],
            1,
        );

        self::assertSame(1, $outcome->medicalKitsConsumed);
        self::assertSame(2, $outcome->population);
        self::assertSame(61, $outcome->colonists[0]->health);
        self::assertSame(81, $outcome->colonists[1]->health);
        self::assertSame(48, $outcome->colonists[0]->psychologicalCondition);
        self::assertSame(68, $outcome->colonists[1]->psychologicalCondition);
        self::assertSame(58, $outcome->morale);
    }

    public function testSickBayDoesNotUseMedicalKitsProducedDuringTheSameTurn(): void
    {
        $outcome = (new ColonistServiceResolver())->resolve(
            [new ColonistState('injured-alpha', ColonistProfession::WORKER, 50, 40)],
            [BuildingType::SICK_BAY->value => 1],
            0,
        );

        self::assertSame(0, $outcome->medicalKitsConsumed);
        self::assertSame(50, $outcome->colonists[0]->health);
    }
}
