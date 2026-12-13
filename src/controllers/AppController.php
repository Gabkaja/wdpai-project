<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Model\User;
use App\Repository\UserRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AvatarProcessor;
use App\Session;

abstract class AppController
{
    private static ?bool $resolvedLiteMode = null;

    protected function currentUser(): ?User
    {
        $userId = Session::userId();

        if ($userId === null) {
            return null;
        }

        $pdo = (new Database())->connect();
        $userRepository = new UserRepository($pdo);
        $user = $userRepository->findById($userId);

        if ($user === null) {
            Session::logout();

            return null;
        }

        return $user;
    }

    protected function requireLogin(): User
    {
        $user = $this->currentUser();

        if ($user === null) {
            http_response_code(302);
            $this->noCache();
            header('Location: /login');
            exit;
        }

        return $user;
    }

    protected function requireRole(string $role): User
    {
        $user = $this->requireLogin();

        if ($user->getRole() !== $role) {
            http_response_code(403);
            $this->noCache();
            (new DefaultController())->forbidden();
            exit;
        }

        return $user;
    }

    protected function redirect(string $path): never
    {
        http_response_code(302);
        header('Location: ' . $path);
        exit;
    }

    protected function noCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }

    protected function avatarUrl(?string $avatarPath): ?string
    {
        if ($avatarPath === null || $avatarPath === '') {
            return null;
        }

        $path = ltrim($avatarPath, '/');
        $file = dirname(__DIR__, 2) . '/public/' . $path;
        $version = is_file($file) ? (int) filemtime($file) : time();

        return '/' . $path . '?v=' . $version;
    }

    protected function cardImageUrl(?string $imagePath): ?string
    {
        if ($imagePath === null || $imagePath === '') {
            return null;
        }

        $path = ltrim($imagePath, '/');
        $file = dirname(__DIR__, 2) . '/public/' . $path;
        $version = is_file($file) ? (int) filemtime($file) : time();

        return '/' . $path . '?v=' . $version;
    }

    protected function verifyCsrfOrAbort(): void
    {
        $token = $_POST['csrf_token'] ?? null;

        if (!Session::verifyCsrf($token)) {
            http_response_code(403);
            exit;
        }
    }

    protected function json(int $status, array $payload): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('Content-Language: ' . current_lang());
        echo json_encode($payload, JSON_THROW_ON_ERROR);
        exit;
    }

    protected function jsonError(int $status, string $code, array $fields = [], string $context = ''): never
    {
        $error = [
            'code' => $code,
            'message' => $this->apiErrorMessage($code, $context),
        ];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        $this->json($status, ['ok' => false, 'error' => $error]);
    }

    protected function apiErrorMessage(string $code, string $context = ''): string
    {
        return match ($code) {
            'invalid_json' => $context === 'object' ? t('api.error.invalid_json_object') : t('api.error.invalid_json'),
            'unauthenticated' => t('api.error.unauthenticated'),
            'csrf_failed' => t('api.error.csrf_failed'),
            'not_found' => $context === 'user' ? t('api.error.not_found_user') : t('api.error.not_found'),
            'forbidden' => $context === 'admin' ? t('api.error.forbidden_admin') : t('api.error.forbidden'),
            'insufficient_points' => t('api.error.insufficient_points'),
            'no_unopened_packs' => t('api.error.no_unopened_packs'),
            'kick_not_connected' => t('api.error.kick_not_connected'),
            'password_required' => t('api.error.password_required'),
            'validation_failed' => $context === 'rarity' ? t('api.error.validation_failed_rarity') : t('api.error.validation_failed'),
            'invalid_quantity' => t('api.error.invalid_quantity'),
            'avatar_missing' => t('api.error.avatar_missing'),
            'avatar_too_large' => t('api.error.avatar_too_large', ['megabytes' => intdiv(AvatarProcessor::MAX_BYTES, 1048576)]),
            'avatar_invalid_type' => t('api.error.avatar_invalid_type'),
            'avatar_invalid_image' => t('api.error.avatar_invalid_image'),
            'avatar_dimensions_too_large' => t('api.error.avatar_dimensions_too_large', ['width' => AvatarProcessor::MAX_DIMENSION, 'height' => AvatarProcessor::MAX_DIMENSION]),
            'avatar_upload_failed' => t('api.error.avatar_upload_failed'),
            'avatar_processing_failed' => t('api.error.avatar_processing_failed'),
            'avatar_not_found' => t('api.error.avatar_not_found'),
            default => t('api.error.internal_error'),
        };
    }

    protected function jsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false) {
            $raw = '';
        }

        try {
            $decoded = json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $this->jsonError(400, 'invalid_json');
        }

        if (!is_object($decoded)) {
            $this->jsonError(400, 'invalid_json', [], 'object');
        }

        return (array) $decoded;
    }

    protected function requireLoginJson(): User
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->jsonError(401, 'unauthenticated');
        }

        return $user;
    }

    protected function verifyCsrfJson(): void
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!Session::verifyCsrf(is_string($token) ? $token : null)) {
            $this->jsonError(403, 'csrf_failed');
        }
    }

    protected function liteMode(): bool
    {
        if (self::$resolvedLiteMode !== null) {
            return self::$resolvedLiteMode;
        }

        $userId = Session::userId();

        if ($userId === null) {
            self::$resolvedLiteMode = false;

            return self::$resolvedLiteMode;
        }

        try {
            $pdo = (new Database())->connect();
            self::$resolvedLiteMode = (new UserSettingsRepository($pdo))->find($userId)->isLiteMode();
        } catch (\Throwable) {
            self::$resolvedLiteMode = false;
        }

        return self::$resolvedLiteMode;
    }

    protected function render(string $template, array $variables = [], ?string $layout = 'layout'): void
    {
        if ($layout !== null && !isset($variables['currentUser'])) {
            $variables['currentUser'] = $this->currentUser();
        }

        if ($layout !== null && !isset($variables['liteMode'])) {
            $variables['liteMode'] = $this->liteMode();
        }

        if ($layout !== null && !isset($variables['flash'])) {
            $variables['flash'] = Session::consumeFlash();
        }

        $templatePath = $this->viewPath($template);

        extract($variables, EXTR_SKIP);

        if ($layout === null) {
            require $templatePath;

            return;
        }

        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        require $this->viewPath($layout);
    }

    protected function partial(string $name, array $variables = []): void
    {
        $partialPath = $this->viewPath('partials/' . $name);

        extract($variables, EXTR_SKIP);
        require $partialPath;
    }

    private function viewPath(string $name): string
    {
        $path = dirname(__DIR__, 2) . '/public/views/' . $name . '.html.php';

        if (!is_file($path)) {
            throw new \RuntimeException('View not found: ' . $name);
        }

        return $path;
    }
}