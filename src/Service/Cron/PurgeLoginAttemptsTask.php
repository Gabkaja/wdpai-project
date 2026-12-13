<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\LoginAttemptRepository;
use PDO;

final class PurgeLoginAttemptsTask implements CronTask
{
    private const RETENTION_SECONDS = 2592000;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function name(): string
    {
        return 'purge-login-attempts';
    }

    public function run(): array
    {
        return ['deleted' => (new LoginAttemptRepository($this->pdo))->purgeOlderThan(self::RETENTION_SECONDS)];
    }
}
