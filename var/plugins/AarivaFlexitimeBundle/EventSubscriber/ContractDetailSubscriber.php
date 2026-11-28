<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\EventSubscriber;

use App\Event\WorkContractDetailControllerEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class ContractDetailSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly AuthorizationCheckerInterface $auth)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            WorkContractDetailControllerEvent::class => ['onDetail', 100],
        ];
    }

    public function onDetail(WorkContractDetailControllerEvent $event): void
    {
        if (!$this->auth->isGranted('aariva_flexitime')) {
            return;
        }

        $event->addController('KimaiPlugin\\AarivaFlexitimeBundle\\Controller\\ContractBoxController::balanceBox');
    }
}
