<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use DateTimeImmutable;
use PDO;

final class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function count(?string $query = null, ?string $role = null): int
    {
        [$conditions, $params] = $this->buildFilters($query, $role);
        $sql = 'SELECT COUNT(*) FROM users';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function search(?string $query, ?string $role, int $limit, int $offset): array
    {
        [$conditions, $params] = $this->buildFilters($query, $role);
        $sql = 'SELECT id, username, email, role, points, kick_points, unopened_packs, avatar_path, email_verified_at, created_at FROM users';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY username, id LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $users = [];

        foreach ($statement->fetchAll() as $row) {
            $users[] = $this->mapRowToUser($row);
        }

        return $users;
    }

    public function countAdmins(): int
    {
        $statement = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");

        return (int) $statement->fetchColumn();
    }

    public function all(): array
    {
        $statement = $this->pdo->query('SELECT id, username, email, role, points, kick_points, unopened_packs, avatar_path, email_verified_at, created_at FROM users ORDER BY id');

        $users = [];

        foreach ($statement->fetchAll() as $row) {
            $users[] = new User(
                (int) $row['id'],
                $row['username'],
                $row['email'],
                $row['role'],
                (int) $row['points'],
                (int) $row['kick_points'],
                (int) $row['unopened_packs'],
                new DateTimeImmutable($row['created_at']),
                $row['avatar_path'] !== null ? (string) $row['avatar_path'] : null,
                $row['email_verified_at'] !== null ? new DateTimeImmutable($row['email_verified_at']) : null
            );
        }

        return $users;
    }

    public function findById(int $id): ?User
    {
        $statement = $this->pdo->prepare('SELECT id, username, email, role, points, kick_points, unopened_packs, avatar_path, email_verified_at, created_at FROM users WHERE id = :id');

        $statement->execute([':id' => $id]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->mapRowToUser($row);
    }

    public function existsByUsername(string $username): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE username = :username');

        $statement->execute([':username' => $username]);

        return $statement->fetch() !== false;
    }

    public function existsByEmail(string $email): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email)');

        $statement->execute([':email' => $email]);

        return $statement->fetch() !== false;
    }

    public function create(string $username, string $email, string $passwordHash): User
    {
        $statement = $this->pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (:username, :email, :password_hash) RETURNING id, username, email, role, points, kick_points, unopened_packs, avatar_path, email_verified_at, created_at');

        $statement->execute([
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $passwordHash,
        ]);

        $row = $statement->fetch();

        if ($row === false) {
            throw new \RuntimeException('User could not be created.');
        }

        return $this->mapRowToUser($row);
    }

    public function findByEmailWithHash(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, username, email, password_hash, role, points, kick_points, unopened_packs, avatar_path, email_verified_at, created_at FROM users WHERE LOWER(email) = LOWER(:email)');

        $statement->execute([':email' => $email]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'user' => $this->mapRowToUserWithoutPassword($row),
            'password_hash' => $row['password_hash'],
        ];
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->pdo->prepare('SELECT id, username, email, role, points, kick_points, unopened_packs, avatar_path, email_verified_at, created_at FROM users WHERE LOWER(email) = LOWER(:email)');

        $statement->execute([':email' => $email]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->mapRowToUserWithoutPassword($row);
    }

    public function findPasswordHashById(int $id): ?string
    {
        $statement = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id');

        $statement->execute([':id' => $id]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $row['password_hash'];
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');

        $statement->execute([
            ':id' => $id,
            ':password_hash' => $passwordHash,
        ]);
    }

    public function updateAvatarPath(int $userId, ?string $path): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET avatar_path = :avatar_path WHERE id = :id');
        $statement->bindValue(':avatar_path', $path, $path === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function addPoints(int $userId, int $amount): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET points = points + :amount WHERE id = :id');

        try {
            $statement->execute([':amount' => $amount, ':id' => $userId]);
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23514') {
                throw new \DomainException('points_out_of_range');
            }

            throw $exception;
        }

        if ($statement->rowCount() === 0) {
            throw new \DomainException('user_not_found');
        }
    }

    public function changeRole(int $userId, string $role): string
    {
        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare('SELECT role FROM users WHERE id = :id FOR UPDATE');
            $statement->execute([':id' => $userId]);

            $row = $statement->fetch();

            if ($row === false) {
                throw new \DomainException('user_not_found');
            }

            $oldRole = (string) $row['role'];

            if ($oldRole === 'admin' && $role !== 'admin') {
                $adminStatement = $this->pdo->query("SELECT id FROM users WHERE role = 'admin' FOR UPDATE");

                if (count($adminStatement->fetchAll(PDO::FETCH_COLUMN)) <= 1) {
                    throw new \DomainException('last_admin');
                }
            }

            if ($oldRole !== $role) {
                $update = $this->pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
                $update->execute([':role' => $role, ':id' => $userId]);
            }

            $this->pdo->commit();

            return $oldRole;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function buildFilters(?string $query, ?string $role): array
    {
        $conditions = [];
        $params = [];

        if ($query !== null && $query !== '') {
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
            $conditions[] = "(username ILIKE :query_username ESCAPE E'\\\\' OR email ILIKE :query_email ESCAPE E'\\\\')";
            $params[':query_username'] = $pattern;
            $params[':query_email'] = $pattern;
        }

        if ($role === 'viewer' || $role === 'admin') {
            $conditions[] = 'role = :role';
            $params[':role'] = $role;
        }

        return [$conditions, $params];
    }

    private function mapRowToUserWithoutPassword(array $row): User
    {
        return new User(
            (int) $row['id'],
            $row['username'],
            $row['email'],
            $row['role'],
            (int) $row['points'],
            (int) $row['kick_points'],
            (int) $row['unopened_packs'],
            new DateTimeImmutable($row['created_at']),
            $row['avatar_path'] !== null ? (string) $row['avatar_path'] : null,
            $row['email_verified_at'] !== null ? new DateTimeImmutable($row['email_verified_at']) : null
        );
    }

    private function mapRowToUser(array $row): User
    {
        return new User(
            (int) $row['id'],
            $row['username'],
            $row['email'],
            $row['role'],
            (int) $row['points'],
            (int) $row['kick_points'],
            (int) $row['unopened_packs'],
            new DateTimeImmutable($row['created_at']),
            $row['avatar_path'] !== null ? (string) $row['avatar_path'] : null,
            $row['email_verified_at'] !== null ? new DateTimeImmutable($row['email_verified_at']) : null
        );
    }
}
