<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\BotMessageRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(BotMessageRenderer::class)]
final class BotMessageRendererTest extends TestCase
{
    public function testBuiltinUsesCustomTemplateAndReplacesPlaceholders(): void
    {
        $renderer = new BotMessageRenderer('en');

        $message = $renderer->builtin(
            'points',
            ['name' => 'Alice', 'points' => 10, 'kick_points' => 5],
            '{name}: {points}/{kick_points} {unknown}',
        );

        self::assertSame('Alice: 10/5 {unknown}', $message);
    }

    public function testBuiltinUsesLocalizedDefaultWhenTemplateIsEmpty(): void
    {
        $renderer = new BotMessageRenderer('en');

        $message = $renderer->builtin('points', ['name' => 'Alice', 'points' => 10, 'kick_points' => 5], '');

        self::assertIsString($message);
        self::assertStringContainsString('Alice', $message);
        self::assertStringContainsString('10', $message);
        self::assertStringContainsString('5', $message);
        self::assertStringNotContainsString('{', $message);
    }

    public function testBuiltinReturnsNullForUnknownCommand(): void
    {
        $renderer = new BotMessageRenderer('en');

        self::assertNull($renderer->builtin('unknown', [], null));
    }

    public function testCustomReplacesPlaceholders(): void
    {
        $renderer = new BotMessageRenderer('en');

        self::assertSame('Hello Bob', $renderer->custom('Hello {name}', ['name' => 'Bob']));
    }

    public function testCustomReturnsNullForMissingOrEmptyTemplate(): void
    {
        $renderer = new BotMessageRenderer('en');

        self::assertNull($renderer->custom(null, ['name' => 'Bob']));
        self::assertNull($renderer->custom('', ['name' => 'Bob']));
    }

    public function testUnlinkedRendersLocalizedNoticeWithVariables(): void
    {
        $renderer = new BotMessageRenderer('pl');

        $message = $renderer->unlinked(['name' => 'Eve', 'settings_url' => 'https://example.test/settings/account']);

        self::assertStringContainsString('Eve', $message);
        self::assertStringContainsString('https://example.test/settings/account', $message);
    }

    public function testLimitTrimsWhitespace(): void
    {
        $renderer = new BotMessageRenderer('en');

        self::assertSame('hello', $renderer->limit("  hello \n"));
    }

    public function testLimitTruncatesMessageLongerThanFiveHundredCharacters(): void
    {
        $renderer = new BotMessageRenderer('en');

        self::assertSame(str_repeat('a', 500), $renderer->limit(str_repeat('a', 501)));
        self::assertSame(str_repeat('ą', 500), $renderer->limit(str_repeat('ą', 600)));
    }

    public function testLimitKeepsMessageOfExactlyFiveHundredCharacters(): void
    {
        $renderer = new BotMessageRenderer('en');
        $message = str_repeat('b', 500);

        self::assertSame($message, $renderer->limit($message));
    }
}
