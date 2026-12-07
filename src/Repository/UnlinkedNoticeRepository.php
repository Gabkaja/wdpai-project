<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

final class UnlinkedNoticeRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function shouldNotify(int $kickUserId, int $cooldownSeconds): bool
    {
        $statement = $this->pdo->prepare('SELECT last_notice_at FROM bot_unlinked_notices WHERE kick_user_id = :kick_user_id');
        $statement->execute([':kick_user_id' => $kickUserId]);
        $value = $statement->fetchColumn();

        if ($value === false) {
            return true;
        }

        $last = new DateTimeImmutable((string) $value);

        return time() - $last->getTimestamp() >= $cooldownSeconds;
    }

    public function markNotified(int $kickUserId): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO bot_unlinked_notices (kick_user_id, last_notice_at)
            VALUES (:kick_user_id, CURRENT_TIMESTAMP)
            ON CONFLICT (kick_user_id) DO UPDATE SET last_notice_at = CURRENT_TIMESTAMP
        ');
        $statement->bindValue(':kick_user_id', $kickUserId, PDO::PARAM_INT);
        $statement->execute();
    }
}
