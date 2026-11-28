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
 * Seeds the Aariva product / CTTC demo dataset.
 *
 * @codeCoverageIgnore
 */
#[AsCommand(name: 'aariva:seed-demo', description: 'Seed Aariva product/CTTC demo customers, projects, users and timesheets')]
final class SeedAarivaDemoCommand extends Command
{
    private const PASSWORD = 'AarivaDemo1!';
    private const TZ = 'Europe/London';
    private const MARKER = 'Aariva Internal';
    private const CTTC_NAME = 'CTTC';
    private const CTTC_REVENUE_TARGET = 26000.0;
    private const FREELANCER_PAYOUT_TARGET = 22000.0;
    private const INTERNAL_MIN_HOURLY = 8.0;

    /** @var list<string> */
    private const FREELANCERS = ['jayandra', 'mala', 'brodrigo'];

    /** @var list<string> */
    private const UNPAID_ACCRUAL = ['ram', 'naresh'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserService $userService,
        private readonly UserRepository $userRepository
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Remove existing Aariva demo data and re-seed');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $existing = $this->em->getRepository(Customer::class)->findOneBy(['name' => self::MARKER]);

        if ($existing !== null && !$input->getOption('force')) {
            $io->warning('Aariva demo data already present. Use --force to wipe and re-seed.');

            return Command::SUCCESS;
        }

        $io->title('Seeding Aariva Punch demo data');

        if ($existing !== null || $this->em->getRepository(Customer::class)->findOneBy(['name' => self::CTTC_NAME]) !== null) {
            $io->writeln('Removing previous Aariva / CTTC demo data…');
            $this->purgeDemoData();
        }

        $users = $this->createUsers($io);
        $customers = $this->createCustomers();
        $activities = $this->createGlobalActivities();
        $projects = $this->createProjects($customers);
        $this->createTeams($users, $customers, $projects);
        $count = $this->createTimesheets($users, $projects, $activities);
        $totals = $this->applyFinancialTargets();

        $this->em->flush();

        $io->success([
            'Aariva demo data ready.',
            'Users (password for all: ' . self::PASSWORD . '):',
            '  naresh / ram / jayandra / mala / brodrigo',
            'Customers: Aariva Internal, CTTC',
            'Projects: HireView, ShareTheWow, Aariva AI, PinDiff, Actor Portal, SMS',
            'Timesheet entries: ' . $count,
            sprintf('CTTC revenue (billed): £%s', number_format($totals['cttc_revenue'], 2)),
            sprintf('Freelancer payout (paid): £%s', number_format($totals['freelancer_payout'], 2)),
            sprintf('Ram + Naresh accrued (not paid yet): £%s', number_format($totals['unpaid_accrual'], 2)),
            sprintf('Aariva Internal self-bill (minimal rates): £%s', number_format($totals['internal_revenue'], 2)),
        ]);

        return Command::SUCCESS;
    }

