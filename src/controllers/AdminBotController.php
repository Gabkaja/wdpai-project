<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\BotSettings;
use App\Repository\BotCommandLogRepository;
use App\Repository\BotCommandRepository;
use App\Repository\BotCredentialsRepository;
use App\Repository\BotSettingsRepository;
use App\Repository\CronRunRepository;
use App\Repository\LogRepository;
use App\Service\BotTokenCipher;
use App\Service\BotTokenService;
use App\Service\Cron\CronRunner;
use App\Service\KickBotClient;
use App\Session;
use DateTimeImmutable;
use PDO;

final class AdminBotController extends AppController
{
    private PDO $pdo;
    private BotSettingsRepository $settingsRepository;
    private BotCredentialsRepository $credentialsRepository;
    private BotCommandRepository $commandRepository;
    private BotCommandLogRepository $commandLogRepository;
    private CronRunRepository $cronRunRepository;
    private LogRepository $logRepository;
    private KickBotClient $client;

    public function __construct()
    {
        $this->pdo = (new Database())->connect();
        $this->settingsRepository = new BotSettingsRepository($this->pdo);
        $this->credentialsRepository = new BotCredentialsRepository($this->pdo);
        $this->commandRepository = new BotCommandRepository($this->pdo);
        $this->commandLogRepository = new BotCommandLogRepository($this->pdo);
        $this->cronRunRepository = new CronRunRepository($this->pdo);
        $this->logRepository = new LogRepository($this->pdo);
        $this->client = new KickBotClient();
    }

    public function index(): void
    {
        $user = $this->requireRole('admin');
        $this->noCache();
        $settings = $this->settingsRepository->find();
        $credentials = $this->credentialsRepository->find();
        $envBroadcasterId = null;
        $envBroadcasterInvalid = false;
        $rawEnvBroadcasterId = trim((string) (getenv('BOT_KICK_BROADCASTER_ID') ?: ''));

        if ($rawEnvBroadcasterId !== '') {
            $validated = filter_var($rawEnvBroadcasterId, FILTER_VALIDATE_INT);

            if ($validated === false || $validated <= 0) {
                $envBroadcasterInvalid = true;
            } else {
                $envBroadcasterId = (int) $validated;
            }
        }

        $broadcasterId = $settings->getBroadcasterUserId() ?? $envBroadcasterId;
        $botMatchesBroadcaster = $credentials->getBotUserId() !== null && $settings->getBroadcasterUserId() === $credentials->getBotUserId();

        $this->render('admin-bot', [
            'botMatchesBroadcaster' => $botMatchesBroadcaster,
            'pageTitle' => t('page.admin_bot.title'),
            'settings' => $settings,
            'credentials' => $credentials,
            'commands' => $this->commandRepository->all(),
            'commandLogs' => $this->commandLogRepository->recent(50, 0),
            'cronRuns' => $this->cronRunRepository->recent(20),
            'lastRuns' => $this->cronRunRepository->lastByTask(),
            'oauthConfigured' => $this->client->hasOAuthConfig(),
            'encryptionConfigured' => (getenv('BOT_TOKEN_ENCRYPTION_KEY') ?: '') !== '',
            'webhookUrl' => rtrim($settings->getPublicUrl(), '/') . '/webhooks/kick',
            'envBroadcasterId' => $envBroadcasterId,
            'envBroadcasterInvalid' => $envBroadcasterInvalid,
            'subscriptions' => $this->subscriptionStatus($broadcasterId),
            'currentUser' => $user,
        ]);
    }

    public function saveSettings(): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $current = $this->settingsRepository->find();

