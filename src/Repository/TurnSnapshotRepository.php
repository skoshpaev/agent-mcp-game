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

    /** @return list<TurnSnapshot> */
    public function findRecentByColony(Colony $colony, int $limit, ?int $beforeTick): array
    {
        $query = $this->createQueryBuilder('snapshot')
            ->andWhere('snapshot.colony = :colony')
            ->setParameter('colony', $colony)
            ->orderBy('snapshot.tick', 'DESC')
            ->setMaxResults($limit);

        if ($beforeTick !== null) {
            $query->andWhere('snapshot.tick < :beforeTick')->setParameter('beforeTick', $beforeTick);
        }

        return $query->getQuery()->getResult();
    }
}
