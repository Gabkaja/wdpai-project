<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\BotEventRepository;
use App\Repository\BotSettingsRepository;
use PDO;

final class PurgeEventsTask implements CronTask
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function name(): string
    {
        return 'purge-events';
    }

    public function run(): array
    {
        $settings = (new BotSettingsRepository($this->pdo))->find();
        $deleted = (new BotEventRepository($this->pdo))->purgeOlderThan($settings->getEventRetentionDays());

        return ['deleted' => $deleted];
    }
}
