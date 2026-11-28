<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Repository;

use App\Entity\User;
use Doctrine\ORM\EntityRepository;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\ManualBooking;

/**
 * @extends EntityRepository<ManualBooking>
 */
class ManualBookingRepository extends EntityRepository
{
    /**
     * @return array<ManualBooking>
     */
    public function findForUserYear(User $user, \DateTimeInterface $year): array
    {
        $qb = $this->createQueryBuilder('b');
        $qb->andWhere('b.user = :user')
            ->andWhere('YEAR(b.bookingDate) = :year')
            ->setParameter('user', $user)
            ->setParameter('year', (int) $year->format('Y'))
            ->orderBy('b.bookingDate', 'ASC')
            ->addOrderBy('b.id', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<ManualBooking>
     */
    public function findForUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['bookingDate' => 'DESC', 'id' => 'DESC']);
    }

    public function save(ManualBooking $booking): void
    {
        $this->getEntityManager()->persist($booking);
        $this->getEntityManager()->flush();
    }
}
