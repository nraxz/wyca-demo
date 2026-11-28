<?php

/*
 * This file is part of the Kimai time-tracking app.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\Command;

use App\Entity\Activity;
use App\Entity\Customer;
use App\Entity\Project;
use App\Entity\Team;
use App\Entity\Timesheet;
use App\Entity\User;
use App\Entity\UserPreference;
use App\Repository\UserRepository;
use App\User\UserService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Seeds a practical WYCA BAU demo so stakeholders can log in and explore.
 *
 * @codeCoverageIgnore
 */
#[AsCommand(name: 'aariva:seed-wyca-demo', description: 'Seed WYCA BAU demo users, directorates, projects and timesheets')]
final class SeedWycaDemoCommand extends Command
{
    private const PASSWORD = 'WycaDemo1!';
    private const TZ = 'Europe/London';
    private const CUSTOMER = 'West Yorkshire Combined Authority';
    private const MARKER_TEAM = 'WYCA Demo – Corporate Services';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserService $userService,
        private readonly UserRepository $userRepository
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Remove existing WYCA demo data and re-seed');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $existing = $this->em->getRepository(Customer::class)->findOneBy(['name' => self::CUSTOMER]);

        if ($existing !== null && !$input->getOption('force')) {
            $io->warning('WYCA demo data already present. Use --force to wipe and re-seed.');

            return Command::SUCCESS;
        }

        $io->title('Seeding WYCA BAU demo data');

        if ($existing !== null) {
            $io->writeln('Removing previous WYCA demo data…');
            $this->purgePreviousDemoData();
        }

        $users = $this->createUsers($io);
        $customer = $this->createCustomer();
        $activities = $this->createActivities();
        $projects = $this->createProjects($customer);
        $this->createTeams($users, $customer, $projects);
        $count = $this->createTimesheets($users, $projects, $activities);

        $this->em->flush();

        $io->success([
            'WYCA demo ready. Shared password for all demo users: ' . self::PASSWORD,
            '',
            'WYCA users (log in and explore):',
            '  claire.morrison   Super Admin     Digital & Data',
            '  james.whitfield   Admin           Finance',
            '  sophie.bennett    Teamlead        Transport Programmes',
            '  oliver.hughes     Teamlead        Economic Growth',
            '  emily.carter      User            Transport',
            '  daniel.price      User            Transport',
            '  hannah.collins    User            Economic Growth',
            '  thomas.wright     User            Policy & Strategy',
            '  charlotte.evans   User            Corporate Services (BAU)',
            '  benjamin.scott    User            Place & Housing',
            '',
            'Aariva account manager:',
            '  am.aariva         Admin           Aariva Account Manager',
            '',
            'Customer: ' . self::CUSTOMER,
            'BAU + programme projects seeded with ' . $count . ' timesheet entries.',
        ]);

