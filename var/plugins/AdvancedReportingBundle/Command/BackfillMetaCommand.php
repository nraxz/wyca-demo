<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Command;

use App\Entity\Project;
use App\Entity\ProjectMeta;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AdvancedReportingBundle\Service\WorkTypeResolver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'advanced:reporting:backfill-meta', description: 'Backfill aariva_work_type project meta from BAU name prefix')]
final class BackfillMetaCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly WorkTypeResolver $workTypeResolver,
        private readonly string $bauNamePrefix,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show changes without saving');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $projects = $this->entityManager->getRepository(Project::class)->findAll();
        $updated = 0;

        foreach ($projects as $project) {
            $existing = $project->getMetaField(WorkTypeResolver::META_WORK_TYPE);
            if ($existing !== null && $existing->getValue() !== null && $existing->getValue() !== '') {
                continue;
            }

            $workType = $this->workTypeResolver->resolve($project);
            $io->writeln(\sprintf('%s → %s', $project->getName(), $workType));

            if (!$dryRun) {
                $meta = $existing ?? (new ProjectMeta())->setName(WorkTypeResolver::META_WORK_TYPE)->setIsVisible(true);
                $meta->setValue($workType);
                $project->setMetaField($meta);
                $this->entityManager->persist($project);
            }
            ++$updated;
        }

        if (!$dryRun) {
            $this->entityManager->flush();
        }

        $io->success(\sprintf('%s %d projects (prefix fallback: %s)', $dryRun ? 'Would update' : 'Updated', $updated, $this->bauNamePrefix));

        return Command::SUCCESS;
    }
}
