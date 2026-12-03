<?php

declare(strict_types=1);

use App\Formatter;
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

if (!function_exists('flash_message')) {
    function flash_message(array $flash): string
    {
        if (isset($flash['key'])) {
            $params = $flash['params'] ?? [];

            return Translator::current()->t((string) $flash['key'], is_array($params) ? $params : []);
        }

        return (string) ($flash['message'] ?? '');
    }
}

if (!function_exists('current_lang')) {
    function current_lang(): string
    {
        return Translator::current()->lang();
    }
}

if (!function_exists('format_date')) {
    function format_date(\DateTimeInterface $date, string $style = 'long'): string
    {
        return Formatter::date($date, $style);
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(\DateTimeInterface $date, bool $seconds = false): string
    {
        return Formatter::dateTime($date, $seconds);
    }
}

if (!function_exists('format_number')) {
    function format_number(int|float $number, int $decimals = 0): string
    {
        return Formatter::number($number, $decimals);
    }
}

if (!function_exists('format_percent')) {
    function format_percent(int|float $number, int $decimals = 1): string
    {
        return Formatter::percent($number, $decimals);
    }
}
