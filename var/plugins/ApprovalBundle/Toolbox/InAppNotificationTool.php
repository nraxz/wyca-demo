<?php

/*
 * This file is part of the Kimai time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace KimaiPlugin\ApprovalBundle\Toolbox;

use App\Entity\User;
use KimaiPlugin\ApprovalBundle\Entity\Approval;
use KimaiPlugin\ApprovalBundle\Entity\ApprovalNotification;
use KimaiPlugin\ApprovalBundle\Entity\ApprovalStatus;
use KimaiPlugin\ApprovalBundle\Repository\ApprovalNotificationRepository;
use KimaiPlugin\ApprovalBundle\Repository\ApprovalRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Creates in-app notifications for the two end users of an approval flow only:
 * - team leads of the submitter (when a week is submitted)
 * - the submitter (when a week is approved or denied)
 *
 * Super-admins and unrelated users are never notified here.
 */
final class InAppNotificationTool
{
    public function __construct(
        private ApprovalNotificationRepository $notificationRepository,
        private ApprovalRepository $approvalRepository,
        private Formatting $formatting,
        private TranslatorInterface $translator
    ) {
    }

    public function notifyTeamleadsOnSubmit(Approval $approval): void
    {
        $submitter = $approval->getUser();
        $week = $this->formatting->parseDate(clone $approval->getStartDate());
        $url = $this->approvalRepository->getUrl(
            (string) $submitter->getId(),
            $approval->getStartDate()->format('Y-m-d')
        );

        $message = \sprintf(
            '%s %s (%s)',
            $submitter->getDisplayName(),
            $this->translator->trans('notification.submitted'),
            $week
        );

        foreach ($this->resolveTeamleads($submitter) as $teamlead) {
            // Never notify the submitter about their own submission
            if ($teamlead->getId() === $submitter->getId()) {
                continue;
            }

            $this->notificationRepository->createForUser(
                $teamlead,
                ApprovalNotification::TYPE_SUBMITTED,
                $message,
                $url,
                $approval
            );
        }
    }

    public function notifySubmitterOnStatusChange(Approval $approval, string $approverDisplayName): void
    {
        $history = $approval->getHistory();
        if ($history === null || \count($history) === 0) {
            return;
        }

        $latest = $history[\count($history) - 1];
        $status = $latest->getStatus()->getName();

        if (!\in_array($status, [ApprovalStatus::APPROVED, ApprovalStatus::DENIED], true)) {
            return;
        }

        $submitter = $approval->getUser();
        $week = $this->formatting->parseDate(clone $approval->getStartDate());
        $url = $this->approvalRepository->getUrl(
            (string) $submitter->getId(),
            $approval->getStartDate()->format('Y-m-d')
        );

        $type = $status === ApprovalStatus::APPROVED
            ? ApprovalNotification::TYPE_APPROVED
            : ApprovalNotification::TYPE_DENIED;

        $messageKey = $status === ApprovalStatus::APPROVED
            ? 'notification.approved'
            : 'notification.denied';

        $message = \sprintf(
            '%s %s (%s)',
            $approverDisplayName,
            $this->translator->trans($messageKey),
            $week
        );

        $this->notificationRepository->createForUser(
            $submitter,
            $type,
            $message,
            $url,
            $approval
        );
    }

    /**
     * @return User[]
     */
    private function resolveTeamleads(User $submitter): array
    {
        $byId = [];
        foreach ($submitter->getTeams() as $team) {
            foreach ($team->getTeamleads() as $teamlead) {
                if (!$teamlead->isEnabled()) {
                    continue;
                }
                $byId[$teamlead->getId()] = $teamlead;
            }
        }

        return array_values($byId);
    }
}
