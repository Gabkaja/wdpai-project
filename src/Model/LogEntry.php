<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class LogEntry
{
    private readonly int $id;
    private readonly string $level;
    private readonly string $message;
    private readonly ?array $context;
    private readonly ?string $username;
    private readonly ?int $userId;
    private readonly DateTimeImmutable $createdAt;

    public function __construct(int $id, string $level, string $message, ?array $context, ?string $username, ?int $userId, DateTimeImmutable $createdAt)
    {
        $this->id = $id;
        $this->level = $level;
        $this->message = $message;
        $this->context = $context;
        $this->username = $username;
        $this->userId = $userId;
        $this->createdAt = $createdAt;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getContext(): ?array
    {
        return $this->context;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
