<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class BotEventRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function claim(string $eventId, string $eventType): bool
    {
        $statement = $this->pdo->prepare('INSERT INTO bot_processed_events (event_id, event_type) VALUES (:event_id, :event_type) ON CONFLICT (event_id) DO NOTHING');
        $statement->execute([
            ':event_id' => $eventId,
            ':event_type' => $eventType,
        ]);

        return $statement->rowCount() > 0;
    }

    public function complete(string $eventId, string $result, ?int $userId, ?array $details): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_processed_events SET result = :result, user_id = :user_id, details = :details WHERE event_id = :event_id');
        $statement->bindValue(':result', $result, PDO::PARAM_STR);
        $statement->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':details', $details === null ? null : json_encode($details, JSON_THROW_ON_ERROR), $details === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':event_id', $eventId, PDO::PARAM_STR);
        $statement->execute();
    }

    public function purgeOlderThan(int $days): int
    {
        $statement = $this->pdo->prepare("DELETE FROM bot_processed_events WHERE processed_at < CURRENT_TIMESTAMP - (:days || ' days')::INTERVAL");
        $statement->bindValue(':days', $days, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}
