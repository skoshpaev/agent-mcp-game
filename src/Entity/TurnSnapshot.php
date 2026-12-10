<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TurnSnapshotRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: TurnSnapshotRepository::class)]
#[ORM\Table(name: 'turn_snapshots')]
#[ORM\UniqueConstraint(name: 'uniq_turn_snapshots_colony_tick', columns: ['colony_id', 'tick'])]
class TurnSnapshot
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

    #[ORM\Column(name: 'world_version')]
    private int $worldVersion;

    #[ORM\Column]
    private int $population;

    #[ORM\Column]
    private int $morale;

    /** @var array<string, array<string, int>> */
    #[ORM\Column(type: 'json')]
    private array $resources;

    /** @var list<array{key: string, type: string, enabled: bool, condition: int, priority: int, level: int}> */
    #[ORM\Column(type: 'json')]
    private array $buildings;

    #[ORM\Column(name: 'created_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $createdAt;

    /**
     * @param array<string, array<string, int>> $resources
     * @param list<array{key: string, type: string, enabled: bool, condition: int, priority: int, level: int}> $buildings
     */
    public function __construct(
        Colony $colony,
        int $tick,
        int $worldVersion,
        int $population,
        int $morale,
        array $resources,
        array $buildings,
    ) {
        if ($tick < 1 || $worldVersion < 1 || $population < 0 || $morale < 0 || $morale > 100) {
            throw new InvalidArgumentException('Snapshot counters, population, or morale are outside their allowed range.');
        }

        $this->colony = $colony;
        $this->tick = $tick;
        $this->worldVersion = $worldVersion;
        $this->population = $population;
        $this->morale = $morale;
        $this->resources = $resources;
        $this->buildings = $buildings;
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

    public function getWorldVersion(): int
    {
        return $this->worldVersion;
    }

    public function getPopulation(): int
    {
        return $this->population;
    }

    public function getMorale(): int
    {
        return $this->morale;
    }

    /** @return array<string, array<string, int>> */
    public function getResources(): array
    {
        return $this->resources;
    }

    /** @return list<array{key: string, type: string, enabled: bool, condition: int, priority: int, level: int}> */
    public function getBuildings(): array
    {
        return $this->buildings;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
