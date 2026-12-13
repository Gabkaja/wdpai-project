<?php

declare(strict_types=1);

use App\Controller\AboutController;
use App\Controller\CardController;
use App\Controller\DefaultController;
use App\Controller\EmailVerificationController;
use App\Routing;
use App\Controller\ProfileController;
use App\Controller\LeaderboardController;
use App\Controller\SecurityController;
use App\Controller\AdminController;
use App\Controller\AdminBotController;
use App\Controller\AdminLogsApiController;
use App\Controller\OverlayController;
use App\Controller\KickController;
use App\Controller\KickWebhookController;
use App\Controller\PackController;
use App\Controller\PackApiController;
use App\Controller\AccountApiController;
use App\Controller\SettingsController;
use App\Controller\CollectionApiController;
use App\Controller\UserProfileController;
use App\Controller\LanguageController;
use App\Repository\LogRepository;
use App\Session;

require_once dirname(__DIR__) . '/vendor/autoload.php';

\App\Translator::setCurrent(\App\Translator::fromRequest());

$routing = new Routing();

Session::start();

$sendJson = static function (int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Content-Language: ' . current_lang());
    echo json_encode($payload, JSON_THROW_ON_ERROR);
    exit;
};

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isApiRequest = str_starts_with($path, '/api/');

$routing->get('/', DefaultController::class, 'index');
$routing->get('/about', AboutController::class, 'index');
$routing->get('/cards', CardController::class, 'index');
$routing->get('/cards/{id}', CardController::class, 'show');
$routing->get('/profile', ProfileController::class, 'index');
$routing->get('/leaderboard', LeaderboardController::class, 'index');
$routing->get('/users/{id}', UserProfileController::class, 'show');
$routing->get('/packs', PackController::class, 'index');
$routing->get('/login', SecurityController::class, 'login');
$routing->post('/login', SecurityController::class, 'loginSubmit');
$routing->get('/register', SecurityController::class, 'register');
$routing->post('/register', SecurityController::class, 'registerSubmit');
$routing->get('/verify-email', EmailVerificationController::class, 'verify');
$routing->get('/verify-email/resend', EmailVerificationController::class, 'resendForm');
$routing->post('/verify-email/resend', EmailVerificationController::class, 'resend');
$routing->get('/admin', AdminController::class, 'index');
$routing->get('/admin/cards', AdminController::class, 'cards');
$routing->get('/admin/cards/{id}/edit', AdminController::class, 'editCard');
$routing->get('/admin/users', AdminController::class, 'users');
$routing->get('/admin/logs', AdminController::class, 'logs');
$routing->get('/api/admin/logs', AdminLogsApiController::class, 'index');
$routing->post('/admin/cards', AdminController::class, 'createCard');
$routing->post('/admin/cards/{id}', AdminController::class, 'updateCard');
$routing->post('/admin/cards/{id}/delete', AdminController::class, 'deleteCard');
$routing->get('/overlay', OverlayController::class, 'index');
$routing->get('/auth/kick/login', KickController::class, 'login');
$routing->get('/profile/kick/connect', KickController::class, 'connect');
$routing->get('/auth/kick/callback', KickController::class, 'callback');
$routing->post('/logout', SecurityController::class, 'logout');
$routing->post('/language', LanguageController::class, 'switch');
$routing->post('/webhooks/kick', KickWebhookController::class, 'handle');
$routing->post('/admin/users/{id}/points', AdminController::class, 'grantPoints');
$routing->post('/admin/users/{id}/role', AdminController::class, 'changeRole');
$routing->get('/admin/bot', AdminBotController::class, 'index');
$routing->get('/admin/bot/connect', AdminBotController::class, 'connect');
$routing->get('/admin/bot/callback', AdminBotController::class, 'callback');
$routing->post('/admin/bot/settings', AdminBotController::class, 'saveSettings');
$routing->post('/admin/bot/commands', AdminBotController::class, 'createCommand');
$routing->post('/admin/bot/commands/{id}', AdminBotController::class, 'updateCommand');
$routing->post('/admin/bot/commands/{id}/delete', AdminBotController::class, 'deleteCommand');
$routing->post('/admin/bot/disconnect', AdminBotController::class, 'disconnect');
$routing->post('/admin/bot/cron', AdminBotController::class, 'runCron');
$routing->get('/packs/{id}', PackController::class, 'show');
$routing->get('/settings', SettingsController::class, 'index');
$routing->get('/settings/account', SettingsController::class, 'account');
$routing->get('/settings/packs', SettingsController::class, 'packs');
$routing->get('/settings/privacy', SettingsController::class, 'privacy');
$routing->get('/settings/performance', SettingsController::class, 'performance');
$routing->post('/api/packs/buy', PackApiController::class, 'buy');
$routing->post('/api/packs/open', PackApiController::class, 'open');
$routing->post('/api/settings/packs', PackApiController::class, 'saveSettings');
$routing->get('/api/settings/packs', PackApiController::class, 'getSettings');
$routing->get('/api/settings/privacy', AccountApiController::class, 'getPrivacy');
$routing->post('/api/settings/privacy', AccountApiController::class, 'savePrivacy');
$routing->get('/api/settings/performance', AccountApiController::class, 'getPerformance');
$routing->post('/api/settings/performance', AccountApiController::class, 'savePerformance');
$routing->post('/api/settings/password', AccountApiController::class, 'changePassword');
$routing->post('/api/settings/avatar', AccountApiController::class, 'uploadAvatar');
$routing->post('/api/settings/avatar/delete', AccountApiController::class, 'deleteAvatar');
$routing->post('/api/settings/kick/disconnect', AccountApiController::class, 'disconnectKick');
$routing->get('/api/packs/history', PackApiController::class, 'history');
$routing->get('/api/collection', CollectionApiController::class, 'collection');
$routing->get('/api/users/{id}/collection', CollectionApiController::class, 'userCollection');

try {
    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound) {
        if ($isApiRequest) {
            $sendJson(404, [
                'ok' => false,
                'error' => [
                    'code' => 'not_found',
                    'message' => t('api.error.not_found'),
                ],
            ]);
        }

        http_response_code(404);
        (new DefaultController())->notFound();
    }
} catch (\Throwable $exception) {
    try {
        $pdo = (new App\Database())->connect();
        $logRepository = new LogRepository($pdo);

        $logRepository->add(
            'error',
            $exception->getMessage(),
            [
                'class' => get_class($exception),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'method' => $_SERVER['REQUEST_METHOD'] ?? '',
                'uri' => $_SERVER['REQUEST_URI'] ?? '',
            ]
        );
    } catch (\Throwable $loggingException) {
        error_log($loggingException->getMessage());
    }

    if ($isApiRequest) {
        $sendJson(500, [
            'ok' => false,
            'error' => [
                'code' => 'internal_error',
                'message' => t('api.error.internal_error'),
            ],
        ]);
    }

    http_response_code(500);
    (new DefaultController())->serverError();
}