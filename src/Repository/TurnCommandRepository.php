<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TurnCommand;
use App\Entity\World;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<TurnCommand> */
final class TurnCommandRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TurnCommand::class);
    }

    public function findOneByWorldAndKey(World $world, string $idempotencyKey): ?TurnCommand
    {
        return $this->findOneBy(['world' => $world, 'idempotencyKey' => $idempotencyKey]);
    }
}
