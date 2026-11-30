<?php

namespace App\Services;

use App\Core\Http;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Signer;

/** Prihlasovanie jednorazovým kódom z e-mailu a správa prihlásených zariadení. */
final class Auth
{
    private const COOKIE = 'dk_device';
    private const MAX_CODE_ATTEMPTS = 5;

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private static function codeHash(string $email, string $code): string
    {
        return Signer::sign('code:' . $email . ':' . $code);
    }

    /**
     * Pošle prihlasovací kód. Vráti null pri úspechu, inak text chyby pre používateľa.
     */
    public static function sendCode(string $email): ?string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            return 'Skontroluj e-mailovú adresu, vyzerá neúplne.';
        }
        if (!RateLimiter::allow('code-email:' . $email, 5, 3600) || !RateLimiter::allow('code-ip:' . Http::ip(), 20, 3600)) {
            return 'Priveľa pokusov. Skús to znova o hodinu.';
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutes = (int) config('limits.login_code_minutes');
        db()->run('DELETE FROM login_codes WHERE email = ? OR created_at < ?', [$email, now(-86400)]);
        db()->insert('login_codes', [
            'email' => $email,
            'code_hash' => self::codeHash($email, $code),
            'expires_at' => now($minutes * 60),
            'ip' => Http::ip(),
            'created_at' => now(),
        ]);

        $app = config('app.name');
        $text = "Dobrý deň,\n\nváš prihlasovací kód do aplikácie {$app} je:\n\n    {$code}\n\n"
            . "Kód platí {$minutes} minút. Ak ste o prihlásenie nežiadali, tento e-mail ignorujte.\n\n{$app}\n" . absolute_url('/');
        if (!Mailer::send($email, "{$code} je váš prihlasovací kód – {$app}", $text)) {
            return 'E-mail s kódom sa nepodarilo odoslať. Skús to o chvíľu znova.';
        }
        return null;
    }

    /** Overí kód. Každý kód sa dá použiť raz a má obmedzený počet pokusov. */
    public static function verifyCode(string $email, string $code): bool
    {
        $row = db()->one(
            'SELECT * FROM login_codes WHERE email = ? AND consumed_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1',
            [$email, now()],
        );
        if (!$row || $row['attempts'] >= self::MAX_CODE_ATTEMPTS) {
            return false;
        }
        $code = preg_replace('/\D/', '', $code);
        if (!hash_equals($row['code_hash'], self::codeHash($email, $code))) {
            db()->run('UPDATE login_codes SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
            return false;
        }
        db()->run('UPDATE login_codes SET consumed_at = ? WHERE id = ?', [now(), $row['id']]);
        return true;
    }

    public static function userByEmail(string $email): ?array
    {
        return db()->one('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public static function createUser(string $email): array
    {
        $id = db()->insert('users', [
            'email' => $email,
            'role' => self::isAdminEmail($email) ? 'admin' : 'user',
            'terms_accepted_at' => now(),
            'terms_version' => config('app.terms_version'),
            'created_at' => now(),
        ]);
        $welcome = (int) config('limits.welcome_credits');
        if ($welcome > 0) {
            db()->insert('credits', ['user_id' => $id, 'delta' => $welcome, 'reason' => 'welcome', 'ref' => 'welcome', 'created_at' => now()]);
        }
        return db()->one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    private static function isAdminEmail(string $email): bool
    {
        return in_array($email, array_map([self::class, 'normalizeEmail'], (array) config('app.admin_emails')), true);
    }

    /** Zariadenia prihlásené na účte; dlho nepoužívané sa pri tom odhlásia. */
    public static function devices(int $userId): array
    {
        $idleDays = (int) config('limits.device_idle_days');
        db()->run('DELETE FROM devices WHERE user_id = ? AND last_seen_at < ?', [$userId, now(-$idleDays * 86400)]);
        return db()->all('SELECT * FROM devices WHERE user_id = ? ORDER BY last_seen_at DESC', [$userId]);
    }

    public static function hasFreeDeviceSlot(int $userId): bool
    {
        return count(self::devices($userId)) < (int) config('limits.devices');
    }

    /** Prihlási toto zariadenie: vytvorí záznam a nastaví cookie. */
    public static function signIn(array $user): void
    {
        $token = bin2hex(random_bytes(32));
        db()->insert('devices', [
            'user_id' => $user['id'],
            'token_hash' => hash('sha256', $token),
            'name' => self::deviceName(Http::userAgent()),
            'user_agent' => Http::userAgent(),
            'ip' => Http::ip(),
            'created_at' => now(),
            'last_seen_at' => now(),
        ]);
        $role = self::isAdminEmail($user['email']) ? 'admin' : 'user';
        db()->update('users', ['last_login_at' => now(), 'role' => $role], 'id = ?', [$user['id']]);
        Http::setCookie(self::COOKIE, $token, (int) config('limits.device_idle_days') * 86400);
    }

    public static function signOut(): void
    {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (is_string($token) && $token !== '') {
            db()->run('DELETE FROM devices WHERE token_hash = ?', [hash('sha256', $token)]);
        }
        Http::clearCookie(self::COOKIE);
    }

    /** Používateľ podľa cookie zariadenia, alebo null. */
    public static function currentUser(): ?array
    {
        $token = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $row = db()->one(
            'SELECT u.*, d.id AS device_id, d.last_seen_at AS device_seen_at
             FROM devices d JOIN users u ON u.id = d.user_id WHERE d.token_hash = ?',
            [hash('sha256', $token)],
        );
        if (!$row) {
            return null;
        }
        // O tom, kto je správca, rozhoduje zoznam v konfigurácii, nie údaj v databáze.
        $row['role'] = self::isAdminEmail($row['email']) ? 'admin' : 'user';
        $idleLimit = (int) config('limits.device_idle_days') * 86400;
        $seen = strtotime($row['device_seen_at']);
        if (time() - $seen > $idleLimit) {
            db()->run('DELETE FROM devices WHERE id = ?', [$row['device_id']]);
            return null;
        }
        // Čas poslednej aktivity stačí obnoviť raz za pár minút.
        if (time() - $seen > 300) {
            db()->run('UPDATE devices SET last_seen_at = ?, ip = ? WHERE id = ?', [now(), Http::ip(), $row['device_id']]);
            Http::setCookie(self::COOKIE, $token, $idleLimit);
        }
        return $row;
    }

    /** Zrozumiteľný názov zariadenia z hlavičky prehliadača: "iPhone · Safari". */
    public static function deviceName(string $userAgent): string
    {
        $device = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') && !str_contains($userAgent, 'Mobile') => 'Android tablet',
            str_contains($userAgent, 'Android') => 'Android telefón',
            str_contains($userAgent, 'Windows') => 'Počítač s Windows',
            str_contains($userAgent, 'Macintosh') => 'Mac',
            str_contains($userAgent, 'CrOS') => 'Chromebook',
            str_contains($userAgent, 'Linux') => 'Počítač s Linuxom',
            default => 'Zariadenie',
        };
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Firefox/') || str_contains($userAgent, 'FxiOS') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => '',
        };
        return $browser ? "{$device} · {$browser}" : $device;
    }
}
