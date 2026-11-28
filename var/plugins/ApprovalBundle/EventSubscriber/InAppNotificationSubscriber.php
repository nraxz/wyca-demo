<?php

/*
 * This file is part of the Kimai time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ApprovalBundle\EventSubscriber;

use App\Entity\User;
use KimaiPlugin\ApprovalBundle\Entity\ApprovalNotification;
use KimaiPlugin\ApprovalBundle\Repository\ApprovalNotificationRepository;
use KevinPapst\TablerBundle\Event\NotificationEvent;
use KevinPapst\TablerBundle\Model\NotificationModel;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Surfaces unread approval notifications in the Tabler bell for the current user only.
 */
final class InAppNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private ApprovalNotificationRepository $notificationRepository,
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            NotificationEvent::class => ['onNotifications', 50],
        ];
    }

    public function onNotifications(NotificationEvent $event): void
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        $unread = $this->notificationRepository->findUnreadForUser($user);
        if ($unread !== []) {
            $event->setShowBadgeTotal(true);

            foreach ($unread as $notification) {
                $model = new NotificationModel(
                    'approval-notification-' . $notification->getId(),
                    $notification->getMessage(),
                    $this->mapType($notification->getType())
                );
                $model->setUrl(
                    $this->urlGenerator->generate('approval_notification_open', [
                        'id' => $notification->getId(),
                    ])
                );
                $model->setActive(true);
                $model->setWithBadge(true);
                $model->setBadgeAnimated(true);

                $event->addNotification($model);
            }
        }

        $history = new NotificationModel(
            'approval-notification-history',
            $this->translator->trans('notification.view_all'),
            'info'
        );
        $history->setUrl($this->urlGenerator->generate('approval_notification_history'));
        $history->setWithBadge(false);
        $history->setBadgeAnimated(false);
        $event->addNotification($history);
    }

    private function mapType(string $type): string
    {
        return match ($type) {
            ApprovalNotification::TYPE_APPROVED => 'success',
            ApprovalNotification::TYPE_DENIED => 'danger',
            default => 'warning',
        };
    }
}
