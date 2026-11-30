<?php

namespace App\Core;

/** Podpísané krátkodobé údaje v cookies (stav prihlasovania, oznamy). Aplikácia nepoužíva PHP sessions. */
final class Signer
{
    public static function sign(string $data): string
    {
        $secret = (string) config('app.secret');
        if (strlen($secret) < 32) {
            throw new \RuntimeException('V config.local.php chýba app.secret (aspoň 32 znakov).');
        }
        return hash_hmac('sha256', $data, $secret);
    }

    public static function pack(array $data, int $ttlSeconds): string
    {
        $data['_exp'] = time() + $ttlSeconds;
        $body = rtrim(strtr(base64_encode(json_encode($data, JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
        return $body . '.' . self::sign($body);
    }

    public static function unpack(string $packed): ?array
    {
        [$body, $signature] = array_pad(explode('.', $packed, 2), 2, '');
        if ($body === '' || !hash_equals(self::sign($body), $signature)) {
            return null;
        }
        $data = json_decode((string) base64_decode(strtr($body, '-_', '+/')), true);
        if (!is_array($data) || ($data['_exp'] ?? 0) < time()) {
            return null;
        }
        return $data;
    }
}
