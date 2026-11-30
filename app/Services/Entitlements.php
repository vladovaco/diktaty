<?php

namespace App\Services;

/** Čo má používateľ podľa balíčka k dispozícii a koľko z toho už minul. */
final class Entitlements
{
    private static array $cache = [];

    /** Predplatné, ktoré práve dáva prístup (stavy zo Stripe: active, trialing, past_due). */
    public static function subscription(int $userId): ?array
    {
        return db()->one(
            "SELECT * FROM subscriptions WHERE user_id = ? AND status IN ('active', 'trialing', 'past_due')
             ORDER BY id DESC LIMIT 1",
            [$userId],
        );
    }

    /** Kľúč balíčka: podľa aktívneho predplatného, inak 'free'. */
    public static function planKey(int $userId): string
    {
        $subscription = self::subscription($userId);
        $plans = config('plans');
        return $subscription && isset($plans[$subscription['plan']]) ? $subscription['plan'] : 'free';
    }

    public static function hasUnlimitedCatalog(int $userId): bool
    {
        return config('plans.' . self::planKey($userId) . '.catalog_per_month') === null;
    }

    private static function month(): string
    {
        return date('Y-m');
    }

    public static function isUnlocked(int $userId, int $dictationId): bool
    {
        return (bool) db()->value(
            'SELECT 1 FROM unlocks WHERE user_id = ? AND dictation_id = ? AND month = ?',
            [$userId, $dictationId, self::month()],
        );
    }

    public static function creditBalance(int $userId): int
    {
        return (int) db()->value('SELECT COALESCE(SUM(delta), 0) FROM credits WHERE user_id = ?', [$userId]);
    }

    /**
     * Prehľad nárokov pre obrazovky (Účet, Na mieru, Katalóg).
     * @return array{plan_key: string, plan: array, subscription: ?array, catalog_limit: ?int, catalog_used: int,
     *               generated_limit: int, generated_used: int, generated_left: int, credits: int, can_generate: bool}
     */
    public static function state(int $userId): array
    {
        if (isset(self::$cache[$userId])) {
            return self::$cache[$userId];
        }
        $key = self::planKey($userId);
        $plan = config('plans.' . $key);
        $monthStart = date('Y-m-01 00:00:00');

        $catalogUsed = (int) db()->value('SELECT COUNT(*) FROM unlocks WHERE user_id = ? AND month = ?', [$userId, self::month()]);
        $generatedUsed = (int) db()->value(
            "SELECT COUNT(*) FROM dictations WHERE owner_user_id = ? AND source = 'user' AND paid_by = 'plan'
             AND status IN ('private', 'generating') AND created_at >= ?",
            [$userId, $monthStart],
        );
        $generatedLeft = max(0, (int) $plan['generated_per_month'] - $generatedUsed);
        $credits = self::creditBalance($userId);

        return self::$cache[$userId] = [
            'plan_key' => $key,
            'plan' => $plan,
            'subscription' => self::subscription($userId),
            'catalog_limit' => $plan['catalog_per_month'],
            'catalog_used' => $catalogUsed,
            'generated_limit' => (int) $plan['generated_per_month'],
            'generated_used' => $generatedUsed,
            'generated_left' => $generatedLeft,
            'credits' => $credits,
            'can_generate' => $generatedLeft > 0 || $credits > 0,
        ];
    }

    /**
     * Pri bezplatnom balíčku odomkne diktát z katalógu na tento mesiac, ak ešte zostáva voľný.
     * Vráti false, ak je mesačný limit vyčerpaný.
     */
    public static function unlock(int $userId, int $dictationId): bool
    {
        if (self::hasUnlimitedCatalog($userId) || self::isUnlocked($userId, $dictationId)) {
            return true;
        }
        $state = self::state($userId);
        if ($state['catalog_used'] >= (int) $state['catalog_limit']) {
            return false;
        }
        db()->run(
            'INSERT IGNORE INTO unlocks (user_id, dictation_id, month, created_at) VALUES (?, ?, ?, ?)',
            [$userId, $dictationId, self::month(), now()],
        );
        unset(self::$cache[$userId]);
        return true;
    }

    /** Čím sa zaplatí ďalší diktát na mieru: 'plan' (mesačný balíček), 'credit', alebo null (nič nezostáva). */
    public static function nextPayment(int $userId): ?string
    {
        $state = self::state($userId);
        return $state['generated_left'] > 0 ? 'plan' : ($state['credits'] > 0 ? 'credit' : null);
    }

    /** Odpíše kredit za diktát na mieru. Opakované volanie pre ten istý diktát nič nezmení. */
    public static function chargeCredit(int $userId, int $dictationId): void
    {
        db()->run(
            "INSERT IGNORE INTO credits (user_id, delta, reason, ref, created_at) VALUES (?, -1, 'use', ?, ?)",
            [$userId, 'd' . $dictationId, now()],
        );
        unset(self::$cache[$userId]);
    }

    /** Vráti kredit za diktát, ktorý sa nepodarilo vyrobiť. */
    public static function refundCredit(int $userId, int $dictationId): void
    {
        db()->run(
            "INSERT IGNORE INTO credits (user_id, delta, reason, ref, created_at) VALUES (?, 1, 'refund', ?, ?)",
            [$userId, 'd' . $dictationId, now()],
        );
        unset(self::$cache[$userId]);
    }
}
