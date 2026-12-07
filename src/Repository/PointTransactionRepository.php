<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

final class PointTransactionRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function awardKickPoints(int $userId, int $delta, string $source, ?string $referenceId): ?int
    {
        if ($delta === 0) {
            return null;
        }

        $ownsTransaction = !$this->pdo->inTransaction();

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $statement = $this->pdo->prepare('SELECT kick_points FROM users WHERE id = :id FOR UPDATE');
            $statement->bindValue(':id', $userId, PDO::PARAM_INT);
            $statement->execute();
            $row = $statement->fetch();

            if ($row === false) {
                throw new \DomainException('user_not_found');
            }

            $balance = (int) $row['kick_points'] + $delta;

            if ($balance < 0) {
                throw new \DomainException('insufficient_points');
            }

            $insert = $this->pdo->prepare('INSERT INTO point_transactions (user_id, pool, delta, balance_after, source, reference_id) VALUES (:user_id, :pool, :delta, :balance_after, :source, :reference_id) ON CONFLICT DO NOTHING RETURNING id');
            $insert->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $insert->bindValue(':pool', 'kick', PDO::PARAM_STR);
            $insert->bindValue(':delta', $delta, PDO::PARAM_INT);
            $insert->bindValue(':balance_after', $balance, PDO::PARAM_INT);
            $insert->bindValue(':source', $source, PDO::PARAM_STR);
            $insert->bindValue(':reference_id', $referenceId, $referenceId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insert->execute();

            if ($insert->fetchColumn() === false) {
                if ($ownsTransaction && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                return null;
            }

            $update = $this->pdo->prepare('UPDATE users SET kick_points = :balance WHERE id = :id');
            $update->bindValue(':balance', $balance, PDO::PARAM_INT);
            $update->bindValue(':id', $userId, PDO::PARAM_INT);
            $update->execute();

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $balance;
        } catch (\Throwable $throwable) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $throwable;
        }
    }

    public function lastChatAwardAt(int $userId): ?DateTimeImmutable
    {
        $statement = $this->pdo->prepare("SELECT created_at FROM point_transactions WHERE user_id = :user_id AND source = 'chat' ORDER BY created_at DESC LIMIT 1");
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        $value = $statement->fetchColumn();

        return $value === false ? null : new DateTimeImmutable((string) $value);
    }
}
