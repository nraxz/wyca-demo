<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Service;

use App\Entity\Activity;
use App\Entity\Project;
use App\Entity\User;
use App\Repository\TimesheetRepository;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AdvancedReportingBundle\Reporting\ReportFilterQuery;
use KimaiPlugin\AdvancedReportingBundle\Repository\OrgAssignmentRepository;
use KimaiPlugin\AdvancedReportingBundle\Repository\PlannedEffortRepository;

final class ReportAggregationService
{
    public function __construct(
        private readonly TimesheetRepository $timesheetRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ReportScopeResolver $scopeResolver,
        private readonly WorkTypeResolver $workTypeResolver,
        private readonly CapacityCalculator $capacityCalculator,
        private readonly OrgAssignmentRepository $orgAssignmentRepository,
        private readonly PlannedEffortRepository $plannedEffortRepository,
    ) {
    }

    /**
     * @return list<array{
     *   group: string,
     *   capacity: int,
     *   recorded: int,
     *   planned: int,
     *   demand: int,
     *   utilisation: float|null,
     *   gap: int
     * }>
     */
    public function capacityAndDemand(ReportFilterQuery $query): array
    {
        $users = $this->scopeResolver->resolveUsers($query);
        if ($users === []) {
            return [];
        }

        $recordedByUser = $this->durationByUser($query, $users);
        $plannedByProject = $this->plannedEffortRepository->sumByProjectInRange($query->getBegin(), $query->getEnd());
        $plannedTotal = array_sum($plannedByProject);

        $assignments = $this->orgAssignmentRepository->findCoveringPeriod(
            $query->getBegin(),
            $query->getEnd(),
            $query->getDirectorate()
        );

        $groupCapacity = [];
        $groupRecorded = [];
        $userAssigned = [];

        foreach ($assignments as $assignment) {
            $user = $assignment->getUser();
            if ($user === null || $user->getId() === null) {
                continue;
            }
            $userAssigned[$user->getId()] = true;
            $group = $assignment->getDirectorate()?->getName()
                ?? $assignment->getTeam()?->getName()
                ?? 'Unassigned';
            $groupCapacity[$group] = ($groupCapacity[$group] ?? 0)
                + $this->capacityCalculator->capacitySecondsForUser($user, $query->getBegin(), $query->getEnd());
            $groupRecorded[$group] = ($groupRecorded[$group] ?? 0) + ($recordedByUser[$user->getId()] ?? 0);
        }

        foreach ($users as $user) {
            if ($user->getId() === null || isset($userAssigned[$user->getId()])) {
                continue;
            }
            $group = 'Unassigned';
            $groupCapacity[$group] = ($groupCapacity[$group] ?? 0)
                + $this->capacityCalculator->capacitySecondsForUser($user, $query->getBegin(), $query->getEnd());
            $groupRecorded[$group] = ($groupRecorded[$group] ?? 0) + ($recordedByUser[$user->getId()] ?? 0);
        }

        // Distribute planned effort evenly across groups that have capacity (portfolio demand overlay).
        $groupCount = max(1, \count($groupCapacity));
        $plannedShare = (int) floor($plannedTotal / $groupCount);

        $rows = [];
        foreach ($groupCapacity as $group => $capacity) {
            $recorded = $groupRecorded[$group] ?? 0;
            $demand = $recorded + $plannedShare;
            $utilisation = $capacity > 0 ? round(($recorded / $capacity) * 100, 1) : null;
            $rows[] = [
                'group' => $group,
                'capacity' => $capacity,
                'recorded' => $recorded,
                'planned' => $plannedShare,
                'demand' => $demand,
                'utilisation' => $utilisation,
                'gap' => $capacity - $demand,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strcmp($a['group'], $b['group']));

        return $rows;
    }

    /**
     * @return list<array{activity: string, duration: int, rate: float, projects: int}>
     */
    public function activityBreakdown(ReportFilterQuery $query): array
    {
        $users = $this->scopeResolver->resolveUsers($query);
        if ($users === []) {
            return [];
        }

        $rows = $this->baseTimesheetQuery($query, $users)
            ->select('IDENTITY(t.activity) AS activityId')
            ->addSelect('COALESCE(SUM(t.duration), 0) AS duration')
            ->addSelect('COALESCE(SUM(t.rate), 0) AS rate')
            ->addSelect('COUNT(DISTINCT IDENTITY(t.project)) AS projects')
            ->groupBy('t.activity')
            ->getQuery()
            ->getArrayResult();

        $activityIds = array_map(static fn (array $row): int => (int) $row['activityId'], $rows);
        $activities = $this->loadActivities($activityIds);

        $result = [];
        foreach ($rows as $row) {
            $activity = $activities[(int) $row['activityId']] ?? null;
            $result[] = [
                'activity' => $activity?->getName() ?? ('#' . $row['activityId']),
                'duration' => (int) $row['duration'],
                'rate' => (float) $row['rate'],
                'projects' => (int) $row['projects'],
            ];
        }

        usort($result, static fn (array $a, array $b): int => $b['duration'] <=> $a['duration']);

        return $result;
    }

    /**
     * @return list<array{workType: string, project: string, customer: string, duration: int, rate: float}>
     */
    public function projectVersusBau(ReportFilterQuery $query): array
    {
        $users = $this->scopeResolver->resolveUsers($query);
        if ($users === []) {
            return [];
        }

        $rows = $this->baseTimesheetQuery($query, $users)
            ->select('IDENTITY(t.project) AS projectId')
            ->addSelect('COALESCE(SUM(t.duration), 0) AS duration')
            ->addSelect('COALESCE(SUM(t.rate), 0) AS rate')
            ->groupBy('t.project')
            ->getQuery()
            ->getArrayResult();

        $projects = $this->loadProjects(array_map(static fn (array $row): int => (int) $row['projectId'], $rows));

        $result = [];
        foreach ($rows as $row) {
            $project = $projects[(int) $row['projectId']] ?? null;
            if ($project === null) {
                continue;
            }
            $result[] = [
                'workType' => $this->workTypeResolver->resolve($project),
                'project' => $project->getName() ?? ('#' . $project->getId()),
                'customer' => $project->getCustomer()?->getName() ?? '',
                'duration' => (int) $row['duration'],
                'rate' => (float) $row['rate'],
            ];
        }

        usort($result, static function (array $a, array $b): int {
            $type = strcmp($a['workType'], $b['workType']);

            return $type !== 0 ? $type : ($b['duration'] <=> $a['duration']);
        });

        return $result;
    }

    /**
     * @return list<array{
     *   project: string,
     *   customer: string,
     *   capitalisable: bool,
     *   costCentre: string,
     *   duration: int,
     *   rate: float,
     *   internalRate: float
     * }>
     */
    public function financeAndCapitalisation(ReportFilterQuery $query): array
    {
        $users = $this->scopeResolver->resolveUsers($query);
        if ($users === []) {
            return [];
        }

        $rows = $this->baseTimesheetQuery($query, $users)
            ->select('IDENTITY(t.project) AS projectId')
            ->addSelect('COALESCE(SUM(t.duration), 0) AS duration')
            ->addSelect('COALESCE(SUM(t.rate), 0) AS rate')
            ->addSelect('COALESCE(SUM(t.internalRate), 0) AS internalRate')
            ->groupBy('t.project')
            ->getQuery()
            ->getArrayResult();

        $projects = $this->loadProjects(array_map(static fn (array $row): int => (int) $row['projectId'], $rows));

        $result = [];
        foreach ($rows as $row) {
            $project = $projects[(int) $row['projectId']] ?? null;
            if ($project === null) {
                continue;
            }
            $result[] = [
                'project' => $project->getName() ?? ('#' . $project->getId()),
                'customer' => $project->getCustomer()?->getName() ?? '',
                'capitalisable' => $this->workTypeResolver->isCapitalisable($project),
                'costCentre' => $this->workTypeResolver->getCostCentre($project),
                'duration' => (int) $row['duration'],
                'rate' => (float) $row['rate'],
                'internalRate' => (float) $row['internalRate'],
            ];
        }

        usort($result, static function (array $a, array $b): int {
            if ($a['capitalisable'] === $b['capitalisable']) {
                return $b['duration'] <=> $a['duration'];
            }

            return $a['capitalisable'] ? -1 : 1;
        });

        return $result;
    }

    /**
     * @return array{
     *   summary: array{users: int, expectedDays: int, recordedDays: int, completionRate: float|null, missingMetaProjects: int, zeroTimeUsers: int},
     *   users: list<array{user: string, expectedDays: int, recordedDays: int, duration: int, completionRate: float|null}>
     * }
     */
    public function adoptionAndDataQuality(ReportFilterQuery $query): array
    {
        $users = $this->scopeResolver->resolveUsers($query);
        $userRows = [];
        $expectedDaysTotal = 0;
        $recordedDaysTotal = 0;
        $zeroTimeUsers = 0;

        $daysByUser = $this->recordedDaysByUser($query, $users);
        $durationByUser = $this->durationByUser($query, $users);

        foreach ($users as $user) {
            if ($user->getId() === null) {
                continue;
            }
            $expected = $this->expectedWorkingDays($user, $query->getBegin(), $query->getEnd());
            $recorded = $daysByUser[$user->getId()] ?? 0;
            $duration = $durationByUser[$user->getId()] ?? 0;
            if ($duration === 0) {
                ++$zeroTimeUsers;
            }
            $expectedDaysTotal += $expected;
            $recordedDaysTotal += min($recorded, $expected);
            $userRows[] = [
                'user' => $user->getDisplayName(),
                'expectedDays' => $expected,
                'recordedDays' => $recorded,
                'duration' => $duration,
                'completionRate' => $expected > 0 ? round(($recorded / $expected) * 100, 1) : null,
            ];
        }

        usort($userRows, static fn (array $a, array $b): int => ($a['completionRate'] ?? 0) <=> ($b['completionRate'] ?? 0));

        return [
            'summary' => [
                'users' => \count($users),
                'expectedDays' => $expectedDaysTotal,
                'recordedDays' => $recordedDaysTotal,
                'completionRate' => $expectedDaysTotal > 0 ? round(($recordedDaysTotal / $expectedDaysTotal) * 100, 1) : null,
                'missingMetaProjects' => $this->countProjectsMissingMeta($query),
                'zeroTimeUsers' => $zeroTimeUsers,
            ],
            'users' => $userRows,
        ];
    }

    /**
     * @param User[] $users
     * @return array<int, int>
     */
    private function durationByUser(ReportFilterQuery $query, array $users): array
    {
        if ($users === []) {
            return [];
        }

        $rows = $this->baseTimesheetQuery($query, $users)
            ->select('IDENTITY(t.user) AS userId')
            ->addSelect('COALESCE(SUM(t.duration), 0) AS duration')
            ->groupBy('t.user')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['userId']] = (int) $row['duration'];
        }

