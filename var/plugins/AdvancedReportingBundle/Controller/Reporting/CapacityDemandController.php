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

#[Route(path: '/reporting/advanced/capacity')]
#[IsGranted('view_reporting')]
#[IsGranted('aariva_report_capacity')]
final class CapacityDemandController extends AbstractAdvancedReportController
{
    #[Route(path: '', name: 'aariva_report_capacity', methods: ['GET'])]
    public function __invoke(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);

        return $this->renderReport('capacity_demand.html.twig', [
            'form' => $this->createFilterForm($query),
            'rows' => $service->capacityAndDemand($query),
        ], 'advanced_reporting.capacity_demand', 'aariva_report_capacity_export');
    }

    #[Route(path: '/export', name: 'aariva_report_capacity_export', methods: ['GET'])]
    public function export(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);

        return $this->exportSpreadsheet('capacity_demand_export.html.twig', [
            'rows' => $service->capacityAndDemand($query),
        ], 'aariva-capacity-demand');
    }
}
