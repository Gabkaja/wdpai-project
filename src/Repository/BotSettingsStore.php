<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\BotSettings;

interface BotSettingsStore
{
    public function find(): BotSettings;

    public function cachePublicKey(string $publicKey): void;
}
