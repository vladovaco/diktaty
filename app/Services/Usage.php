<?php

namespace App\Services;

/** Evidencia a odhad nákladov na platené služby (Claude, ElevenLabs). */
final class Usage
{
    public static function claudeCost(int $inputTokens, int $outputTokens): float
    {
        return $inputTokens / 1e6 * (float) config('costs.claude_input_per_mtok')
            + $outputTokens / 1e6 * (float) config('costs.claude_output_per_mtok');
    }

    public static function ttsCost(int $chars, string $model): float
    {
        $rates = config('costs.tts_per_1k_chars');
        return $chars / 1000 * (float) ($rates[$model] ?? $rates['default']);
    }

    public static function recordClaude(string $purpose, ?int $userId, ?int $dictationId, int $inputTokens, int $outputTokens): void
    {
        db()->insert('api_usage', [
            'service' => 'claude',
            'purpose' => $purpose,
            'user_id' => $userId,
            'dictation_id' => $dictationId,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_usd' => round(self::claudeCost($inputTokens, $outputTokens), 5),
            'created_at' => now(),
        ]);
    }

    public static function recordTts(string $purpose, ?int $userId, ?int $dictationId, int $chars, string $model): void
    {
        db()->insert('api_usage', [
            'service' => 'tts',
            'purpose' => $purpose,
            'user_id' => $userId,
            'dictation_id' => $dictationId,
            'chars' => $chars,
            'cost_usd' => round(self::ttsCost($chars, $model), 5),
            'created_at' => now(),
        ]);
    }

    /** Odhad ceny jedného textu podľa počtu slov, kým nie sú skutočné merania. */
    public static function estimateTextCost(int $words): float
    {
        $output = (int) config('costs.est_output_tokens_base') + $words * (int) config('costs.est_output_tokens_per_word');
        return self::claudeCost((int) config('costs.est_input_tokens'), $output);
    }

    /** Skutočný priemer z evidencie (text katalógu), alebo null, keď ešte nie sú dáta. */
    public static function measuredTextCost(): ?float
    {
        $row = db()->one("SELECT COUNT(*) AS n, AVG(cost_usd) AS avg_cost FROM api_usage WHERE service = 'claude'");
        return $row && $row['n'] >= 5 ? (float) $row['avg_cost'] : null;
    }

    public static function toEur(float $usd): float
    {
        return $usd * (float) config('costs.usd_to_eur');
    }
}
