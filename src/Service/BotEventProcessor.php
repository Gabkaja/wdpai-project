<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\BotSettings;
use App\Repository\BotCommandLogRepository;
use App\Repository\BotCommandRepository;
use App\Repository\BotCredentialsRepository;
use App\Repository\BotEventRepository;
use App\Repository\BotSettingsRepository;
use App\Repository\KickAccountRepository;
use App\Repository\LeaderboardRepository;
use App\Repository\LogRepository;
use App\Repository\PackRepository;
use App\Repository\PointTransactionRepository;
use App\Repository\UnlinkedNoticeRepository;
use App\Repository\UserRepository;
use PDO;

final class BotEventProcessor
{
    private PDO $pdo;
    private BotSettingsRepository $settingsRepository;
    private BotEventRepository $eventRepository;
    private LogRepository $logRepository;
    private KickBotClient $client;
    private ?BotCommandHandler $commandHandler = null;
    private bool $commandHandlerFailed = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->settingsRepository = new BotSettingsRepository($pdo);
        $this->eventRepository = new BotEventRepository($pdo);
        $this->logRepository = new LogRepository($pdo);
        $this->client = new KickBotClient();
    }

    public function process(string $eventType, string $eventId, array $payload): array
    {
        $settings = $this->settingsRepository->find();

        if (!$settings->isEnabled()) {
            $this->logChatSkip($settings, $eventId, $payload, 'bot_disabled');

            return ['result' => 'disabled', 'reason' => 'bot_disabled'];
        }

        if (!$this->eventRepository->claim($eventId, $eventType)) {
            return ['result' => 'duplicate', 'reason' => 'duplicate_event'];
        }

        try {
            $result = match ($eventType) {
                'chat.message.sent' => $this->processChat($settings, $eventId, $payload),
                'livestream.status.updated' => $this->processLive($payload),
                default => ['result' => 'ignored', 'reason' => 'unsupported_event'],
            };
        } catch (\Throwable $throwable) {
            error_log('Kick bot event processing failed: ' . $throwable->getMessage());
            $this->logRepository->add('error', 'Kick bot event processing failed', [
                'event_type' => $eventType,
                'error' => $throwable->getMessage(),
            ]);
            $result = ['result' => 'error', 'reason' => 'processing_error', 'error' => $throwable->getMessage()];
        }

        $details = $result;
        unset($details['result']);
        $this->eventRepository->complete($eventId, (string) $result['result'], $result['user_id'] ?? null, $details === [] ? null : $details);

        return $result;
    }

    private function processChat(BotSettings $settings, string $eventId, array $payload): array
    {
        $broadcaster = isset($payload['broadcaster']) && is_array($payload['broadcaster']) ? $payload['broadcaster'] : [];
        $eventBroadcasterId = $broadcaster['user_id'] ?? $broadcaster['id'] ?? null;
        $configuredBroadcasterId = $settings->getBroadcasterUserId();

        if ($configuredBroadcasterId !== null && is_numeric($eventBroadcasterId) && $configuredBroadcasterId !== (int) $eventBroadcasterId) {
            $this->logChatSkip($settings, $eventId, $payload, 'broadcaster_mismatch', [
                'event_broadcaster_user_id' => (int) $eventBroadcasterId,
                'broadcaster_user_id' => $configuredBroadcasterId,
            ]);

            return ['result' => 'ignored', 'reason' => 'broadcaster_mismatch'];
        }

        $sender = isset($payload['sender']) && is_array($payload['sender']) ? $payload['sender'] : [];
        $kickUserId = $sender['user_id'] ?? $sender['id'] ?? 0;

        if (!is_numeric($kickUserId) || (int) $kickUserId <= 0) {
            $this->logChatSkip($settings, $eventId, $payload, 'missing_sender');

            return ['result' => 'ignored', 'reason' => 'missing_sender'];
        }

        $kickUserId = (int) $kickUserId;

        if (($sender['is_anonymous'] ?? false) === true) {
            $this->logChatSkip($settings, $eventId, $payload, 'anonymous_sender', ['sender_user_id' => $kickUserId]);

            return ['result' => 'ignored', 'reason' => 'anonymous_sender'];
        }

        if ($this->isBotSender($sender)) {
            $this->logChatSkip($settings, $eventId, $payload, 'own_message', [
                'sender_user_id' => $kickUserId,
            ]);

            return ['result' => 'ignored', 'reason' => 'own_message', 'user_id' => null];
        }

        $linkedUserId = (new KickAccountRepository($this->pdo))->findUserIdByKickId($kickUserId);
        $summary = ['result' => 'ignored', 'user_id' => $linkedUserId, 'reason' => 'no_command'];

        if ($linkedUserId !== null) {
            $pointsService = new BotPointsService($settings, new PointTransactionRepository($this->pdo));
            $awarded = $pointsService->awardForMessage($linkedUserId, $eventId, $this->isSubscriber($payload));

            if ($awarded !== null) {
                $summary['points_awarded'] = $awarded;
            }
        }

        $handler = $this->commandHandler($settings);

        if ($handler !== null) {
            $commandResult = $handler->handle($eventId, $payload, $linkedUserId);

            if ($commandResult['command'] !== null) {
                $summary['command'] = $commandResult['command'];
            }

            if (isset($commandResult['reason'])) {
                $summary['reason'] = $commandResult['reason'];
            }

            if (isset($commandResult['delivery'])) {
                $summary['delivery'] = $commandResult['delivery'];
            }

            if ($commandResult['result'] === 'command') {
                $summary['result'] = 'command';

                return $summary;
            }

            if ($commandResult['result'] === 'error') {
                $summary['result'] = 'error';

                return $summary;
            }
        } else {
            $summary['reason'] = 'command_handler_unavailable';
        }

        if (isset($summary['points_awarded'])) {
            $summary['result'] = 'points';
        }

        return $summary;
    }

    private function processLive(array $payload): array
    {
        $livestream = isset($payload['livestream']) && is_array($payload['livestream']) ? $payload['livestream'] : [];
        $isLive = (bool) ($livestream['is_live'] ?? $payload['is_live'] ?? false);
        $this->settingsRepository->setLive($isLive);

        return ['result' => 'ok', 'is_live' => $isLive];
    }

    private function commandHandler(BotSettings $settings): ?BotCommandHandler
    {
        if ($this->commandHandler !== null || $this->commandHandlerFailed) {
            return $this->commandHandler;
        }

        try {
            $cipher = new BotTokenCipher();
            $tokenService = new BotTokenService(new BotCredentialsRepository($this->pdo), $cipher, $this->client);
            $this->commandHandler = new BotCommandHandler(
                $settings,
                new BotCommandRepository($this->pdo),
                new BotCommandLogRepository($this->pdo),
                new UnlinkedNoticeRepository($this->pdo),
                new UserRepository($this->pdo),
                new PackRepository($this->pdo, $this->logRepository),
                new LeaderboardRepository($this->pdo),
                $this->client,
                $tokenService,
                new BotMessageRenderer($settings->getLanguage()),
                $this->logRepository
            );
        } catch (\Throwable $throwable) {
            $this->commandHandlerFailed = true;
            error_log('Kick bot command handler unavailable: ' . $throwable->getMessage());
            $this->logRepository->add('error', 'Kick bot command handler unavailable', ['error' => $throwable->getMessage()]);
        }

        return $this->commandHandler;
    }

    private function logChatSkip(BotSettings $settings, string $eventId, array $payload, string $reason, array $context = []): void
    {
        $content = trim((string) ($payload['content'] ?? ''));
        $prefix = $settings->getCommandPrefix();

        if ($prefix === '' || !str_starts_with($content, $prefix)) {
            return;
        }

        $sender = isset($payload['sender']) && is_array($payload['sender']) ? $payload['sender'] : [];

        $this->logRepository->add('info', 'Kick bot command skipped', array_merge([
            'event_id' => $eventId,
            'reason' => $reason,
            'content' => mb_substr($content, 0, 200),
            'sender_user_id' => $sender['user_id'] ?? null,
            'username' => $sender['username'] ?? null,
        ], $context));
    }

    private function isBotSender(array $sender): bool
    {
        if (($sender['is_bot'] ?? false) === true || ($sender['identity']['is_bot'] ?? false) === true) {
            return true;
        }

        $badgeGroups = [
            $sender['badges'] ?? [],
            $sender['identity']['badges'] ?? [],
        ];

        foreach ($badgeGroups as $badges) {
            if (!is_array($badges)) {
                continue;
            }

            foreach ($badges as $badge) {
                $type = is_array($badge) ? ($badge['type'] ?? $badge['name'] ?? '') : $badge;

                if (is_string($type) && strtolower($type) === 'bot') {
                    return true;
                }
            }
        }

        return false;
    }

    private function isSubscriber(array $payload): bool
    {
        $sender = isset($payload['sender']) && is_array($payload['sender']) ? $payload['sender'] : [];
        $flags = [
            $sender['is_subscriber'] ?? null,
            $sender['is_subscribed'] ?? null,
            $sender['identity']['is_subscriber'] ?? null,
        ];

        foreach ($flags as $flag) {
            if ($flag === true) {
                return true;
            }
        }

        $badgeGroups = [
            $payload['badges'] ?? [],
            $sender['badges'] ?? [],
            $sender['identity']['badges'] ?? [],
        ];

        foreach ($badgeGroups as $badges) {
            if (!is_array($badges)) {
                continue;
            }

            foreach ($badges as $badge) {
                $type = is_array($badge) ? ($badge['type'] ?? $badge['name'] ?? '') : $badge;

                if (is_string($type) && str_contains(strtolower($type), 'sub')) {
                    return true;
                }
            }
        }

        return false;
    }
}
