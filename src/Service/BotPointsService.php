<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\BotSettings;
use App\Repository\PointTransactionRepository;

final class BotPointsService
{
    private BotSettings $settings;
    private PointTransactionRepository $pointsRepository;

    public function __construct(BotSettings $settings, PointTransactionRepository $pointsRepository)
    {
        $this->settings = $settings;
        $this->pointsRepository = $pointsRepository;
    }

    public function awardForMessage(int $userId, string $eventId, bool $subscriber): ?int
    {
        if (!$this->settings->isEnabled() || $this->settings->getPointsPerMessage() <= 0) {
            return null;
        }

        if ($this->isMuted()) {
            return null;
        }

        if ($this->settings->isLiveOnly() && !$this->settings->isLive()) {
            return null;
        }

        if ($this->onCooldown($userId)) {
            return null;
        }

        $amount = $this->settings->getPointsPerMessage();

        if ($subscriber) {
            $amount = (int) round($amount * $this->settings->getSubscriberMultiplier());
        }

        if ($amount <= 0) {
            return null;
        }

        $awarded = $this->pointsRepository->awardKickPoints($userId, $amount, 'chat', $eventId);

        return $awarded === null ? null : $amount;
    }

    private function onCooldown(int $userId): bool
    {
        if ($this->settings->getMessageCooldownSeconds() <= 0) {
            return false;
        }

        $last = $this->pointsRepository->lastChatAwardAt($userId);

        return $last !== null && time() - $last->getTimestamp() < $this->settings->getMessageCooldownSeconds();
    }

    private function isMuted(): bool
    {
        $mutedUntil = $this->settings->getMutedUntil();

        return $mutedUntil !== null && $mutedUntil->getTimestamp() > time();
    }
}
