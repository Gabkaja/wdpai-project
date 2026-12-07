<?php

declare(strict_types=1);

use App\Database;
use App\Repository\KickAccountRepository;
use App\Repository\UserRepository;
use App\Service\BotEventProcessor;

require dirname(__DIR__) . '/vendor/autoload.php';

function fail(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function usage(): never
{
    fail(implode(PHP_EOL, [
        'Usage:',
        '  php bin/simulate-kick-event.php chat <kick_user_id> <username> <message> [subscriber=0]',
        '  php bin/simulate-kick-event.php live <0|1>',
        '  php bin/simulate-kick-event.php link <kick_user_id> <username> <user_id>',
        '  php bin/simulate-kick-event.php unlink <user_id>',
        '',
        'Commands are sent through the configured Kick bot account. Without connected',
        'credentials the response is rendered and logged, but chat delivery fails.',
    ]));
}

$mode = $argv[1] ?? null;
$pdo = (new Database())->connect();

try {
    if ($mode === 'chat') {
        $kickUserId = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
        $username = trim((string) ($argv[3] ?? ''));
        $message = (string) ($argv[4] ?? '');
        $subscriber = ($argv[5] ?? '0') === '1';
        $live = ($argv[6] ?? '1') === '1';

        if ($kickUserId === false || $kickUserId <= 0 || $username === '' || $message === '') {
            usage();
        }

        $payload = [
            'message_id' => 'simulation',
            'content' => $message,
            'sender' => [
                'user_id' => (int) $kickUserId,
                'username' => $username,
                'is_anonymous' => false,
                'is_subscriber' => $subscriber,
            ],
            'is_live' => $live,
        ];
        $eventType = 'chat.message.sent';
    } elseif ($mode === 'live') {
        $live = ($argv[2] ?? '');
        $isLive = match ($live) {
            '1', 'true', 'on' => true,
            '0', 'false', 'off' => false,
            default => usage(),
        };
        $payload = ['livestream' => ['is_live' => $isLive]];
        $eventType = 'livestream.status.updated';
    } elseif ($mode === 'link') {
        $kickUserId = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
        $username = trim((string) ($argv[3] ?? ''));
        $userId = filter_var($argv[4] ?? null, FILTER_VALIDATE_INT);

        if ($kickUserId === false || $kickUserId <= 0 || $username === '' || $userId === false || $userId <= 0) {
            usage();
        }

        if ((new UserRepository($pdo))->findById((int) $userId) === null) {
            fail('User not found: ' . $userId);
        }

        (new KickAccountRepository($pdo))->link((int) $userId, (int) $kickUserId, $username);
        echo json_encode(['linked' => ['kick_user_id' => (int) $kickUserId, 'user_id' => (int) $userId]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(0);
    } elseif ($mode === 'unlink') {
        $userId = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);

        if ($userId === false || $userId <= 0) {
            usage();
        }

        (new KickAccountRepository($pdo))->unlink((int) $userId);
        echo json_encode(['unlinked' => ['user_id' => (int) $userId]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
        exit(0);
    } else {
        usage();
    }

    $eventId = 'sim-' . bin2hex(random_bytes(8));
    $result = (new BotEventProcessor($pdo))->process($eventType, $eventId, $payload);
    $result['event_id'] = $eventId;
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(($result['result'] ?? '') === 'error' ? 1 : 0);
} catch (\Throwable $throwable) {
    fail('simulation: ' . $throwable->getMessage());
}
