<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Controller\Reporting;

use App\Controller\AbstractController;
use App\Export\Spreadsheet\Writer\BinaryFileResponseWriter;
use App\Export\Spreadsheet\Writer\XlsxWriter;
use App\Utils\PageSetup;
use KimaiPlugin\AdvancedReportingBundle\Form\ReportFilterForm;
use KimaiPlugin\AdvancedReportingBundle\Reporting\ReportFilterQuery;
use PhpOffice\PhpSpreadsheet\Reader\Html;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractAdvancedReportController extends AbstractController
{
    /**
     * @param array<string, mixed> $formOptions
     */
    protected function createFilterQuery(Request $request, array $formOptions = []): ReportFilterQuery
    {
        $factory = $this->getDateTimeFactory();
        $end = $factory->createDateTime('today');
        $begin = $factory->createDateTime('first day of this month 00:00:00');

        $query = new ReportFilterQuery($this->getUser(), $begin, $end);
        $form = $this->createFormForGetRequest(ReportFilterForm::class, $query, $formOptions);
        $form->submit($request->query->all(), false);

        return $query;
    }

    /**
     * @param array<string, mixed> $formOptions
     */
    protected function createFilterForm(ReportFilterQuery $query, array $formOptions = [])
    {
        return $this->createFormForGetRequest(ReportFilterForm::class, $query, $formOptions)->createView();
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function renderReport(string $template, array $data, string $title, string $exportRoute): Response
    {
        $page = new PageSetup($title);
        $page->setTranslationDomain('messages');

        return $this->render('@AdvancedReporting/reporting/' . $template, array_merge($data, [
            'page_setup' => $page,
            'report_title' => $title,
            'export_route' => $exportRoute,
        ]));
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function exportSpreadsheet(string $template, array $data, string $filename): Response
    {
        $content = $this->renderView('@AdvancedReporting/reporting/' . $template, $data);
        $reader = new Html();
        $spreadsheet = $reader->loadFromString($content);
        $writer = new BinaryFileResponseWriter(new XlsxWriter(), $filename);

        return $writer->getFileResponse($spreadsheet);
    }
}