    private function purgeDemoData(): void
    {
        $customers = $this->em->getRepository(Customer::class)->findBy(['name' => [self::MARKER, self::CTTC_NAME]]);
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

        foreach (['Aariva Products', 'CTTC Delivery'] as $teamName) {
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

        foreach (['Development', 'Design', 'Meetings', 'Support / BAU', 'Content'] as $name) {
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
            'naresh' => ['Naresh Shahi', 'Director / Super Admin', [User::ROLE_SUPER_ADMIN], 'naresh@aariva.co.uk', 60.0, 60.0],
            'ram' => ['Ram Adhikari', 'Head of Technology (full-time from Sep 2026)', [User::ROLE_TEAMLEAD], 'ram@aariva.co.uk', 45.0, 45.0],
            'jayandra' => ['Jayandra Hamal', 'Freelance Developer', [User::ROLE_USER], 'jayandra@aariva.co.uk', 50.0, 50.0],
            'mala' => ['Mala Upadhyay', 'Freelance Developer', [User::ROLE_USER], 'mala@aariva.co.uk', 50.0, 50.0],
            'brodrigo' => ['B Rodrigo', 'Freelance Developer', [User::ROLE_USER], 'brodrigo@aariva.co.uk', 50.0, 50.0],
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
                $user->setEnabled(true);
                $io->writeln('Updated existing user: ' . $username);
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

    /**
     * @return array<string, Customer>
     */
    private function createCustomers(): array
    {
        $aariva = new Customer(self::MARKER);
        $aariva->setCompany('Aariva Solution Ltd');
        $aariva->setCountry('GB');
        $aariva->setCurrency('GBP');
        $aariva->setTimezone(self::TZ);
        $aariva->setVisible(true);
        $aariva->setNumber('AARIVA');
        $aariva->setComment('Internal product work at minimal self-rates.');
        $aariva->setContact('Naresh Shahi');
        $aariva->setEmail('hello@aariva.co.uk');
        $this->em->persist($aariva);

        $cttc = new Customer(self::CTTC_NAME);
        $cttc->setCompany('CTTC');
        $cttc->setCountry('GB');
        $cttc->setCurrency('GBP');
        $cttc->setTimezone(self::TZ);
        $cttc->setVisible(true);
        $cttc->setNumber('CTTC');
        $cttc->setComment('Client delivery (~£26k billed). Freelancer payout ~£22k.');
        $cttc->setContact('Tim / Paul');
        $this->em->persist($cttc);
        $this->em->flush();

        return ['aariva' => $aariva, 'cttc' => $cttc];
    }

    /**
     * @return array<string, Activity>
     */
    private function createGlobalActivities(): array
    {
        $names = ['Development', 'Design', 'Meetings', 'Support / BAU', 'Content'];
        $activities = [];
        foreach ($names as $name) {
            $existing = $this->em->getRepository(Activity::class)->findOneBy(['name' => $name, 'project' => null]);
            if ($existing !== null) {
                $activities[$name] = $existing;
                continue;
            }
            $activity = new Activity();
            $activity->setName($name);
            $activity->setVisible(true);
            $this->em->persist($activity);
            $activities[$name] = $activity;
        }
        $this->em->flush();

        return $activities;
    }

    /**
     * @param array<string, Customer> $customers
     * @return array<string, array{project: Project, start: \DateTimeImmutable, people: list<string>, client: string}>
     */
    private function createProjects(array $customers): array
    {
        $defs = [
            'actor_portal' => ['Actor Portal', $customers['cttc'], '2026-03-16', ['naresh', 'jayandra'], 'cttc', 'CTTC Actor Portal delivery.'],
            'hireview' => ['HireView', $customers['aariva'], '2026-04-14', ['naresh', 'mala', 'jayandra'], 'aariva', 'Async video screening product.'],
            'sharethewow' => ['ShareTheWow', $customers['aariva'], '2026-04-07', ['ram', 'brodrigo'], 'aariva', 'Customer moment / testimonial product.'],
            'sms' => ['SMS', $customers['cttc'], '2026-06-02', ['naresh', 'jayandra', 'mala'], 'cttc', 'CTTC SMS delivery.'],
            'aariva_ai' => ['Aariva AI', $customers['aariva'], '2026-06-16', ['naresh', 'jayandra', 'mala'], 'aariva', 'Aariva Learn / aariva.ai tutoring product.'],
            'pindiff' => ['PinDiff', $customers['aariva'], '2026-08-03', ['ram'], 'aariva', 'Open source AI model monitoring.'],
        ];

        $projects = [];
        foreach ($defs as $key => $def) {
            $project = new Project();
            $project->setName($def[0]);
            $project->setCustomer($def[1]);
            $project->setVisible(true);
            $project->setComment($def[5]);
            $start = new \DateTime($def[2] . ' 09:00:00', new \DateTimeZone(self::TZ));
            $project->setStart(clone $start);
            $this->em->persist($project);
            $projects[$key] = [
                'project' => $project,
                'start' => \DateTimeImmutable::createFromMutable($start),
                'people' => $def[3],
                'client' => $def[4],
            ];
        }
        $this->em->flush();

        return $projects;
    }

    /**
     * @param array<string, User> $users
     * @param array<string, Customer> $customers
     * @param array<string, array{project: Project, start: \DateTimeImmutable, people: list<string>, client: string}> $projects
     */
    private function createTeams(array $users, array $customers, array $projects): void
    {
        $products = new Team('Aariva Products');
        $products->addTeamlead($users['naresh']);
        $products->addTeamlead($users['ram']);
        $products->addUser($users['jayandra']);
        $products->addUser($users['mala']);
        $products->addUser($users['brodrigo']);
        $products->addCustomer($customers['aariva']);
        foreach (['hireview', 'sharethewow', 'aariva_ai', 'pindiff'] as $key) {
            $products->addProject($projects[$key]['project']);
        }
        $this->em->persist($products);

        $cttc = new Team('CTTC Delivery');
        $cttc->addTeamlead($users['naresh']);
        $cttc->addUser($users['jayandra']);
        $cttc->addUser($users['mala']);
        $cttc->addCustomer($customers['cttc']);
        $cttc->addProject($projects['actor_portal']['project']);
        $cttc->addProject($projects['sms']['project']);
        $this->em->persist($cttc);
        $this->em->flush();
    }

    /**
     * @param array<string, User> $users
     * @param array<string, array{project: Project, start: \DateTimeImmutable, people: list<string>, client: string}> $projects
     * @param array<string, Activity> $activities
     */
    private function createTimesheets(array $users, array $projects, array $activities): int
    {
        $tz = new \DateTimeZone(self::TZ);
        $today = new \DateTimeImmutable('today', $tz);
        $activityPool = array_values($activities);
        $weights = [0 => 55, 1 => 10, 2 => 15, 3 => 15, 4 => 5];
        $count = 0;
        $batch = 0;

        foreach ($projects as $meta) {
            $project = $meta['project'];
            $isCttc = $meta['client'] === 'cttc';
            foreach ($meta['people'] as $username) {
                $user = $users[$username];
                $day = $meta['start'];
                while ($day <= $today) {
                    $dow = (int) $day->format('N');
                    if ($dow <= 5 && $this->shouldWork($username, $day, $dow, $isCttc)) {
                        $entries = $this->entriesPerDay($username, $day);
                        for ($i = 0; $i < $entries; $i++) {
                            $hours = $this->hoursForEntry($username, $day, $isCttc);
                            $startHour = 9 + ($i * 3) + ($username === 'ram' && $day < new \DateTimeImmutable('2026-09-01', $tz) ? random_int(0, 2) : 0);
                            $begin = \DateTime::createFromImmutable($day)->setTime($startHour, [0, 15, 30, 45][random_int(0, 3)]);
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
                            $sheet->setHourlyRate($isCttc ? 70.0 : self::INTERNAL_MIN_HOURLY);
                            $sheet->setBillable(true);
                            $sheet->setExported(\in_array($username, self::FREELANCERS, true));
                            $desc = $activity->getName() . ' on ' . $project->getName();
                            if (\in_array($username, self::UNPAID_ACCRUAL, true)) {
                                $desc .= ' [accrued — not paid out yet]';
                            } elseif (!$isCttc) {
                                $desc .= ' [internal product — minimal self-rate]';
                            }
                            $sheet->setDescription($desc);
                            $this->em->persist($sheet);
                            ++$count;
                            ++$batch;
                            if ($batch >= 100) {
                                $this->em->flush();
                                $batch = 0;
                            }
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
     * @return array{cttc_revenue: float, freelancer_payout: float, unpaid_accrual: float, internal_revenue: float}
     */
    private function applyFinancialTargets(): array
    {
        $conn = $this->em->getConnection();

        $cttcRevenue = (float) $conn->fetchOne(
            'SELECT COALESCE(SUM(t.rate), 0) FROM kimai2_timesheet t
             INNER JOIN kimai2_projects p ON p.id = t.project_id
             INNER JOIN kimai2_customers c ON c.id = p.customer_id WHERE c.name = ?',
            [self::CTTC_NAME]
        );
        if ($cttcRevenue > 0) {
            $factor = self::CTTC_REVENUE_TARGET / $cttcRevenue;
            $conn->executeStatement(
                'UPDATE kimai2_timesheet t
                 INNER JOIN kimai2_projects p ON p.id = t.project_id
                 INNER JOIN kimai2_customers c ON c.id = p.customer_id
                 SET t.hourly_rate = CASE WHEN t.duration > 0 THEN ROUND((t.rate * ?) / (t.duration / 3600), 2) ELSE t.hourly_rate END,
                     t.rate = ROUND(t.rate * ?, 2)
                 WHERE c.name = ?',
                [$factor, $factor, self::CTTC_NAME]
            );
        }

        $fp = implode(',', array_fill(0, \count(self::FREELANCERS), '?'));
        $freelancerPayout = (float) $conn->fetchOne(
            'SELECT COALESCE(SUM(t.internal_rate), 0) FROM kimai2_timesheet t
             INNER JOIN kimai2_users u ON u.id = t.user WHERE u.username IN (' . $fp . ')',
            self::FREELANCERS
        );
        if ($freelancerPayout > 0) {
            $factor = self::FREELANCER_PAYOUT_TARGET / $freelancerPayout;
            $conn->executeStatement(
                'UPDATE kimai2_timesheet t INNER JOIN kimai2_users u ON u.id = t.user
                 SET t.internal_rate = ROUND(t.internal_rate * ?, 2), t.exported = 1
                 WHERE u.username IN (' . $fp . ')',
                array_merge([$factor], self::FREELANCERS)
            );
        }

        $up = implode(',', array_fill(0, \count(self::UNPAID_ACCRUAL), '?'));
        $conn->executeStatement(
            'UPDATE kimai2_timesheet t INNER JOIN kimai2_users u ON u.id = t.user
             SET t.exported = 0 WHERE u.username IN (' . $up . ')',
            self::UNPAID_ACCRUAL
        );

        return [
            'cttc_revenue' => round((float) $conn->fetchOne(
                'SELECT COALESCE(SUM(t.rate), 0) FROM kimai2_timesheet t
                 INNER JOIN kimai2_projects p ON p.id = t.project_id
                 INNER JOIN kimai2_customers c ON c.id = p.customer_id WHERE c.name = ?',
                [self::CTTC_NAME]
            ), 2),
            'freelancer_payout' => round((float) $conn->fetchOne(
                'SELECT COALESCE(SUM(t.internal_rate), 0) FROM kimai2_timesheet t
                 INNER JOIN kimai2_users u ON u.id = t.user WHERE u.username IN (' . $fp . ')',
                self::FREELANCERS
            ), 2),
            'unpaid_accrual' => round((float) $conn->fetchOne(
                'SELECT COALESCE(SUM(t.internal_rate), 0) FROM kimai2_timesheet t
                 INNER JOIN kimai2_users u ON u.id = t.user WHERE u.username IN (' . $up . ')',
                self::UNPAID_ACCRUAL
            ), 2),
            'internal_revenue' => round((float) $conn->fetchOne(
                'SELECT COALESCE(SUM(t.rate), 0) FROM kimai2_timesheet t
                 INNER JOIN kimai2_projects p ON p.id = t.project_id
                 INNER JOIN kimai2_customers c ON c.id = p.customer_id WHERE c.name = ?',
                [self::MARKER]
            ), 2),
        ];
    }

    private function shouldWork(string $username, \DateTimeImmutable $day, int $dow, bool $isCttc): bool
    {
        $tz = new \DateTimeZone(self::TZ);
        $sep = new \DateTimeImmutable('2026-09-01', $tz);
        if ($username === 'ram') {
            if ($day < $sep) {
                return \in_array($dow, [1, 2, 4, 5], true) && random_int(1, 100) <= 55;
            }

            return random_int(1, 100) <= 92;
        }
        if ($isCttc) {
            return \in_array($username, self::FREELANCERS, true)
                ? random_int(1, 100) <= 55
                : random_int(1, 100) <= 35;
        }
        if (\in_array($username, self::FREELANCERS, true)) {
            return random_int(1, 100) <= 60;
        }

        return random_int(1, 100) <= 70;
    }

    private function entriesPerDay(string $username, \DateTimeImmutable $day): int
    {
        $tz = new \DateTimeZone(self::TZ);
        if ($username === 'ram' && $day < new \DateTimeImmutable('2026-09-01', $tz)) {
            return 1;
        }

        return random_int(1, 100) <= 80 ? 1 : 2;
    }

    private function hoursForEntry(string $username, \DateTimeImmutable $day, bool $isCttc): float
    {
        $tz = new \DateTimeZone(self::TZ);
        if ($username === 'ram' && $day >= new \DateTimeImmutable('2026-09-01', $tz)) {
            return [3.0, 3.5, 4.0, 4.5, 5.0, 6.0][random_int(0, 5)];
        }
        if ($username === 'ram') {
            return [1.5, 2.0, 2.5, 3.0, 4.0][random_int(0, 4)];
        }
        if ($isCttc && $username === 'naresh') {
            return [1.0, 1.5, 2.0, 2.5][random_int(0, 3)];
        }

        return [2.0, 2.5, 3.0, 3.5, 4.0, 5.0][random_int(0, 5)];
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
