<?php

declare(strict_types=1);

namespace App\Controller;

use App\Translator;

final class LanguageController extends AppController
{
    public function switch(): void
    {
        $this->verifyCsrfOrAbort();

        $lang = $_POST['lang'] ?? null;

        if (is_string($lang) && in_array($lang, Translator::SUPPORTED, true)) {
            setcookie('lang', $lang, [
                'expires' => time() + 31536000,
                'path' => '/',
                'secure' => $this->isSecure(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $this->redirect($this->resolveRedirect());
    }

    private function resolveRedirect(): string
    {
        $redirect = $_POST['redirect'] ?? '/';

        if (!is_string($redirect) || !$this->isSafePath($redirect)) {
            return '/';
        }

        if (!$this->isSafePath(rawurldecode($redirect))) {
            return '/';
        }

        return $redirect;
    }

    private function isSafePath(string $path): bool
    {
        if ($path === '' || strlen($path) > 200) {
            return false;
        }

        if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return false;
        }

        if (str_contains($path, '\\')) {
            return false;
        }

        return preg_match('/[\r\n]/', $path) !== 1;
    }

    private function isSecure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }

        return !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
    }
}
