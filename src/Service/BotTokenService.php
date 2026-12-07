<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\BotCredentialsRepository;
use DateTimeImmutable;

final class BotTokenService
{
    private BotCredentialsRepository $credentialsRepository;
    private BotTokenCipher $cipher;
    private KickBotClient $client;

    public function __construct(BotCredentialsRepository $credentialsRepository, BotTokenCipher $cipher, KickBotClient $client)
    {
        $this->credentialsRepository = $credentialsRepository;
        $this->cipher = $cipher;
        $this->client = $client;
    }

    public function getAccessToken(): string
    {
        $credentials = $this->credentialsRepository->find();

        if (!$credentials->isConnected()) {
            throw new \DomainException('bot_not_connected');
        }

        $expiresAt = $credentials->getTokenExpiresAt();

        if ($expiresAt !== null && $expiresAt->getTimestamp() <= time() + 60) {
            return $this->refresh();
        }

        return $this->cipher->decrypt((string) $credentials->getAccessToken());
    }

    public function refreshIfExpiring(int $seconds): bool
    {
        $credentials = $this->credentialsRepository->find();
        $expiresAt = $credentials->getTokenExpiresAt();

        if (!$credentials->isConnected() || $expiresAt === null || $expiresAt->getTimestamp() > time() + $seconds) {
            return false;
        }

        $this->refresh();

        return true;
    }

    public function refresh(): string
    {
        $credentials = $this->credentialsRepository->find();

        if ($credentials->getRefreshToken() === null) {
            throw new \DomainException('bot_not_connected');
        }

        try {
            $refreshToken = $this->cipher->decrypt($credentials->getRefreshToken());
            $data = $this->client->refreshToken($refreshToken);
            $accessToken = (string) $data['access_token'];
            $newRefreshToken = isset($data['refresh_token']) && is_string($data['refresh_token']) ? $data['refresh_token'] : $refreshToken;
            $expiresAt = $this->expiryFromResponse($data);

            $this->credentialsRepository->saveRefreshedTokens(
                $this->cipher->encrypt($accessToken),
                $this->cipher->encrypt($newRefreshToken),
                $expiresAt
            );

            return $accessToken;
        } catch (\Throwable $throwable) {
            $this->credentialsRepository->recordRefreshFailure($throwable->getMessage());
            error_log('Kick bot token refresh failed: ' . $throwable->getMessage());
            throw new \DomainException('bot_token_refresh_failed');
        }
    }

    public function connect(string $code, string $codeVerifier): void
    {
        $data = $this->client->exchangeCode($code, $codeVerifier);
        $accessToken = (string) $data['access_token'];

        if (!isset($data['refresh_token']) || !is_string($data['refresh_token'])) {
            throw new \RuntimeException('Kick token response is missing refresh token.');
        }

        $refreshToken = (string) $data['refresh_token'];
        $scopes = $this->scopeString($data);
        $expiresAt = $this->expiryFromResponse($data);

        $this->credentialsRepository->saveTokens(
            $this->cipher->encrypt($accessToken),
            $this->cipher->encrypt($refreshToken),
            $expiresAt,
            $scopes
        );

        $user = $this->client->fetchCurrentUser($accessToken);
        $this->credentialsRepository->updateProfile((int) $user['id'], (string) $user['username']);
    }

    public function disconnect(): void
    {
        $this->credentialsRepository->clear();
    }

    private function expiryFromResponse(array $data): DateTimeImmutable
    {
        $expiresIn = isset($data['expires_in']) && is_numeric($data['expires_in']) ? (int) $data['expires_in'] : 3600;

        return new DateTimeImmutable('+' . max(60, $expiresIn) . ' seconds');
    }

    private function scopeString(array $data): ?string
    {
        if (!isset($data['scope'])) {
            return null;
        }

        if (is_array($data['scope'])) {
            return implode(' ', array_map('strval', $data['scope']));
        }

        return is_string($data['scope']) ? $data['scope'] : null;
    }
}
