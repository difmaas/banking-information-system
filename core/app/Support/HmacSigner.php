<?php

namespace App\Support;

use Illuminate\Support\Str;

class HmacSigner
{
    /**
     * Sign the canonical representation: METHOD|PATH|TIMESTAMP|NONCE|RAW_BODY.
     */
    public static function sign(string $method, string $path, string $timestamp, string $body, string $secret, string $nonce = ''): string
    {
        $canonical = $method.'|'.$path.'|'.$timestamp.'|'.$nonce.'|'.$body;

        return hash_hmac('sha256', $canonical, $secret);
    }

    /**
     * Build the authentication headers, including a fresh nonce, for an internal request.
     *
     * @return array<string, string>
     */
    public static function headers(string $method, string $path, string $body, string $token, string $secret): array
    {
        $timestamp = (string) now()->timestamp;
        $nonce = (string) Str::uuid();

        return [
            'X-Service-Token' => $token,
            'X-Timestamp' => $timestamp,
            'X-Nonce' => $nonce,
            'X-Signature' => self::sign($method, $path, $timestamp, $body, $secret, $nonce),
        ];
    }
}
