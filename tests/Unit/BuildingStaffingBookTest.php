<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use App\Enum\ColonistProfession;
use App\Simulation\BuildingStaffingBook;
use App\Simulation\BuildingState;
use App\Simulation\ColonistState;
use PHPUnit\Framework\TestCase;

final class BuildingStaffingBookTest extends TestCase
{
    public function testBuildingsReceiveOnlyQualifiedDistinctColonistsInPriorityOrder(): void
    {
        $book = new BuildingStaffingBook();
        $assignments = $book->assign(
            [
                new BuildingState('generator-alpha', BuildingType::OXYGEN_GENERATOR, true, 100, 1, 2),
                new BuildingState('canteen-alpha', BuildingType::CANTEEN, true, 100, 2, 1),
                new BuildingState('mine-alpha', BuildingType::MINE, true, 100, 3, 1),
            ],
            [
                new ColonistState('engineer-alpha', ColonistProfession::ENGINEER, 100, 75),
                new ColonistState('worker-alpha', ColonistProfession::WORKER, 100, 75),
            ],
        );

        self::assertSame(1, $assignments->staffedLevels['generator-alpha']);
        self::assertSame(1, $assignments->staffedLevels['canteen-alpha']);
        self::assertSame(0, $assignments->staffedLevels['mine-alpha']);
        self::assertSame(['engineer-alpha'], $assignments->assignments['generator-alpha']);
        self::assertSame(['worker-alpha'], $assignments->assignments['canteen-alpha']);
        self::assertSame([], $assignments->assignments['mine-alpha']);
        self::assertSame(['generator-alpha', 'mine-alpha'], $assignments->unstaffedBuildingKeys);
    }

    public function testCriticalHealthOrPsychologicalConditionMakesColonistUnavailableForWork(): void
    {
        $assignments = (new BuildingStaffingBook())->assign(
            [new BuildingState('generator-alpha', BuildingType::OXYGEN_GENERATOR, true, 100, 1, 3)],
            [
                new ColonistState('critical-health', ColonistProfession::ENGINEER, 29, 90),
                new ColonistState('critical-psychology', ColonistProfession::ENGINEER, 90, 29),
                new ColonistState('at-threshold', ColonistProfession::ENGINEER, 30, 30),
            ],
        );

        self::assertSame(1, $assignments->staffedLevels['generator-alpha']);
        self::assertSame(['at-threshold'], $assignments->assignments['generator-alpha']);
        self::assertSame(['generator-alpha'], $assignments->unstaffedBuildingKeys);
    }
}
