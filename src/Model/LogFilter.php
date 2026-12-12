<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class LogFilter
{
    private readonly ?string $user;
    private readonly ?int $userId;
    private readonly ?string $level;
    private readonly ?string $query;
    private readonly ?DateTimeImmutable $from;
    private readonly ?DateTimeImmutable $to;

    public function __construct(
        ?string $user = null,
        ?int $userId = null,
        ?string $level = null,
        ?string $query = null,
        ?DateTimeImmutable $from = null,
        ?DateTimeImmutable $to = null
    ) {
        $this->user = $user;
        $this->userId = $userId;
        $this->level = $level;
        $this->query = $query;
        $this->from = $from;
        $this->to = $to;
    }

    public function getUser(): ?string
    {
        return $this->user;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getLevel(): ?string
    {
        return $this->level;
    }

    public function getQuery(): ?string
    {
        return $this->query;
    }

    public function getFrom(): ?DateTimeImmutable
    {
        return $this->from;
    }

    public function getTo(): ?DateTimeImmutable
    {
        return $this->to;
    }
}
