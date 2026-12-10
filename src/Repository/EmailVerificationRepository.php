<?php

declare(strict_types=1);

namespace App\Repository;

use DateTimeImmutable;
use PDO;

final class EmailVerificationRepository
{
    public const TOKEN_TTL_HOURS = 24;

    public const RESEND_COOLDOWN_SECONDS = 60;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function issueToken(int $userId): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $tokenHash = hash('sha256', $token);
        $expiresAt = (new DateTimeImmutable())->modify('+' . self::TOKEN_TTL_HOURS . ' hours');

        $this->pdo->beginTransaction();

        try {
            $delete = $this->pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = :user_id AND used_at IS NULL');
            $delete->execute([':user_id' => $userId]);

            $insert = $this->pdo->prepare('INSERT INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)');
            $insert->execute([
                ':user_id' => $userId,
                ':token_hash' => $tokenHash,
                ':expires_at' => $expiresAt->format('Y-m-d H:i:sP'),
            ]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        return $token;
    }

    public function consume(string $tokenHash): ?int
    {
        $this->pdo->beginTransaction();

        try {
            $select = $this->pdo->prepare('SELECT id, user_id FROM email_verification_tokens WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP FOR UPDATE');
            $select->execute([':token_hash' => $tokenHash]);
            $row = $select->fetch();

            if ($row === false) {
                $this->pdo->commit();

                return null;
            }

            $updateToken = $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = CURRENT_TIMESTAMP WHERE id = :id');
            $updateToken->execute([':id' => (int) $row['id']]);

            $updateUser = $this->pdo->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP) WHERE id = :user_id');
            $updateUser->execute([':user_id' => (int) $row['user_id']]);

            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        return (int) $row['user_id'];
    }

    public function canResend(int $userId): bool
    {
        $statement = $this->pdo->prepare("SELECT 1 FROM email_verification_tokens WHERE user_id = :user_id AND created_at > CURRENT_TIMESTAMP - (:seconds || ' seconds')::INTERVAL LIMIT 1");
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':seconds', self::RESEND_COOLDOWN_SECONDS, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetch() === false;
    }

    public function deleteExpired(): int
    {
        $statement = $this->pdo->query('DELETE FROM email_verification_tokens WHERE expires_at <= CURRENT_TIMESTAMP OR used_at IS NOT NULL');

        return $statement->rowCount();
    }
}
