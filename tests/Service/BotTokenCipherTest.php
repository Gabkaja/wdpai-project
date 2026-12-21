<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\BotTokenCipher;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BotTokenCipher::class)]
final class BotTokenCipherTest extends TestCase
{
    private const KEY = 'test-encryption-key-0123456789';

    #[DataProvider('plaintextProvider')]
    public function testEncryptsAndDecryptsRoundTrip(string $plaintext): void
    {
        $cipher = new BotTokenCipher(self::KEY);
        $encrypted = $cipher->encrypt($plaintext);

        self::assertNotSame($plaintext, $encrypted);
        self::assertSame($plaintext, $cipher->decrypt($encrypted));
    }

    public static function plaintextProvider(): array
    {
        return [
            'single character' => ['x'],
            'short token' => ['abc123'],
            'unicode' => ['zażółć gęślą jaźń 🔐'],
            'long payload' => [str_repeat('token-', 500)],
        ];
    }

    public function testEncryptingSamePlaintextTwiceUsesRandomIv(): void
    {
        $cipher = new BotTokenCipher(self::KEY);
        $first = $cipher->encrypt('same-secret');
        $second = $cipher->encrypt('same-secret');

        self::assertNotSame($first, $second);
        self::assertSame('same-secret', $cipher->decrypt($first));
        self::assertSame('same-secret', $cipher->decrypt($second));
    }

    public function testRejectsTamperedCiphertext(): void
    {
        $cipher = new BotTokenCipher(self::KEY);
        $tampered = $this->tamper($cipher->encrypt('secret-token'), -1);

        $this->expectException(\RuntimeException::class);
        $cipher->decrypt($tampered);
    }

    public function testRejectsTamperedAuthTag(): void
    {
        $cipher = new BotTokenCipher(self::KEY);
        $tampered = $this->tamper($cipher->encrypt('secret-token'), 12);

        $this->expectException(\RuntimeException::class);
        $cipher->decrypt($tampered);
    }

    public function testRejectsTamperedIv(): void
    {
        $cipher = new BotTokenCipher(self::KEY);
        $tampered = $this->tamper($cipher->encrypt('secret-token'), 0);

        $this->expectException(\RuntimeException::class);
        $cipher->decrypt($tampered);
    }

    public function testRejectsDecryptionWithDifferentKey(): void
    {
        $cipher = new BotTokenCipher(self::KEY);
        $otherCipher = new BotTokenCipher('another-encryption-key-9876543210');

        $this->expectException(\RuntimeException::class);
        $otherCipher->decrypt($cipher->encrypt('secret-token'));
    }

    public function testRejectsInvalidBase64Payload(): void
    {
        $cipher = new BotTokenCipher(self::KEY);

        $this->expectException(\RuntimeException::class);
        $cipher->decrypt('not-base64***');
    }

    public function testRejectsTooShortPayload(): void
    {
        $cipher = new BotTokenCipher(self::KEY);

        $this->expectException(\RuntimeException::class);
        $cipher->decrypt(base64_encode(str_repeat('a', 20)));
    }

    #[DataProvider('shortKeyProvider')]
    public function testRejectsKeyShorterThanSixteenBytes(string $key): void
    {
        $this->expectException(\RuntimeException::class);
        new BotTokenCipher($key);
    }

    public static function shortKeyProvider(): array
    {
        return [
            'empty' => [''],
            'one byte' => ['k'],
            'fifteen bytes' => [str_repeat('k', 15)],
        ];
    }

    public function testAcceptsKeyOfSixteenBytes(): void
    {
        $key = str_repeat('k', 16);
        $cipher = new BotTokenCipher($key);

        self::assertSame('secret', $cipher->decrypt($cipher->encrypt('secret')));
    }

    public function testUsesEnvironmentKeyWhenNotProvided(): void
    {
        $this->withEnvironmentKey('env-key-0123456789', function (): void {
            $cipher = new BotTokenCipher();
            $encrypted = $cipher->encrypt('secret');

            self::assertSame('secret', (new BotTokenCipher('env-key-0123456789'))->decrypt($encrypted));
        });
    }

    public function testRejectsMissingEnvironmentKey(): void
    {
        $this->withEnvironmentKey(null, function (): void {
            $this->expectException(\RuntimeException::class);
            new BotTokenCipher();
        });
    }

    private function tamper(string $encoded, int $offset): string
    {
        $payload = base64_decode($encoded, true);
        self::assertIsString($payload);
        $index = $offset < 0 ? strlen($payload) + $offset : $offset;
        $payload[$index] = chr(ord($payload[$index]) ^ 0x01);

        return base64_encode($payload);
    }

    private function withEnvironmentKey(?string $value, callable $callback): void
    {
        $original = getenv('BOT_TOKEN_ENCRYPTION_KEY');

        try {
            if ($value === null) {
                putenv('BOT_TOKEN_ENCRYPTION_KEY');
            } else {
                putenv('BOT_TOKEN_ENCRYPTION_KEY=' . $value);
            }

            $callback();
        } finally {
            if ($original === false) {
                putenv('BOT_TOKEN_ENCRYPTION_KEY');
            } else {
                putenv('BOT_TOKEN_ENCRYPTION_KEY=' . $original);
            }
        }
    }
}
