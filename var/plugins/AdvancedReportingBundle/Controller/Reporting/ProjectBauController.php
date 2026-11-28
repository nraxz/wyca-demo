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

#[Route(path: '/reporting/advanced/project-bau')]
#[IsGranted('view_reporting')]
#[IsGranted('aariva_report_project_bau')]
final class ProjectBauController extends AbstractAdvancedReportController
{
    #[Route(path: '', name: 'aariva_report_project_bau', methods: ['GET'])]
    public function __invoke(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);

        return $this->renderReport('project_bau.html.twig', [
            'form' => $this->createFilterForm($query),
            'rows' => $service->projectVersusBau($query),
        ], 'advanced_reporting.project_bau', 'aariva_report_project_bau_export');
    }

    #[Route(path: '/export', name: 'aariva_report_project_bau_export', methods: ['GET'])]
    public function export(Request $request, ReportAggregationService $service): Response
    {
        $query = $this->createFilterQuery($request);

        return $this->exportSpreadsheet('project_bau_export.html.twig', [
            'rows' => $service->projectVersusBau($query),
        ], 'aariva-project-bau');
    }
}
