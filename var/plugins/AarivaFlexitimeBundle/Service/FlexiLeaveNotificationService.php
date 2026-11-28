<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Service;

use App\Entity\User;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeaveNotification;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveNotificationRepository;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * In-app notifications for flexi leave:
 * - supervisors / team leads when a request is submitted or resubmitted
 * - requester when approved or rejected
 */
final class FlexiLeaveNotificationService
{
    public function __construct(
        private readonly FlexiLeaveNotificationRepository $notificationRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function notifyApproversOnSubmit(FlexiLeave $leave, bool $resubmitted = false): void
    {
        $requester = $leave->getUser();
        if ($requester === null) {
            return;
        }

        $url = $this->urlGenerator->generate('aariva_flexitime_leave_index');
        $range = $this->formatRange($leave);
        $messageKey = $resubmitted
            ? 'aariva_flexitime.notification.resubmitted'
            : 'aariva_flexitime.notification.submitted';
        $message = \sprintf(
            '%s %s (%s)',
            $requester->getDisplayName(),
            $this->translator->trans($messageKey),
            $range
        );

        foreach ($this->resolveApprovers($requester) as $approver) {
            if ($approver->getId() === $requester->getId()) {
                continue;
            }
            $this->notificationRepository->createForUser(
                $approver,
                FlexiLeaveNotification::TYPE_SUBMITTED,
                $message,
                $url,
                $leave
            );
        }
    }

    public function notifyRequesterOnDecision(FlexiLeave $leave, User $actor, bool $approved): void
    {
        $requester = $leave->getUser();
        if ($requester === null) {
            return;
        }

        $url = $this->urlGenerator->generate(
            $approved ? 'aariva_flexitime_leave_index' : 'aariva_flexitime_leave_edit',
            $approved ? [] : ['id' => $leave->getId()]
        );
        $range = $this->formatRange($leave);
        $type = $approved ? FlexiLeaveNotification::TYPE_APPROVED : FlexiLeaveNotification::TYPE_REJECTED;
        $messageKey = $approved
            ? 'aariva_flexitime.notification.approved'
            : 'aariva_flexitime.notification.rejected';

        $message = \sprintf(
            '%s %s (%s)',
            $actor->getDisplayName(),
            $this->translator->trans($messageKey),
            $range
        );

        if (!$approved && $leave->getRejectionComment()) {
            $message .= ' — ' . $leave->getRejectionComment();
            if (\strlen($message) > 500) {
                $message = substr($message, 0, 497) . '...';
            }
        }

        $this->notificationRepository->createForUser(
            $requester,
            $type,
            $message,
            $url,
            $leave
        );
    }

    /**
     * @return User[]
     */
    private function resolveApprovers(User $requester): array
    {
        $byId = [];

        $supervisor = $requester->getSupervisor();
        if ($supervisor instanceof User && $supervisor->isEnabled()) {
            $byId[$supervisor->getId()] = $supervisor;
        }

        foreach ($requester->getTeams() as $team) {
            foreach ($team->getTeamleads() as $teamlead) {
                if (!$teamlead->isEnabled()) {
                    continue;
                }
                $byId[$teamlead->getId()] = $teamlead;
            }
        }

        return array_values($byId);
    }

    private function formatRange(FlexiLeave $leave): string
    {
        $start = $leave->getStartDate()->format('Y-m-d');
        $end = $leave->getEndDate()->format('Y-m-d');
        $days = $leave->getDayCount();
        $unit = $days === 1
            ? $this->translator->trans('aariva_flexitime.day')
            : $this->translator->trans('aariva_flexitime.days');

        return \sprintf('%s → %s, %d %s', $start, $end, $days, $unit);
    }
}
