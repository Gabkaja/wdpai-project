<?php

declare(strict_types=1);

use App\Translator;

if (!function_exists('t')) {
    function t(string $key, array $params = []): string
    {
        return Translator::current()->t($key, $params);
    }
}

if (!function_exists('tn')) {
    function tn(string $key, int $count, array $params = []): string
    {
        return Translator::current()->tn($key, $count, $params);
    }
}

if (!function_exists('current_lang')) {
    function current_lang(): string
    {
        return Translator::current()->lang();
    }
}
