<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\Mailer;
use App\Core\RateLimiter;

/** „Našiel som chybu“: hlásenia od používateľov. */
final class ReportController
{
    private const CATEGORIES = ['text' => 'Chyba v texte', 'voice' => 'Zlá výslovnosť', 'tech' => 'Niečo nefunguje', 'other' => 'Iné'];

    public static function categoryLabel(string $category): string
    {
        return self::CATEGORIES[$category] ?? $category;
    }

    public function store(): void
    {
        $user = App::$user;
        $message = Http::str('message', 2000);
        $category = Http::str('category', 10);
        if (mb_strlen($message) < 3 || !isset(self::CATEGORIES[$category])) {
            Http::jsonResponse(['error' => 'Napíšte, prosím, čo je zle.'], 422);
        }
        if (!RateLimiter::allow('report:' . $user['id'], 15, 3600)) {
            Http::jsonResponse(['error' => 'Priveľa hlásení za krátky čas. Skúste to neskôr.'], 429);
        }

        $dictationId = Http::int('dictation_id') ?: null;
        if ($dictationId && !db()->value('SELECT 1 FROM dictations WHERE id = ?', [$dictationId])) {
            $dictationId = null;
        }
        $sentence = Http::input('sentence_index');
        $context = Http::input('context', []);
        $id = db()->insert('reports', [
            'user_id' => (int) $user['id'],
            'dictation_id' => $dictationId,
            'voice_id' => Http::int('voice_id') ?: null,
            'sentence_index' => is_int($sentence) && $sentence >= 0 ? $sentence : null,
            'category' => $category,
            'message' => $message,
            'context' => json_encode([
                'page' => is_array($context) ? mb_substr((string) ($context['page'] ?? ''), 0, 200) : '',
                'step' => is_array($context) ? mb_substr((string) ($context['step'] ?? ''), 0, 40) : '',
                'screen' => is_array($context) ? mb_substr((string) ($context['screen'] ?? ''), 0, 20) : '',
                'user_agent' => Http::userAgent(),
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);

        Mailer::send(
            (string) config('app.support_email'),
            'Nové hlásenie chyby #' . $id . ' – ' . self::CATEGORIES[$category],
            "Od: {$user['email']}\nKategória: " . self::CATEGORIES[$category] . "\n"
                . ($dictationId ? 'Diktát: ' . absolute_url("/admin/diktat/{$dictationId}") . "\n" : '')
                . "\n{$message}\n\n" . absolute_url('/admin/hlasenia'),
        );
        Http::jsonResponse(['ok' => true]);
    }
}
