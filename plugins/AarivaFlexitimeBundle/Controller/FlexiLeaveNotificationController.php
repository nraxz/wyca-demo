<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Controller;

use App\Controller\AbstractController;
use App\Entity\User;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeaveNotification;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveNotificationRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/flexitime/notification')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
final class FlexiLeaveNotificationController extends AbstractController
{
    public function __construct(
        private readonly FlexiLeaveNotificationRepository $notificationRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[Route(path: '/{id}/open', name: 'aariva_flexitime_notification_open', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function open(int $id): Response
    {
        /** @var FlexiLeaveNotification|null $notification */
        $notification = $this->notificationRepository->find($id);
        if ($notification === null) {
            throw $this->createNotFoundException();
        }

        /** @var User $user */
        $user = $this->getUser();
        $this->notificationRepository->markRead($notification, $user);

        $target = $notification->getUrl();
        if ($target === null || $target === '') {
            $target = $this->urlGenerator->generate('aariva_flexitime_leave_index');
        }

        return new RedirectResponse($target);
    }
}
