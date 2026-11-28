<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\EventSubscriber;

use App\Event\PageActionsEvent;
use App\EventSubscriber\Actions\AbstractActionsSubscriber;
use App\WorkingTime\Model\Month;
use App\WorkingTime\Model\Year;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ContractMonthActionsSubscriber extends AbstractActionsSubscriber
{
    public function __construct(
        AuthorizationCheckerInterface $auth,
        UrlGeneratorInterface $urlGenerator,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct($auth, $urlGenerator);
    }

    public static function getActionName(): string
    {
        return 'contract_month';
    }

    public function onActions(PageActionsEvent $event): void
    {
        $payload = $event->getPayload();
        if (!isset($payload['month'], $payload['year'])) {
            return;
        }

        $month = $payload['month'];
        $year = $payload['year'];
        if (!$month instanceof Month || !$year instanceof Year) {
            return;
        }

        $user = $month->getUser();
        $monthDate = $month->getMonth();

        if ($month->isLocked()) {
            if ($this->isGranted('aariva_flexitime_unlock')) {
                $event->addAction('unlock', [
                    'url' => $this->path('aariva_flexitime_month_unlock', [
                        'user' => $user->getId(),
                        'year' => $monthDate->format('Y'),
                        'month' => $monthDate->format('m'),
                    ]),
                    'title' => 'aariva_flexitime.unlock_month',
                    'icon' => 'unlocked',
                    'class' => 'confirmation-link',
                    // Pre-translate: plugin keys are not in the JS catalogue
                    'attr' => [
                        'data-question' => $this->translator->trans('aariva_flexitime.confirm_unlock_friendly'),
                    ],
                ]);
            }
        } else {
            if ($this->isGranted('aariva_flexitime_approve')) {
                $event->addAction('lock', [
                    'url' => $this->path('aariva_flexitime_month_lock', [
                        'user' => $user->getId(),
                        'year' => $monthDate->format('Y'),
                        'month' => $monthDate->format('m'),
                    ]),
                    'title' => 'aariva_flexitime.lock_month',
                    'icon' => 'locked',
                    'class' => 'confirmation-link',
                    'attr' => [
                        'data-question' => $this->translator->trans('aariva_flexitime.confirm_lock_friendly'),
                    ],
                ]);
            }
        }

        if ($this->isGranted('aariva_flexitime')) {
            $event->addAction('pdf', [
                'url' => $this->path('aariva_flexitime_month_pdf', [
                    'user' => $user->getId(),
                    'year' => $monthDate->format('Y'),
                    'month' => $monthDate->format('m'),
                ]),
                'title' => 'aariva_flexitime.month_pdf',
                'icon' => 'pdf',
                'target' => '_blank',
            ]);
        }
    }
}
