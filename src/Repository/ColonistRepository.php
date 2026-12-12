<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Colonist;
use App\Entity\Colony;
use App\Entity\World;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Colonist> */
final class ColonistRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Colonist::class);
    }

    /** @return list<Colonist> */
    public function findByWorldAndColonyKeys(string $worldKey, string $colonyKey): array
    {
        return $this->createQueryBuilder('colonist')
            ->innerJoin('colonist.colony', 'colony')
            ->innerJoin('colony.world', 'world')
            ->andWhere('world.key = :worldKey')
            ->andWhere('colony.key = :colonyKey')
            ->setParameter('worldKey', $worldKey)
            ->setParameter('colonyKey', $colonyKey)
            ->orderBy('colonist.key', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countLivingByWorldExceptColony(World $world, Colony $colony): int
    {
        return (int) $this->createQueryBuilder('colonist')
            ->select('COUNT(colonist.id)')
            ->innerJoin('colonist.colony', 'colony')
            ->andWhere('colony.world = :world')
            ->andWhere('colony != :colony')
            ->andWhere('colonist.health > 0')
            ->setParameter('world', $world)
            ->setParameter('colony', $colony)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @param list<int> $colonyIds
     *
     * @return array<int, int>
     */
    public function countLivingByColonyIds(array $colonyIds): array
    {
        if ($colonyIds === []) {
            return [];
        }

        $rows = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('colony_id', 'COUNT(id) AS living_population')
            ->from('colonists')
            ->where('colony_id IN (:colonyIds)')
            ->andWhere('health > 0')
            ->groupBy('colony_id')
            ->setParameter('colonyIds', $colonyIds, ArrayParameterType::INTEGER)
            ->executeQuery()
            ->fetchAllAssociative();
        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['colony_id']] = (int) $row['living_population'];
        }

        return $counts;
    }
}
