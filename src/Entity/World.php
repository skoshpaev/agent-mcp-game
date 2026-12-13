<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\WorldStatus;
use App\Repository\WorldRepository;
use App\Simulation\MissionSettings;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: WorldRepository::class)]
#[ORM\Table(name: 'worlds')]
#[ORM\UniqueConstraint(name: 'uniq_worlds_world_key', columns: ['world_key'])]
class World
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'world_key', length: 64)]
    private string $key;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(enumType: WorldStatus::class, length: 16)]
    private WorldStatus $status;

    #[ORM\Column(name: 'current_tick', options: ['default' => 0])]
    private int $currentTick = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $version = 0;

    #[ORM\Column(name: 'star_distance_milli_au', options: ['default' => 1000])]
    private int $starDistanceMilliAu;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'game_settings', type: 'json', options: ['default' => '{}'])]
    private array $gameSettings;

    #[ORM\Column(name: 'created_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $createdAt;

    /** @param array<string, mixed> $gameSettings */
    public function __construct(
        string $key,
        string $name,
        WorldStatus $status = WorldStatus::RUNNING,
        int $starDistanceMilliAu = 1000,
        array $gameSettings = [],
    ) {
        $this->key = self::requireText($key, 64, 'World key');
        $this->name = self::requireText($name, 120, 'World name');
        $this->status = $status;
        $this->setStarDistanceMilliAu($starDistanceMilliAu);
        $this->gameSettings = MissionSettings::fromArray($gameSettings)->toArray();
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStatus(): WorldStatus
    {
        return $this->status;
    }

    public function getCurrentTick(): int
    {
        return $this->currentTick;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getStarDistanceMilliAu(): int
    {
        return $this->starDistanceMilliAu;
    }

    /** @return array<string, mixed> */
    public function getGameSettings(): array
    {
        return $this->gameSettings;
    }

    public function setStarDistanceMilliAu(int $distance): void
    {
        if ($distance < 500 || $distance > 2000) {
            throw new InvalidArgumentException('Star distance must be between 500 and 2,000 milli-AU.');
        }

        $this->starDistanceMilliAu = $distance;
    }

    public function advanceOneTurn(): void
    {
        if ($this->status !== WorldStatus::RUNNING) {
            throw new InvalidArgumentException('Only a running world can advance.');
        }

        ++$this->currentTick;
        ++$this->version;
    }

    public function finish(WorldStatus $status): void
    {
        if ($this->status !== WorldStatus::RUNNING || !in_array($status, [WorldStatus::COMPLETED, WorldStatus::DEFEATED], true)) {
            throw new InvalidArgumentException('Only a running world can enter a terminal campaign status.');
        }

        $this->status = $status;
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
