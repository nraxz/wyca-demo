<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\EventSubscriber;

use App\Event\ConfigureMainMenuEvent;
use App\Utils\MenuItemModel;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class MenuSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly Security $security)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConfigureMainMenuEvent::class => ['onMenu', 90],
        ];
    }

    public function onMenu(ConfigureMainMenuEvent $event): void
    {
        if (!$this->security->isGranted('IS_AUTHENTICATED_REMEMBERED')) {
            return;
        }

        $contract = $event->findById('contract');
        if ($contract === null) {
            return;
        }

        if ($this->security->isGranted('aariva_flexitime_leave')) {
            $contract->addChild(new MenuItemModel(
                'aariva_flexitime_leave',
                'aariva_flexitime.flexi_leave',
                'aariva_flexitime_leave_index',
                [],
                'time-off'
            ));
        }

        if ($this->security->isGranted('aariva_flexitime_booking')) {
            $contract->addChild(new MenuItemModel(
                'aariva_flexitime_booking',
                'aariva_flexitime.manual_bookings',
                'aariva_flexitime_booking_index',
                [],
                'money'
            ));
        }
    }
}
