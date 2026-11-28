<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Repository;

use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;

/**
 * @extends EntityRepository<FlexiLeave>
 */
class FlexiLeaveRepository extends EntityRepository
{
    /**
     * @return array<FlexiLeave>
     */
    public function findApprovedForUserYear(User $user, \DateTimeInterface $year): array
    {
        $yearInt = (int) $year->format('Y');
        $qb = $this->createQueryBuilder('l');
        $qb->andWhere('l.user = :user')
            ->andWhere('l.status = :status')
            ->andWhere('YEAR(l.startDate) = :year OR YEAR(l.endDate) = :year')
            ->setParameter('user', $user)
            ->setParameter('status', FlexiLeave::STATUS_APPROVED)
            ->setParameter('year', $yearInt)
            ->orderBy('l.startDate', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<FlexiLeave>
     */
    public function findForUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['startDate' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * @return array<FlexiLeave>
     */
    public function findPendingForSupervisor(User $supervisor): array
    {
        $qb = $this->createQueryBuilder('l');
        $qb->innerJoin('l.user', 'u')
            ->andWhere('l.status IN (:statuses)')
            ->andWhere('u.supervisor = :supervisor')
            ->setParameter('statuses', [FlexiLeave::STATUS_NEW, FlexiLeave::STATUS_REQUESTED])
            ->setParameter('supervisor', $supervisor)
            ->orderBy('l.createdAt', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<FlexiLeave>
     */
    public function findAllPending(): array
    {
        return $this->createQueryBuilder('l')
            ->andWhere('l.status IN (:statuses)')
            ->setParameter('statuses', [FlexiLeave::STATUS_NEW, FlexiLeave::STATUS_REQUESTED])
            ->orderBy('l.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function save(FlexiLeave $leave): void
    {
        $this->getEntityManager()->persist($leave);
        $this->getEntityManager()->flush();
    }
}
