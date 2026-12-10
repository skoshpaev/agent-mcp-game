<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Colony;
use App\Entity\ResourceStock;
use App\Enum\ResourceType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ResourceStock> */
final class ResourceStockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResourceStock::class);
    }

    public function findOneByColonyAndType(Colony $colony, ResourceType $type): ?ResourceStock
    {
        return $this->findOneBy(['colony' => $colony, 'type' => $type]);
    }
}
