<?php

namespace App\Core;

/** Spoločný stav behu: konfigurácia, databáza, prihlásený používateľ. */
final class App
{
    public static string $root = '';
    public static array $config = [];
    /** Prihlásený používateľ (riadok z users + zariadenie), alebo null. */
    public static ?array $user = null;

    private static ?Db $db = null;

    public static function boot(string $root): void
    {
        self::$root = $root;
        $config = require $root . '/config/config.php';
        $local = $root . '/config/config.local.php';
        if (is_file($local)) {
            $config = self::merge($config, require $local);
        }
        self::$config = $config;

        date_default_timezone_set($config['app']['timezone']);
        mb_internal_encoding('UTF-8');
        error_reporting(E_ALL);
        ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $root . '/storage/logs/php.log');
    }

    public static function db(): Db
    {
        return self::$db ??= new Db(self::$config['db']);
    }

    public static function isAdmin(): bool
    {
        return (self::$user['role'] ?? '') === 'admin';
    }

    /** Hodnoty z lokálnej konfigurácie prepíšu predvolené; zoznamy sa nahrádzajú celé. */
    private static function merge(array $base, array $override): array
    {
        foreach ($override as $key => $value) {
            $bothMaps = is_array($value) && isset($base[$key]) && is_array($base[$key])
                && !array_is_list($value) && !array_is_list($base[$key]);
            $base[$key] = $bothMaps ? self::merge($base[$key], $value) : $value;
        }
        return $base;
    }
}