        return Command::SUCCESS;
    }

    private function purgePreviousDemoData(): void
    {
        $customers = $this->em->getRepository(Customer::class)->findBy(['name' => [self::CUSTOMER]]);
        if ($customers === []) {
            return;
        }

        $customerIds = array_map(static fn (Customer $c) => $c->getId(), $customers);
        $projectIds = $this->em->createQueryBuilder()
            ->select('p.id')
            ->from(Project::class, 'p')
            ->where('p.customer IN (:customers)')
            ->setParameter('customers', $customers)
            ->getQuery()
            ->getSingleColumnResult();

        if ($projectIds !== []) {
            $this->em->createQuery('DELETE FROM App\Entity\Timesheet t WHERE t.project IN (:ids)')
                ->setParameter('ids', $projectIds)
                ->execute();
        }

        $teamNames = [
            self::MARKER_TEAM,
            'WYCA Demo – Transport',
            'WYCA Demo – Economic Growth',
            'WYCA Demo – Policy & Place',
        ];
        foreach ($teamNames as $teamName) {
            $team = $this->em->getRepository(Team::class)->findOneBy(['name' => $teamName]);
            if ($team === null) {
                continue;
            }
            foreach ($team->getUsers() as $user) {
                $team->removeUser($user);
            }
            foreach ($team->getCustomers() as $customer) {
                $team->removeCustomer($customer);
            }
            foreach ($team->getProjects() as $project) {
                $team->removeProject($project);
            }
            $this->em->remove($team);
        }
        $this->em->flush();

        if ($projectIds !== []) {
            $this->em->createQuery('DELETE FROM App\Entity\Project p WHERE p.id IN (:ids)')
                ->setParameter('ids', $projectIds)
                ->execute();
        }

        $this->em->createQuery('DELETE FROM App\Entity\Customer c WHERE c.id IN (:ids)')
            ->setParameter('ids', $customerIds)
            ->execute();

        foreach (['Project delivery', 'Governance & reporting', 'Stakeholder engagement', 'Admin & BAU', 'Training'] as $name) {
            foreach ($this->em->getRepository(Activity::class)->findBy(['name' => $name, 'project' => null]) as $activity) {
                $used = (int) $this->em->createQuery('SELECT COUNT(t.id) FROM App\Entity\Timesheet t WHERE t.activity = :a')
                    ->setParameter('a', $activity)
                    ->getSingleScalarResult();
                if ($used === 0) {
                    $this->em->remove($activity);
                }
            }
        }
        $this->em->flush();
        $this->em->clear();
    }

    /**
     * @return array<string, User>
     */
    private function createUsers(SymfonyStyle $io): array
    {
        $defs = [
            // username => [alias, title, roles, email, department label, hourly, internal]
            'claire.morrison' => ['Claire Morrison', 'Head of Digital & Data', [User::ROLE_SUPER_ADMIN], 'claire.morrison@wyca-demo.gov.uk', 55.0, 45.0],
            'james.whitfield' => ['James Whitfield', 'Finance Business Partner', [User::ROLE_ADMIN], 'james.whitfield@wyca-demo.gov.uk', 48.0, 40.0],
            'sophie.bennett' => ['Sophie Bennett', 'Transport Programmes Lead', [User::ROLE_TEAMLEAD], 'sophie.bennett@wyca-demo.gov.uk', 42.0, 38.0],
            'oliver.hughes' => ['Oliver Hughes', 'Economic Growth Lead', [User::ROLE_TEAMLEAD], 'oliver.hughes@wyca-demo.gov.uk', 42.0, 38.0],
            'emily.carter' => ['Emily Carter', 'Transport Officer', [User::ROLE_USER], 'emily.carter@wyca-demo.gov.uk', 32.0, 28.0],
            'daniel.price' => ['Daniel Price', 'Transport Analyst', [User::ROLE_USER], 'daniel.price@wyca-demo.gov.uk', 30.0, 26.0],
            'hannah.collins' => ['Hannah Collins', 'Economic Growth Officer', [User::ROLE_USER], 'hannah.collins@wyca-demo.gov.uk', 32.0, 28.0],
            'thomas.wright' => ['Thomas Wright', 'Policy Officer', [User::ROLE_USER], 'thomas.wright@wyca-demo.gov.uk', 34.0, 30.0],
            'charlotte.evans' => ['Charlotte Evans', 'Corporate Services Officer', [User::ROLE_USER], 'charlotte.evans@wyca-demo.gov.uk', 28.0, 24.0],
            'benjamin.scott' => ['Benjamin Scott', 'Place & Housing Officer', [User::ROLE_USER], 'benjamin.scott@wyca-demo.gov.uk', 32.0, 28.0],
            // Aariva account manager — helps facilitate the demo / feedback
            'am.aariva' => ['Priya Sharma', 'Aariva Account Manager', [User::ROLE_ADMIN], 'priya.sharma@aariva.co.uk', 0.0, 0.0],
        ];

        $users = [];
        foreach ($defs as $username => $def) {
            $user = $this->userRepository->findByUsername($username);
            if ($user === null) {
                $user = $this->userService->createNewUser();
                $user->setUserIdentifier($username);
                $user->setEmail($def[3]);
                $user->setEnabled(true);
                $user->setPlainPassword(self::PASSWORD);
                $io->writeln('Created user: ' . $username);
            } else {
                $io->writeln('Updated user: ' . $username);
            }

            $user->setAlias($def[0]);
            $user->setTitle($def[1]);
            $user->setRoles($def[2]);
            $user->setTimezone(self::TZ);
            $user->setPreferenceValue(UserPreference::HOURLY_RATE, $def[4]);
            $user->setPreferenceValue(UserPreference::INTERNAL_RATE, $def[5]);
            $this->userService->saveUser($user);
            $users[$username] = $user;
        }

        return $users;
    }

    private function createCustomer(): Customer
    {
        $customer = new Customer(self::CUSTOMER);
        $customer->setCompany('West Yorkshire Combined Authority');
        $customer->setCountry('GB');
        $customer->setCurrency('GBP');
        $customer->setTimezone(self::TZ);
        $customer->setVisible(true);
        $customer->setNumber('WYCA');
        $customer->setComment('Demo tenant for WYCA Future Ways of Working — BAU and programme time.');
        $customer->setContact('Claire Morrison');
        $customer->setEmail('timerecording-demo@wyca-demo.gov.uk');
        $this->em->persist($customer);
        $this->em->flush();

        return $customer;
    }

    /**
     * @return array<string, Activity>
     */
    private function createActivities(): array
    {
        $defs = [
            'Project delivery' => 'Delivery work on programmes and projects across directorates.',
            'Governance & reporting' => 'Board packs, performance reporting and assurance activity.',
            'Stakeholder engagement' => 'Partner, member and public engagement activity.',
            'Admin & BAU' => 'Day-to-day corporate and directorate administration.',
            'Training' => 'Learning, development and capability building.',
            'Meetings' => 'Internal meetings, workshops and stand-ups.',
        ];
        $activities = [];
        foreach ($defs as $name => $comment) {
            $activity = new Activity();
            $activity->setName($name);
            $activity->setComment($comment);
            $activity->setVisible(true);
            $this->em->persist($activity);
            $activities[$name] = $activity;
        }
        $this->em->flush();

        return $activities;
    }

    /**
     * @return array<string, array{project: Project, start: \DateTimeImmutable, people: list<string>}>
     */
    private function createProjects(Customer $customer): array
    {
        // BAU service lines + a few recognisable programmes
        $defs = [
            'bau_transport' => ['BAU – Transport', '2026-01-06', ['sophie.bennett', 'emily.carter', 'daniel.price'], 'Day-to-day transport service activity.'],
            'bau_economy' => ['BAU – Economic Growth', '2026-01-06', ['oliver.hughes', 'hannah.collins'], 'Business support and growth service BAU.'],
            'bau_corporate' => ['BAU – Corporate Services', '2026-01-06', ['charlotte.evans', 'james.whitfield', 'claire.morrison'], 'HR, finance liaison, digital and admin BAU.'],
            'bau_policy' => ['BAU – Policy & Strategy', '2026-01-06', ['thomas.wright', 'claire.morrison'], 'Policy development and briefing BAU.'],
            'bau_place' => ['BAU – Place & Housing', '2026-01-06', ['benjamin.scott', 'oliver.hughes'], 'Place and housing service BAU.'],
            'mass_transit' => ['Mass Transit Programme', '2026-02-02', ['sophie.bennett', 'emily.carter', 'daniel.price', 'james.whitfield'], 'West Yorkshire mass transit programme work.'],
            'brownfield' => ['Brownfield Housing Fund', '2026-03-02', ['benjamin.scott', 'hannah.collins', 'oliver.hughes'], 'Brownfield housing fund delivery.'],
            'skills_boot' => ['Skills Bootcamps', '2026-04-06', ['hannah.collins', 'oliver.hughes', 'thomas.wright'], 'Skills bootcamps programme.'],
            'flex_pilot' => ['Future Ways of Working – Flexitime Pilot', '2026-09-01', ['claire.morrison', 'charlotte.evans', 'james.whitfield', 'sophie.bennett'], 'Internal flexitime / time-recording pilot.'],
        ];

        $projects = [];
        foreach ($defs as $key => $def) {
            $project = new Project();
            $project->setName($def[0]);
            $project->setCustomer($customer);
            $project->setVisible(true);
            $project->setComment($def[3]);
            $start = new \DateTime($def[1] . ' 09:00:00', new \DateTimeZone(self::TZ));
            $project->setStart(clone $start);
            $this->em->persist($project);
            $projects[$key] = [
                'project' => $project,
                'start' => \DateTimeImmutable::createFromMutable($start),
                'people' => $def[2],
            ];
        }
        $this->em->flush();

        return $projects;
    }

    /**
     * @param array<string, User> $users
     * @param array<string, array{project: Project, start: \DateTimeImmutable, people: list<string>}> $projects
     */
    private function createTeams(array $users, Customer $customer, array $projects): void
    {
        $transport = new Team('WYCA Demo – Transport');
        $transport->addTeamlead($users['sophie.bennett']);
        $transport->addUser($users['emily.carter']);
        $transport->addUser($users['daniel.price']);
        $transport->addCustomer($customer);
        $transport->addProject($projects['bau_transport']['project']);
        $transport->addProject($projects['mass_transit']['project']);
        $this->em->persist($transport);

        $economy = new Team('WYCA Demo – Economic Growth');
        $economy->addTeamlead($users['oliver.hughes']);
        $economy->addUser($users['hannah.collins']);
        $economy->addCustomer($customer);
        $economy->addProject($projects['bau_economy']['project']);
        $economy->addProject($projects['skills_boot']['project']);
        $economy->addProject($projects['brownfield']['project']);
        $this->em->persist($economy);

        $corporate = new Team(self::MARKER_TEAM);
        $corporate->addTeamlead($users['claire.morrison']);
        $corporate->addUser($users['james.whitfield']);
        $corporate->addUser($users['charlotte.evans']);
        $corporate->addUser($users['am.aariva']);
        $corporate->addCustomer($customer);
        $corporate->addProject($projects['bau_corporate']['project']);
        $corporate->addProject($projects['flex_pilot']['project']);
        $this->em->persist($corporate);

        $policyPlace = new Team('WYCA Demo – Policy & Place');
        $policyPlace->addTeamlead($users['oliver.hughes']);
        $policyPlace->addUser($users['thomas.wright']);
        $policyPlace->addUser($users['benjamin.scott']);
        $policyPlace->addCustomer($customer);
        $policyPlace->addProject($projects['bau_policy']['project']);
        $policyPlace->addProject($projects['bau_place']['project']);
        $this->em->persist($policyPlace);

        $this->em->flush();
    }

    /**
     * @param array<string, User> $users
     * @param array<string, array{project: Project, start: \DateTimeImmutable, people: list<string>}> $projects
     * @param array<string, Activity> $activities
     */
    private function createTimesheets(array $users, array $projects, array $activities): int
    {
        $tz = new \DateTimeZone(self::TZ);
        $today = new \DateTimeImmutable('today', $tz);
        $activityPool = array_values($activities);
        $weights = [0 => 40, 1 => 15, 2 => 15, 3 => 20, 4 => 5, 5 => 5];
        $count = 0;
        $batch = 0;

        foreach ($projects as $meta) {
            $project = $meta['project'];
            foreach ($meta['people'] as $username) {
                if ($username === 'am.aariva') {
                    continue; // account manager facilitates; does not book WYCA time
                }
                $user = $users[$username];
                $day = $meta['start'];
                while ($day <= $today) {
                    $dow = (int) $day->format('N');
                    if ($dow <= 5 && random_int(1, 100) <= 72) {
                        $hours = [2.0, 2.5, 3.0, 3.5, 4.0, 5.0, 6.0, 7.0][random_int(0, 7)];
                        // Prefer ~7.4h-ish full days sometimes for BAU realism
                        if (str_starts_with((string) $project->getName(), 'BAU') && random_int(1, 100) <= 40) {
                            $hours = [6.5, 7.0, 7.4][random_int(0, 2)];
                        }
                        $begin = \DateTime::createFromImmutable($day)->setTime(9, [0, 15, 30][random_int(0, 2)]);
                        $end = (clone $begin)->modify('+' . (int) round($hours * 60) . ' minutes');
                        $duration = $end->getTimestamp() - $begin->getTimestamp();
                        $activity = $activityPool[$this->weightedIndex($weights)];

                        $sheet = new Timesheet();
                        $sheet->setUser($user);
                        $sheet->setProject($project);
                        $sheet->setActivity($activity);
                        $sheet->setBegin($begin);
                        $sheet->setEnd($end);
                        $sheet->setDuration($duration);
                        $sheet->setHourlyRate((float) $user->getPreferenceValue(UserPreference::HOURLY_RATE, 0));
                        $sheet->setBillable(true);
                        $sheet->setDescription($activity->getName() . ' – ' . $project->getName());
                        $this->em->persist($sheet);
                        ++$count;
                        ++$batch;
                        if ($batch >= 100) {
                            $this->em->flush();
                            $batch = 0;
                        }
                    }
                    $day = $day->modify('+1 day');
                }
            }
        }

        $this->em->flush();

        return $count;
    }

    /**
     * @param array<int, int> $weights
     */
    private function weightedIndex(array $weights): int
    {
        $sum = array_sum($weights);
        $pick = random_int(1, $sum);
        $running = 0;
        foreach ($weights as $index => $weight) {
            $running += $weight;
            if ($pick <= $running) {
                return $index;
            }
        }

        return 0;
    }
}
