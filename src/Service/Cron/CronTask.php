<?php

declare(strict_types=1);

namespace App\Service\Cron;

interface CronTask
{
    public function name(): string;

    public function run(): array;
}
