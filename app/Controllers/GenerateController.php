<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\View;
use App\Domain\Taxonomy;
use App\Domain\TextTools;
use App\Services\Dictations;
use App\Services\Entitlements;
use App\Services\Generator;
use App\Services\GeneratorException;
use App\Services\Usage;

/** Diktát na mieru: vymyslený modelom podľa zadania, alebo z vlastného textu. */
final class GenerateController
{
    /** Po tomto čase sa rozpracované vymýšľanie považuje za neúspešné. */
    private const STALE_SECONDS = 240;

    public function form(): void
    {
        $userId = (int) App::$user['id'];
        $children = db()->all('SELECT * FROM children WHERE user_id = ? ORDER BY name', [$userId]);
        View::show('generate/form', [
            'title' => 'Diktát na mieru',
            'state' => Entitlements::state($userId),
            'grade' => (int) ($children[0]['grade'] ?? 3),
            'children' => $children,
            'limits' => config('limits'),
            'scripts' => ['generate.js'],
        ]);
    }

    public function create(): void
    {
        $user = App::$user;
        $userId = (int) $user['id'];
        $grade = Http::int('grade');
        if (!Taxonomy::isGrade($grade)) {
            Http::jsonResponse(['error' => 'Vyber ročník.'], 422);
        }
        if (!RateLimiter::allow('generate:' . $userId, 12, 3600)) {
            Http::jsonResponse(['error' => 'Priveľa diktátov za krátky čas. Skús to o chvíľu.'], 429);
        }
        $this->expireStale($userId);
        if (db()->value("SELECT 1 FROM dictations WHERE owner_user_id = ? AND status = 'generating'", [$userId])) {
            Http::jsonResponse(['error' => 'Jeden diktát sa práve pripravuje. Počkaj, kým bude hotový.'], 409);
        }
        $payment = Entitlements::nextPayment($userId);
        if ($payment === null) {
            Http::jsonResponse(['error' => 'Diktáty na mieru na tento mesiac sú minuté.', 'code' => 'quota'], 402);
        }

        Http::str('kind') === 'own'
            ? $this->createFromOwnText($userId, $grade, $payment)
            : $this->createWithModel($userId, $grade, $payment);
    }

    private function createFromOwnText(int $userId, int $grade, string $payment): never
    {
        $text = TextTools::normalizeSpaces(mb_substr((string) Http::input('text', ''), 0, (int) config('limits.own_text_chars_max') + 1));
        if (TextTools::countWords($text) < 2) {
            Http::jsonResponse(['error' => 'Najprv napíš alebo vlož text diktátu.'], 422);
        }
        if (mb_strlen($text) > (int) config('limits.own_text_chars_max')) {
            Http::jsonResponse(['error' => 'Text je pridlhý. Skráť ho, prosím.'], 422);
        }
        $opening = implode(' ', array_slice(explode(' ', $text), 0, 4));
        $id = Dictations::create([
            'source' => 'user',
            'status' => 'private',
            'kind' => 'own',
            'owner_user_id' => $userId,
            'title' => rtrim($opening, '.,;:!?…') . '…',
            'grade' => $grade,
            'sentences' => TextTools::toSentences($text, Taxonomy::CHUNK_WORDS[$grade]),
            'paid_by' => $payment,
        ]);
        if ($payment === 'credit') {
            Entitlements::chargeCredit($userId, $id);
        }
        Http::jsonResponse(['id' => $id, 'status' => 'ready', 'url' => "/diktat/{$id}"]);
    }

    private function createWithModel(int $userId, int $grade, string $payment): never
    {
        $topic = TextTools::normalizeSpaces(Http::str('topic', 80));
        if ($topic === '') {
            Http::jsonResponse(['error' => 'Napíš, o čom má diktát byť, alebo vyber tému.'], 422);
        }
        $focus = Taxonomy::normalizeFocus(Http::list('focus'), Http::list('letters'), $grade);
        $words = min((int) config('limits.generate_words_max'), max(Taxonomy::WORDS_MIN, Http::int('words', Taxonomy::DEFAULT_WORDS[$grade])));

        $id = Dictations::create([
            'source' => 'user',
            'status' => 'generating',
            'kind' => 'ai',
            'owner_user_id' => $userId,
            'title' => '',
            'grade' => $grade,
            'topic' => $topic,
            'focus' => $focus,
            'sentences' => [],
            'paid_by' => $payment,
        ]);
        if ($payment === 'credit') {
            Entitlements::chargeCredit($userId, $id);
        }

        // Odpoveď odíde hneď, vymýšľanie pokračuje po nej; stránka si stav priebežne pýta.
        $this->respondAndContinue(['id' => $id, 'status' => 'generating']);

        try {
            $result = Generator::generate([
                'grade' => $grade,
                'topic' => $topic,
                'words' => $words,
                'focus' => $focus,
                'avoid_titles' => db()->column(
                    "SELECT title FROM dictations WHERE owner_user_id = ? AND status = 'private' AND kind = 'ai' ORDER BY id DESC LIMIT 8",
                    [$userId],
                ),
            ]);
            Usage::recordClaude('user', $userId, $id, $result['input_tokens'], $result['output_tokens']);
            Dictations::saveText($id, $result['title'], $result['sentences'], $result['focus_words'], ['status' => 'private']);
        } catch (\Throwable $error) {
            $message = $error instanceof GeneratorException ? $error->getMessage() : 'Diktát sa nepodarilo vymyslieť.';
            error_log("Generation {$id} failed: " . $error->getMessage() . ' ' . ($error instanceof GeneratorException ? $error->detail : ''));
            $this->markFailed($id, $userId, $payment, $message);
        }
        exit;
    }

    public function status(int $id): void
    {
        $userId = (int) App::$user['id'];
        $this->expireStale($userId);
        $row = db()->one("SELECT id, status, error FROM dictations WHERE id = ? AND owner_user_id = ? AND source = 'user'", [$id, $userId]);
        if (!$row) {
            Http::jsonResponse(['error' => 'Diktát sa nenašiel.'], 404);
        }
        $status = match ($row['status']) {
            'private' => 'ready',
            'generating' => 'generating',
            default => 'failed',
        };
        Http::jsonResponse(['id' => $id, 'status' => $status, 'error' => $row['error'], 'url' => "/diktat/{$id}"]);
    }

    private function markFailed(int $id, int $userId, ?string $payment, string $message): void
    {
        $changed = db()->update('dictations', ['status' => 'failed', 'error' => mb_substr($message, 0, 255)], "id = ? AND status = 'generating'", [$id]);
        if ($changed && $payment === 'credit') {
            Entitlements::refundCredit($userId, $id);
        }
    }

    /** Vymýšľanie, ktoré sa zaseklo (pád procesu, časový limit hostingu), sa označí za neúspešné. */
    private function expireStale(int $userId): void
    {
        $stale = db()->all(
            "SELECT id, paid_by FROM dictations WHERE owner_user_id = ? AND status = 'generating' AND created_at < ?",
            [$userId, now(-self::STALE_SECONDS)],
        );
        foreach ($stale as $row) {
            $this->markFailed((int) $row['id'], $userId, $row['paid_by'], 'Vymýšľanie trvalo príliš dlho. Skús to ešte raz.');
        }
    }

    /** Pošle JSON odpoveď a nechá skript bežať ďalej (dlhé volanie modelu tak nezdrží prehliadač). */
    private function respondAndContinue(array $data): void
    {
        ignore_user_abort(true);
        set_time_limit(300);
        $body = json_encode($data, JSON_UNESCAPED_UNICODE);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            flush();
        }
    }
}
