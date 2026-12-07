<?php

declare(strict_types=1);

namespace App;

final class Translator
{
    public const SUPPORTED = ['en', 'pl'];
    public const DEFAULT = 'en';

    private static ?self $current = null;

    public function __construct(
        private readonly string $lang,
        private readonly array $catalog,
        private readonly array $fallback,
    ) {
    }

    public static function fromRequest(): self
    {
        $lang = self::DEFAULT;
        $cookie = $_COOKIE['lang'] ?? null;

        if (is_string($cookie) && in_array($cookie, self::SUPPORTED, true)) {
            $lang = $cookie;
        }

        return self::forLanguage($lang);
    }

    public static function forLanguage(string $lang): self
    {
        if (!in_array($lang, self::SUPPORTED, true)) {
            $lang = self::DEFAULT;
        }

        return new self(
            $lang,
            self::loadCatalog($lang),
            self::loadCatalog(self::DEFAULT),
        );
    }

    public static function setCurrent(self $translator): void
    {
        self::$current = $translator;
    }

    public static function current(): self
    {
        if (self::$current === null) {
            self::$current = self::fromRequest();
        }

        return self::$current;
    }

    public function lang(): string
    {
        return $this->lang;
    }

    public function t(string $key, array $params = []): string
    {
        $value = $this->lookup($key);

        if ($value === null) {
            return $key;
        }

        if (is_array($value)) {
            $value = $value['other'] ?? $key;
        }

        return strtr((string) $value, self::stringify($params));
    }

    public function tn(string $key, int $count, array $params = []): string
    {
        $params['count'] = $params['count'] ?? $count;
        $value = $this->lookup($key);

        if ($value === null) {
            return $key;
        }

        if (is_array($value)) {
            $category = $this->pluralCategory($count);
            $value = $value[$category] ?? $value['other'] ?? $key;
        }

        return strtr((string) $value, self::stringify($params));
    }

    public function pluralCategory(int $n): string
    {
        $n = abs($n);

        if ($this->lang === 'pl') {
            if ($n === 1) {
                return 'one';
            }

            $mod10 = $n % 10;
            $mod100 = $n % 100;

            if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
                return 'few';
            }

            return 'many';
        }

        return $n === 1 ? 'one' : 'other';
    }

    public function jsCatalog(): array
    {
        $catalog = [];

        foreach ($this->fallback as $key => $value) {
            if (str_starts_with((string) $key, 'js.')) {
                $catalog[$key] = $value;
            }
        }

        foreach ($this->catalog as $key => $value) {
            if (str_starts_with((string) $key, 'js.')) {
                $catalog[$key] = $value;
            }
        }

        return $catalog;
    }

    private function lookup(string $key): mixed
    {
        if (array_key_exists($key, $this->catalog)) {
            return $this->catalog[$key];
        }

        if (array_key_exists($key, $this->fallback)) {
            return $this->fallback[$key];
        }

        return null;
    }

    private static function loadCatalog(string $lang): array
    {
        $path = __DIR__ . '/lang/' . $lang . '.php';

        if (!is_file($path)) {
            return [];
        }

        $catalog = require $path;

        return is_array($catalog) ? $catalog : [];
    }

    private static function stringify(array $params): array
    {
        $result = [];

        foreach ($params as $name => $value) {
            $result['{' . $name . '}'] = (string) $value;
        }

        return $result;
    }
}
