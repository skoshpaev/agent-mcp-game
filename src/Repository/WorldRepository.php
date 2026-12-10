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

    public function findOneByKeyForUpdate(string $key): ?World
    {
        $world = $this->findOneByKey($key);

        if ($world !== null) {
            $this->getEntityManager()->refresh($world, LockMode::PESSIMISTIC_WRITE);
        }

        return $world;
    }
}
