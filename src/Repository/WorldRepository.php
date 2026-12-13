<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\World;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<World> */
final class WorldRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, World::class);
    }

    public function findOneByKey(string $key): ?World
    {
        return $this->findOneBy(['key' => $key]);
    }

    public function nameExists(string $name): bool
    {
        return $this->count(['name' => $name]) > 0;
    }

    public function findOneByKeyForUpdate(string $key): ?World
    {
        $world = $this->findOneByKey($key);

        if ($world !== null) {
            $this->getEntityManager()->refresh($world, LockMode::PESSIMISTIC_WRITE);
        }

        return $world;
    }

    /** @return list<World> */
    public function findPageAfterKey(int $limit, ?string $afterKey): array
    {
        $query = $this->createQueryBuilder('world')
            ->orderBy('world.key', 'ASC')
            ->setMaxResults($limit);

        if ($afterKey !== null) {
            $query->andWhere('world.key > :afterKey')->setParameter('afterKey', $afterKey);
        }

        return $query->getQuery()->getResult();
    }
}
