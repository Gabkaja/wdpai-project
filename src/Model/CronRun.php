<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

final class CronRun
{
    private readonly int $id;
    private readonly string $task;
    private readonly string $status;
    private readonly DateTimeImmutable $startedAt;
    private readonly ?DateTimeImmutable $finishedAt;
    private readonly ?array $details;
    private readonly ?string $error;

    public function __construct(
        int $id,
        string $task,
        string $status,
        DateTimeImmutable $startedAt,
        ?DateTimeImmutable $finishedAt,
        ?array $details,
        ?string $error,
    ) {
        $this->id = $id;
        $this->task = $task;
        $this->status = $status;
        $this->startedAt = $startedAt;
        $this->finishedAt = $finishedAt;
        $this->details = $details;
        $this->error = $error;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTask(): string
    {
        return $this->task;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getStartedAt(): DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function getDetails(): ?array
    {
        return $this->details;
    }

    public function getError(): ?string
    {
        return $this->error;
    }
}
