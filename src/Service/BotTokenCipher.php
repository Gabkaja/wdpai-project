<?php

declare(strict_types=1);

namespace App\Service;

final class BotTokenCipher
{
    private const CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    private readonly string $key;

    public function __construct(?string $rawKey = null)
    {
        $rawKey ??= getenv('BOT_TOKEN_ENCRYPTION_KEY') ?: '';

        if (strlen($rawKey) < 16) {
            throw new \RuntimeException('BOT_TOKEN_ENCRYPTION_KEY is not configured.');
        }

        $this->key = hash('sha256', $rawKey, true);
    }

    public function encrypt(string $plaintext): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);

        if ($ciphertext === false) {
            throw new \RuntimeException('Token encryption failed.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $encoded): string
    {
        $payload = base64_decode($encoded, true);

        if ($payload === false || strlen($payload) <= self::IV_LENGTH + self::TAG_LENGTH) {
            throw new \RuntimeException('Token decryption failed.');
        }

        $iv = substr($payload, 0, self::IV_LENGTH);
        $tag = substr($payload, self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($payload, self::IV_LENGTH + self::TAG_LENGTH);
        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);

        if ($plaintext === false) {
            throw new \RuntimeException('Token decryption failed.');
        }

        return $plaintext;
    }
}
