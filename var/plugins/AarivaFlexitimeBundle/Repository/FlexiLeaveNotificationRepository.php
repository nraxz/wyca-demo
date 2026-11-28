<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeaveNotification;

/**
 * @extends ServiceEntityRepository<FlexiLeaveNotification>
 */
class FlexiLeaveNotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FlexiLeaveNotification::class);
    }

    public function createForUser(
        User $recipient,
        string $type,
        string $message,
        ?string $url = null,
        ?FlexiLeave $leave = null
    ): FlexiLeaveNotification {
        $notification = (new FlexiLeaveNotification())
            ->setUser($recipient)
            ->setType($type)
            ->setMessage($message)
            ->setUrl($url)
            ->setLeave($leave);

        $em = $this->getEntityManager();
        $em->persist($notification);
        $em->flush();

        return $notification;
    }

    /**
     * @return FlexiLeaveNotification[]
     */
    public function findUnreadForUser(User $user, int $limit = 20): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.user = :user')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('user', $user)
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function markRead(FlexiLeaveNotification $notification, User $user): bool
    {
        if ($notification->getUser()->getId() !== $user->getId()) {
            return false;
        }

        if (!$notification->isRead()) {
            $notification->markRead();
            $this->getEntityManager()->flush();
        }

        return true;
    }
}
