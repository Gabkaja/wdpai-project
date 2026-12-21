<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\AuthValidationService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AuthValidationService::class)]
final class AuthValidationServiceTest extends TestCase
{
    private AuthValidationService $service;

    protected function setUp(): void
    {
        $this->service = new AuthValidationService();
    }

    public function testAcceptsValidRegistration(): void
    {
        self::assertSame([], $this->service->validateRegistration('Player_1', 'player@example.com', 'password123', 'password123'));
    }

    #[DataProvider('usernameProvider')]
    public function testValidatesUsername(string $username, bool $valid): void
    {
        $errors = $this->service->validateRegistration($username, 'user@example.com', 'password123', 'password123');

        if ($valid) {
            self::assertSame([], $errors);
        } else {
            self::assertSame('auth.error.username', $errors['username']['key'] ?? null);
            self::assertSame(['min' => 3, 'max' => 50], $errors['username']['params'] ?? null);
        }
    }

    public static function usernameProvider(): array
    {
        return [
            'empty' => ['', false],
            'whitespace only' => ['   ', false],
            'two characters' => ['ab', false],
            'three characters' => ['abc', true],
            'maximum length' => [str_repeat('a', 50), true],
            'above maximum' => [str_repeat('a', 51), false],
            'letters digits underscore' => ['User_123', true],
            'hyphen' => ['bad-name', false],
            'space inside' => ['bad name', false],
            'leading and trailing space' => [' abc ', false],
            'non ascii' => ['żółć', false],
        ];
    }

    #[DataProvider('emailProvider')]
    public function testValidatesEmail(string $email, bool $valid): void
    {
        $errors = $this->service->validateRegistration('player', $email, 'password123', 'password123');

        if ($valid) {
            self::assertSame([], $errors);
        } else {
            self::assertSame('auth.error.email', $errors['email']['key'] ?? null);
        }
    }

    public static function emailProvider(): array
    {
        return [
            'empty' => ['', false],
            'valid' => ['user@example.com', true],
            'valid with plus and subdomain' => ['USER+tag@sub.example.co.uk', true],
            'missing at' => ['plainaddress', false],
            'missing domain' => ['user@', false],
            'missing local part' => ['@example.com', false],
            'no tld' => ['user@example', false],
            'space inside' => ['user name@example.com', false],
            'surrounding spaces' => [' user@example.com ', false],
            'too long' => [str_repeat('a', 64) . '@' . str_repeat('b', 63) . '.' . str_repeat('c', 63) . '.' . str_repeat('d', 63) . '.' . str_repeat('e', 40) . '.com', false],
        ];
    }

    #[DataProvider('passwordProvider')]
    public function testValidatesPasswordLength(string $password, bool $valid): void
    {
        $errors = $this->service->validateRegistration('player', 'user@example.com', $password, $password);

        if ($valid) {
            self::assertSame([], $errors);
        } else {
            self::assertArrayHasKey('password', $errors);
            self::assertSame($valid, false);
        }
    }

    public static function passwordProvider(): array
    {
        return [
            'empty' => ['', false],
            'seven characters' => ['1234567', false],
            'eight characters' => ['12345678', true],
            'whitespace minimum length' => ['        ', true],
            'maximum length' => [str_repeat('p', 72), true],
            'above maximum length' => [str_repeat('p', 73), false],
        ];
    }

    public function testReportsPasswordMinimumErrorDetails(): void
    {
        $errors = $this->service->validateRegistration('player', 'user@example.com', 'short', 'short');

        self::assertSame('auth.error.password_min', $errors['password']['key']);
        self::assertSame(['min' => 8], $errors['password']['params']);
    }

    public function testReportsPasswordMaximumErrorDetails(): void
    {
        $password = str_repeat('p', 73);
        $errors = $this->service->validateRegistration('player', 'user@example.com', $password, $password);

        self::assertSame('auth.error.password_max', $errors['password']['key']);
        self::assertSame(['max' => 72], $errors['password']['params']);
    }

    public function testRejectsMismatchedPasswordRepeat(): void
    {
        $errors = $this->service->validateRegistration('player', 'user@example.com', 'password123', 'password124');

        self::assertSame(['password_repeat' => ['key' => 'auth.error.password_repeat', 'params' => []]], $errors);
    }

    public function testReturnsAllFieldErrorsAtOnce(): void
    {
        $errors = $this->service->validateRegistration('', '', '', '');

        self::assertSame(['username', 'email', 'password'], array_keys($errors));
    }

    public function testExposesUsernamePattern(): void
    {
        self::assertSame('[A-Za-z0-9_]{3,50}', $this->service->usernamePattern());
    }

    #[DataProvider('passwordChangeErrorsProvider')]
    public function testValidatesPasswordChangeFormat(?string $current, ?string $new, ?string $confirm, array $expectedKeys): void
    {
        $errors = $this->service->validatePasswordChange($current, $new, $confirm);
        $actual = [];

        foreach ($errors as $field => $error) {
            $actual[$field] = $error['key'];
        }

        self::assertSame($expectedKeys, $actual);
    }

    public static function passwordChangeErrorsProvider(): array
    {
        return [
            'valid' => ['current-pass', 'new-password', 'new-password', []],
            'missing current' => ['', 'new-password', 'new-password', ['current_password' => 'api.validation.current_password.required']],
            'null current' => [null, 'new-password', 'new-password', ['current_password' => 'api.validation.current_password.required']],
            'missing new' => ['current-pass', '', '', ['new_password' => 'api.validation.new_password.required', 'new_password_confirm' => 'api.validation.new_password_confirm.required']],
            'too short new' => ['current-pass', '1234567', '1234567', ['new_password' => 'api.validation.new_password.min']],
            'minimum new' => ['current-pass', '12345678', '12345678', []],
            'maximum new' => ['current-pass', str_repeat('p', 72), str_repeat('p', 72), []],
            'too long new' => ['current-pass', str_repeat('p', 73), str_repeat('p', 73), ['new_password' => 'api.validation.new_password.max']],
            'mismatched confirm' => ['current-pass', 'new-password', 'other-password', ['new_password_confirm' => 'api.validation.new_password_confirm.mismatch']],
            'missing confirm' => ['current-pass', 'new-password', '', ['new_password_confirm' => 'api.validation.new_password_confirm.required']],
            'null all' => [null, null, null, ['current_password' => 'api.validation.current_password.required', 'new_password' => 'api.validation.new_password.required', 'new_password_confirm' => 'api.validation.new_password_confirm.required']],
        ];
    }

    public function testReportsMaxDigitsForTooLongNewPassword(): void
    {
        $errors = $this->service->validatePasswordChange('current-pass', str_repeat('p', 73), str_repeat('p', 73));

        self::assertSame(['max' => 72], $errors['new_password']['params']);
    }

    public function testMatchesPasswordAgainstHash(): void
    {
        $hash = password_hash('correct-password', PASSWORD_DEFAULT);

        self::assertTrue($this->service->passwordMatches('correct-password', $hash));
        self::assertFalse($this->service->passwordMatches('different-password', $hash));
        self::assertFalse($this->service->passwordMatches('correct-password', 'not-a-hash'));
    }
}
