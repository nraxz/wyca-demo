<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Entity;

use App\Entity\Project;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use KimaiPlugin\AdvancedReportingBundle\Repository\PlannedEffortRepository;

#[ORM\Entity(repositoryClass: PlannedEffortRepository::class)]
#[ORM\Table(name: 'kimai2_ext_aariva_planned_effort')]
#[ORM\Index(columns: ['period_start', 'period_end'], name: 'IDX_AARIVA_PLANNED_PERIOD')]
class PlannedEffort
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Project::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Project $project = null;

    #[ORM\Column(name: 'period_start', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $periodStart = null;

    #[ORM\Column(name: 'period_end', type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $periodEnd = null;

    #[ORM\Column(name: 'planned_seconds', type: Types::INTEGER)]
    private int $plannedSeconds = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(Project $project): self
    {
        $this->project = $project;

        return $this;
    }

    public function getPeriodStart(): ?\DateTimeImmutable
    {
        return $this->periodStart;
    }

    public function setPeriodStart(\DateTimeImmutable $periodStart): self
    {
        $this->periodStart = $periodStart;

        return $this;
    }

    public function getPeriodEnd(): ?\DateTimeImmutable
    {
        return $this->periodEnd;
    }

    public function setPeriodEnd(\DateTimeImmutable $periodEnd): self
    {
        $this->periodEnd = $periodEnd;

        return $this;
    }

    public function getPlannedSeconds(): int
    {
        return $this->plannedSeconds;
    }

    public function setPlannedSeconds(int $plannedSeconds): self
    {
        $this->plannedSeconds = $plannedSeconds;

        return $this;
    }
}
