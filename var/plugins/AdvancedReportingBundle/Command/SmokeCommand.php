<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Command;

use App\Entity\User;
use App\Reporting\ReportingService;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AdvancedReportingBundle\Reporting\ReportFilterQuery;
use KimaiPlugin\AdvancedReportingBundle\Service\ReportAggregationService;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[AsCommand(name: 'advanced:reporting:smoke', description: 'Smoke-test Aariva reporting permissions and aggregations')]
final class SmokeCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly Security $security,
        private readonly ReportingService $reportingService,
        private readonly ReportAggregationService $aggregationService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('username', InputArgument::OPTIONAL, 'User to impersonate', 'claire.morrison');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $username = (string) $input->getArgument('username');
        /** @var User|null $user */
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($user === null) {
            $io->error('User not found: ' . $username);

            return Command::FAILURE;
        }

        $this->tokenStorage->setToken(new UsernamePasswordToken($user, 'secured_area', $user->getRoles()));

        foreach ([
            'view_reporting',
            'aariva_report_capacity',
            'aariva_report_activity',
            'aariva_report_project_bau',
            'aariva_report_finance',
            'aariva_report_adoption',
        ] as $permission) {
            $io->writeln(\sprintf('%s: %s', $permission, $this->security->isGranted($permission) ? 'yes' : 'no'));
        }

        $io->section('Hub reports');
        foreach ($this->reportingService->getAvailableReports($user) as $report) {
            if (str_starts_with($report->getId(), 'aariva_')) {
                $io->writeln($report->getId() . ' -> ' . $report->getRoute());
            }
        }

        $query = new ReportFilterQuery(
            $user,
            new \DateTimeImmutable('first day of this month 00:00:00'),
            new \DateTimeImmutable('today 23:59:59')
        );

        $io->section('Aggregations');
        $io->writeln('capacity rows: ' . \count($this->aggregationService->capacityAndDemand($query)));
        $io->writeln('activity rows: ' . \count($this->aggregationService->activityBreakdown($query)));
        $bau = $this->aggregationService->projectVersusBau($query);
        $io->writeln('project/bau rows: ' . \count($bau));
        foreach (\array_slice($bau, 0, 8) as $row) {
            $io->writeln(\sprintf('  %s | %s | %ss', $row['workType'], $row['project'], $row['duration']));
        }
        $io->writeln('finance rows: ' . \count($this->aggregationService->financeAndCapitalisation($query)));
        $dq = $this->aggregationService->adoptionAndDataQuality($query);
        $io->writeln(\sprintf(
            'adoption users=%d completion=%s missingMeta=%d',
            $dq['summary']['users'],
            $dq['summary']['completionRate'] ?? 'n/a',
            $dq['summary']['missingMetaProjects']
        ));

        $io->success('Smoke test completed');

        return Command::SUCCESS;
    }
}