        try {
            $prefix = trim((string) ($_POST['command_prefix'] ?? ''));
            $language = (string) ($_POST['language'] ?? 'en');
            $publicUrl = rtrim(trim((string) ($_POST['public_url'] ?? '')), '/');
            $broadcasterIdRaw = trim((string) ($_POST['broadcaster_user_id'] ?? ''));
            $broadcasterSlugRaw = trim((string) ($_POST['broadcaster_slug'] ?? ''));
            $mutedUntilRaw = trim((string) ($_POST['muted_until'] ?? ''));

            if ($prefix === '' || mb_strlen($prefix) > 3) {
                throw new \DomainException('invalid_prefix');
            }

            if (!in_array($language, ['en', 'pl'], true)) {
                throw new \DomainException('invalid_language');
            }

            if ($publicUrl === '' || filter_var($publicUrl, FILTER_VALIDATE_URL) === false || !in_array(parse_url($publicUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
                throw new \DomainException('invalid_public_url');
            }

            $broadcasterId = null;

            if ($broadcasterIdRaw !== '') {
                $validated = filter_var($broadcasterIdRaw, FILTER_VALIDATE_INT);

                if ($validated === false || $validated <= 0) {
                    throw new \DomainException('invalid_broadcaster');
                }

                $broadcasterId = (int) $validated;
            }

            $broadcasterSlug = null;

            if ($broadcasterSlugRaw !== '') {
                if (preg_match('/^[A-Za-z0-9_-]{1,50}$/', $broadcasterSlugRaw) !== 1) {
                    throw new \DomainException('invalid_broadcaster');
                }

                $broadcasterSlug = $broadcasterSlugRaw;
            }

            $mutedUntil = null;

            if ($mutedUntilRaw !== '') {
                $parsed = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $mutedUntilRaw);

                if ($parsed === false || $parsed->format('Y-m-d\TH:i') !== $mutedUntilRaw) {
                    throw new \DomainException('invalid_muted_until');
                }

                $mutedUntil = $parsed;
            }

            $multiplier = filter_var($_POST['subscriber_multiplier'] ?? null, FILTER_VALIDATE_FLOAT);

            if ($multiplier === false || $multiplier < 1 || $multiplier > 100) {
                throw new \DomainException('invalid_multiplier');
            }

            $settings = new BotSettings(
                isset($_POST['enabled']),
                $prefix,
                $language,
                $this->intField('points_per_message', 0, 1000),
                $this->intField('message_cooldown_seconds', 0, 86400),
                (float) $multiplier,
                isset($_POST['live_only']),
                $this->intField('unlinked_notice_cooldown_seconds', 0, 86400),
                $this->intField('command_cooldown_seconds', 0, 86400),
                $this->intField('global_command_cooldown_seconds', 0, 86400),
                $mutedUntil,
                $current->isLive(),
                $current->getLiveUpdatedAt(),
                $current->getLastWebhookAt(),
                $broadcasterId,
                $broadcasterSlug,
                $this->intField('event_retention_days', 1, 365),
                $this->intField('log_retention_days', 1, 3650),
                $current->getPublicKey(),
                $current->getPublicKeyFetchedAt(),
                $publicUrl,
                $current->getUpdatedAt(),
            );

            $this->settingsRepository->saveConfiguration($settings);
            $this->logRepository->add('info', 'Bot settings updated', ['admin_id' => $this->currentUser()->getId()]);
            Session::flashKey('success', 'admin.bot.flash.settings_saved');
        } catch (\Throwable $throwable) {
            $this->logRepository->add('error', 'Bot settings update failed', ['error' => $throwable->getMessage()]);
            Session::flashKey('error', 'admin.bot.flash.invalid_settings');
        }

        $this->redirect('/admin/bot');
    }

    public function updateCommand(int $id): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        try {
            $template = trim((string) ($_POST['response_template'] ?? ''));
            $aliases = $this->parseAliases((string) ($_POST['aliases'] ?? ''));

            if ($template !== '' && mb_strlen($template) > 1000) {
                throw new \DomainException('invalid_template');
            }

            $this->commandRepository->update(
                $id,
                isset($_POST['enabled']),
                $this->intField('cooldown_seconds', 0, 86400),
                $template === '' ? null : $template
            );
            $this->commandRepository->replaceAliases($id, $aliases);
            Session::flashKey('success', 'admin.bot.flash.command_saved');
        } catch (\DomainException $exception) {
            Session::flashKey('error', $exception->getMessage() === 'alias_taken' ? 'admin.bot.flash.alias_taken' : 'admin.bot.flash.invalid_command');
        } catch (\Throwable $throwable) {
            $this->logRepository->add('error', 'Bot command update failed', ['error' => $throwable->getMessage()]);
            Session::flashKey('error', 'admin.bot.flash.invalid_command');
        }

