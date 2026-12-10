<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Building;
use App\Entity\Colony;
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
}
