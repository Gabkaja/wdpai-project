<?php

declare(strict_types=1);

namespace App\Model;

final class BotCommand
{
    private readonly int $id;
    private readonly string $command;
    private readonly bool $isBuiltin;
    private readonly bool $enabled;
    private readonly int $cooldownSeconds;
    private readonly ?string $responseTemplate;
    private readonly array $aliases;

    public function __construct(int $id, string $command, bool $isBuiltin, bool $enabled, int $cooldownSeconds, ?string $responseTemplate, array $aliases)
    {
        $this->id = $id;
        $this->command = $command;
        $this->isBuiltin = $isBuiltin;
        $this->enabled = $enabled;
        $this->cooldownSeconds = $cooldownSeconds;
        $this->responseTemplate = $responseTemplate;
        $this->aliases = $aliases;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCommand(): string
    {
        return $this->command;
    }

    public function isBuiltin(): bool
    {
        return $this->isBuiltin;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getCooldownSeconds(): int
    {
        return $this->cooldownSeconds;
    }

    public function getResponseTemplate(): ?string
    {
        return $this->responseTemplate;
    }

    public function getAliases(): array
    {
        return $this->aliases;
    }
}
