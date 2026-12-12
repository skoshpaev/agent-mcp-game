<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\Colonist;
use App\Entity\ResourceStock;
use App\Entity\World;
use App\Enum\BuildingType;
use App\Enum\ColonistProfession;
use App\Enum\ColonistPsychologicalStatus;
use App\Enum\ResourceType;
use App\Simulation\ResourceState;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class EntityInvariantTest extends TestCase
{
    public function testResourceQuantityCannotExceedCapacity(): void
    {
        $colony = new Colony(new World('unit-world', 'Unit World'), 'unit-colony', 'Unit Colony', 1);

        $this->expectException(InvalidArgumentException::class);
        new ResourceStock($colony, ResourceType::FOOD, 11, 10);
    }

    public function testAppliedBuildingCapacityPreservesBaseCapacityAcrossTurns(): void
    {
        $colony = new Colony(new World('unit-world-capacity', 'Unit World'), 'unit-colony-capacity', 'Unit Colony', 1);
        $stock = new ResourceStock($colony, ResourceType::WATER, 100, 1000);

        $stock->applyTurnResult(new ResourceState(ResourceType::WATER, 100, 3500), 0, 0);
        $stock->applyTurnResult(new ResourceState(ResourceType::WATER, 100, 3500), 0, 0);

        self::assertSame(1000, $stock->getBaseCapacity());
        self::assertSame(3500, $stock->getCapacity());
    }

    public function testResourceFlowCannotBeNegative(): void
    {
        $colony = new Colony(new World('unit-world-flow', 'Unit World'), 'unit-colony-flow', 'Unit Colony', 1);
        $stock = new ResourceStock($colony, ResourceType::WATER, 0, 10);

        $this->expectException(InvalidArgumentException::class);
        $stock->setTurnFlow(-1, 0);
    }

    public function testMoraleMustStayWithinDefinedBounds(): void
    {
        $world = new World('unit-world-morale', 'Unit World');

        $this->expectException(InvalidArgumentException::class);
        new Colony($world, 'unit-colony-morale', 'Unit Colony', 1, 101);
    }

    public function testStarDistanceMustStayWithinDefinedBounds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new World('unit-world-star-distance', 'Unit World', starDistanceMilliAu: 499);
    }

    public function testBuildingOperationsMustStayWithinDefinedBounds(): void
    {
        $colony = new Colony(new World('unit-world-building', 'Unit World'), 'unit-colony-building', 'Unit Colony', 1);
        $building = new Building($colony, 'unit-greenhouse', BuildingType::GREENHOUSE);

        $this->expectException(InvalidArgumentException::class);
        $building->setOperations(true, 100, 0, 1);
    }

    public function testColonistConditionMustStayWithinDefinedBounds(): void
    {
        $colony = new Colony(new World('unit-world-colonist', 'Unit World'), 'unit-colony-colonist', 'Unit Colony', 1);
        $colonist = new Colonist(
            $colony,
            'unit-colonist',
            'Unit Colonist',
            'A careful technician.',
            'Maintained life-support systems on the orbital station.',
            ColonistProfession::ENGINEER,
        );

        self::assertTrue($colonist->isAlive());
        self::assertSame(ColonistPsychologicalStatus::STABLE, $colonist->getPsychologicalStatus());

        $this->expectException(InvalidArgumentException::class);
        $colonist->setCondition(101, 75);
    }

    public function testPsychologicalStatusIsDerivedFromBoundedConditionAndDeath(): void
    {
        self::assertSame(ColonistPsychologicalStatus::STRAINED, ColonistPsychologicalStatus::fromCondition(100, 45));
        self::assertSame(ColonistPsychologicalStatus::CRITICAL, ColonistPsychologicalStatus::fromCondition(100, 10));
        self::assertSame(ColonistPsychologicalStatus::DECEASED, ColonistPsychologicalStatus::fromCondition(0, 100));

        $this->expectException(InvalidArgumentException::class);
        ColonistPsychologicalStatus::fromCondition(100, 101);
    }
}
