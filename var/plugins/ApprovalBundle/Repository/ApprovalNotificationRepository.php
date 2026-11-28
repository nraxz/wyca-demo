<?php

/*
 * This file is part of the Kimai time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ApprovalBundle\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use KimaiPlugin\ApprovalBundle\Entity\Approval;
use KimaiPlugin\ApprovalBundle\Entity\ApprovalNotification;

/**
 * @extends ServiceEntityRepository<ApprovalNotification>
 */
class ApprovalNotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApprovalNotification::class);
    }

    public function createForUser(
        User $recipient,
        string $type,
        string $message,
        ?string $url = null,
        ?Approval $approval = null
    ): ApprovalNotification {
        $notification = (new ApprovalNotification())
            ->setUser($recipient)
            ->setType($type)
            ->setMessage($message)
            ->setUrl($url)
            ->setApproval($approval);

        $em = $this->getEntityManager();
        $em->persist($notification);
        $em->flush();

        return $notification;
    }

    /**
     * @return ApprovalNotification[]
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

    /**
     * Full history for one user (newest first).
     *
     * @return ApprovalNotification[]
     */
    public function findHistoryForUser(
        User $user,
        ?string $status = null,
        ?string $type = null,
        int $limit = 200
    ): array {
        $qb = $this->createQueryBuilder('n')
            ->andWhere('n.user = :user')
            ->setParameter('user', $user)
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($status === 'unread') {
            $qb->andWhere('n.readAt IS NULL');
        } elseif ($status === 'read') {
            $qb->andWhere('n.readAt IS NOT NULL');
        }

        if ($type !== null && $type !== '' && $type !== 'all') {
            $qb->andWhere('n.type = :type')
                ->setParameter('type', $type);
        }

        return $qb->getQuery()->getResult();
    }

    public function countUnreadForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('n.user = :user')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->andWhere('n.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function markRead(ApprovalNotification $notification, User $user): bool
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

    public function markAllReadForUser(User $user): int
    {
        return $this->createQueryBuilder('n')
            ->update()
            ->set('n.readAt', ':now')
            ->andWhere('n.user = :user')
            ->andWhere('n.readAt IS NULL')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }
}
