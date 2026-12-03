<?php

declare(strict_types=1);

namespace App;

use DateTimeInterface;

final class Formatter
{
    public static function date(DateTimeInterface $date, string $style = 'long'): string
    {
        $translator = Translator::current();

        $params = [
            'day' => (int) $date->format('j'),
            'day2' => $date->format('d'),
            'month2' => $date->format('m'),
            'year' => $date->format('Y'),
        ];

        if ($style === 'short') {
            return $translator->t('format.date.short', $params);
        }

        $params['month'] = $translator->t('format.month.' . (int) $date->format('n'));

        return $translator->t('format.date.long', $params);
    }

    public static function dateTime(DateTimeInterface $date, bool $seconds = false): string
    {
        $key = $seconds ? 'format.datetime.full' : 'format.datetime.short';

        return Translator::current()->t($key, [
            'day2' => $date->format('d'),
            'month2' => $date->format('m'),
            'year' => $date->format('Y'),
            'hour' => $date->format('H'),
            'minute' => $date->format('i'),
            'second' => $date->format('s'),
        ]);
    }

    public static function number(int|float $number, int $decimals = 0): string
    {
        $translator = Translator::current();

        return number_format(
            $number,
            $decimals,
            $translator->t('format.number.decimal'),
            $translator->t('format.number.thousands'),
        );
    }

    public static function percent(int|float $number, int $decimals = 1): string
    {
        return Translator::current()->t('format.percent', [
            'value' => self::number($number, $decimals),
        ]);
    }
}
