<?php

declare(strict_types=1);

namespace App\Service;

final class KickBotClient implements KickPublicKeyFetcher
{
    private const OAUTH_URL = 'https://id.kick.com/oauth';
    private const API_URL = 'https://api.kick.com/public/v1';

    private readonly string $clientId;
    private readonly string $clientSecret;
    private readonly string $redirectUri;

    public function __construct()
    {
        $this->clientId = getenv('BOT_KICK_CLIENT_ID') ?: '';
        $this->clientSecret = getenv('BOT_KICK_CLIENT_SECRET') ?: '';
        $this->redirectUri = getenv('BOT_KICK_REDIRECT_URI') ?: '';
    }

    public function hasOAuthConfig(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '' && $this->redirectUri !== '';
    }

    public function buildAuthorizationUrl(string $state, string $codeChallenge): string
    {
        $this->requireOAuthConfig();
        $params = [
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => 'chat:write events:subscribe user:read',
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'state' => $state,
        ];

        return self::OAUTH_URL . '/authorize?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code, string $codeVerifier): array
    {
        $this->requireOAuthConfig();

        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
            'code_verifier' => $codeVerifier,
        ]);
    }

    public function refreshToken(string $refreshToken): array
    {
        $this->requireOAuthConfig();

        return $this->tokenRequest([
            'grant_type' => 'refresh_token',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $refreshToken,
        ]);
    }

    public function appAccessToken(): string
    {
        $this->requireOAuthConfig();
        $data = $this->tokenRequest([
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        if (!isset($data['access_token']) || !is_string($data['access_token'])) {
            throw new \RuntimeException('Kick app token response is invalid.');
        }

        return $data['access_token'];
    }

    public function fetchCurrentUser(string $accessToken): array
    {
        $response = $this->http('GET', self::API_URL . '/users', $this->bearer($accessToken));
        $data = $this->decode($response);

        if (!isset($data['data']) || !is_array($data['data']) || $data['data'] === []) {
            throw new \RuntimeException('Kick user response is invalid.');
        }

        $user = $data['data'][0];

        if (!isset($user['user_id'], $user['name'])) {
            throw new \RuntimeException('Kick user response is missing fields.');
        }

        return [
            'id' => (int) $user['user_id'],
            'username' => (string) $user['name'],
        ];
    }

    public function sendChat(string $accessToken, string $content, ?int $broadcasterUserId): array
    {
        try {
            $response = $this->postChat($accessToken, ['content' => $content, 'type' => 'bot']);

            return ['type' => 'bot', 'status' => (int) $response['status']];
        } catch (\RuntimeException $throwable) {
            if ($broadcasterUserId === null || !str_contains($throwable->getMessage(), 'HTTP 404')) {
                throw $throwable;
            }

            error_log('Kick bot message rejected with HTTP 404; retrying as user.');
        }

        $response = $this->postChat($accessToken, [
            'content' => $content,
            'type' => 'user',
            'broadcaster_user_id' => $broadcasterUserId,
        ]);

        return ['type' => 'user', 'status' => (int) $response['status']];
    }

    public function fetchPublicKey(): string
    {
        $response = $this->http('GET', self::API_URL . '/public-key');
        $data = $this->decode($response);

        $key = $data['data']['public_key'] ?? $data['public_key'] ?? null;

        if (is_string($key) && $key !== '') {
            return $key;
        }

        if (isset($data['data']) && is_string($data['data']) && str_contains($data['data'], 'BEGIN PUBLIC KEY')) {
            return $data['data'];
        }

        throw new \RuntimeException('Kick public key response is invalid.');
    }

    public function subscribe(string $appToken, int $broadcasterUserId, array $events): array
    {
        $body = [
            'broadcaster_user_id' => $broadcasterUserId,
            'events' => $events,
            'method' => 'webhook',
        ];
        $headers = array_merge($this->bearer($appToken), ['Content-Type: application/json']);
        $response = $this->http('POST', self::API_URL . '/events/subscriptions', $headers, json_encode($body, JSON_THROW_ON_ERROR));

        return $this->decode($response);
    }

    public function listSubscriptions(string $appToken, int $broadcasterUserId): array
    {
        $query = http_build_query(['broadcaster_user_id' => $broadcasterUserId], '', '&', PHP_QUERY_RFC3986);
        $response = $this->http('GET', self::API_URL . '/events/subscriptions?' . $query, $this->bearer($appToken));
        $data = $this->decode($response);

        return isset($data['data']) && is_array($data['data']) ? $data['data'] : [];
    }

    public function deleteSubscription(string $appToken, int $subscriptionId, int $broadcasterUserId): void
    {
        $query = http_build_query([
            'id' => $subscriptionId,
            'broadcaster_user_id' => $broadcasterUserId,
        ], '', '&', PHP_QUERY_RFC3986);
        $this->http('DELETE', self::API_URL . '/events/subscriptions?' . $query, $this->bearer($appToken));
    }

    private function postChat(string $accessToken, array $body): array
    {
        $headers = array_merge($this->bearer($accessToken), ['Content-Type: application/json']);

        return $this->http('POST', self::API_URL . '/chat', $headers, json_encode($body, JSON_THROW_ON_ERROR));
    }

    private function tokenRequest(array $fields): array
    {
        $response = $this->http('POST', self::OAUTH_URL . '/token', ['Content-Type: application/x-www-form-urlencoded'], http_build_query($fields, '', '&', PHP_QUERY_RFC3986));
        $data = $this->decode($response);

        if (!isset($data['access_token']) || !is_string($data['access_token'])) {
            throw new \RuntimeException('Kick token response is invalid.');
        }

        return $data;
    }

    private function bearer(string $token): array
    {
        return [
            'Authorization: Bearer ' . $token,
            'Accept: application/json',
        ];
    }

    private function decode(array $response): array
    {
        $data = json_decode($response['body'], true);

        if (!is_array($data)) {
            throw new \RuntimeException('Kick API returned invalid JSON.');
        }

        return $data;
    }

    private function http(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $attempt = 0;

        while (true) {
            $attempt++;
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_FAILONERROR, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $responseHeaders = [];
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($curl, string $header) use (&$responseHeaders): int {
                $parts = explode(':', $header, 2);

                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return strlen($header);
            });

            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }

            $result = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($result === false) {
                error_log('Kick bot request failed: ' . $error);
                throw new \RuntimeException('Kick bot request failed.');
            }

            if ($status === 429 && $attempt < 2) {
                $retryAfter = isset($responseHeaders['retry-after']) && ctype_digit($responseHeaders['retry-after'])
                    ? min(3, (int) $responseHeaders['retry-after'])
                    : 1;
                sleep(max(1, $retryAfter));
                continue;
            }

            if ($status < 200 || $status >= 300) {
                $reason = $this->responseMessage((string) $result);
                $suffix = $reason !== '' ? ': ' . $reason : '';
                error_log('Kick bot request failed with HTTP ' . $status . ' for ' . $method . ' ' . $url);
                throw new \RuntimeException('Kick bot request failed with HTTP ' . $status . $suffix);
            }

            return ['status' => $status, 'body' => (string) $result, 'headers' => $responseHeaders];
        }
    }

    private function responseMessage(string $body): string
    {
        $data = json_decode($body, true);

        if (!is_array($data) || !isset($data['message']) || !is_string($data['message'])) {
            return '';
        }

        $message = trim((string) preg_replace('/\s+/', ' ', $data['message']));

        foreach (['BOT_KICK_CLIENT_ID', 'BOT_KICK_CLIENT_SECRET', 'BOT_TOKEN_ENCRYPTION_KEY'] as $name) {
            $value = getenv($name) ?: '';

            if ($value !== '') {
                $message = str_replace($value, '[redacted]', $message);
            }
        }

        return mb_substr($message, 0, 300);
    }

    private function requireOAuthConfig(): void
    {
        if (!$this->hasOAuthConfig()) {
            throw new \RuntimeException('Kick bot OAuth configuration is incomplete.');
        }
    }
}
