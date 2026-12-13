<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\LogEntry;
use App\Model\LogFilter;
use DateTimeImmutable;
use PDO;

final class LogRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function latest(int $limit): array
    {
        $statement = $this->pdo->prepare('SELECT l.id, l.level, l.message, l.context, l.user_id, u.username, l.created_at FROM system_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC, l.id DESC LIMIT :limit');

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        $logs = [];

        foreach ($statement->fetchAll() as $row) {
            $logs[] = $this->mapRowToLogEntry($row);
        }

        return $logs;
    }

    public function search(LogFilter $filter, int $limit, int $offset): array
    {
        [$conditions, $params] = $this->buildFilters($filter);
        $sql = 'SELECT l.id, l.level, l.message, l.context, l.user_id, u.username, l.created_at FROM system_logs l LEFT JOIN users u ON u.id = l.user_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY l.created_at DESC, l.id DESC LIMIT :limit OFFSET :offset';

        $statement = $this->pdo->prepare($sql);

        foreach ($params as $name => $value) {
            $statement->bindValue($name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $logs = [];

        foreach ($statement->fetchAll() as $row) {
            $logs[] = $this->mapRowToLogEntry($row);
        }

        return $logs;
    }

    public function count(LogFilter $filter): int
    {
        [$conditions, $params] = $this->buildFilters($filter);
        $sql = 'SELECT COUNT(*) FROM system_logs l LEFT JOIN users u ON u.id = l.user_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    public function levelCounts(LogFilter $filter): array
    {
        [$conditions, $params] = $this->buildFilters($filter, false);
        $sql = 'SELECT l.level, COUNT(*) AS total FROM system_logs l LEFT JOIN users u ON u.id = l.user_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' GROUP BY l.level';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        $counts = [
            'info' => 0,
            'warning' => 0,
            'error' => 0,
        ];

        foreach ($statement->fetchAll() as $row) {
            $level = $row['level'];

            if (array_key_exists($level, $counts)) {
                $counts[$level] = (int) $row['total'];
            }
        }

        return $counts;
    }

    public function pageForEntry(LogFilter $filter, int $logId, int $perPage): ?int
    {
        [$conditions, $params] = $this->buildFilters($filter);
        $sql = 'SELECT entry_position FROM (SELECT l.id, ROW_NUMBER() OVER (ORDER BY l.created_at DESC, l.id DESC) AS entry_position FROM system_logs l LEFT JOIN users u ON u.id = l.user_id';

        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ') ranked WHERE ranked.id = :log_id';

        $params[':log_id'] = $logId;

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $position = $statement->fetchColumn();

        if ($position === false) {
            return null;
        }

        return max(1, (int) ceil(((int) $position) / $perPage));
    }

    public function countByLevelSince(string $level, DateTimeImmutable $since): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM system_logs WHERE level = :level AND created_at >= :since');
        $statement->execute([
            ':level' => $level,
            ':since' => $since->format(DATE_ATOM),
        ]);

        return (int) $statement->fetchColumn();
    }

    public function add(string $level, string $message, ?array $context = null, ?int $userId = null): void
    {
        $contextJson = null;

        if ($context !== null) {
            $contextJson = json_encode($context, JSON_THROW_ON_ERROR);
        }

        $statement = $this->pdo->prepare('INSERT INTO system_logs (level, message, context, user_id) VALUES (:level, :message, CAST(:context AS JSONB), :user_id)');

        $statement->bindValue(':level', $level, PDO::PARAM_STR);
        $statement->bindValue(':message', $message, PDO::PARAM_STR);
        $statement->bindValue(':context', $contextJson, $contextJson === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

        $statement->execute();
    }

    private function buildFilters(LogFilter $filter, bool $includeLevel = true): array
    {
        $conditions = [];
        $params = [];

        $user = $filter->getUser();

        if ($user !== null && $user !== '') {
            $conditions[] = "u.username ILIKE :user ESCAPE E'\\\\'";
            $params[':user'] = $this->likePattern($user);
        }

        $userId = $filter->getUserId();

        if ($userId !== null) {
            $conditions[] = 'l.user_id = :user_id';
            $params[':user_id'] = $userId;
        }

        $level = $filter->getLevel();

        if ($includeLevel && $level !== null && in_array($level, ['info', 'warning', 'error'], true)) {
            $conditions[] = 'l.level = :level';
            $params[':level'] = $level;
        }

        $query = $filter->getQuery();

        if ($query !== null && $query !== '') {
            $pattern = $this->likePattern($query);
            $conditions[] = "(l.message ILIKE :query_message ESCAPE E'\\\\' OR l.context::text ILIKE :query_context ESCAPE E'\\\\')";
            $params[':query_message'] = $pattern;
            $params[':query_context'] = $pattern;
        }

        $from = $filter->getFrom();

        if ($from !== null) {
            $conditions[] = 'l.created_at >= :from';
            $params[':from'] = $from->format(DATE_ATOM);
        }

        $to = $filter->getTo();

        if ($to !== null) {
            $conditions[] = 'l.created_at < :to';
            $params[':to'] = $to->setTime(0, 0, 0)->modify('+1 day')->format(DATE_ATOM);
        }

        return [$conditions, $params];
    }

    private function likePattern(string $value): string
    {
        return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value) . '%';
    }

    private function mapRowToLogEntry(array $row): LogEntry
    {
        $context = null;

        if ($row['context'] !== null) {
            $decoded = json_decode((string) $row['context'], true);
            $context = is_array($decoded) ? $decoded : null;
        }

        return new LogEntry(
            (int) $row['id'],
            $row['level'],
            $row['message'],
            $context,
            $row['username'],
            $row['user_id'] !== null ? (int) $row['user_id'] : null,
            new DateTimeImmutable($row['created_at'])
        );
    }
}
