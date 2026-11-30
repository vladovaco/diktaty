<?php

namespace App\Core;

/**
 * Ochrana formulárov proti podvrhnutým požiadavkám (double-submit cookie).
 * Token je podpis náhodnej hodnoty z cookie, takže nevyprší ani počas dlhého diktátu.
 */
final class Csrf
{
    private const COOKIE = 'dk_csrf';

    public static function token(): string
    {
        $seed = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($seed) || !preg_match('/^[a-f0-9]{32}$/', $seed)) {
            $seed = bin2hex(random_bytes(16));
            Http::setCookie(self::COOKIE, $seed, 365 * 86400);
        }
        return Signer::sign('csrf:' . $seed);
    }

    public static function check(): bool
    {
        $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return is_string($sent) && $sent !== '' && isset($_COOKIE[self::COOKIE]) && hash_equals(self::token(), $sent);
    }
}
