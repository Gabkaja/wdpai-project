<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Controller\AppController;

final class RoutingTestController extends AppController
{
    public static array $calls = [];

    public function index(): void
    {
        self::$calls[] = ['index', []];
    }

    public function show(int $id): void
    {
        self::$calls[] = ['show', ['id' => $id]];
    }

    public function pair(int $first, int $second): void
    {
        self::$calls[] = ['pair', ['first' => $first, 'second' => $second]];
    }
}
