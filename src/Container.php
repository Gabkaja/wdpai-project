<?php

declare(strict_types=1);

namespace App;

use App\Repository\UserRepository;
use PDO;

final class Container
{
    private static ?UserRepository $userRepository = null;

    private function __construct()
    {
    }

    public static function pdo(): PDO
    {
        return (new Database())->connect();
    }

    public static function userRepository(): UserRepository
    {
        if (self::$userRepository === null) {
            self::$userRepository = new UserRepository(self::pdo());
        }

        return self::$userRepository;
    }
}
