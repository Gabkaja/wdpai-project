<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\EmailVerificationRepository;
use PDO;

final class PurgeEmailTokensTask implements CronTask
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function name(): string
    {
        return 'purge-email-tokens';
    }

    public function run(): array
    {
        return ['deleted' => (new EmailVerificationRepository($this->pdo))->deleteExpired()];
    }
}
