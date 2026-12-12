<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AgentActionStatus;
use App\Repository\AgentActionLogRepository;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: AgentActionLogRepository::class)]
#[ORM\Table(name: 'agent_action_logs')]
#[ORM\Index(name: 'idx_agent_action_world_colony_id', columns: ['world_key', 'colony_key', 'id'])]
class AgentActionLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $details;

    #[ORM\Column(name: 'client_session_hash', length: 64, nullable: true)]
    private ?string $clientSessionHash;

    #[ORM\Column(name: 'created_at', type: 'datetimetz_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'completed_at', type: 'datetimetz_immutable', nullable: true)]
    private ?DateTimeImmutable $completedAt = null;

    /** @param array<string, mixed> $details */
    public function __construct(
        #[ORM\Column(name: 'tool_name', length: 64)]
        private string $toolName,
        #[ORM\Column(name: 'world_key', length: 64, nullable: true)]
        private ?string $worldKey,
        #[ORM\Column(name: 'colony_key', length: 64, nullable: true)]
        private ?string $colonyKey,
        #[ORM\Column(length: 500)]
        private string $description,
        array $details,
        ?string $clientSessionHash,
    ) {
        if (trim($toolName) === '' || mb_strlen($toolName) > 64) {
            throw new InvalidArgumentException('Agent tool name must contain between 1 and 64 characters.');
        }

        if (trim($description) === '' || mb_strlen($description) > 500) {
            throw new InvalidArgumentException('Agent action description must contain between 1 and 500 characters.');
        }

        if ($clientSessionHash !== null && preg_match('/^[a-f0-9]{64}$/D', $clientSessionHash) !== 1) {
            throw new InvalidArgumentException('Client session hash must be a lowercase SHA-256 digest.');
        }

        $this->details = $details;
        $this->clientSessionHash = $clientSessionHash;
        $this->createdAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $this->status = AgentActionStatus::STARTED;
    }

    #[ORM\Column(enumType: AgentActionStatus::class, length: 16)]
    private AgentActionStatus $status;

    #[ORM\Column(name: 'result_description', length: 500, nullable: true)]
    private ?string $resultDescription = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getToolName(): string
    {
        return $this->toolName;
    }

    public function getWorldKey(): ?string
    {
        return $this->worldKey;
    }

    public function getColonyKey(): ?string
    {
        return $this->colonyKey;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /** @return array<string, mixed> */
    public function getDetails(): array
    {
        return $this->details;
    }

    public function getClientSessionHash(): ?string
    {
        return $this->clientSessionHash;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCompletedAt(): ?DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function getStatus(): AgentActionStatus
    {
        return $this->status;
    }

    public function getResultDescription(): ?string
    {
        return $this->resultDescription;
    }

    public function finish(AgentActionStatus $status, string $resultDescription): void
    {
        if ($this->status !== AgentActionStatus::STARTED || !in_array($status, [AgentActionStatus::SUCCEEDED, AgentActionStatus::FAILED], true)) {
            throw new InvalidArgumentException('Only a started agent action can finish successfully or with an error.');
        }

        $resultDescription = trim($resultDescription);

        if ($resultDescription === '') {
            throw new InvalidArgumentException('Agent action result description cannot be blank.');
        }

        $this->status = $status;
        $this->resultDescription = mb_substr($resultDescription, 0, 500);
        $this->completedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
