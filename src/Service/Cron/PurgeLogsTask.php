<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\BotCommandLogRepository;
use App\Repository\BotSettingsRepository;
use App\Repository\CronRunRepository;
use PDO;

final class PurgeLogsTask implements CronTask
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function name(): string
    {
        return 'purge-logs';
    }

    public function run(): array
    {
        $settings = (new BotSettingsRepository($this->pdo))->find();
        $days = $settings->getLogRetentionDays();

        return [
            'command_logs' => (new BotCommandLogRepository($this->pdo))->purgeOlderThan($days),
            'cron_runs' => (new CronRunRepository($this->pdo))->purgeOlderThan($days),
        ];
    }
}
