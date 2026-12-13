<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class LoginAttemptRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function recordFailure(string $email, string $ip): void
    {
        $statement = $this->pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (:email, :ip)');
        $statement->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);
    }

    public function countRecentFailures(string $email, string $ip, int $windowSeconds): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = :email AND ip = :ip AND attempted_at >= now() - CAST(:window AS INTEGER) * INTERVAL \'1 second\'');
        $statement->bindValue(':email', $email);
        $statement->bindValue(':ip', $ip);
        $statement->bindValue(':window', $windowSeconds, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function clearFor(string $email, string $ip): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE email = :email AND ip = :ip');
        $statement->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);
    }

    public function purgeOlderThan(int $seconds): int
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < now() - CAST(:seconds AS INTEGER) * INTERVAL \'1 second\'');
        $statement->bindValue(':seconds', $seconds, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }
}
