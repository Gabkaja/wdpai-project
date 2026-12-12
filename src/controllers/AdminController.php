<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\Card;
use App\Model\LogFilter;
use App\Model\Rarity;
use App\Model\User;
use App\Repository\BotCredentialsRepository;
use App\Repository\CardRepository;
use App\Repository\CronRunRepository;
use App\Repository\LogRepository;
use App\Repository\PackRepository;
use App\Repository\RarityRepository;
use App\Repository\UserRepository;
use App\Service\CardImageProcessor;
use App\Service\Cron\CronRunner;
use App\Session;
use DateTimeImmutable;

final class AdminController extends AppController
{
    private const USERS_PER_PAGE = 25;
    private const USERS_PER_PAGE_LITE = 12;
    private const LOGS_PER_PAGE = 50;
    private const LOGS_PER_PAGE_LITE = 25;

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

    public function editCard(int $id): void
    {
        $this->requireRole('admin');
        $this->noCache();

        $card = $this->cardRepository->find($id);

        if ($card === null) {
            $this->renderNotFound();

            return;
        }

        $this->renderCardEditView($card);
    }

    public function createCard(): void
    {
        $admin = $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $input = $this->cardInput();
        $errors = $this->validateCardInput($input);
        $imageContents = null;

        if ($errors === []) {
            try {
                $imageContents = $this->processCardImageUpload();
            } catch (\DomainException $exception) {
                $errors['image'] = $this->cardImageFieldMessage($exception->getMessage());
            }
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderCardsView($errors, $input);

            return;
        }

        try {
            $cardId = $this->cardRepository->create($input['name'], $input['rarity'], $input['code'], (float) $input['drop_chance'], $input['icon'], $input['description']);
            $this->logRepository->add('info', 'Admin created card', [
                'admin_id' => $admin->getId(),
                'card_id' => $cardId,
                'code' => $input['code'],
            ], $admin->getId());
        } catch (\DomainException $exception) {
            if ($exception->getMessage() === 'card_code_taken') {
                $errors['code'] = t('admin.cards.error.code_taken');
            } elseif ($exception->getMessage() === 'rarity_not_found') {
                $errors['rarity'] = t('admin.cards.error.rarity');
            } else {
                throw $exception;
            }

            http_response_code(422);
            $this->renderCardsView($errors, $input);

            return;
        }

        if ($imageContents !== null && !$this->saveCardImage($admin->getId(), $cardId, $imageContents)) {
            Session::flashKey('error', 'admin.flash.card_image_failed', [
                'name' => $input['name'],
                'code' => $input['code'],
            ]);
        } else {
            Session::flashKey('success', 'admin.flash.card_created', [
                'name' => $input['name'],
                'code' => $input['code'],
            ]);
        }

        $this->redirect('/admin/cards');
    }

    public function updateCard(int $id): void
    {
        $admin = $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $card = $this->cardRepository->find($id);

        if ($card === null) {
            $this->renderNotFound();

            return;
        }

        $input = $this->cardInput();
        $errors = $this->validateCardInput($input);
        $imageContents = null;
        $removeImage = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

        if ($errors === []) {
            try {
                $imageContents = $this->processCardImageUpload();
            } catch (\DomainException $exception) {
                $errors['image'] = $this->cardImageFieldMessage($exception->getMessage());
            }
        }

        if ($imageContents !== null) {
            $removeImage = false;
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderCardEditView($card, $errors, $input);

            return;
        }

        $changedFields = $this->changedCardFields($card, $input);

        if ($imageContents !== null || ($removeImage && $card->getImagePath() !== null)) {
            $changedFields[] = 'image';
        }

        try {
            $this->cardRepository->update($id, $input['name'], $input['rarity'], $input['code'], (float) $input['drop_chance'], $input['icon'], $input['description']);
            $this->logRepository->add('info', 'Admin updated card', [
                'card_id' => $id,
                'fields' => $changedFields,
            ], $admin->getId());
        } catch (\DomainException $exception) {
            if ($exception->getMessage() === 'card_code_taken') {
                $errors['code'] = t('admin.cards.error.code_taken');
            } elseif ($exception->getMessage() === 'rarity_not_found') {
                $errors['rarity'] = t('admin.cards.error.rarity');
            } elseif ($exception->getMessage() === 'card_not_found') {
                $this->renderNotFound();

                return;
            } else {
                throw $exception;
            }

            http_response_code(422);
            $this->renderCardEditView($card, $errors, $input);

            return;
        }

        $imageSaved = true;

        if ($imageContents !== null) {
            $imageSaved = $this->saveCardImage($admin->getId(), $id, $imageContents);
        } elseif ($removeImage && $card->getImagePath() !== null) {
            try {
                $this->cardRepository->updateImagePath($id, null);
                (new CardImageProcessor())->delete($id);
            } catch (\Throwable $throwable) {
                $this->logRepository->add('error', 'Card image could not be removed', [
                    'admin_id' => $admin->getId(),
                    'card_id' => $id,
                ], $admin->getId());
                $imageSaved = false;
            }
        }

        if (!$imageSaved) {
            Session::flashKey('error', 'admin.flash.card_image_failed', [
                'name' => $input['name'],
                'code' => $input['code'],
            ]);
        } else {
            Session::flashKey('success', 'admin.flash.card_updated', [
                'name' => $input['name'],
                'code' => $input['code'],
            ]);
        }

        $this->redirect('/admin/cards');
    }

