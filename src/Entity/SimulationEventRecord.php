<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ResourceType;
use App\Repository\SimulationEventRecordRepository;
use App\Simulation\SimulationEvent;
use App\Simulation\SimulationEventType;
use App\Simulation\SimulationSeverity;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: SimulationEventRecordRepository::class)]
#[ORM\Table(name: 'simulation_events')]
#[ORM\Index(name: 'idx_simulation_events_colony_tick', columns: ['colony_id', 'tick'])]
class SimulationEventRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'colony_id', nullable: false, onDelete: 'CASCADE')]
    private Colony $colony;

    #[ORM\Column]
    private int $tick;

    #[ORM\Column(name: 'event_type', enumType: SimulationEventType::class, length: 32)]
    private SimulationEventType $type;

    #[ORM\Column(enumType: SimulationSeverity::class, length: 16)]
    private SimulationSeverity $severity;

    #[ORM\Column]
    private int $amount;

    #[ORM\Column(enumType: ResourceType::class, length: 16, nullable: true)]
    private ?ResourceType $resource;

    #[ORM\Column(name: 'building_key', length: 64, nullable: true)]
    private ?string $buildingKey;

    #[ORM\Column(name: 'created_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Colony $colony, int $tick, SimulationEvent $event)
    {
        if ($tick < 1 || $event->amount < 0) {
            throw new InvalidArgumentException('Simulation event tick and amount must be non-negative, with a positive tick.');
        }

        $this->colony = $colony;
        $this->tick = $tick;
        $this->type = $event->type;
        $this->severity = $event->severity;
        $this->amount = $event->amount;
        $this->resource = $event->resource;
        $this->buildingKey = $event->buildingKey;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getColony(): Colony
    {
        return $this->colony;
    }

    public function getTick(): int
    {
        return $this->tick;
    }

    public function getType(): SimulationEventType
    {
        return $this->type;
    }

    public function getSeverity(): SimulationSeverity
    {
        return $this->severity;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getResource(): ?ResourceType
    {
        return $this->resource;
    }

    public function getBuildingKey(): ?string
    {
        return $this->buildingKey;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
