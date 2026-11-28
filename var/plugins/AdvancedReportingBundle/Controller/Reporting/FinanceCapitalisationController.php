<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Controller\Reporting;

use KimaiPlugin\AdvancedReportingBundle\Service\ReportAggregationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/reporting/advanced/finance')]
#[IsGranted('view_reporting')]
#[IsGranted('aariva_report_finance')]
final class FinanceCapitalisationController extends AbstractAdvancedReportController
{
    #[Route(path: '', name: 'aariva_report_finance', methods: ['GET'])]
    public function __invoke(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);
        $canViewRate = $this->isGranted('view_rate_own_timesheet') || $this->isGranted('view_rate_other_timesheet');

        return $this->renderReport('finance_capitalisation.html.twig', [
            'form' => $this->createFilterForm($query),
            'rows' => $service->financeAndCapitalisation($query),
            'show_rates' => $canViewRate,
        ], 'advanced_reporting.finance_capitalisation', 'aariva_report_finance_export');
    }

    #[Route(path: '/export', name: 'aariva_report_finance_export', methods: ['GET'])]
    public function export(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);
        $canViewRate = $this->isGranted('view_rate_own_timesheet') || $this->isGranted('view_rate_other_timesheet');

        return $this->exportSpreadsheet('finance_capitalisation_export.html.twig', [
            'rows' => $service->financeAndCapitalisation($query),
            'show_rates' => $canViewRate,
        ], 'aariva-finance-capitalisation');
    }
}
