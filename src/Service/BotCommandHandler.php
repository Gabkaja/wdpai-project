<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\BotCommand;
use App\Model\BotSettings;
use App\Model\User;
use App\Repository\BotCommandLogRepository;
use App\Repository\BotCommandRepository;
use App\Repository\LeaderboardRepository;
use App\Repository\LogRepository;
use App\Repository\PackRepository;
use App\Repository\UnlinkedNoticeRepository;
use App\Repository\UserRepository;

final class BotCommandHandler
{
    private BotSettings $settings;
    private BotCommandRepository $commandRepository;
    private BotCommandLogRepository $logRepository;
    private UnlinkedNoticeRepository $noticeRepository;
    private UserRepository $userRepository;
    private PackRepository $packRepository;
    private LeaderboardRepository $leaderboardRepository;
    private KickBotClient $client;
    private BotTokenService $tokenService;
    private BotMessageRenderer $renderer;
    private LogRepository $systemLogRepository;

    public function __construct(
        BotSettings $settings,
        BotCommandRepository $commandRepository,
        BotCommandLogRepository $logRepository,
        UnlinkedNoticeRepository $noticeRepository,
        UserRepository $userRepository,
        PackRepository $packRepository,
        LeaderboardRepository $leaderboardRepository,
        KickBotClient $client,
        BotTokenService $tokenService,
        BotMessageRenderer $renderer,
        LogRepository $systemLogRepository,
    ) {
        $this->settings = $settings;
        $this->commandRepository = $commandRepository;
        $this->logRepository = $logRepository;
        $this->noticeRepository = $noticeRepository;
        $this->userRepository = $userRepository;
        $this->packRepository = $packRepository;
        $this->leaderboardRepository = $leaderboardRepository;
        $this->client = $client;
        $this->tokenService = $tokenService;
        $this->renderer = $renderer;
        $this->systemLogRepository = $systemLogRepository;
    }

    public function handle(string $eventId, array $payload, ?int $linkedUserId): array
    {
        $sender = $this->sender($payload);
        $content = trim((string) ($payload['content'] ?? ''));

        if ($content === '' || $this->settings->getCommandPrefix() === '') {
            return ['result' => 'ignored', 'command' => null, 'reason' => $content === '' ? 'empty_content' : 'missing_prefix'];
        }

        if (!str_starts_with($content, $this->settings->getCommandPrefix())) {
            return ['result' => 'ignored', 'command' => null, 'reason' => 'no_prefix'];
        }

        $rest = substr($content, strlen($this->settings->getCommandPrefix()));
        $parts = preg_split('/\s+/', trim($rest)) ?: [];
        $word = strtolower((string) ($parts[0] ?? ''));

        if (preg_match('/^[a-z0-9_]{1,32}$/', $word) !== 1) {
            return ['result' => 'ignored', 'command' => null, 'reason' => 'invalid_command'];
        }

        $command = $this->commandRepository->findEnabledByWord($word);

        if ($command === null) {
            $reason = $this->commandRepository->findByWord($word) !== null ? 'disabled_command' : 'unknown_command';
            $this->logRepository->add($eventId, $linkedUserId, $sender['username'], $word, $this->arguments($parts), null, 'ignored', $reason);

            return ['result' => 'ignored', 'command' => $word, 'reason' => $reason];
        }

        if ($this->isMuted()) {
            $this->logRepository->add($eventId, $linkedUserId, $sender['username'], $command->getCommand(), $this->arguments($parts), null, 'ignored', 'muted');

            return ['result' => 'ignored', 'command' => $command->getCommand(), 'reason' => 'muted'];
        }

        if ($this->onGlobalCooldown($command)) {
            $this->logRepository->add($eventId, $linkedUserId, $sender['username'], $command->getCommand(), $this->arguments($parts), null, 'cooldown', 'global_cooldown');

            return ['result' => 'ignored', 'command' => $command->getCommand(), 'reason' => 'global_cooldown'];
        }

        if ($linkedUserId !== null && $this->onUserCooldown($linkedUserId, $command)) {
            $this->logRepository->add($eventId, $linkedUserId, $sender['username'], $command->getCommand(), $this->arguments($parts), null, 'cooldown', 'user_cooldown');

            return ['result' => 'ignored', 'command' => $command->getCommand(), 'reason' => 'user_cooldown'];
        }

        $requiresLink = !in_array($command->getCommand(), ['link', 'commands'], true);

        if ($requiresLink && $linkedUserId === null) {
            $notice = $this->notifyUnlinked($sender['kickUserId'], $sender['username']);
            $status = $notice['reason'] === 'unlinked_user_notice_failed' ? 'error' : 'ignored';
            $this->logRepository->add(
                $eventId,
                $linkedUserId,
                $sender['username'],
                $command->getCommand(),
                $this->arguments($parts),
                $notice['message'],
                $status,
                $notice['reason'],
                $notice['delivery']['type'] ?? null,
                $notice['delivery']['status'] ?? null
            );

            return [
                'result' => 'ignored',
                'command' => $command->getCommand(),
                'reason' => $notice['reason'],
                'delivery' => $notice['delivery'],
            ];
        }

        $user = $linkedUserId !== null ? $this->userRepository->findById($linkedUserId) : null;
        $message = $this->render($command, $sender, $user);

        if ($message === null) {
            $this->logRepository->add($eventId, $linkedUserId, $sender['username'], $command->getCommand(), $this->arguments($parts), null, 'ignored', 'empty_response');

            return ['result' => 'ignored', 'command' => $command->getCommand(), 'reason' => 'empty_response'];
        }

        $delivery = $this->sendMessage($message);
        $sent = $delivery !== null;

        $this->logRepository->add(
            $eventId,
            $linkedUserId,
            $sender['username'],
            $command->getCommand(),
            $this->arguments($parts),
            $message,
            $sent ? 'ok' : 'error',
            $sent ? 'sent' : 'send_failed',
            $delivery['type'] ?? null,
            $delivery['status'] ?? null
        );

        return [
            'result' => $sent ? 'command' : 'error',
            'command' => $command->getCommand(),
            'reason' => $sent ? 'sent' : 'send_failed',
            'delivery' => $delivery,
        ];
    }

