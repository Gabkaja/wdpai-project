<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\LogFilter;
use DateTimeImmutable;

final class LogFilterFactory
{
    public const LEVELS = ['info', 'warning', 'error'];

    private const MAX_TEXT_LENGTH = 100;

    public static function fromQuery(array $query): LogFilter
    {
        $user = self::text($query['user'] ?? null);
        $userId = self::positiveInt($query['user_id'] ?? null);

        $level = self::text($query['level'] ?? null);
        $level = $level !== null && in_array($level, self::LEVELS, true) ? $level : null;

        $search = self::text($query['q'] ?? null);
        $from = self::date($query['from'] ?? null);
        $to = self::date($query['to'] ?? null);

        return new LogFilter($user, $userId, $level, $search, $from, $to);
    }

    public static function logId(mixed $value): ?int
    {
        return self::positiveInt($value);
    }

    public static function page(mixed $value, int $pageCount): int
    {
        $page = filter_var($value, FILTER_VALIDATE_INT);

        if ($page === false || $page === null || $page < 1) {
            return 1;
        }

        return min($page, max(1, $pageCount));
    }

    private static function text(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return mb_strlen($value, 'UTF-8') > self::MAX_TEXT_LENGTH
            ? mb_substr($value, 0, self::MAX_TEXT_LENGTH, 'UTF-8')
            : $value;
    }

    private static function positiveInt(mixed $value): ?int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);

        if ($number === false || $number === null || $number < 1) {
            return null;
        }

        return $number;
    }

    private static function date(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date;
    }
}
