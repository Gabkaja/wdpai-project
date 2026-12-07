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
            return ['result' => 'disabled'];
        }

        if (!$this->eventRepository->claim($eventId, $eventType)) {
            return ['result' => 'duplicate'];
        }

        try {
            $result = match ($eventType) {
                'chat.message.sent' => $this->processChat($settings, $eventId, $payload),
                'livestream.status.updated' => $this->processLive($payload),
                default => ['result' => 'ignored'],
            };
        } catch (\Throwable $throwable) {
            error_log('Kick bot event processing failed: ' . $throwable->getMessage());
            $this->logRepository->add('error', 'Kick bot event processing failed', [
                'event_type' => $eventType,
                'error' => $throwable->getMessage(),
            ]);
            $result = ['result' => 'error', 'error' => $throwable->getMessage()];
        }

        $details = $result;
        unset($details['result']);
        $this->eventRepository->complete($eventId, (string) $result['result'], $result['user_id'] ?? null, $details === [] ? null : $details);

        return $result;
    }

    private function processChat(BotSettings $settings, string $eventId, array $payload): array
    {
        $sender = isset($payload['sender']) && is_array($payload['sender']) ? $payload['sender'] : [];
        $kickUserId = $sender['user_id'] ?? $sender['id'] ?? 0;

        if (!is_numeric($kickUserId) || (int) $kickUserId <= 0) {
            return ['result' => 'ignored'];
        }

        $kickUserId = (int) $kickUserId;

        if (($sender['is_anonymous'] ?? false) === true) {
            return ['result' => 'ignored'];
        }

        $credentials = (new BotCredentialsRepository($this->pdo))->find();

        if ($credentials->getBotUserId() !== null && $credentials->getBotUserId() === $kickUserId) {
            return ['result' => 'ignored'];
        }

        $linkedUserId = (new KickAccountRepository($this->pdo))->findUserIdByKickId($kickUserId);
        $summary = ['result' => 'ignored', 'user_id' => $linkedUserId];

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

            if ($commandResult['result'] === 'command') {
                $summary['result'] = 'command';

                return $summary;
            }

            if ($commandResult['result'] === 'error') {
                $summary['result'] = 'error';

                return $summary;
            }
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
