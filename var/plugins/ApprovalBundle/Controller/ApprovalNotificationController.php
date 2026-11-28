<?php

/*
 * This file is part of the Kimai time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ApprovalBundle\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Utils\PageSetup;
use KimaiPlugin\ApprovalBundle\Entity\ApprovalNotification;
use KimaiPlugin\ApprovalBundle\Repository\ApprovalNotificationRepository;
use KimaiPlugin\ApprovalBundle\Toolbox\SettingsTool;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/approval/notification')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
class ApprovalNotificationController extends BaseApprovalController
{
    public function __construct(
        private ApprovalNotificationRepository $notificationRepository,
        private UserRepository $userRepository,
        private SettingsTool $settingsTool,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    #[Route(path: '/', name: 'approval_notification_history', methods: ['GET'])]
    public function historyAction(Request $request): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $viewUser = $currentUser;
        $canViewOthers = $this->canManageAllPerson();

        $requestedUserId = $request->query->getInt('user');
        if ($canViewOthers && $requestedUserId > 0) {
            $candidate = $this->userRepository->find($requestedUserId);
            if ($candidate instanceof User) {
                $viewUser = $candidate;
            }
        }

        $status = (string) $request->query->get('status', 'all');
        if (!\in_array($status, ['all', 'unread', 'read'], true)) {
            $status = 'all';
        }

        $type = (string) $request->query->get('type', 'all');
        if (!\in_array($type, ['all', ApprovalNotification::TYPE_SUBMITTED, ApprovalNotification::TYPE_APPROVED, ApprovalNotification::TYPE_DENIED], true)) {
            $type = 'all';
        }

        $notifications = $this->notificationRepository->findHistoryForUser(
            $viewUser,
            $status === 'all' ? null : $status,
            $type
        );

        $page = new PageSetup('notification.history_title');
        $page->setActionName('approval_notifications');

        $users = [];
        if ($canViewOthers) {
            $users = $this->userRepository->findBy(['enabled' => true], ['username' => 'ASC']);
        }

        return $this->render('@Approval/notifications.html.twig', array_merge(
            $this->getDefaultTemplateParams($this->settingsTool),
            [
                'page_setup' => $page,
                'current_tab' => 'notifications',
                'notifications' => $notifications,
                'view_user' => $viewUser,
                'current_user' => $currentUser,
                'can_view_others' => $canViewOthers,
                'users' => $users,
                'filter_status' => $status,
                'filter_type' => $type,
                'unread_count' => $this->notificationRepository->countUnreadForUser($viewUser),
                'total_count' => $this->notificationRepository->countForUser($viewUser),
            ]
        ));
    }

    #[Route(path: '/{id}/open', name: 'approval_notification_open', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function openAction(ApprovalNotification $notification): Response
    {
        $user = $this->getUser();
        $this->notificationRepository->markRead($notification, $user);

        $target = $notification->getUrl();
        if ($target === null || $target === '') {
            $target = $this->urlGenerator->generate('approval_notification_history');
        }

        return new RedirectResponse($target);
    }

    #[Route(path: '/mark-all-read', name: 'approval_notification_mark_all_read', methods: ['POST', 'GET'])]
    public function markAllReadAction(Request $request): RedirectResponse
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        $targetUser = $currentUser;

        // Admins may mark another user's inbox read when viewing their history
        $requestedUserId = $request->query->getInt('user');
        if ($this->canManageAllPerson() && $requestedUserId > 0) {
            $candidate = $this->userRepository->find($requestedUserId);
            if ($candidate instanceof User) {
                $targetUser = $candidate;
            }
        }

        $this->notificationRepository->markAllReadForUser($targetUser);

        return new RedirectResponse($this->urlGenerator->generate('approval_notification_history', [
            'user' => $targetUser->getId() !== $currentUser->getId() ? $targetUser->getId() : null,
        ]));
    }
}
