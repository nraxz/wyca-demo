<?php

/*
 * This file is part of the Aariva Flexitime plugin for Kimai.
 */

namespace KimaiPlugin\AarivaFlexitimeBundle\Service;

use App\Entity\User;
use App\WorkingTime\Model\Year;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\FlexiLeave;
use KimaiPlugin\AarivaFlexitimeBundle\Entity\ManualBooking;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\FlexiLeaveRepository;
use KimaiPlugin\AarivaFlexitimeBundle\Repository\ManualBookingRepository;

final class FlexitimeBalanceService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    private function bookingRepository(): ManualBookingRepository
    {
        /** @var ManualBookingRepository $repo */
        $repo = $this->entityManager->getRepository(ManualBooking::class);

        return $repo;
    }

    private function leaveRepository(): FlexiLeaveRepository
    {
        /** @var FlexiLeaveRepository $repo */
        $repo = $this->entityManager->getRepository(FlexiLeave::class);

        return $repo;
    }

    /**
     * @return array<ManualBooking>
     */
    public function getBookingsForYear(User $user, \DateTimeInterface $year): array
    {
        return $this->bookingRepository()->findForUserYear($user, $year);
    }

    /**
     * @return array<FlexiLeave>
     */
    public function getApprovedLeaveForYear(User $user, \DateTimeInterface $year): array
    {
        return $this->leaveRepository()->findApprovedForUserYear($user, $year);
    }

    /**
     * Balance in seconds: Σ(actual − expected) for days up to $until + manual bookings in year.
     * Time-Off does not alter expected hours; days away typically have zero actual and reduce the balance.
     */
    public function calculateBalance(Year $year, \DateTimeInterface $until): int
    {
        $balance = 0;

        foreach ($year->getMonths() as $month) {
            foreach ($month->getDays() as $day) {
                $workingTime = $day->getWorkingTime();
                if ($workingTime === null) {
                    continue;
                }
                if ($day->getDay() > $until) {
                    continue;
                }
                $balance += $workingTime->getActualTime() - $workingTime->getExpectedTime();
            }
        }

        foreach ($this->getBookingsForYear($year->getUser(), $year->getYear()) as $booking) {
            if ($booking->getBookingDate() > $until) {
                continue;
            }
            $balance += $booking->getDuration();
        }

        return $balance;
    }

    public function sumBookingsForMonth(User $user, \DateTimeInterface $month): int
    {
        $sum = 0;
        foreach ($this->getBookingsForYear($user, $month) as $booking) {
            if ($booking->getBookingDate()->format('Y-m') === $month->format('Y-m')) {
                $sum += $booking->getDuration();
            }
        }

        return $sum;
    }
}
