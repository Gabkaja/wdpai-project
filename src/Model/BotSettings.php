<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class BotSettings
{
    private readonly bool $enabled;
    private readonly string $commandPrefix;
    private readonly string $language;
    private readonly int $pointsPerMessage;
    private readonly int $messageCooldownSeconds;
    private readonly float $subscriberMultiplier;
    private readonly bool $liveOnly;
    private readonly int $unlinkedNoticeCooldownSeconds;
    private readonly int $commandCooldownSeconds;
    private readonly int $globalCommandCooldownSeconds;
    private readonly ?DateTimeImmutable $mutedUntil;
    private readonly bool $isLive;
    private readonly ?DateTimeImmutable $liveUpdatedAt;
    private readonly ?DateTimeImmutable $lastWebhookAt;
    private readonly ?int $broadcasterUserId;
    private readonly ?string $broadcasterSlug;
    private readonly int $eventRetentionDays;
    private readonly int $logRetentionDays;
    private readonly ?string $publicKey;
    private readonly ?DateTimeImmutable $publicKeyFetchedAt;
    private readonly string $publicUrl;
    private readonly DateTimeImmutable $updatedAt;

    public function __construct(
        bool $enabled,
        string $commandPrefix,
        string $language,
        int $pointsPerMessage,
        int $messageCooldownSeconds,
        float $subscriberMultiplier,
        bool $liveOnly,
        int $unlinkedNoticeCooldownSeconds,
        int $commandCooldownSeconds,
        int $globalCommandCooldownSeconds,
        ?DateTimeImmutable $mutedUntil,
        bool $isLive,
        ?DateTimeImmutable $liveUpdatedAt,
        ?DateTimeImmutable $lastWebhookAt,
        ?int $broadcasterUserId,
        ?string $broadcasterSlug,
        int $eventRetentionDays,
        int $logRetentionDays,
        ?string $publicKey,
        ?DateTimeImmutable $publicKeyFetchedAt,
        string $publicUrl,
        DateTimeImmutable $updatedAt,
    ) {
        $this->enabled = $enabled;
        $this->commandPrefix = $commandPrefix;
        $this->language = $language;
        $this->pointsPerMessage = $pointsPerMessage;
        $this->messageCooldownSeconds = $messageCooldownSeconds;
        $this->subscriberMultiplier = $subscriberMultiplier;
        $this->liveOnly = $liveOnly;
        $this->unlinkedNoticeCooldownSeconds = $unlinkedNoticeCooldownSeconds;
        $this->commandCooldownSeconds = $commandCooldownSeconds;
        $this->globalCommandCooldownSeconds = $globalCommandCooldownSeconds;
        $this->mutedUntil = $mutedUntil;
        $this->isLive = $isLive;
        $this->liveUpdatedAt = $liveUpdatedAt;
        $this->lastWebhookAt = $lastWebhookAt;
        $this->broadcasterUserId = $broadcasterUserId;
        $this->broadcasterSlug = $broadcasterSlug;
        $this->eventRetentionDays = $eventRetentionDays;
        $this->logRetentionDays = $logRetentionDays;
        $this->publicKey = $publicKey;
        $this->publicKeyFetchedAt = $publicKeyFetchedAt;
        $this->publicUrl = $publicUrl;
        $this->updatedAt = $updatedAt;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getCommandPrefix(): string
    {
        return $this->commandPrefix;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getPointsPerMessage(): int
    {
        return $this->pointsPerMessage;
    }

    public function getMessageCooldownSeconds(): int
    {
        return $this->messageCooldownSeconds;
    }

    public function getSubscriberMultiplier(): float
    {
        return $this->subscriberMultiplier;
    }

    public function isLiveOnly(): bool
    {
        return $this->liveOnly;
    }

    public function getUnlinkedNoticeCooldownSeconds(): int
    {
        return $this->unlinkedNoticeCooldownSeconds;
    }

    public function getCommandCooldownSeconds(): int
    {
        return $this->commandCooldownSeconds;
    }

    public function getGlobalCommandCooldownSeconds(): int
    {
        return $this->globalCommandCooldownSeconds;
    }

    public function getMutedUntil(): ?DateTimeImmutable
    {
        return $this->mutedUntil;
    }

    public function isLive(): bool
    {
        return $this->isLive;
    }

    public function getLiveUpdatedAt(): ?DateTimeImmutable
    {
        return $this->liveUpdatedAt;
    }

    public function getLastWebhookAt(): ?DateTimeImmutable
    {
        return $this->lastWebhookAt;
    }

    public function getBroadcasterUserId(): ?int
    {
        return $this->broadcasterUserId;
    }

    public function getBroadcasterSlug(): ?string
    {
        return $this->broadcasterSlug;
    }

    public function getEventRetentionDays(): int
    {
        return $this->eventRetentionDays;
    }

    public function getLogRetentionDays(): int
    {
        return $this->logRetentionDays;
    }

    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }

    public function getPublicKeyFetchedAt(): ?DateTimeImmutable
    {
        return $this->publicKeyFetchedAt;
    }

    public function getPublicUrl(): string
    {
        return $this->publicUrl;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
