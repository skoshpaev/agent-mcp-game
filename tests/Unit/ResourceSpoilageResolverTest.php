<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\BuildingType;
use App\Enum\ResourceType;
use App\Simulation\BuildingState;
use App\Simulation\ResourceSpoilageResolver;
use App\Simulation\ResourceState;
use App\Simulation\SimulationEventType;
use PHPUnit\Framework\TestCase;

final class ResourceSpoilageResolverTest extends TestCase
{
    public function testPerishableStocksLoseOnePercentAtTheEndOfEachGameDay(): void
    {
        $stocks = $this->stocks();
        $resolver = new ResourceSpoilageResolver();

        self::assertSame([], $resolver->resolve($stocks, [], 22)->events);
        $outcome = $resolver->resolve($stocks, [], 23);

        self::assertSame(990, $outcome->resources[ResourceType::FOOD->value]->quantity);
        self::assertSame(99, $outcome->resources[ResourceType::VEGETABLES->value]->quantity);
        self::assertSame(0, $outcome->resources[ResourceType::METALS->value]->quantity);
        self::assertCount(5, $outcome->events);
        self::assertSame(SimulationEventType::STOCK_SPOILED, $outcome->events[0]->type);
        self::assertSame(10, $outcome->events[0]->amount);
    }

    public function testStorageProtectsPerishableStocksEvenWhenDisabledOrDamaged(): void
    {
        $storage = new BuildingState('storage-alpha', BuildingType::STORAGE, false, 0, 1, 1);
        $outcome = (new ResourceSpoilageResolver())->resolve($this->stocks(), [$storage], 23);

        self::assertSame(1000, $outcome->resources[ResourceType::FOOD->value]->quantity);
        self::assertSame([], $outcome->events);
    }

    /** @return array<string, ResourceState> */
    private function stocks(): array
    {
        $stocks = [];

        foreach (ResourceType::cases() as $type) {
            $quantity = match ($type) {
                ResourceType::FOOD => 1000,
                ResourceType::VEGETABLES => 100,
                ResourceType::GRAIN => 200,
                ResourceType::ARTIFICIAL_MEAT => 300,
                ResourceType::MEDICINAL_PLANTS => 400,
                default => 0,
            };
            $stocks[$type->value] = new ResourceState($type, $quantity, 5000);
        }

        return $stocks;
    }
}
