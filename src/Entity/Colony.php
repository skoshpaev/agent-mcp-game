<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ColonyRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: ColonyRepository::class)]
#[ORM\Table(name: 'colonies')]
#[ORM\UniqueConstraint(name: 'uniq_colonies_world_key', columns: ['world_id', 'colony_key'])]
class Colony
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'world_id', nullable: false, onDelete: 'CASCADE')]
    private World $world;

    #[ORM\Column(name: 'colony_key', length: 64)]
    private string $key;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column]
    private int $population;

    #[ORM\Column]
    private int $morale;

    #[ORM\Column(name: 'created_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(World $world, string $key, string $name, int $population, int $morale = 50)
    {
        $this->world = $world;
        $this->key = self::requireText($key, 64, 'Colony key');
        $this->name = self::requireText($name, 120, 'Colony name');

        if ($population < 0) {
            throw new InvalidArgumentException('Population cannot be negative.');
        }

        if ($morale < 0 || $morale > 100) {
            throw new InvalidArgumentException('Morale must be between 0 and 100.');
        }

        $this->population = $population;
        $this->morale = $morale;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorld(): World
    {
        return $this->world;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPopulation(): int
    {
        return $this->population;
    }

    public function setPopulation(int $population): void
    {
        if ($population < 0) {
            throw new InvalidArgumentException('Population cannot be negative.');
        }

        $this->population = $population;
    }

    public function getMorale(): int
    {
        return $this->morale;
    }

    public function setMorale(int $morale): void
    {
        if ($morale < 0 || $morale > 100) {
            throw new InvalidArgumentException('Morale must be between 0 and 100.');
        }

        $this->morale = $morale;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    private static function requireText(string $value, int $maximumLength, string $label): string
    {
        $value = trim($value);

        if ($value === '' || mb_strlen($value) > $maximumLength) {
            throw new InvalidArgumentException(sprintf('%s must contain between 1 and %d characters.', $label, $maximumLength));
        }

        return $value;
    }
}
