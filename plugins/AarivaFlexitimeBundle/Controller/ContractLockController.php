<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Controller;

use App\Controller\AbstractController;
use App\Entity\User;
use App\Repository\UserRepository;
use App\WorkingTime\WorkingTimeService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/flexitime')]
#[IsGranted('aariva_flexitime')]
final class ContractLockController extends AbstractController
{
    public function __construct(
        private readonly WorkingTimeService $workingTimeService,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route(path: '/lock/{user}/{year}/{month}', name: 'aariva_flexitime_month_lock', methods: ['GET', 'POST'], requirements: ['user' => '\d+', 'year' => '\d{4}', 'month' => '\d{1,2}'])]
    #[IsGranted('aariva_flexitime_approve')]
    public function lock(int $user, int $year, int $month): Response
    {
        $profile = $this->getProfileUser($user);
        $monthDate = $this->createMonthDate($profile, $year, $month);
        $now = $this->getDateTimeFactory($profile)->createDateTime();
        $monthModel = $this->workingTimeService->getMonth($profile, $monthDate, $now);

        if ($monthModel->isLocked()) {
            $this->flashSuccess('aariva_flexitime.already_locked');

            return $this->redirectToContract($profile, $year);
        }

        // Cascade: lock this month and all earlier unlocked months in the year
        $yearModel = $this->workingTimeService->getYear($profile, $monthDate, $now);
        $approvalDate = $now;
        foreach ($yearModel->getMonths() as $candidate) {
            if ($candidate->getMonth() > $monthDate) {
                continue;
            }
            if ($candidate->isLocked()) {
                continue;
            }
            $this->workingTimeService->approveMonth($profile, $candidate, $approvalDate, $this->getUser());
        }

        $this->flashSuccess('aariva_flexitime.locked');

        return $this->redirectToContract($profile, $year);
    }

    #[Route(path: '/unlock/{user}/{year}/{month}', name: 'aariva_flexitime_month_unlock', methods: ['GET', 'POST'], requirements: ['user' => '\d+', 'year' => '\d{4}', 'month' => '\d{1,2}'])]
    #[IsGranted('aariva_flexitime_unlock')]
    public function unlock(int $user, int $year, int $month): Response
    {
        $profile = $this->getProfileUser($user);
        $monthDate = $this->createMonthDate($profile, $year, $month);
        $now = $this->getDateTimeFactory($profile)->createDateTime();
        $yearModel = $this->workingTimeService->getYear($profile, $monthDate, $now);

        // Cascade unlock: this month and all later locked months
        foreach ($yearModel->getMonths() as $candidate) {
            if ($candidate->getMonth() < $monthDate) {
                continue;
            }
            if (!$candidate->isLocked()) {
                continue;
            }
            $this->workingTimeService->unlockMonth($candidate, $this->getUser());
        }

        $this->flashSuccess('aariva_flexitime.unlocked');

        return $this->redirectToContract($profile, $year);
    }

    #[Route(path: '/pdf/{user}/{year}/{month}', name: 'aariva_flexitime_month_pdf', methods: ['GET'], requirements: ['user' => '\d+', 'year' => '\d{4}', 'month' => '\d{1,2}'])]
    public function pdf(int $user, int $year, int $month): Response
    {
        $profile = $this->getProfileUser($user);
        $monthDate = $this->createMonthDate($profile, $year, $month);
        $now = $this->getDateTimeFactory($profile)->createDateTime();
        $monthModel = $this->workingTimeService->getMonth($profile, $monthDate, $now);

        return $this->render('@AarivaFlexitime/contract/month_pdf.html.twig', [
            'user' => $profile,
            'month' => $monthModel,
            'now' => $now,
        ]);
    }

    private function getProfileUser(int $userId): User
    {
        $profile = $this->userRepository->find($userId);
        if ($profile === null) {
            throw $this->createNotFoundException();
        }
        if (!$this->isGranted('hours', $profile)) {
            throw $this->createAccessDeniedException();
        }

        return $profile;
    }

    private function createMonthDate(User $profile, int $year, int $month): \DateTimeImmutable
    {
        $factory = $this->getDateTimeFactory($profile);
        $start = $factory->getStartOfMonth(\sprintf('%04d-%02d-01', $year, $month));

        return \DateTimeImmutable::createFromMutable($start);
    }

    private function redirectToContract(User $profile, int $year): Response
    {
        return $this->redirectToRoute('user_contract', [
            'user' => $profile->getId(),
            'date' => \sprintf('%04d-01-01', $year),
        ]);
    }
}
