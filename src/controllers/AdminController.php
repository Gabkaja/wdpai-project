<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\User;
use App\Repository\BotCredentialsRepository;
use App\Repository\CardRepository;
use App\Repository\CronRunRepository;
use App\Repository\LogRepository;
use App\Repository\PackRepository;
use App\Repository\RarityRepository;
use App\Repository\UserRepository;
use App\Service\Cron\CronRunner;
use App\Session;
use DateTimeImmutable;

final class AdminController extends AppController
{
    private CardRepository $cardRepository;
    private UserRepository $userRepository;
    private LogRepository $logRepository;
    private RarityRepository $rarityRepository;
    private PackRepository $packRepository;
    private BotCredentialsRepository $botCredentialsRepository;
    private CronRunRepository $cronRunRepository;

    public function __construct()
    {
        $pdo = (new Database())->connect();
        $this->cardRepository = new CardRepository($pdo);
        $this->userRepository = new UserRepository($pdo);
        $this->logRepository = new LogRepository($pdo);
        $this->rarityRepository = new RarityRepository($pdo);
        $this->packRepository = new PackRepository($pdo, $this->logRepository);
        $this->botCredentialsRepository = new BotCredentialsRepository($pdo);
        $this->cronRunRepository = new CronRunRepository($pdo);
    }

    public function index(): void
    {
        $user = $this->requireRole('admin');
        $this->noCache();

        $cleanupRun = $this->cronRunRepository->latestForTask('purge-logs');
        $cleanupDetails = $cleanupRun?->getDetails() ?? [];
        $cleanupCommandLogs = isset($cleanupDetails['command_logs']) && is_numeric($cleanupDetails['command_logs']) ? (int) $cleanupDetails['command_logs'] : 0;
        $cleanupCronRuns = isset($cleanupDetails['cron_runs']) && is_numeric($cleanupDetails['cron_runs']) ? (int) $cleanupDetails['cron_runs'] : 0;

        $this->render('admin', [
            'pageTitle' => t('page.admin.title'),
            'userCount' => $this->userRepository->count(),
            'adminCount' => $this->userRepository->countAdmins(),
            'cardCount' => $this->cardRepository->count(),
            'openedPackCount' => $this->packRepository->countOpenings(),
            'errorCount' => $this->logRepository->countByLevelSince('error', new DateTimeImmutable('-24 hours')),
            'botConnected' => $this->botCredentialsRepository->find()->isConnected(),
            'cleanupRun' => $cleanupRun,
            'cleanupRemoved' => $cleanupCommandLogs + $cleanupCronRuns,
            'cleanupCommandLogs' => $cleanupCommandLogs,
            'cleanupCronRuns' => $cleanupCronRuns,
            'cleanupNextRun' => CronRunner::nextPurgeLogsRun(),
            'currentUser' => $user,
        ]);
    }

    public function cards(): void
    {
        $this->requireRole('admin');
        $this->noCache();

        $this->render('admin/cards', [
            'pageTitle' => t('page.admin_cards.title'),
            'cards' => $this->cardRepository->all(),
            'rarities' => $this->rarityRepository->all(),
        ]);
    }

    public function users(): void
    {
        $this->requireRole('admin');
        $this->noCache();

        $this->render('admin/users', [
            'pageTitle' => t('page.admin_users.title'),
            'roles' => ['viewer', 'admin'],
            'users' => $this->userRepository->all(),
        ]);
    }

    public function logs(): void
    {
        $this->requireRole('admin');
        $this->noCache();

        $this->render('admin/logs', [
            'pageTitle' => t('page.admin_logs.title'),
            'logs' => $this->logRepository->latest(50),
        ]);
    }

    public function grantPoints(int $id): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_INT);

        if ($amount === false || $amount === null || $amount === 0 || $amount < -100000 || $amount > 100000) {
            Session::flashKey('error', 'admin.flash.invalid_amount');
            $this->redirect('/admin/users');
        }

        $admin = $this->currentUser();
        $target = $this->userRepository->findById($id);
        $targetUsername = $target?->getUsername() ?? '#' . $id;

        try {
            $this->userRepository->addPoints($id, $amount);
            $this->logRepository->add('info', 'Admin granted points', [
                'admin_id' => $admin->getId(),
                'target_user_id' => $id,
                'amount' => $amount,
            ], $admin->getId());
            Session::flashKey('success', 'admin.flash.points_updated', [
                'username' => $targetUsername,
                'amount' => format_number($amount),
            ]);
        } catch (\DomainException $exception) {
            Session::flashKey('error', $exception->getMessage() === 'points_out_of_range' ? 'admin.flash.points_out_of_range' : 'admin.flash.user_not_found');
        }

        $this->redirect('/admin/users');
    }
}
