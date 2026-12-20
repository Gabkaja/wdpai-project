<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\BotSettings;
use DateTimeImmutable;
use PDO;

final class BotSettingsRepository implements BotSettingsStore
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function find(): BotSettings
    {
        $statement = $this->pdo->query('
            SELECT enabled, command_prefix, language, points_per_message, message_cooldown_seconds, subscriber_multiplier,
                   live_only, unlinked_notice_cooldown_seconds, command_cooldown_seconds, global_command_cooldown_seconds,
                   muted_until, is_live, live_updated_at, last_webhook_at, broadcaster_user_id, broadcaster_slug,
                   event_retention_days, log_retention_days, public_key, public_key_fetched_at, public_url, updated_at
            FROM bot_settings
            WHERE id = 1
        ');
        $row = $statement->fetch();

        if ($row === false) {
            throw new \RuntimeException('Bot settings are not configured.');
        }

        return $this->mapRow($row);
    }

    public function saveConfiguration(BotSettings $settings): void
    {
        $statement = $this->pdo->prepare('
            UPDATE bot_settings
            SET enabled = :enabled,
                command_prefix = :command_prefix,
                language = :language,
                points_per_message = :points_per_message,
                message_cooldown_seconds = :message_cooldown_seconds,
                subscriber_multiplier = :subscriber_multiplier,
                live_only = :live_only,
                unlinked_notice_cooldown_seconds = :unlinked_notice_cooldown_seconds,
                command_cooldown_seconds = :command_cooldown_seconds,
                global_command_cooldown_seconds = :global_command_cooldown_seconds,
                muted_until = :muted_until,
                event_retention_days = :event_retention_days,
                log_retention_days = :log_retention_days,
                broadcaster_user_id = :broadcaster_user_id,
                broadcaster_slug = :broadcaster_slug,
                public_url = :public_url,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = 1
        ');
        $statement->bindValue(':enabled', $settings->isEnabled(), PDO::PARAM_BOOL);
        $statement->bindValue(':command_prefix', $settings->getCommandPrefix(), PDO::PARAM_STR);
        $statement->bindValue(':language', $settings->getLanguage(), PDO::PARAM_STR);
        $statement->bindValue(':points_per_message', $settings->getPointsPerMessage(), PDO::PARAM_INT);
        $statement->bindValue(':message_cooldown_seconds', $settings->getMessageCooldownSeconds(), PDO::PARAM_INT);
        $statement->bindValue(':subscriber_multiplier', $settings->getSubscriberMultiplier());
        $statement->bindValue(':live_only', $settings->isLiveOnly(), PDO::PARAM_BOOL);
        $statement->bindValue(':unlinked_notice_cooldown_seconds', $settings->getUnlinkedNoticeCooldownSeconds(), PDO::PARAM_INT);
        $statement->bindValue(':command_cooldown_seconds', $settings->getCommandCooldownSeconds(), PDO::PARAM_INT);
        $statement->bindValue(':global_command_cooldown_seconds', $settings->getGlobalCommandCooldownSeconds(), PDO::PARAM_INT);
        $statement->bindValue(':muted_until', $settings->getMutedUntil()?->format(DATE_ATOM), $settings->getMutedUntil() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':event_retention_days', $settings->getEventRetentionDays(), PDO::PARAM_INT);
        $statement->bindValue(':log_retention_days', $settings->getLogRetentionDays(), PDO::PARAM_INT);
        $statement->bindValue(':broadcaster_user_id', $settings->getBroadcasterUserId(), $settings->getBroadcasterUserId() === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':broadcaster_slug', $settings->getBroadcasterSlug(), $settings->getBroadcasterSlug() === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':public_url', $settings->getPublicUrl(), PDO::PARAM_STR);
        $statement->execute();
    }

    public function setLive(bool $isLive): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_settings SET is_live = :is_live, live_updated_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = 1');
        $statement->bindValue(':is_live', $isLive, PDO::PARAM_BOOL);
        $statement->execute();
    }

    public function touchWebhook(): void
    {
        $this->pdo->exec('UPDATE bot_settings SET last_webhook_at = CURRENT_TIMESTAMP WHERE id = 1');
    }

    public function cachePublicKey(string $publicKey): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_settings SET public_key = :public_key, public_key_fetched_at = CURRENT_TIMESTAMP WHERE id = 1');
        $statement->bindValue(':public_key', $publicKey, PDO::PARAM_STR);
        $statement->execute();
    }

    private function mapRow(array $row): BotSettings
    {
        $publicUrl = rtrim(trim((string) $row['public_url']), '/');
        $envPublicUrl = rtrim(trim((string) (getenv('BOT_PUBLIC_URL') ?: '')), '/');

        if ($envPublicUrl !== '' && ($publicUrl === '' || $publicUrl === 'http://localhost:8080')) {
            $publicUrl = $envPublicUrl;
        }

        return new BotSettings(
            (bool) $row['enabled'],
            (string) $row['command_prefix'],
            (string) $row['language'],
            (int) $row['points_per_message'],
            (int) $row['message_cooldown_seconds'],
            (float) $row['subscriber_multiplier'],
            (bool) $row['live_only'],
            (int) $row['unlinked_notice_cooldown_seconds'],
            (int) $row['command_cooldown_seconds'],
            (int) $row['global_command_cooldown_seconds'],
            $row['muted_until'] !== null ? new DateTimeImmutable((string) $row['muted_until']) : null,
            (bool) $row['is_live'],
            $row['live_updated_at'] !== null ? new DateTimeImmutable((string) $row['live_updated_at']) : null,
            $row['last_webhook_at'] !== null ? new DateTimeImmutable((string) $row['last_webhook_at']) : null,
            $row['broadcaster_user_id'] !== null ? (int) $row['broadcaster_user_id'] : null,
            $row['broadcaster_slug'] !== null ? (string) $row['broadcaster_slug'] : null,
            (int) $row['event_retention_days'],
            (int) $row['log_retention_days'],
            $row['public_key'] !== null ? (string) $row['public_key'] : null,
            $row['public_key_fetched_at'] !== null ? new DateTimeImmutable((string) $row['public_key_fetched_at']) : null,
            $publicUrl,
            new DateTimeImmutable((string) $row['updated_at']),
        );
    }
}
