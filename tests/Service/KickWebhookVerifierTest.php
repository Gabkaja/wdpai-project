<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Model\BotSettings;
use App\Repository\BotSettingsStore;
use App\Service\KickPublicKeyFetcher;
use App\Service\KickWebhookVerifier;
use DateTimeImmutable;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(KickWebhookVerifier::class)]
final class KickWebhookVerifierTest extends TestCase
{
    private const MESSAGE_ID = 'message-123';

    private const TIMESTAMP = '1700000000';

    private const RAW_BODY = '{"type":"chat.message.sent"}';

    private static OpenSSLAsymmetricKey $privateKey;

    private static string $publicKey;

    public static function setUpBeforeClass(): void
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        self::assertNotFalse($key);
        $details = openssl_pkey_get_details($key);
        self::assertIsArray($details);

        self::$privateKey = $key;
        self::$publicKey = (string) $details['key'];
    }

    public function testAcceptsValidSignatureWithCachedPublicKey(): void
    {
        $store = $this->createMock(BotSettingsStore::class);
        $store->method('find')->willReturn($this->settings(self::$publicKey));
        $store->expects(self::never())->method('cachePublicKey');
        $fetcher = $this->createMock(KickPublicKeyFetcher::class);
        $fetcher->expects(self::never())->method('fetchPublicKey');

        $verifier = new KickWebhookVerifier($store, $fetcher);
        $signature = $this->sign(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY);

        self::assertTrue($verifier->verify(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY, $signature));
    }

    public function testFetchesAndCachesPublicKeyWhenMissing(): void
    {
        $store = $this->createMock(BotSettingsStore::class);
        $store->method('find')->willReturn($this->settings(null));
        $store->expects(self::once())->method('cachePublicKey')->with(self::$publicKey);
        $fetcher = $this->createMock(KickPublicKeyFetcher::class);
        $fetcher->expects(self::once())->method('fetchPublicKey')->willReturn(self::$publicKey);

        $verifier = new KickWebhookVerifier($store, $fetcher);
        $signature = $this->sign(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY);

        self::assertTrue($verifier->verify(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY, $signature));
    }

    #[DataProvider('tamperedPayloadProvider')]
    public function testRejectsTamperedPayload(string $messageId, string $timestamp, string $rawBody): void
    {
        $store = $this->createMock(BotSettingsStore::class);
        $store->method('find')->willReturn($this->settings(self::$publicKey));
        $store->expects(self::once())->method('cachePublicKey')->with(self::$publicKey);
        $fetcher = $this->createMock(KickPublicKeyFetcher::class);
        $fetcher->expects(self::once())->method('fetchPublicKey')->willReturn(self::$publicKey);

        $verifier = new KickWebhookVerifier($store, $fetcher);
        $signature = $this->sign(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY);

        self::assertFalse($verifier->verify($messageId, $timestamp, $rawBody, $signature));
    }

    public static function tamperedPayloadProvider(): array
    {
        return [
            'changed body' => [self::MESSAGE_ID, self::TIMESTAMP, '{"type":"livestream.status.updated"}'],
            'changed message id' => ['message-999', self::TIMESTAMP, self::RAW_BODY],
            'changed timestamp' => [self::MESSAGE_ID, '1700000001', self::RAW_BODY],
        ];
    }

    public function testRejectsCorruptedSignature(): void
    {
        $store = $this->createMock(BotSettingsStore::class);
        $store->method('find')->willReturn($this->settings(self::$publicKey));
        $store->expects(self::once())->method('cachePublicKey')->with(self::$publicKey);
        $fetcher = $this->createMock(KickPublicKeyFetcher::class);
        $fetcher->expects(self::once())->method('fetchPublicKey')->willReturn(self::$publicKey);

        $signature = base64_decode($this->sign(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY), true);
        self::assertIsString($signature);
        $signature[0] = chr(ord($signature[0]) ^ 0xFF);
        $corrupted = base64_encode($signature);

        $verifier = new KickWebhookVerifier($store, $fetcher);

        self::assertFalse($verifier->verify(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY, $corrupted));
    }

    #[DataProvider('malformedSignatureProvider')]
    public function testRejectsMalformedSignatureWithoutLoadingKey(string $signature): void
    {
        $store = $this->createMock(BotSettingsStore::class);
        $store->expects(self::never())->method('find');
        $fetcher = $this->createMock(KickPublicKeyFetcher::class);
        $fetcher->expects(self::never())->method('fetchPublicKey');

        $verifier = new KickWebhookVerifier($store, $fetcher);

        self::assertFalse($verifier->verify(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY, $signature));
    }

    public static function malformedSignatureProvider(): array
    {
        return [
            'empty' => [''],
            'invalid base64' => ['not-base64***'],
        ];
    }

    public function testRejectsInvalidFetchedPublicKey(): void
    {
        $store = $this->createMock(BotSettingsStore::class);
        $store->method('find')->willReturn($this->settings(null));
        $store->expects(self::once())->method('cachePublicKey')->with('not-a-public-key');
        $fetcher = $this->createMock(KickPublicKeyFetcher::class);
        $fetcher->expects(self::once())->method('fetchPublicKey')->willReturn('not-a-public-key');

        $verifier = new KickWebhookVerifier($store, $fetcher);
        $signature = $this->sign(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY);

        self::assertFalse($verifier->verify(self::MESSAGE_ID, self::TIMESTAMP, self::RAW_BODY, $signature));
    }

    private function sign(string $messageId, string $timestamp, string $rawBody): string
    {
        $payload = $messageId . '.' . $timestamp . '.' . $rawBody;
        $signature = '';
        $signed = openssl_sign($payload, $signature, self::$privateKey, OPENSSL_ALGO_SHA256);
        self::assertTrue($signed);

        return base64_encode($signature);
    }

    private function settings(?string $publicKey): BotSettings
    {
        return new BotSettings(
            true,
            '!',
            'en',
            1,
            0,
            1.0,
            false,
            60,
            0,
            0,
            null,
            false,
            null,
            null,
            123,
            'channel',
            30,
            30,
            $publicKey,
            null,
            'https://example.test',
            new DateTimeImmutable('2026-01-01 00:00:00'),
        );
    }
}