    private function render(BotCommand $command, array $sender, ?User $user): ?string
    {
        $packSettings = $this->packRepository->settings();
        $entry = $user !== null ? $this->leaderboardRepository->findByUserId($user->getId()) : null;
        $variables = [
            'name' => $sender['username'],
            'points' => $user?->getPoints() ?? 0,
            'kick_points' => $user?->getKickPoints() ?? 0,
            'stock' => $user?->getUnopenedPacks() ?? 0,
            'cost' => $packSettings['cost_points'],
            'cards_per_pack' => $packSettings['cards_per_pack'],
            'unique_cards' => $entry?->getUniqueCards() ?? 0,
            'total_cards' => $entry?->getTotalCards() ?? 0,
            'top' => $this->topList(),
            'commands' => $this->commandList(),
            'buy_url' => $this->url('/packs#buy'),
            'packs_url' => $this->url('/packs'),
            'settings_url' => $this->url('/settings/account'),
            'profile_url' => $this->url('/profile'),
        ];

        $message = $command->isBuiltin()
            ? $this->renderer->builtin($command->getCommand(), $variables, $command->getResponseTemplate())
            : $this->renderer->custom($command->getResponseTemplate(), $variables);

        return $message !== null ? $this->renderer->limit($message) : null;
    }

    private function sendMessage(string $message): ?array
    {
        try {
            $accessToken = $this->tokenService->getAccessToken();

            return $this->client->sendChat($accessToken, $message, $this->settings->getBroadcasterUserId());
        } catch (\Throwable $throwable) {
            error_log('Kick bot chat send failed: ' . $throwable->getMessage());
            $this->systemLogRepository->add('error', 'Kick bot chat send failed', ['error' => $throwable->getMessage()]);

            return null;
        }
    }

    private function notifyUnlinked(int $kickUserId, string $username): array
    {
        if (!$this->noticeRepository->shouldNotify($kickUserId, $this->settings->getUnlinkedNoticeCooldownSeconds())) {
            return ['reason' => 'unlinked_user_cooldown', 'message' => null, 'delivery' => null];
        }

        $message = $this->renderer->limit($this->renderer->unlinked([
            'name' => $username,
            'settings_url' => $this->url('/settings/account'),
        ]));
        $delivery = $this->sendMessage($message);

        if ($delivery === null) {
            return ['reason' => 'unlinked_user_notice_failed', 'message' => $message, 'delivery' => null];
        }

        $this->noticeRepository->markNotified($kickUserId);

        return ['reason' => 'unlinked_user_notice_sent', 'message' => $message, 'delivery' => $delivery];
    }

    private function onGlobalCooldown(BotCommand $command): bool
    {
        if ($this->settings->getGlobalCommandCooldownSeconds() <= 0) {
            return false;
        }

        $last = $this->logRepository->lastGlobal($command->getCommand());

        return $last !== null && time() - $last->getTimestamp() < $this->settings->getGlobalCommandCooldownSeconds();
    }

    private function onUserCooldown(int $userId, BotCommand $command): bool
    {
        $cooldown = max($this->settings->getCommandCooldownSeconds(), $command->getCooldownSeconds());

        if ($cooldown <= 0) {
            return false;
        }

        $last = $this->logRepository->lastForUserAndCommand($userId, $command->getCommand());

        return $last !== null && time() - $last->getTimestamp() < $cooldown;
    }

    private function isMuted(): bool
    {
        $mutedUntil = $this->settings->getMutedUntil();

        return $mutedUntil !== null && $mutedUntil->getTimestamp() > time();
    }

    private function topList(): string
    {
        $entries = array_slice($this->leaderboardRepository->filtered(null, 'top50'), 0, 3);
        $items = [];

        foreach ($entries as $index => $entry) {
            $items[] = ($index + 1) . '. ' . $entry->getUsername() . ' (' . $entry->getUniqueCards() . ')';
        }

        return $items === [] ? '-' : implode(', ', $items);
    }

    private function commandList(): string
    {
        $prefix = $this->settings->getCommandPrefix();
        $names = $this->commandRepository->enabledNames();

        return implode(', ', array_map(static fn (string $name): string => $prefix . $name, $names));
    }

    private function url(string $path): string
    {
        return rtrim($this->settings->getPublicUrl(), '/') . $path;
    }

    private function arguments(array $parts): ?string
    {
        if (count($parts) <= 1) {
            return null;
        }

        return implode(' ', array_slice($parts, 1));
    }

    private function sender(array $payload): array
    {
        $sender = isset($payload['sender']) && is_array($payload['sender']) ? $payload['sender'] : [];
        $kickUserId = $sender['user_id'] ?? $sender['id'] ?? 0;
        $username = $sender['username'] ?? $sender['name'] ?? '';

        return [
            'kickUserId' => is_numeric($kickUserId) ? (int) $kickUserId : 0,
            'username' => is_string($username) ? $username : '',
        ];
    }
}