    public function deleteCard(int $id): void
    {
        $admin = $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $card = $this->cardRepository->find($id);

        if ($card === null) {
            $this->renderNotFound();

            return;
        }

        try {
            $this->cardRepository->delete($id);
            (new CardImageProcessor())->delete($id);
            $this->logRepository->add('info', 'Admin deleted card', [
                'admin_id' => $admin->getId(),
                'card_id' => $id,
                'code' => $card->getCode(),
            ], $admin->getId());
            Session::flashKey('success', 'admin.flash.card_deleted', [
                'name' => $card->getName(),
                'code' => $card->getCode(),
            ]);
        } catch (\DomainException $exception) {
            if ($exception->getMessage() === 'card_in_use') {
                Session::flashKey('error', 'admin.flash.card_in_use', [
                    'name' => $card->getName(),
                    'code' => $card->getCode(),
                ]);
            } elseif ($exception->getMessage() === 'card_not_found') {
                $this->renderNotFound();

                return;
            } else {
                throw $exception;
            }
        }

        $this->redirect('/admin/cards');
    }

    private function renderCardsView(array $errors = [], array $old = []): void
    {
        $query = $_GET['q'] ?? null;
        $query = is_string($query) ? trim($query) : null;

        if ($query === null || $query === '') {
            $query = null;
        } elseif (mb_strlen($query, 'UTF-8') > 100) {
            $query = mb_substr($query, 0, 100, 'UTF-8');
        }

        $selectedRarity = $_GET['rarity'] ?? null;
        $selectedRarity = is_string($selectedRarity) && $selectedRarity !== '' ? $selectedRarity : null;

        $rarities = $this->rarityRepository->all();
        $rarityCodes = array_map(static fn (Rarity $rarity): string => $rarity->getCode(), $rarities);

        if ($selectedRarity !== null && !in_array($selectedRarity, $rarityCodes, true)) {
            $selectedRarity = null;
        }

        $allCards = $this->cardRepository->all();
        $rarityCounts = [];

        foreach ($allCards as $card) {
            $rarityCode = $card->getRarityCode();
            $rarityCounts[$rarityCode] = ($rarityCounts[$rarityCode] ?? 0) + 1;
        }

        $this->render('admin/cards', [
            'pageTitle' => t('page.admin_cards.title'),
            'cards' => $this->cardRepository->filter($selectedRarity, $query),
            'rarities' => $rarities,
            'rarityCounts' => $rarityCounts,
            'query' => $query,
            'selectedRarity' => $selectedRarity,
            'totalCards' => count($allCards),
            'usageByCard' => $this->cardRepository->usageByCard(),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    private function renderCardEditView(Card $card, array $errors = [], array $old = []): void
    {
        if ($old === []) {
            $old = [
                'name' => $card->getName(),
                'code' => $card->getCode(),
                'rarity' => $card->getRarityCode(),
                'drop_chance' => (string) $card->getDropChance(),
                'icon' => $card->getIcon(),
                'description' => $card->getDescription(),
            ];
        }

        $this->render('admin/card-edit', [
            'pageTitle' => t('page.admin_card_edit.title'),
            'card' => $card,
            'rarities' => $this->rarityRepository->all(),
            'errors' => $errors,
            'old' => $old,
            'imageUrl' => $this->cardImageUrl($card->getImagePath()),
        ]);
    }

    private function renderNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => t('page.card.not_found_title'),
        ]);
    }

    private function cardInput(): array
    {
        return [
            'name' => $this->postValue('name'),
            'code' => $this->postValue('code'),
            'rarity' => $this->postValue('rarity'),
            'drop_chance' => $this->postValue('drop_chance'),
            'icon' => $this->postValue('icon'),
            'description' => $this->postValue('description'),
        ];
    }

    private function validateCardInput(array $input): array
    {
        $rarityCodes = array_map(static fn (Rarity $rarity): string => $rarity->getCode(), $this->rarityRepository->all());
        $errors = [];

        if ($input['name'] === '' || mb_strlen($input['name'], 'UTF-8') > 100) {
            $errors['name'] = t('admin.cards.error.name');
        }

        if ($input['code'] === '' || mb_strlen($input['code'], 'UTF-8') > 20 || preg_match('/^[A-Za-z0-9-]+$/', $input['code']) !== 1) {
            $errors['code'] = t('admin.cards.error.code');
        }

        if (!in_array($input['rarity'], $rarityCodes, true)) {
            $errors['rarity'] = t('admin.cards.error.rarity');
        }

        if (preg_match('/^\d{1,3}(?:\.\d{1,2})?$/', $input['drop_chance']) !== 1 || (float) $input['drop_chance'] < 0 || (float) $input['drop_chance'] > 100) {
            $errors['drop_chance'] = t('admin.cards.error.drop_chance');
        }

        if (preg_match('/^[a-z0-9_]{1,50}$/', $input['icon']) !== 1) {
            $errors['icon'] = t('admin.cards.error.icon');
        }

        if ($input['description'] === '') {
            $errors['description'] = t('admin.cards.error.description');
        }

        return $errors;
    }

