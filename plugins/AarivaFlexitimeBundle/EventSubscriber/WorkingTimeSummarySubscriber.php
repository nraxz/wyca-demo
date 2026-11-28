<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\EventSubscriber;

use App\Event\WorkingTimeYearEvent;
use App\Event\WorkingTimeYearSummaryEvent;
use App\WorkingTime\Model\DayAddon;
use App\WorkingTime\Model\YearSummary;
use KimaiPlugin\AarivaFlexitimeBundle\Service\FlexitimeBalanceService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class WorkingTimeSummarySubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly FlexitimeBalanceService $balanceService)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            WorkingTimeYearSummaryEvent::class => ['onYearSummary', 100],
            WorkingTimeYearEvent::class => ['onYear', 100],
        ];
    }

    public function onYearSummary(WorkingTimeYearSummaryEvent $event): void
    {
        $year = $event->getYear();
        $user = $year->getUser();
        $until = $event->getUntil();

        $summary = new YearSummary($year->getYear(), 'aariva_flexitime.manual_bookings');
        $hasAny = false;

        foreach ($this->balanceService->getBookingsForYear($user, $year->getYear()) as $booking) {
            if ($booking->getBookingDate() > $until) {
                continue;
            }
            $hasAny = true;
            $monthSummary = $summary->getMonth($booking->getBookingDate());
            $monthSummary->setActualTime($monthSummary->getActualTime() + $booking->getDuration());
        }

        if ($hasAny) {
            $event->addSummary($summary);
        }
    }

    public function onYear(WorkingTimeYearEvent $event): void
    {
        $year = $event->getYear();
        $user = $year->getUser();

        foreach ($this->balanceService->getApprovedLeaveForYear($user, $year->getYear()) as $leave) {
            foreach ($year->getMonths() as $month) {
                foreach ($month->getDays() as $day) {
                    if (!$leave->coversDate($day->getDay())) {
                        continue;
                    }
                    if ($day->isLocked()) {
                        continue;
                    }
                    $title = 'aariva_flexitime.flexi_leave';
                    if ($leave->getComment()) {
                        $title .= ': ' . $leave->getComment();
                    }
                    $day->addAddon(new DayAddon($title, 0, 0, 'holiday'));
                }
            }
        }

        foreach ($this->balanceService->getBookingsForYear($user, $year->getYear()) as $booking) {
            $dateKey = $booking->getBookingDate()->format('Y-m-d');
            foreach ($year->getMonths() as $month) {
                foreach ($month->getDays() as $day) {
                    if ($day->getDay()->format('Y-m-d') !== $dateKey) {
                        continue;
                    }
                    if ($day->isLocked()) {
                        continue;
                    }
                    $label = 'aariva_flexitime.manual_booking';
                    if ($booking->getComment() !== '') {
                        $label .= ': ' . $booking->getComment();
                    }
                    // duration 0: do not alter day actual (bookings are accounted in YearSummary)
                    $day->addAddon(new DayAddon($label, 0, abs($booking->getDuration()), 'holiday'));
                }
            }
        }
    }
}
