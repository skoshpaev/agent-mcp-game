<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Colony;
use App\Entity\SimulationEventRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<SimulationEventRecord> */
final class SimulationEventRecordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SimulationEventRecord::class);
    }

    /** @return list<SimulationEventRecord> */
    public function findByColonyAndTick(Colony $colony, int $tick): array
    {
        return $this->findBy(['colony' => $colony, 'tick' => $tick], ['id' => 'ASC']);
    }
}
