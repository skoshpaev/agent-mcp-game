<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AgentActionLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<AgentActionLog> */
final class AgentActionLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AgentActionLog::class);
    }

    /** @return list<AgentActionLog> */
    public function findRecentForColony(string $worldKey, string $colonyKey, int $limit, ?int $beforeId): array
    {
        $query = $this->createQueryBuilder('action')
            ->andWhere('(action.worldKey = :worldKey AND (action.colonyKey = :colonyKey OR action.colonyKey IS NULL)) OR (action.worldKey IS NULL AND action.colonyKey IS NULL)')
            ->setParameter('worldKey', $worldKey)
            ->setParameter('colonyKey', $colonyKey)
            ->orderBy('action.id', 'DESC')
            ->setMaxResults($limit);

        if ($beforeId !== null) {
            $query->andWhere('action.id < :beforeId')->setParameter('beforeId', $beforeId);
        }

        return $query->getQuery()->getResult();
    }
}
