<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Controller;

use App\Controller\AbstractController;
use App\WorkingTime\Model\BoxConfiguration;
use App\WorkingTime\Model\Year;
use KimaiPlugin\AarivaFlexitimeBundle\Service\FlexitimeBalanceService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('aariva_flexitime')]
final class ContractBoxController extends AbstractController
{
    public function balanceBox(
        Year $year,
        BoxConfiguration $boxConfiguration,
        FlexitimeBalanceService $balanceService
    ): Response {
        $now = $this->getDateTimeFactory($year->getUser())->createDateTime();
        $balance = $balanceService->calculateBalance($year, $now);
        $bookings = $balanceService->getBookingsForYear($year->getUser(), $year->getYear());

        return $this->render('@AarivaFlexitime/contract/balance_box.html.twig', [
            'year' => $year,
            'balance' => $balance,
            'bookings' => $bookings,
            'box_configuration' => $boxConfiguration,
            'user' => $year->getUser(),
        ]);
    }
}
