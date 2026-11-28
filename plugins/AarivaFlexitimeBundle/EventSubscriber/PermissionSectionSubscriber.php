<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\EventSubscriber;

use App\Event\PermissionSectionsEvent;
use App\Model\PermissionSection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class PermissionSectionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            PermissionSectionsEvent::class => ['onPermissionSections'],
        ];
    }

    public function onPermissionSections(PermissionSectionsEvent $event): void
    {
        $event->addSection(new PermissionSection('Aariva Flexitime', 'aariva_flexitime'));
    }
}
