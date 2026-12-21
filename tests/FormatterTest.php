<?php

declare(strict_types=1);

namespace App\Tests;

use App\Formatter;
use App\Translator;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Formatter::class)]
final class FormatterTest extends TestCase
{
    protected function tearDown(): void
    {
        Translator::setCurrent($this->emptyTranslator());
    }

    #[DataProvider('dateProvider')]
    public function testFormatsDate(string $lang, string $style, string $expected): void
    {
        $this->useLanguage($lang);
        $date = new DateTimeImmutable('2026-03-05 07:08:09');

        self::assertSame($expected, Formatter::date($date, $style));
    }

    public static function dateProvider(): array
    {
        return [
            'en long' => ['en', 'long', '5 March 2026'],
            'en short' => ['en', 'short', '03/05/2026'],
            'pl long' => ['pl', 'long', '5 marca 2026'],
            'pl short' => ['pl', 'short', '05.03.2026'],
        ];
    }

    #[DataProvider('dateTimeProvider')]
    public function testFormatsDateTime(string $lang, bool $seconds, string $expected): void
    {
        $this->useLanguage($lang);
        $date = new DateTimeImmutable('2026-03-05 07:08:09');

        self::assertSame($expected, Formatter::dateTime($date, $seconds));
    }

    public static function dateTimeProvider(): array
    {
        return [
            'en short' => ['en', false, '2026-03-05 07:08'],
            'en full' => ['en', true, '2026-03-05 07:08:09'],
            'pl short' => ['pl', false, '05.03.2026 07:08'],
            'pl full' => ['pl', true, '05.03.2026 07:08:09'],
        ];
    }

    #[DataProvider('numberProvider')]
    public function testFormatsNumber(string $lang, int|float $number, int $decimals, string $expected): void
    {
        $this->useLanguage($lang);

        self::assertSame($expected, Formatter::number($number, $decimals));
    }

    public static function numberProvider(): array
    {
        return [
            'en thousands' => ['en', 1234567, 0, '1,234,567'],
            'en decimals' => ['en', 1234567.891, 2, '1,234,567.89'],
            'pl thousands' => ['pl', 1234567, 0, '1 234 567'],
            'pl decimals' => ['pl', 1234567.891, 2, '1 234 567,89'],
            'zero' => ['en', 0, 0, '0'],
        ];
    }

    #[DataProvider('percentProvider')]
    public function testFormatsPercent(string $lang, int|float $number, int $decimals, string $expected): void
    {
        $this->useLanguage($lang);

        self::assertSame($expected, Formatter::percent($number, $decimals));
    }

    public static function percentProvider(): array
    {
        return [
            'en one decimal' => ['en', 12.345, 1, '12.3%'],
            'pl one decimal' => ['pl', 12.345, 1, '12,3%'],
            'en integer' => ['en', 50, 0, '50%'],
        ];
    }

    private function useLanguage(string $lang): void
    {
        $catalogs = [
            'en' => [
                'format.date.short' => '{month2}/{day2}/{year}',
                'format.date.long' => '{day} {month} {year}',
                'format.month.3' => 'March',
                'format.datetime.short' => '{year}-{month2}-{day2} {hour}:{minute}',
                'format.datetime.full' => '{year}-{month2}-{day2} {hour}:{minute}:{second}',
                'format.number.decimal' => '.',
                'format.number.thousands' => ',',
                'format.percent' => '{value}%',
            ],
            'pl' => [
                'format.date.short' => '{day2}.{month2}.{year}',
                'format.date.long' => '{day} {month} {year}',
                'format.month.3' => 'marca',
                'format.datetime.short' => '{day2}.{month2}.{year} {hour}:{minute}',
                'format.datetime.full' => '{day2}.{month2}.{year} {hour}:{minute}:{second}',
                'format.number.decimal' => ',',
                'format.number.thousands' => ' ',
                'format.percent' => '{value}%',
            ],
        ];

        Translator::setCurrent(new Translator($lang, $catalogs[$lang], $catalogs['en']));
    }

    private function emptyTranslator(): Translator
    {
        return new Translator('en', [], []);
    }
}
