<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\BotCredentials;
use DateTimeImmutable;
use PDO;

final class BotCredentialsRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function find(): BotCredentials
    {
        $statement = $this->pdo->query('
            SELECT access_token, refresh_token, token_expires_at, scopes, bot_user_id, bot_username,
                   connected_at, last_refresh_at, last_refresh_error
            FROM bot_credentials
            WHERE id = 1
        ');
        $row = $statement->fetch();

        if ($row === false) {
            throw new \RuntimeException('Bot credentials are not configured.');
        }

        return new BotCredentials(
            $row['access_token'] !== null ? (string) $row['access_token'] : null,
            $row['refresh_token'] !== null ? (string) $row['refresh_token'] : null,
            $row['token_expires_at'] !== null ? new DateTimeImmutable((string) $row['token_expires_at']) : null,
            $row['scopes'] !== null ? (string) $row['scopes'] : null,
            $row['bot_user_id'] !== null ? (int) $row['bot_user_id'] : null,
            $row['bot_username'] !== null ? (string) $row['bot_username'] : null,
            $row['connected_at'] !== null ? new DateTimeImmutable((string) $row['connected_at']) : null,
            $row['last_refresh_at'] !== null ? new DateTimeImmutable((string) $row['last_refresh_at']) : null,
            $row['last_refresh_error'] !== null ? (string) $row['last_refresh_error'] : null,
        );
    }

    public function saveTokens(string $accessToken, string $refreshToken, DateTimeImmutable $expiresAt, ?string $scopes): void
    {
        $statement = $this->pdo->prepare('
            UPDATE bot_credentials
            SET access_token = :access_token,
                refresh_token = :refresh_token,
                token_expires_at = :token_expires_at,
                scopes = :scopes,
                connected_at = CURRENT_TIMESTAMP,
                last_refresh_at = CURRENT_TIMESTAMP,
                last_refresh_error = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = 1
        ');
        $statement->bindValue(':access_token', $accessToken, PDO::PARAM_STR);
        $statement->bindValue(':refresh_token', $refreshToken, PDO::PARAM_STR);
        $statement->bindValue(':token_expires_at', $expiresAt->format(DATE_ATOM), PDO::PARAM_STR);
        $statement->bindValue(':scopes', $scopes, $scopes === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
    }

    public function saveRefreshedTokens(string $accessToken, string $refreshToken, DateTimeImmutable $expiresAt): void
    {
        $statement = $this->pdo->prepare('
            UPDATE bot_credentials
            SET access_token = :access_token,
                refresh_token = :refresh_token,
                token_expires_at = :token_expires_at,
                last_refresh_at = CURRENT_TIMESTAMP,
                last_refresh_error = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = 1
        ');
        $statement->bindValue(':access_token', $accessToken, PDO::PARAM_STR);
        $statement->bindValue(':refresh_token', $refreshToken, PDO::PARAM_STR);
        $statement->bindValue(':token_expires_at', $expiresAt->format(DATE_ATOM), PDO::PARAM_STR);
        $statement->execute();
    }

    public function updateProfile(int $botUserId, string $botUsername): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_credentials SET bot_user_id = :bot_user_id, bot_username = :bot_username, updated_at = CURRENT_TIMESTAMP WHERE id = 1');
        $statement->bindValue(':bot_user_id', $botUserId, PDO::PARAM_INT);
        $statement->bindValue(':bot_username', $botUsername, PDO::PARAM_STR);
        $statement->execute();
    }

    public function recordRefreshSuccess(DateTimeImmutable $expiresAt): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_credentials SET token_expires_at = :token_expires_at, last_refresh_at = CURRENT_TIMESTAMP, last_refresh_error = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = 1');
        $statement->bindValue(':token_expires_at', $expiresAt->format(DATE_ATOM), PDO::PARAM_STR);
        $statement->execute();
    }

    public function recordRefreshFailure(string $error): void
    {
        $statement = $this->pdo->prepare('UPDATE bot_credentials SET last_refresh_error = :last_refresh_error, updated_at = CURRENT_TIMESTAMP WHERE id = 1');
        $statement->bindValue(':last_refresh_error', mb_substr($error, 0, 1000), PDO::PARAM_STR);
        $statement->execute();
    }

    public function clear(): void
    {
        $this->pdo->exec('
            UPDATE bot_credentials
            SET access_token = NULL,
                refresh_token = NULL,
                token_expires_at = NULL,
                scopes = NULL,
                bot_user_id = NULL,
                bot_username = NULL,
                connected_at = NULL,
                last_refresh_at = NULL,
                last_refresh_error = NULL,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = 1
        ');
    }
}
