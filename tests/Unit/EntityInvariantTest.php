<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\ResourceStock;
use App\Entity\World;
use App\Enum\BuildingType;
use App\Enum\ResourceType;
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

    public function testBuildingOperationsMustStayWithinDefinedBounds(): void
    {
        $colony = new Colony(new World('unit-world-building', 'Unit World'), 'unit-colony-building', 'Unit Colony', 1);
        $building = new Building($colony, 'unit-greenhouse', BuildingType::GREENHOUSE);

        $this->expectException(InvalidArgumentException::class);
        $building->setOperations(true, 100, 0, 1);
    }
}
