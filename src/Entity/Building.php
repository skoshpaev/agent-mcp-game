<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BuildingType;
use App\Repository\BuildingRepository;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: BuildingRepository::class)]
#[ORM\Table(name: 'buildings')]
#[ORM\UniqueConstraint(name: 'uniq_buildings_colony_key', columns: ['colony_id', 'building_key'])]
class Building
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'colony_id', nullable: false, onDelete: 'CASCADE')]
    private Colony $colony;

    #[ORM\Column(name: 'building_key', length: 64)]
    private string $key;

    #[ORM\Column(name: 'building_type', enumType: BuildingType::class, length: 32)]
    private BuildingType $type;

    #[ORM\Column(name: 'is_enabled', options: ['default' => true])]
    private bool $enabled;

    #[ORM\Column(name: 'condition_percent')]
    private int $condition;

    #[ORM\Column]
    private int $priority;

    #[ORM\Column]
    private int $level;

    public function __construct(
        Colony $colony,
        string $key,
        BuildingType $type,
        bool $enabled = true,
        int $condition = 100,
        int $priority = 50,
        int $level = 1,
    ) {
        $this->colony = $colony;
        $this->key = trim($key);
        $this->type = $type;
        $this->setOperations($enabled, $condition, $priority, $level);

        if ($this->key === '' || mb_strlen($this->key) > 64) {
            throw new InvalidArgumentException('Building key must contain between 1 and 64 characters.');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getColony(): Colony
    {
        return $this->colony;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getType(): BuildingType
    {
        return $this->type;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getCondition(): int
    {
        return $this->condition;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function setOperations(bool $enabled, int $condition, int $priority, int $level): void
    {
        if ($condition < 0 || $condition > 100) {
            throw new InvalidArgumentException('Building condition must be between 0 and 100.');
        }

        if ($priority < 1 || $priority > 100) {
            throw new InvalidArgumentException('Building priority must be between 1 and 100.');
        }

        if ($level < 1) {
            throw new InvalidArgumentException('Building level must be positive.');
        }

        $this->enabled = $enabled;
        $this->condition = $condition;
        $this->priority = $priority;
        $this->level = $level;
    }
}