        return $result;
    }

    /**
     * @param User[] $users
     * @return array<int, int>
     */
    private function recordedDaysByUser(ReportFilterQuery $query, array $users): array
    {
        if ($users === []) {
            return [];
        }

        $rows = $this->baseTimesheetQuery($query, $users)
            ->select('IDENTITY(t.user) AS userId')
            ->addSelect('COUNT(DISTINCT DATE(t.begin)) AS days')
            ->groupBy('t.user')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['userId']] = (int) $row['days'];
        }

        return $result;
    }

    /**
     * @param User[] $users
     */
    private function baseTimesheetQuery(ReportFilterQuery $query, array $users): \Doctrine\ORM\QueryBuilder
    {
        $qb = $this->timesheetRepository->createQueryBuilder('t')
            ->andWhere('t.end IS NOT NULL')
            ->andWhere('t.begin BETWEEN :begin AND :end')
            ->andWhere('t.user IN (:users)')
            ->setParameter('begin', $query->getBegin())
            ->setParameter('end', $query->getEnd())
            ->setParameter('users', $users);

        if ($query->getCustomer() !== null) {
            $qb->innerJoin('t.project', 'p_filter')
                ->andWhere('p_filter.customer = :customer')
                ->setParameter('customer', $query->getCustomer());
        }

        if ($query->getTeam() !== null) {
            $qb->andWhere('t.user IN (:teamUsers)')
                ->setParameter('teamUsers', $query->getTeam()->getUsers());
        }

        return $qb;
    }

    private function expectedWorkingDays(User $user, \DateTimeInterface $begin, \DateTimeInterface $end): int
    {
        $days = 0;
        $cursor = \DateTimeImmutable::createFromInterface($begin)->setTime(0, 0, 0);
        $last = \DateTimeImmutable::createFromInterface($end)->setTime(0, 0, 0);

        while ($cursor <= $last) {
            if ($user->getWorkHoursForDay($cursor) > 0 || (int) $cursor->format('N') <= 5) {
                ++$days;
            }
            $cursor = $cursor->modify('+1 day');
        }

        return $days;
    }

    private function countProjectsMissingMeta(ReportFilterQuery $query): int
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT p.id)')
            ->from(Project::class, 'p')
            ->leftJoin('p.meta', 'm', 'WITH', 'm.name = :metaName')
            ->andWhere('m.id IS NULL')
            ->setParameter('metaName', WorkTypeResolver::META_WORK_TYPE);

        if ($query->getCustomer() !== null) {
            $qb->andWhere('p.customer = :customer')
                ->setParameter('customer', $query->getCustomer());
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @param list<int> $ids
     * @return array<int, Project>
     */
    private function loadProjects(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var Project[] $projects */
        $projects = $this->entityManager->getRepository(Project::class)->findBy(['id' => $ids]);
        $map = [];
        foreach ($projects as $project) {
            if ($project->getId() !== null) {
                $map[$project->getId()] = $project;
            }
        }

        return $map;
    }

    /**
     * @param list<int> $ids
     * @return array<int, Activity>
     */
    private function loadActivities(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        /** @var Activity[] $activities */
        $activities = $this->entityManager->getRepository(Activity::class)->findBy(['id' => $ids]);
        $map = [];
        foreach ($activities as $activity) {
            if ($activity->getId() !== null) {
                $map[$activity->getId()] = $activity;
            }
        }

        return $map;
    }
}
