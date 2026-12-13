<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\LoginAttemptRepository;

final class LoginThrottleService
{
    public const MAX_ATTEMPTS = 5;

    public const WINDOW = 900;

    public const BLOCK = 900;

    private LoginAttemptRepository $repository;

    public function __construct(LoginAttemptRepository $repository)
    {
        $this->repository = $repository;
    }

    public function isBlocked(string $email, string $ip): bool
    {
        return $this->repository->countRecentFailures($email, $ip, self::WINDOW) >= self::MAX_ATTEMPTS;
    }

    public function recordFailure(string $email, string $ip): void
    {
        $this->repository->recordFailure($email, $ip);
    }

    public function clear(string $email, string $ip): void
    {
        $this->repository->clearFor($email, $ip);
    }

    public function retryAfter(): int
    {
        return self::BLOCK;
    }
}
