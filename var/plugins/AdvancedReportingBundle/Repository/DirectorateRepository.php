<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use KimaiPlugin\AdvancedReportingBundle\Entity\Directorate;

/**
 * @extends ServiceEntityRepository<Directorate>
 */
class DirectorateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Directorate::class);
    }

    /**
     * @return Directorate[]
     */
    public function findActiveOrdered(): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.active = true')
            ->orderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByCode(string $code): ?Directorate
    {
        return $this->findOneBy(['code' => $code]);
    }
}
