<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Reporting;

use App\Entity\Customer;
use App\Entity\Team;
use App\Entity\User;
use App\Form\Model\DateRange;
use KimaiPlugin\AdvancedReportingBundle\Entity\Directorate;

final class ReportFilterQuery
{
    private DateRange $dateRange;
    private ?Directorate $directorate = null;
    private ?Team $team = null;
    private ?Customer $customer = null;
    private ?User $member = null;

    public function __construct(private readonly User $user, \DateTimeInterface $begin, \DateTimeInterface $end)
    {
        $this->dateRange = new DateRange();
        $this->dateRange->setBegin(\DateTime::createFromInterface($begin)->setTime(0, 0, 0));
        $this->dateRange->setEnd(\DateTime::createFromInterface($end)->setTime(23, 59, 59));
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getDateRange(): DateRange
    {
        return $this->dateRange;
    }

    public function setDateRange(DateRange $dateRange): void
    {
        $this->dateRange = $dateRange;
    }

    public function getBegin(): \DateTimeInterface
    {
        $begin = $this->dateRange->getBegin();
        if ($begin === null) {
            throw new \RuntimeException('Report begin date is required');
        }

        return $begin;
    }

    public function getEnd(): \DateTimeInterface
    {
        $end = $this->dateRange->getEnd();
        if ($end === null) {
            throw new \RuntimeException('Report end date is required');
        }

        return $end;
    }

    public function getDirectorate(): ?Directorate
    {
        return $this->directorate;
    }

    public function setDirectorate(?Directorate $directorate): void
    {
        $this->directorate = $directorate;
    }

    public function getTeam(): ?Team
    {
        return $this->team;
    }

    public function setTeam(?Team $team): void
    {
        $this->team = $team;
    }

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): void
    {
        $this->customer = $customer;
    }

    public function getMember(): ?User
    {
        return $this->member;
    }

    public function setMember(?User $member): void
    {
        $this->member = $member;
    }
}
