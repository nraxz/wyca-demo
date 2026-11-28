<?php

/*
 * This file is part of the Aariva Reporting plugin for Kimai.
 */

namespace KimaiPlugin\AdvancedReportingBundle\Command;

use App\Entity\Team;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use KimaiPlugin\AdvancedReportingBundle\Entity\Directorate;
use KimaiPlugin\AdvancedReportingBundle\Entity\OrgAssignment;
use KimaiPlugin\AdvancedReportingBundle\Repository\DirectorateRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'advanced:reporting:import-org', description: 'Import directorates and dated org assignments from CSV')]
final class ImportOrgCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DirectorateRepository $directorateRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'CSV path with columns: directorate_code,directorate_name,username,team_name,valid_from,valid_to')
            ->setHelp('CSV header: directorate_code,directorate_name,username,team_name,valid_from,valid_to (valid_to optional, YYYY-MM-DD)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');
        if (!is_readable($file)) {
            $io->error('File not readable: ' . $file);

            return Command::FAILURE;
        }

        $handle = fopen($file, 'rb');
        if ($handle === false) {
            $io->error('Unable to open file');

            return Command::FAILURE;
        }

        $header = fgetcsv($handle, null, ',', '"', '\\');
        if ($header === false) {
            $io->error('Empty CSV');
            fclose($handle);

            return Command::FAILURE;
        }

        $header = array_map(static fn ($value) => strtolower(trim((string) $value)), $header);
        $created = 0;
        /** @var array<string, Directorate> $directoratesByCode */
        $directoratesByCode = [];

        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            if (\count(array_filter($row, static fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $data = array_combine($header, $row);
            if ($data === false) {
                continue;
            }

            $code = trim((string) ($data['directorate_code'] ?? ''));
            $name = trim((string) ($data['directorate_name'] ?? $code));
            $username = trim((string) ($data['username'] ?? ''));
            $teamName = trim((string) ($data['team_name'] ?? ''));
            $validFrom = trim((string) ($data['valid_from'] ?? ''));
            $validTo = trim((string) ($data['valid_to'] ?? ''));

            if ($code === '' || $username === '' || $validFrom === '') {
                $io->warning('Skipping incomplete row');
                continue;
            }

            if (!isset($directoratesByCode[$code])) {
                $directorate = $this->directorateRepository->findOneByCode($code);
                if ($directorate === null) {
                    $directorate = (new Directorate())->setCode($code)->setName($name !== '' ? $name : $code)->setActive(true);
                    $this->entityManager->persist($directorate);
                    $this->entityManager->flush();
                }
                $directoratesByCode[$code] = $directorate;
            }
            $directorate = $directoratesByCode[$code];

            /** @var User|null $user */
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
            if ($user === null) {
                $io->warning('Unknown user: ' . $username);
                continue;
            }

            $team = null;
            if ($teamName !== '') {
                $team = $this->entityManager->getRepository(Team::class)->findOneBy(['name' => $teamName]);
            }

            $assignment = (new OrgAssignment())
                ->setUser($user)
                ->setDirectorate($directorate)
                ->setTeam($team)
                ->setValidFrom(new \DateTimeImmutable($validFrom))
                ->setValidTo($validTo !== '' ? new \DateTimeImmutable($validTo) : null);

            $this->entityManager->persist($assignment);
            ++$created;
        }

        fclose($handle);
        $this->entityManager->flush();
        $io->success(\sprintf('Imported %d org assignments', $created));

        return Command::SUCCESS;
    }
}
