<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\CronRunRepository;
use App\Repository\LogRepository;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class CronRunner
{
    private PDO $pdo;
    private CronRunRepository $runRepository;
    private LogRepository $logRepository;
    private array $tasks;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->runRepository = new CronRunRepository($pdo);
        $this->logRepository = new LogRepository($pdo);
        $this->tasks = [
            new PurgeEventsTask($pdo),
            new RefreshTokenTask($pdo),
            new CheckSubscriptionsTask($pdo),
            new PurgeLogsTask($pdo),
            new PurgeEmailTokensTask($pdo),
            new PurgeLoginAttemptsTask($pdo),
        ];
    }

    public static function nextPurgeLogsRun(): DateTimeImmutable
    {
        $timezone = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $timezone);
        $next = $now->setTime(4, 0);

        return $next > $now ? $next : $next->modify('+1 day');
    }

    public function run(string $target): int
    {
        $this->runRepository->markStaleRunning();
        $tasks = $this->selectTasks($target);
        $exitCode = 0;

        foreach ($tasks as $task) {
            $lockKey = $this->lockKey($task->name());
            $locked = $this->acquireLock($lockKey);

            if (!$locked) {
                $runId = $this->runRepository->start($task->name());
                $this->runRepository->finish($runId, 'skipped', ['reason' => 'locked'], null);
                $this->output($task->name() . ': skipped (locked)');
                continue;
            }

            $runId = $this->runRepository->start($task->name());

            try {
                $details = $task->run();
                $status = isset($details['status']) && is_string($details['status']) ? $details['status'] : 'ok';
                unset($details['status']);
                $this->runRepository->finish($runId, in_array($status, ['ok', 'skipped'], true) ? $status : 'ok', $details === [] ? null : $details, null);
                $this->output($task->name() . ': ' . $status);
            } catch (\Throwable $throwable) {
                $exitCode = 1;
                $this->runRepository->finish($runId, 'error', null, mb_substr($throwable->getMessage(), 0, 1000));
                $this->logRepository->add('error', 'Cron task failed', [
                    'task' => $task->name(),
                    'error' => $throwable->getMessage(),
                ]);
                $this->output($task->name() . ': error', true);
            } finally {
                $this->releaseLock($lockKey);
            }
        }

        return $exitCode;
    }

    private function output(string $message, bool $error = false): void
    {
        if (PHP_SAPI !== 'cli') {
            return;
        }

        fwrite($error ? \STDERR : \STDOUT, $message . \PHP_EOL);
    }

    private function selectTasks(string $target): array
    {
        if ($target === 'all') {
            return $this->tasks;
        }

        foreach ($this->tasks as $task) {
            if ($task->name() === $target) {
                return [$task];
            }
        }

        throw new \InvalidArgumentException('Unknown cron task: ' . $target);
    }

    private function lockKey(string $task): int
    {
        return crc32('streamrip_cron_' . $task) % 2147483647;
    }

    private function acquireLock(int $key): bool
    {
        $statement = $this->pdo->prepare('SELECT pg_try_advisory_lock(:key)');
        $statement->bindValue(':key', $key, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchColumn() === true;
    }

    private function releaseLock(int $key): void
    {
        $statement = $this->pdo->prepare('SELECT pg_advisory_unlock(:key)');
        $statement->bindValue(':key', $key, PDO::PARAM_INT);
        $statement->execute();
    }
}
