<?php

declare(strict_types=1);

namespace App\Service\Cron;

use App\Repository\BotCredentialsRepository;
use App\Service\BotTokenCipher;
use App\Service\BotTokenService;
use App\Service\KickBotClient;
use PDO;

final class RefreshTokenTask implements CronTask
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function name(): string
    {
        return 'refresh-token';
    }

    public function run(): array
    {
        $credentials = (new BotCredentialsRepository($this->pdo))->find();

        if (!$credentials->isConnected()) {
            return ['status' => 'skipped', 'reason' => 'not_connected'];
        }

        $service = new BotTokenService(new BotCredentialsRepository($this->pdo), new BotTokenCipher(), new KickBotClient());

        if (!$service->refreshIfExpiring(900)) {
            return ['status' => 'skipped', 'reason' => 'not_due'];
        }

        return ['refreshed' => true];
    }
}
