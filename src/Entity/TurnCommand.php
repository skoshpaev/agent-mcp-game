<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TurnCommandRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: TurnCommandRepository::class)]
#[ORM\Table(name: 'turn_commands')]
#[ORM\UniqueConstraint(name: 'uniq_turn_commands_world_key', columns: ['world_id', 'idempotency_key'])]
class TurnCommand
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'world_id', nullable: false, onDelete: 'CASCADE')]
    private World $world;

    #[ORM\Column(name: 'idempotency_key', length: 64)]
    private string $idempotencyKey;

    #[ORM\Column(name: 'payload_hash', length: 64)]
    private string $payloadHash;

    #[ORM\Column(name: 'resolved_tick')]
    private int $resolvedTick;

    #[ORM\Column(name: 'resolved_version')]
    private int $resolvedVersion;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $result;

    #[ORM\Column(name: 'created_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $createdAt;

    /** @param array<string, mixed> $result */
    public function __construct(
        World $world,
        string $idempotencyKey,
        string $payloadHash,
        int $resolvedTick,
        int $resolvedVersion,
        array $result,
    ) {
        if (preg_match('/^[A-Za-z0-9._:-]{1,64}$/D', $idempotencyKey) !== 1) {
            throw new InvalidArgumentException('Idempotency key must contain 1 to 64 safe ASCII characters.');
        }

        if (preg_match('/^[a-f0-9]{64}$/D', $payloadHash) !== 1) {
            throw new InvalidArgumentException('Payload hash must be a lowercase SHA-256 digest.');
        }

        if ($resolvedTick < 1 || $resolvedVersion < 1) {
            throw new InvalidArgumentException('Resolved turn and version must be positive.');
        }

        $this->world = $world;
        $this->idempotencyKey = $idempotencyKey;
        $this->payloadHash = $payloadHash;
        $this->resolvedTick = $resolvedTick;
        $this->resolvedVersion = $resolvedVersion;
        $this->result = $result;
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

    public function getIdempotencyKey(): string
    {
        return $this->idempotencyKey;
    }

    public function getPayloadHash(): string
    {
        return $this->payloadHash;
    }

    public function getResolvedTick(): int
    {
        return $this->resolvedTick;
    }

    public function getResolvedVersion(): int
    {
        return $this->resolvedVersion;
    }

    /** @return array<string, mixed> */
    public function getResult(): array
    {
        return $this->result;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
