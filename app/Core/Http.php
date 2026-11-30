<?php

namespace App\Core;

/** Čítanie požiadavky a posielanie odpovedí. */
final class Http
{
    private static ?array $json = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim(rawurldecode($path), '/');
        return $path;
    }

    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }

    public static function userAgent(): string
    {
        return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    public static function isSecure(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
            || str_starts_with((string) config('app.url'), 'https://');
    }

    public static function wantsJson(): bool
    {
        return str_starts_with(self::path(), '/api/')
            || str_starts_with(self::path(), '/audio/')
            || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    }

    /** Telo požiadavky poslané ako JSON. */
    public static function json(): array
    {
        if (self::$json === null) {
            $data = json_decode((string) file_get_contents('php://input'), true);
            self::$json = is_array($data) ? $data : [];
        }
        return self::$json;
    }

    /** Hodnota z formulára alebo z JSON tela. */
    public static function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? self::json()[$key] ?? $default;
    }

    public static function str(string $key, int $maxLength = 255): string
    {
        $value = self::input($key, '');
        return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::input($key);
        return is_numeric($value) ? (int) $value : $default;
    }

    /** Zoznam reťazcov z formulára (napr. zaškrtnuté políčka). */
    public static function list(string $key): array
    {
        $value = self::input($key, []);
        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    public static function query(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $default;
    }

    public static function redirect(string $to, int $status = 303): never
    {
        header('Location: ' . $to, true, $status);
        exit;
    }

    public static function jsonResponse(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Chyba pre človeka: JSON pre API, inak chybová stránka. */
    public static function fail(int $status, string $message): never
    {
        if (self::wantsJson()) {
            self::jsonResponse(['error' => $message], $status);
        }
        http_response_code($status);
        View::show('error', ['title' => 'Chyba', 'status' => $status, 'message' => $message], 'site');
        exit;
    }

    public static function setCookie(string $name, string $value, int $lifetime): void
    {
        setcookie($name, $value, [
            'expires' => $lifetime > 0 ? time() + $lifetime : 0,
            'path' => '/',
            'secure' => self::isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$name] = $value;
    }

    public static function clearCookie(string $name): void
    {
        setcookie($name, '', ['expires' => time() - 86400, 'path' => '/', 'secure' => self::isSecure(), 'httponly' => true, 'samesite' => 'Lax']);
        unset($_COOKIE[$name]);
    }

    /** Jednorazový oznam zobrazený na nasledujúcej stránke. */
    public static function flash(string $message, string $type = 'info'): void
    {
        self::setCookie('dk_flash', Signer::pack(['m' => $message, 't' => $type], 120), 120);
    }

    public static function takeFlash(): ?array
    {
        if (empty($_COOKIE['dk_flash'])) {
            return null;
        }
        $data = Signer::unpack($_COOKIE['dk_flash']);
        self::clearCookie('dk_flash');
        return $data ? ['message' => (string) $data['m'], 'type' => (string) $data['t']] : null;
    }

    public static function securityHeaders(): void
    {
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
            . "media-src 'self' blob:; connect-src 'self'; font-src 'self'; base-uri 'none'; frame-ancestors 'none'; "
            . "form-action 'self' https://checkout.stripe.com https://billing.stripe.com");
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('X-Frame-Options: DENY');
        if (self::isSecure()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
