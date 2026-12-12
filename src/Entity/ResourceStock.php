<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ResourceType;
use App\Repository\ResourceStockRepository;
use App\Simulation\ResourceState;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: ResourceStockRepository::class)]
#[ORM\Table(name: 'resource_stocks')]
#[ORM\UniqueConstraint(name: 'uniq_resource_stocks_colony_type', columns: ['colony_id', 'resource_type'])]
class ResourceStock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'colony_id', nullable: false, onDelete: 'CASCADE')]
    private Colony $colony;

    #[ORM\Column(name: 'resource_type', enumType: ResourceType::class, length: 16)]
    private ResourceType $type;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column]
    private int $capacity;

    #[ORM\Column(name: 'base_capacity')]
    private int $baseCapacity;

    #[ORM\Column(name: 'production_per_tick', options: ['default' => 0])]
    private int $productionPerTick = 0;

    #[ORM\Column(name: 'consumption_per_tick', options: ['default' => 0])]
    private int $consumptionPerTick = 0;

    public function __construct(Colony $colony, ResourceType $type, int $quantity, int $capacity)
    {
        $this->colony = $colony;
        $this->type = $type;
        $this->setBalance($quantity, $capacity);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getColony(): Colony
    {
        return $this->colony;
    }

    public function getType(): ResourceType
    {
        return $this->type;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getBaseCapacity(): int
    {
        return $this->baseCapacity;
    }

    public function getProductionPerTick(): int
    {
        return $this->productionPerTick;
    }

    public function getConsumptionPerTick(): int
    {
        return $this->consumptionPerTick;
    }

    public function setBalance(int $quantity, int $capacity): void
    {
        if ($quantity < 0 || $capacity < 0 || $quantity > $capacity) {
            throw new InvalidArgumentException('Resource quantity must be between zero and its non-negative capacity.');
        }

        $this->quantity = $quantity;
        $this->capacity = $capacity;
        $this->baseCapacity = $capacity;
    }

    public function setTurnFlow(int $production, int $consumption): void
    {
        if ($production < 0 || $consumption < 0) {
            throw new InvalidArgumentException('Resource flow values cannot be negative.');
        }

        $this->productionPerTick = $production;
        $this->consumptionPerTick = $consumption;
    }

    public function applyTurnResult(ResourceState $state, int $production, int $consumption): void
    {
        if ($state->type !== $this->type || $state->capacity < $this->baseCapacity) {
            throw new InvalidArgumentException('Turn result does not match this resource stock.');
        }

        $this->quantity = $state->quantity;
        $this->capacity = $state->capacity;
        $this->setTurnFlow($production, $consumption);
    }
}
