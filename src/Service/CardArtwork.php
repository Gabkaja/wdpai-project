<?php

declare(strict_types=1);

namespace App\Service;

final class CardArtwork
{
    private static array $fileCache = [];

    private static array $legacyCache = [];

    public static function url(string $code, ?string $legacyPath = null): ?string
    {
        $fileUrl = self::fileUrl($code);

        if ($fileUrl !== null) {
            return $fileUrl;
        }

        return self::legacyUrl($legacyPath);
    }

    private static function fileUrl(string $code): ?string
    {
        if (!array_key_exists($code, self::$fileCache)) {
            self::$fileCache[$code] = null;

            if (preg_match('/^[A-Za-z0-9-]+$/', $code) === 1) {
                $file = dirname(__DIR__, 2) . '/public/img/cards/' . $code . '.webp';

                if (is_file($file)) {
                    self::$fileCache[$code] = '/img/cards/' . rawurlencode($code) . '.webp?v=' . (int) filemtime($file);
                }
            }
        }

        return self::$fileCache[$code];
    }

    private static function legacyUrl(?string $legacyPath): ?string
    {
        if ($legacyPath === null || $legacyPath === '') {
            return null;
        }

        if (!array_key_exists($legacyPath, self::$legacyCache)) {
            self::$legacyCache[$legacyPath] = null;
            $path = ltrim($legacyPath, '/');

            if ($path !== '' && !str_contains($path, '..')) {
                $file = dirname(__DIR__, 2) . '/public/' . $path;

                if (is_file($file)) {
                    self::$legacyCache[$legacyPath] = '/' . $path . '?v=' . (int) filemtime($file);
                }
            }
        }

        return self::$legacyCache[$legacyPath];
    }
}
