<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class BotCredentials
{
    private readonly ?string $accessToken;
    private readonly ?string $refreshToken;
    private readonly ?DateTimeImmutable $tokenExpiresAt;
    private readonly ?string $scopes;
    private readonly ?int $botUserId;
    private readonly ?string $botUsername;
    private readonly ?DateTimeImmutable $connectedAt;
    private readonly ?DateTimeImmutable $lastRefreshAt;
    private readonly ?string $lastRefreshError;

    public function __construct(
        ?string $accessToken,
        ?string $refreshToken,
        ?DateTimeImmutable $tokenExpiresAt,
        ?string $scopes,
        ?int $botUserId,
        ?string $botUsername,
        ?DateTimeImmutable $connectedAt,
        ?DateTimeImmutable $lastRefreshAt,
        ?string $lastRefreshError,
    ) {
        $this->accessToken = $accessToken;
        $this->refreshToken = $refreshToken;
        $this->tokenExpiresAt = $tokenExpiresAt;
        $this->scopes = $scopes;
        $this->botUserId = $botUserId;
        $this->botUsername = $botUsername;
        $this->connectedAt = $connectedAt;
        $this->lastRefreshAt = $lastRefreshAt;
        $this->lastRefreshError = $lastRefreshError;
    }

    public function getAccessToken(): ?string
    {
        return $this->accessToken;
    }

    public function getRefreshToken(): ?string
    {
        return $this->refreshToken;
    }

    public function getTokenExpiresAt(): ?DateTimeImmutable
    {
        return $this->tokenExpiresAt;
    }

    public function getScopes(): ?string
    {
        return $this->scopes;
    }

    public function getBotUserId(): ?int
    {
        return $this->botUserId;
    }

    public function getBotUsername(): ?string
    {
        return $this->botUsername;
    }

    public function getConnectedAt(): ?DateTimeImmutable
    {
        return $this->connectedAt;
    }

    public function getLastRefreshAt(): ?DateTimeImmutable
    {
        return $this->lastRefreshAt;
    }

    public function getLastRefreshError(): ?string
    {
        return $this->lastRefreshError;
    }

    public function isConnected(): bool
    {
        return $this->accessToken !== null && $this->refreshToken !== null;
    }
}
