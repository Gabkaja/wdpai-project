<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

final class BotCommandLogRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function add(
        ?string $eventId,
        ?int $userId,
        ?string $username,
        string $command,
        ?string $arguments,
        ?string $response,
        string $status,
        ?string $reason = null,
        ?string $deliveryType = null,
        ?int $httpStatus = null,
    ): void
    {
        $statement = $this->pdo->prepare('
            INSERT INTO bot_command_log (event_id, user_id, username, command, arguments, response, status, reason, delivery_type, http_status)
            VALUES (:event_id, :user_id, :username, :command, :arguments, :response, :status, :reason, :delivery_type, :http_status)
        ');
        $statement->bindValue(':event_id', $eventId, $eventId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':username', $username, $username === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':command', $command, PDO::PARAM_STR);
        $statement->bindValue(':arguments', $arguments, $arguments === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':response', $response, $response === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':status', $status, PDO::PARAM_STR);
        $statement->bindValue(':reason', $reason, $reason === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':delivery_type', $deliveryType, $deliveryType === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':http_status', $httpStatus, $httpStatus === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->execute();
    }

    public function lastForUserAndCommand(int $userId, string $command): ?DateTimeImmutable
    {
        $statement = $this->pdo->prepare("SELECT created_at FROM bot_command_log WHERE user_id = :user_id AND command = :command AND status = 'ok' ORDER BY created_at DESC LIMIT 1");
        $statement->execute([
            ':user_id' => $userId,
            ':command' => $command,
        ]);
        $value = $statement->fetchColumn();

        return $value === false ? null : new DateTimeImmutable((string) $value);
    }

    public function lastGlobal(string $command): ?DateTimeImmutable
    {
        $statement = $this->pdo->prepare("SELECT created_at FROM bot_command_log WHERE command = :command AND status = 'ok' ORDER BY created_at DESC LIMIT 1");
        $statement->execute([':command' => $command]);
        $value = $statement->fetchColumn();

        return $value === false ? null : new DateTimeImmutable((string) $value);
    }

    public function recent(int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare('SELECT id, event_id, user_id, username, command, arguments, response, status, reason, delivery_type, http_status, created_at FROM bot_command_log ORDER BY created_at DESC, id DESC OFFSET :offset LIMIT :limit');
        $statement->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $statement->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function purgeOlderThan(int $days): int
    {
        $statement = $this->pdo->prepare("DELETE FROM bot_command_log WHERE created_at < CURRENT_TIMESTAMP - (:days || ' days')::INTERVAL");
        $statement->bindValue(':days', $days, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}
