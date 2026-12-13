<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Colony;
use App\Entity\World;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Colony> */
final class ColonyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Colony::class);
    }

    public function findOneByWorldAndKey(World $world, string $key): ?Colony
    {
        return $this->findOneBy(['world' => $world, 'key' => $key]);
    }

    public function nameExists(string $name): bool
    {
        return $this->count(['name' => $name]) > 0;
    }

    /** @return list<Colony> */
    public function findPageByWorldAfterKey(World $world, int $limit, ?string $afterKey): array
    {
        $query = $this->createQueryBuilder('colony')
            ->andWhere('colony.world = :world')
            ->setParameter('world', $world)
            ->orderBy('colony.key', 'ASC')
            ->setMaxResults($limit);

        if ($afterKey !== null) {
            $query->andWhere('colony.key > :afterKey')->setParameter('afterKey', $afterKey);
        }

        return $query->getQuery()->getResult();
    }
}
