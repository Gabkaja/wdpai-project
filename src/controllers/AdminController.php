<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\Rarity;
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
    private const USERS_PER_PAGE = 25;
    private const USERS_PER_PAGE_LITE = 12;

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

        $this->renderCardsView();
    }

    public function createCard(): void
    {
        $admin = $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $name = $this->postValue('name');
        $code = $this->postValue('code');
        $rarityCode = $this->postValue('rarity');
        $dropChanceRaw = $this->postValue('drop_chance');
        $icon = $this->postValue('icon');
        $description = $this->postValue('description');

        $rarityCodes = array_map(static fn (Rarity $rarity): string => $rarity->getCode(), $this->rarityRepository->all());

        $errors = [];

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            $errors['name'] = t('admin.cards.error.name');
        }

        if ($code === '' || mb_strlen($code, 'UTF-8') > 20 || preg_match('/^[A-Za-z0-9-]+$/', $code) !== 1) {
            $errors['code'] = t('admin.cards.error.code');
        }

        if (!in_array($rarityCode, $rarityCodes, true)) {
            $errors['rarity'] = t('admin.cards.error.rarity');
        }

        if (preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $dropChanceRaw) !== 1 || (float) $dropChanceRaw < 0 || (float) $dropChanceRaw > 100) {
            $errors['drop_chance'] = t('admin.cards.error.drop_chance');
        }

        if (preg_match('/^[a-z0-9_]{1,50}$/', $icon) !== 1) {
            $errors['icon'] = t('admin.cards.error.icon');
        }

        if ($description === '') {
            $errors['description'] = t('admin.cards.error.description');
        }

        $old = [
            'name' => $name,
            'code' => $code,
            'rarity' => $rarityCode,
            'drop_chance' => $dropChanceRaw,
            'icon' => $icon,
            'description' => $description,
        ];

        if ($errors !== []) {
            http_response_code(422);
            $this->renderCardsView($errors, $old);

            return;
        }

        try {
            $cardId = $this->cardRepository->create($name, $rarityCode, $code, (float) $dropChanceRaw, $icon, $description);
            $this->logRepository->add('info', 'Admin created card', [
                'admin_id' => $admin->getId(),
                'card_id' => $cardId,
                'code' => $code,
            ], $admin->getId());
            Session::flashKey('success', 'admin.flash.card_created', [
                'name' => $name,
                'code' => $code,
            ]);
        } catch (\DomainException $exception) {
            if ($exception->getMessage() === 'card_code_taken') {
                $errors['code'] = t('admin.cards.error.code_taken');
            } elseif ($exception->getMessage() === 'rarity_not_found') {
                $errors['rarity'] = t('admin.cards.error.rarity');
            } else {
                throw $exception;
            }

            http_response_code(422);
            $this->renderCardsView($errors, $old);

            return;
        }

        $this->redirect('/admin/cards');
    }

    private function renderCardsView(array $errors = [], array $old = []): void
    {
        $this->render('admin/cards', [
            'pageTitle' => t('page.admin_cards.title'),
            'cards' => $this->cardRepository->all(),
            'rarities' => $this->rarityRepository->all(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    private function postValue(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    public function users(): void
    {
        $this->requireRole('admin');
        $this->noCache();

        $query = $_GET['q'] ?? null;
        $query = is_string($query) ? trim($query) : null;

        if ($query === null || $query === '') {
            $query = null;
        } elseif (mb_strlen($query, 'UTF-8') > 100) {
            $query = mb_substr($query, 0, 100, 'UTF-8');
        }

        $role = $_GET['role'] ?? 'all';
        $role = is_string($role) && in_array($role, ['all', 'viewer', 'admin'], true) ? $role : 'all';
        $roleFilter = $role === 'all' ? null : $role;

        $perPage = $this->liteMode() ? self::USERS_PER_PAGE_LITE : self::USERS_PER_PAGE;
        $total = $this->userRepository->count($query, $roleFilter);
        $pageCount = max(1, (int) ceil($total / $perPage));

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false || $page === null || $page < 1 ? 1 : min($page, $pageCount);
        $offset = ($page - 1) * $perPage;

        $this->render('admin/users', [
            'pageTitle' => t('page.admin_users.title'),
            'roles' => ['viewer', 'admin'],
            'users' => $this->userRepository->search($query, $roleFilter, $perPage, $offset),
            'totalUsers' => $total,
            'query' => $query,
            'role' => $role,
            'page' => $page,
            'pageCount' => $pageCount,
            'returnQuery' => $this->sanitizeReturnQuery((string) ($_SERVER['QUERY_STRING'] ?? '')),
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

    public function changeRole(int $id): void
    {
        $admin = $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $returnQuery = $this->sanitizeReturnQuery((string) ($_POST['return_query'] ?? ''));
        $role = $_POST['role'] ?? null;

        if (!is_string($role) || !in_array($role, ['viewer', 'admin'], true)) {
            Session::flashKey('error', 'admin.flash.invalid_role');
            $this->redirect($this->usersRedirect($returnQuery));
        }

        if ($admin->getId() === $id) {
            Session::flashKey('error', 'admin.flash.cannot_change_own_role');
            $this->redirect($this->usersRedirect($returnQuery));
        }

        $target = $this->userRepository->findById($id);

        if ($target === null) {
            Session::flashKey('error', 'admin.flash.user_not_found');
            $this->redirect($this->usersRedirect($returnQuery));
        }

        if ($target->getRole() === $role) {
            Session::flashKey('info', 'admin.flash.role_unchanged', [
                'username' => $target->getUsername(),
            ]);
            $this->redirect($this->usersRedirect($returnQuery));
        }

        try {
            $oldRole = $this->userRepository->changeRole($id, $role);
            $this->logRepository->add('info', 'Admin changed user role', [
                'admin_id' => $admin->getId(),
                'target_user_id' => $id,
                'old_role' => $oldRole,
                'new_role' => $role,
            ], $admin->getId());
            Session::flashKey('success', 'admin.flash.role_updated', [
                'username' => $target->getUsername(),
                'role' => $role === 'admin' ? t('role.admin') : t('role.viewer'),
            ]);
        } catch (\DomainException $exception) {
            if ($exception->getMessage() === 'last_admin') {
                Session::flashKey('error', 'admin.flash.last_admin');
            } else {
                Session::flashKey('error', 'admin.flash.user_not_found');
            }
        }

        $this->redirect($this->usersRedirect($returnQuery));
    }

    private function usersRedirect(string $returnQuery): string
    {
        return $returnQuery === '' ? '/admin/users' : '/admin/users?' . $returnQuery;
    }

    private function sanitizeReturnQuery(string $query): string
    {
        if ($query === '') {
            return '';
        }

        parse_str($query, $values);
        $params = [];

        foreach (['q', 'role', 'page', 'sort', 'filter'] as $key) {
            if (isset($values[$key]) && is_string($values[$key]) && $values[$key] !== '') {
                $params[$key] = $values[$key];
            }
        }

        return http_build_query($params);
    }
}
