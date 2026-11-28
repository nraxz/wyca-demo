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

#[Route(path: '/reporting/advanced/adoption')]
#[IsGranted('view_reporting')]
#[IsGranted('aariva_report_adoption')]
final class AdoptionDataQualityController extends AbstractAdvancedReportController
{
    #[Route(path: '', name: 'aariva_report_adoption', methods: ['GET'])]
    public function __invoke(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);
        $data = $service->adoptionAndDataQuality($query);

        return $this->renderReport('adoption_dq.html.twig', [
            'form' => $this->createFilterForm($query),
            'summary' => $data['summary'],
            'rows' => $data['users'],
        ], 'advanced_reporting.adoption_dq', 'aariva_report_adoption_export');
    }

    #[Route(path: '/export', name: 'aariva_report_adoption_export', methods: ['GET'])]
    public function export(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);
        $data = $service->adoptionAndDataQuality($query);

        return $this->exportSpreadsheet('adoption_dq_export.html.twig', [
            'summary' => $data['summary'],
            'rows' => $data['users'],
        ], 'aariva-adoption-dq');
    }
}
