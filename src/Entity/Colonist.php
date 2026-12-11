<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ColonistProfession;
use App\Enum\ColonistPsychologicalStatus;
use App\Repository\ColonistRepository;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: ColonistRepository::class)]
#[ORM\Table(name: 'colonists')]
#[ORM\UniqueConstraint(name: 'uniq_colonists_colony_key', columns: ['colony_id', 'colonist_key'])]
class Colonist
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'colony_id', nullable: false, onDelete: 'CASCADE')]
    private Colony $colony;

    #[ORM\Column(name: 'colonist_key', length: 64)]
    private string $key;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(type: 'text')]
    private string $profile;

    #[ORM\Column(type: 'text')]
    private string $backstory;

    #[ORM\Column(enumType: ColonistProfession::class, length: 24)]
    private ColonistProfession $profession;

    #[ORM\Column]
    private int $health;

    #[ORM\Column(name: 'psychological_condition')]
    private int $psychologicalCondition;

    public function __construct(
        Colony $colony,
        string $key,
        string $name,
        string $profile,
        string $backstory,
        ColonistProfession $profession,
        int $health = 100,
        int $psychologicalCondition = 75,
    ) {
        $this->colony = $colony;
        $this->key = self::requireText($key, 64, 'Colonist key');
        $this->name = self::requireText($name, 120, 'Colonist name');
        $this->profile = self::requireText($profile, 1000, 'Colonist profile');
        $this->backstory = self::requireText($backstory, 2000, 'Colonist backstory');
        $this->profession = $profession;
        $this->setCondition($health, $psychologicalCondition);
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

    public function getName(): string
    {
        return $this->name;
    }

    public function getProfile(): string
    {
        return $this->profile;
    }

    public function getBackstory(): string
    {
        return $this->backstory;
    }

    public function getProfession(): ColonistProfession
    {
        return $this->profession;
    }

    public function getHealth(): int
    {
        return $this->health;
    }

    public function getPsychologicalCondition(): int
    {
        return $this->psychologicalCondition;
    }

    public function getPsychologicalStatus(): ColonistPsychologicalStatus
    {
        return ColonistPsychologicalStatus::fromCondition($this->health, $this->psychologicalCondition);
    }

    public function isAlive(): bool
    {
        return $this->health > 0;
    }

    public function setCondition(int $health, int $psychologicalCondition): void
    {
        if ($health < 0 || $health > 100) {
            throw new InvalidArgumentException('Colonist health must be between 0 and 100.');
        }

        if ($psychologicalCondition < 0 || $psychologicalCondition > 100) {
            throw new InvalidArgumentException('Colonist psychological condition must be between 0 and 100.');
        }

        $this->health = $health;
        $this->psychologicalCondition = $psychologicalCondition;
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
