<?php

declare(strict_types=1);

namespace App\Service;

use App\Translator;

final class BotMessageRenderer
{
    private Translator $translator;

    public function __construct(string $language)
    {
        $this->translator = Translator::forLanguage($language);
    }

    public function builtin(string $command, array $variables, ?string $template): ?string
    {
        if ($template !== null && $template !== '') {
            return $this->applyTemplate($template, $variables);
        }

        $params = $this->translatedVariables($variables);
        $message = match ($command) {
            'points' => $this->translator->t('bot.command.points', $params),
            'buy' => $this->translator->t('bot.command.buy', $params),
            'open' => $this->translator->t('bot.command.open', $params),
            'stock' => $this->translator->t('bot.command.stock', $params),
            'collection' => $this->translator->t('bot.command.collection', $params),
            'top' => $this->translator->t('bot.command.top', $params),
            'commands' => $this->translator->t('bot.command.commands', $params),
            'link' => $this->translator->t('bot.command.link', $params),
            default => null,
        };

        return $message !== null && $message !== '' ? $message : null;
    }

    public function custom(?string $template, array $variables): ?string
    {
        if ($template === null || $template === '') {
            return null;
        }

        return $this->applyTemplate($template, $variables);
    }

    public function unlinked(array $variables): string
    {
        return $this->translator->t('bot.notice.unlinked', $this->translatedVariables($variables));
    }

    public function limit(string $message): string
    {
        $message = trim($message);

        if (mb_strlen($message) > 500) {
            $message = mb_substr($message, 0, 500);
        }

        if (strlen($message) > 2048) {
            $message = mb_strcut($message, 0, 2048, 'UTF-8');
        }

        return $message;
    }

    private function applyTemplate(string $template, array $variables): string
    {
        $replacements = [];

        foreach ($variables as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    private function translatedVariables(array $variables): array
    {
        return $variables;
    }
}
