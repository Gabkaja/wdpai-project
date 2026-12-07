<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\BotSettingsRepository;
use App\Repository\LogRepository;
use App\Service\BotEventProcessor;
use App\Service\KickBotClient;
use App\Service\KickWebhookVerifier;
use PDO;

final class KickWebhookController extends AppController
{
    public function handle(): void
    {
        $rawBody = file_get_contents('php://input');

        if ($rawBody === false) {
            $rawBody = '';
        }

        $messageId = $this->header('HTTP_KICK_EVENT_MESSAGE_ID');
        $timestamp = $this->header('HTTP_KICK_EVENT_MESSAGE_TIMESTAMP');
        $signature = $this->header('HTTP_KICK_EVENT_SIGNATURE');
        $eventType = $this->header('HTTP_KICK_EVENT_TYPE');

        if ($messageId === null || $timestamp === null || $signature === null || $eventType === null || $rawBody === '') {
            $this->logRejection($eventType, 'invalid_request');
            $this->json(400, ['ok' => false, 'error' => ['code' => 'invalid_request']]);
        }

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->logRejection($eventType, 'invalid_json');
            $this->json(400, ['ok' => false, 'error' => ['code' => 'invalid_json']]);
        }

        if (!is_array($payload)) {
            $this->logRejection($eventType, 'invalid_json');
            $this->json(400, ['ok' => false, 'error' => ['code' => 'invalid_json']]);
        }

        $pdo = (new Database())->connect();

        try {
            $verifier = new KickWebhookVerifier(new BotSettingsRepository($pdo), new KickBotClient());

            if (!$verifier->verify($messageId, $timestamp, $rawBody, $signature)) {
                $this->logRejection($eventType, 'invalid_signature', $pdo);
                $this->json(401, ['ok' => false, 'error' => ['code' => 'invalid_signature']]);
            }

            (new BotSettingsRepository($pdo))->touchWebhook();
            (new BotEventProcessor($pdo))->process($eventType, $messageId, $payload);
        } catch (\Throwable $throwable) {
            error_log('Kick webhook processing failed: ' . $throwable->getMessage());

            try {
                (new LogRepository($pdo))->add('error', 'Kick webhook processing failed', [
                    'event_type' => $eventType,
                    'error' => $throwable->getMessage(),
                ]);
            } catch (\Throwable $loggingException) {
                error_log($loggingException->getMessage());
            }

            $this->json(500, ['ok' => false, 'error' => ['code' => 'internal_error']]);
        }

        $this->json(200, ['ok' => true]);
    }

    private function header(string $name): ?string
    {
        $value = $_SERVER[$name] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function logRejection(?string $eventType, string $reason, ?PDO $pdo = null): void
    {
        try {
            $pdo ??= (new Database())->connect();
            (new LogRepository($pdo))->add('warning', 'Kick webhook rejected', [
                'reason' => $reason,
                'event_type' => $eventType,
                'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (\Throwable $throwable) {
            error_log('Kick webhook rejection log failed: ' . $throwable->getMessage());
        }
    }
}
