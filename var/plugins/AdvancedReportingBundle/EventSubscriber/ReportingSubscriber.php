<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\EventSubscriber;

use App\Event\ReportingEvent;
use App\Reporting\Report;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ReportingSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly Security $security)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ReportingEvent::class => ['onReporting'],
        ];
    }

    public function onReporting(ReportingEvent $event): void
    {
        $reports = [
            'aariva_report_capacity' => [
                'id' => 'aariva_capacity_demand',
                'route' => 'aariva_report_capacity',
                'label' => 'advanced_reporting.capacity_demand',
                'icon' => 'users',
            ],
            'aariva_report_activity' => [
                'id' => 'aariva_activity_breakdown',
                'route' => 'aariva_report_activity',
                'label' => 'advanced_reporting.activity_breakdown',
                'icon' => 'project',
            ],
            'aariva_report_project_bau' => [
                'id' => 'aariva_project_bau',
                'route' => 'aariva_report_project_bau',
                'label' => 'advanced_reporting.project_bau',
                'icon' => 'project',
            ],
            'aariva_report_finance' => [
                'id' => 'aariva_finance_capitalisation',
                'route' => 'aariva_report_finance',
                'label' => 'advanced_reporting.finance_capitalisation',
                'icon' => 'customer',
            ],
            'aariva_report_adoption' => [
                'id' => 'aariva_adoption_dq',
                'route' => 'aariva_report_adoption',
                'label' => 'advanced_reporting.adoption_dq',
                'icon' => 'user',
            ],
        ];

        foreach ($reports as $permission => $definition) {
            if (!$this->security->isGranted($permission)) {
                continue;
            }
            $event->addReport(new Report(
                $definition['id'],
                $definition['route'],
                $definition['label'],
                $definition['icon'],
                'messages'
            ));
        }
    }
}
