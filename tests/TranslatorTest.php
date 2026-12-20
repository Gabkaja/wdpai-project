<?php

declare(strict_types=1);

namespace App\Tests;

use App\Translator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Translator::class)]
final class TranslatorTest extends TestCase
{
    protected function tearDown(): void
    {
        Translator::setCurrent(new Translator('en', [], []));
    }

    public function testTranslatesKeyAndReplacesPlaceholders(): void
    {
        $translator = $this->translator();

        self::assertSame('Cześć Ala', $translator->t('greeting', ['name' => 'Ala']));
        self::assertSame('plain', $translator->t('plain'));
    }

    public function testFallsBackToEnglishCatalogThenToKey(): void
    {
        $translator = $this->translator();

        self::assertSame('English fallback', $translator->t('fallback.only'));
        self::assertSame('missing.key', $translator->t('missing.key'));
    }

    public function testUsesOtherCategoryWhenTranslatingArrayEntry(): void
    {
        $translator = $this->translator();

        self::assertSame('5 elementu', $translator->t('items', ['count' => 5]));
    }

    public function testFallsBackToKeyWhenArrayHasNoOtherCategory(): void
    {
        $translator = $this->translator();

        self::assertSame('array.without.other', $translator->t('array.without.other'));
        self::assertSame('array.missing', $translator->t('array.missing'));
    }

    #[DataProvider('polishPluralProvider')]
    public function testSelectsPolishPluralCategory(int $count, string $expected): void
    {
        self::assertSame($expected, $this->translator()->tn('items', $count));
    }

    public static function polishPluralProvider(): array
    {
        return [
            'one' => [1, '1 element'],
            'two' => [2, '2 elementy'],
            'three' => [3, '3 elementy'],
            'four' => [4, '4 elementy'],
            'five' => [5, '5 elementów'],
            'twelve' => [12, '12 elementów'],
            'thirteen' => [13, '13 elementów'],
            'fourteen' => [14, '14 elementów'],
            'twenty two' => [22, '22 elementy'],
            'one hundred twelve' => [112, '112 elementów'],
            'zero' => [0, '0 elementów'],
            'twenty one' => [21, '21 elementów'],
            'negative two' => [-2, '-2 elementy'],
        ];
    }

    #[DataProvider('englishPluralProvider')]
    public function testSelectsEnglishPluralCategory(int $count, string $expected): void
    {
        self::assertSame($expected, $this->translator('en')->tn('items', $count));
    }

    public static function englishPluralProvider(): array
    {
        return [
            'zero' => [0, '0 items'],
            'one' => [1, '1 item'],
            'two' => [2, '2 items'],
            'twelve' => [12, '12 items'],
        ];
    }

    public function testPluralFallsBackToOtherWhenCategoryIsMissing(): void
    {
        $translator = new Translator(
            'pl',
            [],
            ['items' => ['one' => '1 item', 'other' => '{count} items']],
        );

        self::assertSame('2 items', $translator->tn('items', 2));
        self::assertSame('1 item', $translator->tn('items', 1));
    }

    public function testPluralReturnsKeyWhenEntryIsMissing(): void
    {
        self::assertSame('missing.plural', $this->translator()->tn('missing.plural', 3));
    }

    public function testPluralAddsCountPlaceholderAndKeepsExplicitOne(): void
    {
        $translator = new Translator(
            'pl',
            ['items' => ['one' => '{count}', 'few' => '{count}', 'many' => '{count}', 'other' => '{count}']],
            [],
        );

        self::assertSame('3', $translator->tn('items', 3));
        self::assertSame('99', $translator->tn('items', 3, ['count' => 99]));
    }

    public function testJsCatalogMergesFallbackAndCurrentJsEntries(): void
    {
        $catalog = $this->translator()->jsCatalog();

        self::assertSame('pl hello', $catalog['js.hello']);
        self::assertSame('pl override', $catalog['js.overridden']);
        self::assertSame('en js fallback', $catalog['js.fallback']);
        self::assertSame('pl only', $catalog['js.pl.only']);
        self::assertArrayNotHasKey('greeting', $catalog);
        self::assertArrayNotHasKey('js.pl.only', $this->translator('en')->jsCatalog());
    }

    public function testForLanguageFallsBackToEnglishForUnsupportedLanguage(): void
    {
        self::assertSame('pl', Translator::forLanguage('pl')->lang());
        self::assertSame('en', Translator::forLanguage('de')->lang());
        self::assertSame('en', Translator::forLanguage('')->lang());
    }

    public function testFromRequestReadsSupportedCookieAndDefaultsToEnglish(): void
    {
        $original = $_COOKIE;

        try {
            $_COOKIE = [];
            self::assertSame('en', Translator::fromRequest()->lang());

            $_COOKIE = ['lang' => 'pl'];
            self::assertSame('pl', Translator::fromRequest()->lang());

            $_COOKIE = ['lang' => 'de'];
            self::assertSame('en', Translator::fromRequest()->lang());

            $_COOKIE = ['lang' => ['pl']];
            self::assertSame('en', Translator::fromRequest()->lang());
        } finally {
            $_COOKIE = $original;
        }
    }

    public function testSetCurrentOverridesCurrentTranslator(): void
    {
        $translator = new Translator('pl', [], []);
        Translator::setCurrent($translator);

        self::assertSame($translator, Translator::current());
    }

    private function translator(string $lang = 'pl'): Translator
    {
        $fallback = [
            'greeting' => 'Hello {name}',
            'fallback.only' => 'English fallback',
            'items' => [
                'one' => '1 item',
                'other' => '{count} items',
            ],
            'js.hello' => 'en hello',
            'js.overridden' => 'en override',
            'js.fallback' => 'en js fallback',
        ];

        if ($lang === 'en') {
            return new Translator('en', $fallback, $fallback);
        }

        return new Translator(
            'pl',
            [
                'greeting' => 'Cześć {name}',
                'plain' => 'plain',
                'items' => [
                    'one' => '1 element',
                    'few' => '{count} elementy',
                    'many' => '{count} elementów',
                    'other' => '{count} elementu',
                ],
                'array.without.other' => ['one' => 'only one form'],
                'js.hello' => 'pl hello',
                'js.overridden' => 'pl override',
                'js.pl.only' => 'pl only',
            ],
            $fallback,
        );
    }
}
