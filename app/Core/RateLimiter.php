<?php

namespace App\Core;

/** Počítadlo pokusov v pevnom časovom okne, uložené v databáze. */
final class RateLimiter
{
    /** Započíta pokus a vráti true, ak je ešte v limite. */
    public static function allow(string $bucket, int $limit, int $windowSeconds): bool
    {
        $bucket = substr($bucket, 0, 120);
        $window = intdiv(time(), $windowSeconds) * $windowSeconds;
        db()->run(
            'INSERT INTO rate_limits (bucket, window_start, hits) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE hits = hits + 1',
            [$bucket, $window],
        );
        $hits = (int) db()->value('SELECT hits FROM rate_limits WHERE bucket = ? AND window_start = ?', [$bucket, $window]);

        // Občasné upratovanie starých okien.
        if (random_int(1, 200) === 1) {
            db()->run('DELETE FROM rate_limits WHERE window_start < ?', [time() - 2 * 86400]);
        }
        return $hits <= $limit;
    }
}
