<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use KimaiPlugin\AdvancedReportingBundle\Entity\PlannedEffort;

/**
 * @extends ServiceEntityRepository<PlannedEffort>
 */
class PlannedEffortRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlannedEffort::class);
    }

    /**
     * @return array<int, int> projectId => plannedSeconds
     */
    public function sumByProjectInRange(\DateTimeInterface $begin, \DateTimeInterface $end): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('IDENTITY(p.project) AS projectId, SUM(p.plannedSeconds) AS seconds')
            ->andWhere('p.periodStart <= :end')
            ->andWhere('p.periodEnd >= :begin')
            ->setParameter('begin', $begin->format('Y-m-d'))
            ->setParameter('end', $end->format('Y-m-d'))
            ->groupBy('p.project')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['projectId']] = (int) $row['seconds'];
        }

        return $result;
    }
}
