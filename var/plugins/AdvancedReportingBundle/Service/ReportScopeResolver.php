<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Service;

use App\Entity\Team;
use App\Entity\User;
use App\Repository\UserRepository;
use KimaiPlugin\AdvancedReportingBundle\Reporting\ReportFilterQuery;
use KimaiPlugin\AdvancedReportingBundle\Repository\OrgAssignmentRepository;
use Symfony\Bundle\SecurityBundle\Security;

final class ReportScopeResolver
{
    public function __construct(
        private readonly Security $security,
        private readonly UserRepository $userRepository,
        private readonly OrgAssignmentRepository $orgAssignmentRepository,
    ) {
    }

    /**
     * Users visible for aggregated reporting for the current actor + filters.
     *
     * @return User[]
     */
    public function resolveUsers(ReportFilterQuery $query): array
    {
        $actor = $query->getUser();
        $users = [];

        if ($this->security->isGranted('view_all_data') || $this->security->isGranted('view_other_timesheet')) {
            if ($query->getTeam() !== null) {
                $users = $this->usersFromTeam($query->getTeam());
            } else {
                $users = $this->userRepository->findBy(['enabled' => true], ['username' => 'ASC']);
            }
        } else {
            $scoped = [];
            if ($actor->getId() !== null) {
                $scoped[$actor->getId()] = $actor;
            }
            foreach ($actor->getTeams() as $team) {
                if ($actor->isTeamleadOf($team) || $this->security->isGranted('view_team_member')) {
                    foreach ($this->usersFromTeam($team) as $member) {
                        if ($member->getId() !== null) {
                            $scoped[$member->getId()] = $member;
                        }
                    }
                }
            }
            $users = array_values($scoped);
        }

        if ($query->getDirectorate() !== null) {
            $allowedIds = [];
            foreach ($this->orgAssignmentRepository->findCoveringPeriod($query->getBegin(), $query->getEnd(), $query->getDirectorate()) as $assignment) {
                $user = $assignment->getUser();
                if ($user !== null && $user->getId() !== null) {
                    $allowedIds[$user->getId()] = true;
                }
            }
            $users = array_values(array_filter(
                $users,
                static fn (User $user): bool => $user->getId() !== null && isset($allowedIds[$user->getId()])
            ));
        }

        $member = $query->getMember();
        if ($member !== null && $member->getId() !== null) {
            $memberId = $member->getId();
            $users = array_values(array_filter(
                $users,
                static fn (User $user): bool => $user->getId() === $memberId
            ));
        }

        return $users;
    }

    /**
     * @return User[]
     */
    private function usersFromTeam(Team $team): array
    {
        $users = [];
        foreach ($team->getUsers() as $user) {
            if ($user->isEnabled()) {
                $users[$user->getId()] = $user;
            }
        }

        return array_values($users);
    }
}
