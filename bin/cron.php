<?php

declare(strict_types=1);

use App\Database;
use App\Service\Cron\CronRunner;

require dirname(__DIR__) . '/vendor/autoload.php';

$target = $argv[1] ?? 'all';

try {
    $runner = new CronRunner((new Database())->connect());
    exit($runner->run($target));
} catch (\Throwable $throwable) {
    fwrite(STDERR, 'cron: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}
