<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Service;

use App\Entity\User;

final class CapacityCalculator
{
    public function __construct(private readonly int $defaultDailyCapacitySeconds)
    {
    }

    public function capacitySecondsForUser(User $user, \DateTimeInterface $begin, \DateTimeInterface $end): int
    {
        $total = 0;
        $cursor = \DateTimeImmutable::createFromInterface($begin)->setTime(0, 0, 0);
        $last = \DateTimeImmutable::createFromInterface($end)->setTime(0, 0, 0);

        while ($cursor <= $last) {
            $daySeconds = $user->getWorkHoursForDay($cursor);
            if ($daySeconds <= 0 && (int) $cursor->format('N') <= 5) {
                $daySeconds = $this->defaultDailyCapacitySeconds;
            }
            $total += max(0, $daySeconds);
            $cursor = $cursor->modify('+1 day');
        }

        return $total;
    }
}
