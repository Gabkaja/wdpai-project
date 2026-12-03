<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Formatter;
use App\Translator;

$root = dirname(__DIR__);
$errors = [];
$total = 0;

$en = require $root . '/src/lang/en.php';
$pl = require $root . '/src/lang/pl.php';

$en = is_array($en) ? $en : [];
$pl = is_array($pl) ? $pl : [];

$translators = [
    'en' => new Translator('en', $en, $en),
    'pl' => new Translator('pl', $pl, $en),
];

$check = static function (string $lang, string $label, string $expected, callable $callback) use ($translators, &$errors, &$total): void {
    $total++;

    Translator::setCurrent($translators[$lang]);
    $actual = $callback();

    if ($actual !== $expected) {
        $errors[] = $label . ' [' . $lang . '] expected "' . $expected . '", got "' . $actual . '"';
    }
};

$utc = new DateTimeZone('UTC');
$first = new DateTimeImmutable('2026-10-26 14:05:09', $utc);
$second = new DateTimeImmutable('2026-03-05 00:00:00', $utc);

$check('en', 'date long', 'October 26, 2026', static fn (): string => Formatter::date($first, 'long'));
$check('pl', 'date long', '26 października 2026', static fn (): string => Formatter::date($first, 'long'));
$check('en', 'date short', '2026-10-26', static fn (): string => Formatter::date($first, 'short'));
$check('pl', 'date short', '26.10.2026', static fn (): string => Formatter::date($first, 'short'));
$check('en', 'datetime short', '2026-10-26 14:05', static fn (): string => Formatter::dateTime($first));
$check('pl', 'datetime short', '26.10.2026 14:05', static fn (): string => Formatter::dateTime($first));
$check('en', 'datetime full', '2026-10-26 14:05:09', static fn (): string => Formatter::dateTime($first, true));
$check('pl', 'datetime full', '26.10.2026 14:05:09', static fn (): string => Formatter::dateTime($first, true));
$check('en', 'date long second', 'March 5, 2026', static fn (): string => Formatter::date($second, 'long'));
$check('pl', 'date long second', '5 marca 2026', static fn (): string => Formatter::date($second, 'long'));
$check('pl', 'date short second', '05.03.2026', static fn (): string => Formatter::date($second, 'short'));
$check('en', 'number', '1,234,567.9', static fn (): string => Formatter::number(1234567.891, 1));
$check('pl', 'number', "1\u{00A0}234\u{00A0}567,9", static fn (): string => Formatter::number(1234567.891, 1));
$check('en', 'number zero', '0', static fn (): string => Formatter::number(0));
$check('pl', 'number zero', '0', static fn (): string => Formatter::number(0));
$check('en', 'number negative', '-1,234', static fn (): string => Formatter::number(-1234));
$check('en', 'number small', '999', static fn (): string => Formatter::number(999));
$check('pl', 'number small', '999', static fn (): string => Formatter::number(999));
$check('en', 'percent', '12.5%', static fn (): string => Formatter::percent(12.5));
$check('pl', 'percent', '12,5%', static fn (): string => Formatter::percent(12.5));
$check('en', 'percent whole', '100%', static fn (): string => Formatter::percent(100, 0));
$check('pl', 'percent whole', '100%', static fn (): string => Formatter::percent(100, 0));
$check('en', 'percent round', '0.1%', static fn (): string => Formatter::percent(0.05, 1));
$check('pl', 'percent round', '0,1%', static fn (): string => Formatter::percent(0.05, 1));

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error . PHP_EOL);
    }

    fwrite(STDERR, 'FAILED: ' . count($errors) . ' error(s)' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'OK: ' . $total . ' checks' . PHP_EOL);
exit(0);
