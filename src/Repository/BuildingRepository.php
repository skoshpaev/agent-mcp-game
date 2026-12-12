<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Building;
use App\Entity\Colony;
use App\Entity\World;
use App\Enum\BuildingType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Building> */
final class BuildingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Building::class);
    }

    /** @return list<Building> */
    public function findEnabledByColonyInOperatingOrder(Colony $colony): array
    {
        return $this->findBy(['colony' => $colony, 'enabled' => true], ['priority' => 'ASC', 'key' => 'ASC']);
    }

    public function hasStarportInWorldExceptColony(World $world, Colony $colony): bool
    {
        return (int) $this->createQueryBuilder('building')
            ->select('COUNT(building.id)')
            ->innerJoin('building.colony', 'colony')
            ->andWhere('colony.world = :world')
            ->andWhere('colony != :colony')
            ->andWhere('building.type = :type')
            ->setParameter('world', $world)
            ->setParameter('colony', $colony)
            ->setParameter('type', BuildingType::STARPORT)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
