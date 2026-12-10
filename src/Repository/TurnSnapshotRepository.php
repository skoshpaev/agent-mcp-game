<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Colony;
use App\Entity\TurnSnapshot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<TurnSnapshot> */
final class TurnSnapshotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TurnSnapshot::class);
    }

    public function findOneByColonyAndTick(Colony $colony, int $tick): ?TurnSnapshot
    {
        return $this->findOneBy(['colony' => $colony, 'tick' => $tick]);
    }
}
