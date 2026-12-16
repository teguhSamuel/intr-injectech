<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

class JwtService
{
    public function generateToken(User $user, int $ttlSeconds = 86400): string
    {
        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT',
        ]));

        $now = time();
        $payload = $this->base64UrlEncode(json_encode([
            'sub' => $user->id,
            'email' => $user->email,
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ]));

        $signature = hash_hmac('sha256', "{$header}.{$payload}", $this->getSecret(), true);
        $encodedSignature = $this->base64UrlEncode($signature);

        return "{$header}.{$payload}.{$encodedSignature}";
    }

    public function decodeToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        $expectedSig = $this->base64UrlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", $this->getSecret(), true)
        );

        if (! hash_equals($expectedSig, $signature)) {
            return null;
        }

        $decodedPayload = json_decode($this->base64UrlDecode($payload), true);
        if (! is_array($decodedPayload) || empty($decodedPayload['sub'])) {
            return null;
        }

        if (isset($decodedPayload['exp']) && time() > (int) $decodedPayload['exp']) {
            return null;
        }

        return $decodedPayload;
    }

    private function getSecret(): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new RuntimeException('APP_KEY is not configured');
        }

        return str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7)) : $key;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'));
    }
}