        $this->redirect('/admin/bot#commands');
    }

    public function createCommand(): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        $createdId = null;

        try {
            $command = strtolower(trim((string) ($_POST['command'] ?? '')));
            $template = trim((string) ($_POST['response_template'] ?? ''));

            if (preg_match('/^[a-z0-9_]{1,32}$/', $command) !== 1 || $template === '' || mb_strlen($template) > 1000) {
                throw new \DomainException('invalid_command');
            }

            $createdId = $this->commandRepository->createCustom(
                $command,
                isset($_POST['enabled']),
                $this->intField('cooldown_seconds', 0, 86400),
                $template
            );
            $this->commandRepository->replaceAliases($createdId, $this->parseAliases((string) ($_POST['aliases'] ?? '')));
            Session::flashKey('success', 'admin.bot.flash.command_created');
        } catch (\DomainException $exception) {
            if ($createdId !== null) {
                $this->commandRepository->deleteCustom($createdId);
            }

            Session::flashKey('error', $exception->getMessage() === 'alias_taken' ? 'admin.bot.flash.alias_taken' : 'admin.bot.flash.invalid_command');
        } catch (\Throwable $throwable) {
            if ($createdId !== null) {
                $this->commandRepository->deleteCustom($createdId);
            }

            $this->logRepository->add('error', 'Bot command creation failed', ['error' => $throwable->getMessage()]);
            Session::flashKey('error', 'admin.bot.flash.invalid_command');
        }

        $this->redirect('/admin/bot#commands');
    }

    public function deleteCommand(int $id): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();

        try {
            $this->commandRepository->deleteCustom($id);
            Session::flashKey('success', 'admin.bot.flash.command_deleted');
        } catch (\Throwable) {
            Session::flashKey('error', 'admin.bot.flash.invalid_command');
        }

        $this->redirect('/admin/bot#commands');
    }

    public function connect(): void
    {
        $this->requireRole('admin');
        $this->noCache();

        if (!$this->client->hasOAuthConfig() || (getenv('BOT_TOKEN_ENCRYPTION_KEY') ?: '') === '') {
            Session::flashKey('error', 'admin.bot.flash.oauth_not_configured');
            $this->redirect('/admin/bot');
        }

        $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $state = bin2hex(random_bytes(32));

        Session::storeBotOAuth($state, $verifier);

        $this->redirect($this->client->buildAuthorizationUrl($state, $challenge));
    }

    public function callback(): void
    {
        $this->requireRole('admin');
        $this->noCache();
        $oauth = Session::consumeBotOAuth();

        if ($oauth === null) {
            Session::flashKey('error', 'admin.bot.flash.oauth_failed');
            $this->redirect('/admin/bot');
        }

        $state = $_GET['state'] ?? null;

        if (!is_string($state) || !hash_equals((string) $oauth['state'], $state) || isset($_GET['error'])) {
            Session::flashKey('error', 'admin.bot.flash.oauth_failed');
            $this->redirect('/admin/bot');
        }

        $code = $_GET['code'] ?? null;

        if (!is_string($code) || $code === '') {
            Session::flashKey('error', 'admin.bot.flash.oauth_failed');
            $this->redirect('/admin/bot');
        }

        try {
            $service = new BotTokenService($this->credentialsRepository, new BotTokenCipher(), $this->client);
            $service->connect($code, (string) $oauth['verifier']);
            $this->logRepository->add('info', 'Bot Kick account connected', ['admin_id' => $this->currentUser()->getId()]);
            Session::flashKey('success', 'admin.bot.flash.oauth_connected');
        } catch (\Throwable $throwable) {
            $this->logRepository->add('error', 'Bot Kick OAuth failed', ['error' => $throwable->getMessage()]);
            Session::flashKey('error', 'admin.bot.flash.oauth_failed');
        }

        $this->redirect('/admin/bot');
    }

    public function disconnect(): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();
        $this->credentialsRepository->clear();
        $this->logRepository->add('info', 'Bot Kick account disconnected', ['admin_id' => $this->currentUser()->getId()]);
        Session::flashKey('success', 'admin.bot.flash.oauth_disconnected');
        $this->redirect('/admin/bot');
    }

    public function runCron(): void
    {
        $this->requireRole('admin');
        $this->verifyCsrfOrAbort();
        $task = (string) ($_POST['task'] ?? 'all');

        if (!in_array($task, ['all', 'purge-events', 'refresh-token', 'check-subscriptions', 'purge-logs'], true)) {
            Session::flashKey('error', 'admin.bot.flash.cron_failed');
            $this->redirect('/admin/bot#cron');
        }

        try {
            $exitCode = (new CronRunner($this->pdo))->run($task);
            Session::flashKey($exitCode === 0 ? 'success' : 'error', $exitCode === 0 ? 'admin.bot.flash.cron_done' : 'admin.bot.flash.cron_failed', ['task' => $task]);
        } catch (\Throwable $throwable) {
            $this->logRepository->add('error', 'Bot cron run failed', ['task' => $task, 'error' => $throwable->getMessage()]);
            Session::flashKey('error', 'admin.bot.flash.cron_failed');
        }

        $this->redirect('/admin/bot#cron');
    }

    private function subscriptionStatus(?int $broadcasterId): array
    {
        $expected = [
            ['name' => 'chat.message.sent', 'version' => 1],
            ['name' => 'livestream.status.updated', 'version' => 1],
        ];

        if ($broadcasterId === null) {
            return ['state' => 'missing_broadcaster', 'items' => [], 'missing' => $expected, 'error' => null];
        }

        if (!$this->client->hasOAuthConfig()) {
            return ['state' => 'oauth_missing', 'items' => [], 'missing' => $expected, 'error' => null];
        }

        try {
            $appToken = $this->client->appAccessToken();
            $rows = $this->client->listSubscriptions($appToken, $broadcasterId);
            $items = [];
            $active = [];

            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $name = $this->subscriptionName($row);
                $version = $this->subscriptionVersion($row);

                if ($name === null) {
                    continue;
                }

                $active[$name . ':' . $version] = true;
                $items[] = [
                    'name' => $name,
                    'version' => $version,
                    'id' => isset($row['id']) && is_string($row['id']) ? $row['id'] : '',
                    'method' => isset($row['method']) && is_string($row['method']) ? $row['method'] : '',
                ];
            }

            $missing = [];

            foreach ($expected as $event) {
                if (!isset($active[$event['name'] . ':' . $event['version']])) {
                    $missing[] = $event;
                }
            }

            return ['state' => 'ok', 'items' => $items, 'missing' => $missing, 'error' => null];
        } catch (\Throwable $throwable) {
            return ['state' => 'error', 'items' => [], 'missing' => [], 'error' => $this->sanitizeError($throwable->getMessage())];
        }
    }

    private function subscriptionName(array $subscription): ?string
    {
        $event = $subscription['event'] ?? null;

        if (is_string($event) && $event !== '') {
            return $event;
        }

        if (is_array($event) && isset($event['name']) && is_string($event['name']) && $event['name'] !== '') {
            return $event['name'];
        }

        $name = $subscription['name'] ?? $subscription['event_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    private function subscriptionVersion(array $subscription): int
    {
        $event = $subscription['event'] ?? null;

        if (is_array($event) && isset($event['version']) && is_numeric($event['version'])) {
            return (int) $event['version'];
        }

        $version = $subscription['version'] ?? 1;

        return is_numeric($version) ? (int) $version : 1;
    }

    private function sanitizeError(string $message): string
    {
        foreach (['BOT_KICK_CLIENT_ID', 'BOT_KICK_CLIENT_SECRET', 'BOT_TOKEN_ENCRYPTION_KEY'] as $name) {
            $value = getenv($name) ?: '';

            if ($value !== '') {
                $message = str_replace($value, '[redacted]', $message);
            }
        }

        return mb_substr(trim((string) preg_replace('/\s+/', ' ', $message)), 0, 300);
    }

    private function intField(string $name, int $min, int $max): int
    {
        $value = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT);

        if ($value === false || $value < $min || $value > $max) {
            throw new \DomainException('invalid_' . $name);
        }

        return (int) $value;
    }

    private function parseAliases(string $raw): array
    {
        $parts = preg_split('/[\s,]+/', strtolower(trim($raw))) ?: [];
        $aliases = [];

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            if (preg_match('/^[a-z0-9_]{1,32}$/', $part) !== 1) {
                throw new \DomainException('invalid_alias');
            }

            $aliases[] = $part;
        }

        return array_values(array_unique($aliases));
    }
}