    private function changedCardFields(Card $card, array $input): array
    {
        $fields = [];

        if ($card->getName() !== $input['name']) {
            $fields[] = 'name';
        }

        if ($card->getCode() !== $input['code']) {
            $fields[] = 'code';
        }

        if ($card->getRarityCode() !== $input['rarity']) {
            $fields[] = 'rarity';
        }

        if (round($card->getDropChance(), 2) !== round((float) $input['drop_chance'], 2)) {
            $fields[] = 'drop_chance';
        }

        if ($card->getIcon() !== $input['icon']) {
            $fields[] = 'icon';
        }

        if ($card->getDescription() !== $input['description']) {
            $fields[] = 'description';
        }

        return $fields;
    }

    private function processCardImageUpload(): ?string
    {
        $file = $_FILES['image'] ?? null;

        if ($file === null) {
            return null;
        }

        if (!is_array($file)) {
            throw new \DomainException('card_image_upload_failed');
        }

        $tmpPath = $file['tmp_name'] ?? '';
        $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $size = $file['size'] ?? 0;
        $originalName = $file['name'] ?? '';

        if (!is_string($tmpPath) || !is_int($uploadError) || !is_int($size) || !is_string($originalName)) {
            throw new \DomainException('card_image_invalid_image');
        }

        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($uploadError === UPLOAD_ERR_OK && !is_uploaded_file($tmpPath)) {
            throw new \DomainException('card_image_invalid_image');
        }

        return (new CardImageProcessor())->process($tmpPath, $uploadError, $size, $originalName);
    }

    private function saveCardImage(int $adminId, int $cardId, string $contents): bool
    {
        try {
            $imagePath = (new CardImageProcessor())->store($cardId, $contents);
            $this->cardRepository->updateImagePath($cardId, $imagePath);

            return true;
        } catch (\Throwable $throwable) {
            $this->logRepository->add('error', 'Card image could not be saved', [
                'admin_id' => $adminId,
                'card_id' => $cardId,
            ], $adminId);

            return false;
        }
    }

    private function cardImageFieldMessage(string $code): string
    {
        return match ($code) {
            'card_image_too_large' => t('admin.cards.error.image_too_large', ['megabytes' => intdiv(CardImageProcessor::MAX_BYTES, 1048576)]),
            'card_image_invalid_type' => t('admin.cards.error.image_invalid_type'),
            'card_image_dimensions_too_large' => t('admin.cards.error.image_dimensions_too_large', ['width' => CardImageProcessor::MAX_DIMENSION, 'height' => CardImageProcessor::MAX_DIMENSION]),
            'card_image_upload_failed' => t('admin.cards.error.image_upload_failed'),
            'card_image_processing_failed' => t('admin.cards.error.image_processing_failed'),
            default => t('admin.cards.error.image_invalid_image'),
        };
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

        $user = $this->stringFilter('user');
        $userId = filter_var($_GET['user_id'] ?? null, FILTER_VALIDATE_INT);
        $userId = $userId === false || $userId === null || $userId < 1 ? null : $userId;

        $level = $this->stringFilter('level');
        $level = $level !== null && in_array($level, ['info', 'warning', 'error'], true) ? $level : null;

        $query = $this->stringFilter('q');
        $from = $this->dateFilter($_GET['from'] ?? null);
        $to = $this->dateFilter($_GET['to'] ?? null);

        $filter = new LogFilter($user, $userId, $level, $query, $from, $to);

        $perPage = $this->liteMode() ? self::LOGS_PER_PAGE_LITE : self::LOGS_PER_PAGE;
        $total = $this->logRepository->count($filter);
        $pageCount = max(1, (int) ceil($total / $perPage));

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false || $page === null || $page < 1 ? 1 : min($page, $pageCount);
        $offset = ($page - 1) * $perPage;

        $this->render('admin/logs', [
            'pageTitle' => t('page.admin_logs.title'),
            'logs' => $this->logRepository->search($filter, $perPage, $offset),
            'filters' => [
                'user' => $user,
                'user_id' => $userId,
                'level' => $level,
                'q' => $query,
                'from' => $from?->format('Y-m-d'),
                'to' => $to?->format('Y-m-d'),
            ],
            'total' => $total,
            'page' => $page,
            'pageCount' => $pageCount,
        ]);
    }

    private function stringFilter(string $key): ?string
    {
        $value = $_GET[$key] ?? null;

        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return mb_strlen($value, 'UTF-8') > 100 ? mb_substr($value, 0, 100, 'UTF-8') : $value;
    }

    private function dateFilter(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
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
