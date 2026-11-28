<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use KimaiPlugin\AdvancedReportingBundle\Entity\Directorate;
use KimaiPlugin\AdvancedReportingBundle\Entity\OrgAssignment;

/**
 * @extends ServiceEntityRepository<OrgAssignment>
 */
class OrgAssignmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrgAssignment::class);
    }

    /**
     * @return OrgAssignment[]
     */
    public function findCoveringPeriod(\DateTimeInterface $begin, \DateTimeInterface $end, ?Directorate $directorate = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')->addSelect('u')
            ->leftJoin('a.directorate', 'd')->addSelect('d')
            ->leftJoin('a.team', 't')->addSelect('t')
            ->andWhere('a.validFrom <= :end')
            ->andWhere('a.validTo IS NULL OR a.validTo >= :begin')
            ->setParameter('begin', $begin->format('Y-m-d'))
            ->setParameter('end', $end->format('Y-m-d'))
            ->orderBy('u.username', 'ASC');

        if ($directorate !== null) {
            $qb->andWhere('a.directorate = :directorate')
                ->setParameter('directorate', $directorate);
        }

        return $qb->getQuery()->getResult();
    }

    public function findActiveForUserOnDate(User $user, \DateTimeInterface $date): ?OrgAssignment
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.user = :user')
            ->andWhere('a.validFrom <= :date')
            ->andWhere('a.validTo IS NULL OR a.validTo >= :date')
            ->setParameter('user', $user)
            ->setParameter('date', $date->format('Y-m-d'))
            ->orderBy('a.validFrom', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
