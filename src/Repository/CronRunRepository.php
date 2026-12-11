<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\CronRun;
use DateTimeImmutable;
use PDO;

final class CronRunRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function start(string $task): int
    {
        $statement = $this->pdo->prepare("INSERT INTO cron_runs (task, status) VALUES (:task, 'running') RETURNING id");
        $statement->bindValue(':task', $task, PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function finish(int $id, string $status, ?array $details, ?string $error): void
    {
        $statement = $this->pdo->prepare('UPDATE cron_runs SET status = :status, finished_at = CURRENT_TIMESTAMP, details = :details, error = :error WHERE id = :id');
        $statement->bindValue(':status', $status, PDO::PARAM_STR);
        $statement->bindValue(':details', $details === null ? null : json_encode($details, JSON_THROW_ON_ERROR), $details === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':error', $error, $error === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function recent(int $limit, int $offset = 0): array
    {
        $statement = $this->pdo->prepare('SELECT id, task, status, started_at, finished_at, details, error FROM cron_runs ORDER BY started_at DESC, id DESC OFFSET :offset LIMIT :limit');
        $statement->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $statement->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function lastByTask(): array
    {
        $statement = $this->pdo->query('SELECT DISTINCT ON (task) task, status, started_at, finished_at, details, error FROM cron_runs ORDER BY task, started_at DESC');
        $runs = [];

        foreach ($statement->fetchAll() as $row) {
            $runs[(string) $row['task']] = $row;
        }

        return $runs;
    }

    public function latestForTask(string $task): ?CronRun
    {
        $statement = $this->pdo->prepare('SELECT id, task, status, started_at, finished_at, details, error FROM cron_runs WHERE task = :task ORDER BY started_at DESC, id DESC LIMIT 1');
        $statement->bindValue(':task', $task, PDO::PARAM_STR);
        $statement->execute();

        $row = $statement->fetch();

        return $row === false ? null : $this->mapRowToCronRun($row);
    }

    public function purgeOlderThan(int $days): int
    {
        $statement = $this->pdo->prepare("DELETE FROM cron_runs WHERE started_at < CURRENT_TIMESTAMP - (:days || ' days')::INTERVAL");
        $statement->bindValue(':days', $days, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount();
    }

    public function markStaleRunning(): void
    {
        $this->pdo->exec("UPDATE cron_runs SET status = 'error', finished_at = CURRENT_TIMESTAMP, error = 'stale run' WHERE status = 'running' AND started_at < CURRENT_TIMESTAMP - INTERVAL '1 hour'");
    }

    private function mapRowToCronRun(array $row): CronRun
    {
        $details = null;

        if ($row['details'] !== null) {
            $decoded = json_decode((string) $row['details'], true);

            if (is_array($decoded)) {
                $details = $decoded;
            }
        }

        return new CronRun(
            (int) $row['id'],
            (string) $row['task'],
            (string) $row['status'],
            new DateTimeImmutable((string) $row['started_at']),
            $row['finished_at'] !== null ? new DateTimeImmutable((string) $row['finished_at']) : null,
            $details,
            $row['error'] !== null ? (string) $row['error'] : null,
        );
    }
}
