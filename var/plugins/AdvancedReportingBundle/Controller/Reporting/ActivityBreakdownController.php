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

#[Route(path: '/reporting/advanced/activity')]
#[IsGranted('view_reporting')]
#[IsGranted('aariva_report_activity')]
final class ActivityBreakdownController extends AbstractAdvancedReportController
{
    #[Route(path: '', name: 'aariva_report_activity', methods: ['GET'])]
    public function __invoke(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);

        return $this->renderReport('activity_breakdown.html.twig', [
            'form' => $this->createFilterForm($query),
            'rows' => $service->activityBreakdown($query),
        ], 'advanced_reporting.activity_breakdown', 'aariva_report_activity_export');
    }

    #[Route(path: '/export', name: 'aariva_report_activity_export', methods: ['GET'])]
    public function export(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);

        return $this->exportSpreadsheet('activity_breakdown_export.html.twig', [
            'rows' => $service->activityBreakdown($query),
        ], 'aariva-activity-breakdown');
    }
}
