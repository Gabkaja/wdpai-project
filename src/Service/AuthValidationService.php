<?php

declare(strict_types=1);

namespace App\Service;

final class AuthValidationService
{
    public const USERNAME_MIN = 3;

    public const USERNAME_MAX = 50;

    public const USERNAME_CHARACTERS = 'A-Za-z0-9_';

    public const EMAIL_MAX = 255;

    public const PASSWORD_MIN = 8;

    public const PASSWORD_MAX = 72;

    public function validateRegistration(string $username, string $email, string $password, string $passwordRepeat): array
    {
        $errors = [];

        if (preg_match('/^' . $this->usernamePattern() . '$/', $username) !== 1) {
            $errors['username'] = [
                'key' => 'auth.error.username',
                'params' => ['min' => self::USERNAME_MIN, 'max' => self::USERNAME_MAX],
            ];
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = ['key' => 'auth.error.email', 'params' => []];
        } elseif (strlen($email) > self::EMAIL_MAX) {
            $errors['email'] = ['key' => 'auth.error.email_max', 'params' => ['max' => self::EMAIL_MAX]];
        }

        if (strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = [
                'key' => 'auth.error.password_min',
                'params' => ['min' => self::PASSWORD_MIN],
            ];
        } elseif (strlen($password) > self::PASSWORD_MAX) {
            $errors['password'] = [
                'key' => 'auth.error.password_max',
                'params' => ['max' => self::PASSWORD_MAX],
            ];
        }

        if ($password !== $passwordRepeat) {
            $errors['password_repeat'] = ['key' => 'auth.error.password_repeat', 'params' => []];
        }

        return $errors;
    }

    public function usernamePattern(): string
    {
        return '[' . self::USERNAME_CHARACTERS . ']{' . self::USERNAME_MIN . ',' . self::USERNAME_MAX . '}';
    }
}
