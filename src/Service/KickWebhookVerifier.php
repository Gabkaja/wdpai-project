<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\BotSettingsRepository;

final class KickWebhookVerifier
{
    private BotSettingsRepository $settingsRepository;
    private KickBotClient $client;

    public function __construct(BotSettingsRepository $settingsRepository, KickBotClient $client)
    {
        $this->settingsRepository = $settingsRepository;
        $this->client = $client;
    }

    public function verify(string $messageId, string $timestamp, string $rawBody, string $signature): bool
    {
        $decodedSignature = base64_decode($signature, true);

        if ($decodedSignature === false || $decodedSignature === '') {
            return false;
        }

        $settings = $this->settingsRepository->find();
        $payload = $messageId . '.' . $timestamp . '.' . $rawBody;

        if ($settings->getPublicKey() !== null && $this->verifyWithKey($settings->getPublicKey(), $payload, $decodedSignature)) {
            return true;
        }

        $publicKey = $this->client->fetchPublicKey();
        $this->settingsRepository->cachePublicKey($publicKey);

        return $this->verifyWithKey($publicKey, $payload, $decodedSignature);
    }

    private function verifyWithKey(string $publicKey, string $payload, string $signature): bool
    {
        $key = openssl_pkey_get_public($publicKey);

        if ($key === false) {
            return false;
        }

        return openssl_verify($payload, $signature, $key, OPENSSL_ALGO_SHA256) === 1;
    }
}
