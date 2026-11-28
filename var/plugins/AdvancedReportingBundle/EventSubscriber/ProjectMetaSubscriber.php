<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\EventSubscriber;

use App\Entity\ProjectMeta;
use App\Event\ProjectMetaDefinitionEvent;
use App\Form\Type\YesNoType;
use KimaiPlugin\AdvancedReportingBundle\Service\WorkTypeResolver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

final class ProjectMetaSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            ProjectMetaDefinitionEvent::class => ['onMetaDefinition', 100],
        ];
    }

    public function onMetaDefinition(ProjectMetaDefinitionEvent $event): void
    {
        $project = $event->getEntity();

        $project->setMetaField(
            (new ProjectMeta())
                ->setName(WorkTypeResolver::META_WORK_TYPE)
                ->setLabel('advanced_reporting.meta.work_type')
                ->setType(ChoiceType::class)
                ->setIsVisible(true)
                ->setOptions([
                    'label' => 'advanced_reporting.meta.work_type',
                    'choices' => [
                        'advanced_reporting.work_type.project' => WorkTypeResolver::TYPE_PROJECT,
                        'advanced_reporting.work_type.bau' => WorkTypeResolver::TYPE_BAU,
                    ],
                    'required' => false,
                ])
                ->setOrder(10)
        );

        $project->setMetaField(
            (new ProjectMeta())
                ->setName(WorkTypeResolver::META_CAPITALISABLE)
                ->setLabel('advanced_reporting.meta.capitalisable')
                ->setType(YesNoType::class)
                ->setIsVisible(true)
                ->setOptions([
                    'label' => 'advanced_reporting.meta.capitalisable',
                ])
                ->setOrder(20)
        );

        $project->setMetaField(
            (new ProjectMeta())
                ->setName(WorkTypeResolver::META_COST_CENTRE)
                ->setLabel('advanced_reporting.meta.cost_centre')
                ->setType(TextType::class)
                ->setIsVisible(true)
                ->setOptions([
                    'label' => 'advanced_reporting.meta.cost_centre',
                    'required' => false,
                ])
                ->setOrder(30)
        );

        $project->setMetaField(
            (new ProjectMeta())
                ->setName(WorkTypeResolver::META_PIMS_CODE)
                ->setLabel('advanced_reporting.meta.pims_code')
                ->setType(TextType::class)
                ->setIsVisible(true)
                ->setOptions([
                    'label' => 'advanced_reporting.meta.pims_code',
                    'required' => false,
                ])
                ->setOrder(40)
        );
    }
}
