<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\EventSubscriber;

use App\Entity\User;
use KevinPapst\TablerBundle\Event\NotificationEvent;
use KevinPapst\TablerBundle\Model\NotificationModel;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeaveNotification;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveNotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Shows unread flexi-leave notifications in the Tabler bell.
 */
final class FlexiLeaveNotificationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        private readonly FlexiLeaveNotificationRepository $notificationRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            NotificationEvent::class => ['onNotifications', 40],
        ];
    }

    public function onNotifications(NotificationEvent $event): void
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        $unread = $this->notificationRepository->findUnreadForUser($user);
        if ($unread === []) {
            return;
        }

        $event->setShowBadgeTotal(true);

        foreach ($unread as $notification) {
            $model = new NotificationModel(
                'aariva-flexitime-notification-' . $notification->getId(),
                $notification->getMessage(),
                $this->mapType($notification->getType())
            );
            $model->setUrl(
                $this->urlGenerator->generate('aariva_flexitime_notification_open', [
                    'id' => $notification->getId(),
                ])
            );
            $model->setActive(true);
            $model->setWithBadge(true);
            $model->setBadgeAnimated(true);

            $event->addNotification($model);
        }
    }

    private function mapType(string $type): string
    {
        return match ($type) {
            FlexiLeaveNotification::TYPE_APPROVED => 'success',
            FlexiLeaveNotification::TYPE_REJECTED => 'danger',
            default => 'warning',
        };
    }
}
