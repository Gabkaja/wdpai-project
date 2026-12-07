<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\BotSettingsRepository;
use App\Service\KickBotClient;
use PDO;

final class CheckSubscriptionsTask implements CronTask
{
    private const EVENTS = [
        ['name' => 'chat.message.sent', 'version' => 1],
        ['name' => 'livestream.status.updated', 'version' => 1],
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function name(): string
    {
        return 'check-subscriptions';
    }

    public function run(): array
    {
        $settings = (new BotSettingsRepository($this->pdo))->find();
        $broadcasterId = $this->broadcasterId($settings->getBroadcasterUserId());

        if ($broadcasterId['invalid']) {
            return ['status' => 'skipped', 'reason' => 'invalid_broadcaster_env'];
        }

        if ($broadcasterId['id'] === null) {
            return ['status' => 'skipped', 'reason' => 'broadcaster_missing'];
        }

        $client = new KickBotClient();
        $appToken = $client->appAccessToken();
        $existing = $client->listSubscriptions($appToken, $broadcasterId['id']);
        $active = [];

        foreach ($existing as $subscription) {
            if (!is_array($subscription)) {
                continue;
            }

            $name = $this->subscriptionName($subscription);
            $version = $this->subscriptionVersion($subscription);

            if ($name !== null) {
                $active[$name . ':' . $version] = true;
            }
        }

        $missing = [];

        foreach (self::EVENTS as $event) {
            if (!isset($active[$event['name'] . ':' . $event['version']])) {
                $missing[] = $event;
            }
        }

        if ($missing === []) {
            return ['status' => 'ok', 'created' => 0];
        }

        $response = $client->subscribe($appToken, $broadcasterId['id'], $missing);
        $created = 0;
        $errors = [];
        $createdSubscriptions = isset($response['data']) && is_array($response['data']) ? $response['data'] : [];

        foreach ($createdSubscriptions as $subscription) {
            if (!is_array($subscription)) {
                continue;
            }

            $error = $subscription['error'] ?? null;

            if (is_string($error) && $error !== '') {
                $errors[] = $this->sanitize($error);

                continue;
            }

            if ($this->subscriptionName($subscription) !== null) {
                $created++;
            }
        }

        if ($errors !== []) {
            throw new \RuntimeException('Kick subscription failed: ' . implode('; ', $errors));
        }

        return ['status' => 'ok', 'created' => $created];
    }

    private function broadcasterId(?int $settingsBroadcasterId): array
    {
        if ($settingsBroadcasterId !== null && $settingsBroadcasterId > 0) {
            return ['id' => $settingsBroadcasterId, 'invalid' => false];
        }

        $raw = trim((string) (getenv('BOT_KICK_BROADCASTER_ID') ?: ''));

        if ($raw === '') {
            return ['id' => null, 'invalid' => false];
        }

        $validated = filter_var($raw, FILTER_VALIDATE_INT);

        if ($validated === false || $validated <= 0) {
            return ['id' => null, 'invalid' => true];
        }

        return ['id' => (int) $validated, 'invalid' => false];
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

    private function sanitize(string $message): string
    {
        foreach (['BOT_KICK_CLIENT_ID', 'BOT_KICK_CLIENT_SECRET', 'BOT_TOKEN_ENCRYPTION_KEY'] as $name) {
            $value = getenv($name) ?: '';

            if ($value !== '') {
                $message = str_replace($value, '[redacted]', $message);
            }
        }

        return mb_substr(trim((string) preg_replace('/\s+/', ' ', $message)), 0, 300);
    }
}
