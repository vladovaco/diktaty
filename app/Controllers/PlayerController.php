<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\RateLimiter;
use App\Core\View;
use App\Services\Audio;
use App\Services\Dictations;
use App\Services\Entitlements;
use App\Services\TtsException;

/** Diktovanie: spustenie pokusu, obrazovka prehrávača, zvuk a uloženie výsledku. */
final class PlayerController
{
    /** Diktát, ku ktorému má používateľ prístup; inak chyba 404. */
    private function accessible(int $id): array
    {
        $dictation = Dictations::find($id);
        if (!$dictation || !Dictations::canAccess(App::$user, $dictation)) {
            Http::fail(404, 'Tento diktát nie je dostupný.');
        }
        return $dictation;
    }

    private function newAttempt(array $dictation, int $childId): int
    {
        $userId = (int) App::$user['id'];
        $child = $childId ? db()->value('SELECT id FROM children WHERE id = ? AND user_id = ?', [$childId, $userId]) : null;
        return db()->insert('attempts', [
            'user_id' => $userId,
            'child_id' => $child ?: null,
            'dictation_id' => $dictation['id'],
            'started_at' => now(),
        ]);
    }

    /** Tlačidlo „Začať diktát“: pri bezplatnom balíčku odomkne diktát, založí pokus a otvorí prehrávač. */
    public function begin(int $id): void
    {
        $dictation = Dictations::find($id);
        if (!$dictation) {
            Http::fail(404, 'Tento diktát sa nenašiel.');
        }
        $user = App::$user;
        if (!Dictations::canAccess($user, $dictation)) {
            $unlockable = $dictation['source'] === 'catalog' && $dictation['status'] === 'published';
            if (!$unlockable || !Entitlements::unlock((int) $user['id'], $id)) {
                Http::redirect("/diktat/{$id}");
            }
        }
        $voice = Dictations::pickVoice($dictation, $user, Http::int('hlas'));
        if (!$voice) {
            Http::redirect("/diktat/{$id}");
        }
        $attemptId = $this->newAttempt($dictation, Http::int('dieta'));
        Http::redirect("/diktat/{$id}/pisat?pokus={$attemptId}&hlas={$voice['id']}");
    }

    public function play(int $id): void
    {
        $dictation = Dictations::find($id);
        if (!$dictation || !Dictations::canAccess(App::$user, $dictation)) {
            Http::redirect("/diktat/{$id}");
        }
        $voice = Dictations::pickVoice($dictation, App::$user, (int) Http::query('hlas'));
        if (!$voice) {
            Http::redirect("/diktat/{$id}");
        }
        $attempt = db()->one('SELECT * FROM attempts WHERE id = ? AND user_id = ? AND dictation_id = ?', [(int) Http::query('pokus'), (int) App::$user['id'], $id]);
        $isOwn = $dictation['source'] === 'user';

        View::show('player/play', [
            'title' => 'Diktát',
            'data' => [
                'id' => $dictation['id'],
                'attemptId' => $attempt ? (int) $attempt['id'] : null,
                'childId' => $attempt ? (int) $attempt['child_id'] : 0,
                'errors' => $attempt && $attempt['errors'] !== null ? (int) $attempt['errors'] : null,
                'title' => $dictation['title'],
                'label' => $isOwn && $dictation['kind'] === 'own' ? 'Vlastný text' : 'Diktát',
                'meta' => implode(' · ', array_filter([
                    $isOwn && $dictation['kind'] === 'own' ? 'vlastný text' : $dictation['grade'] . '. ročník',
                    words_text($dictation['words']),
                    mb_strtolower($dictation['focus_label']),
                ])),
                'words' => $dictation['words'],
                'sentences' => $dictation['sentences'],
                'focusWords' => $dictation['focus_words'],
                'voiceId' => (int) $voice['id'],
                'audioBase' => "/audio/{$dictation['id']}/{$voice['id']}/",
                'backUrl' => "/diktat/{$dictation['id']}",
                'homeUrl' => $isOwn ? '/na-mieru' : '/katalog',
            ],
        ], 'player');
    }

    /** „Písať znova“ priamo z prehrávača: nový pokus bez opätovného načítania stránky. */
    public function restart(int $id): void
    {
        $dictation = $this->accessible($id);
        Http::jsonResponse(['attemptId' => $this->newAttempt($dictation, Http::int('childId'))]);
    }

    /** Uloží dokončenie pokusu a počet chýb, ktorý si dieťa našlo. */
    public function finish(int $id): void
    {
        $fields = ['finished_at' => now()];
        $errors = Http::input('errors');
        if (is_int($errors) || (is_string($errors) && ctype_digit($errors))) {
            $fields['errors'] = min(999, (int) $errors);
        }
        db()->update('attempts', $fields, 'id = ? AND user_id = ?', [$id, (int) App::$user['id']]);
        Http::jsonResponse(['ok' => true]);
    }

    /**
     * Jedna nahrávka diktátu. Pri katalógu sú nahrávky hotové vopred; pri diktátoch na mieru
     * sa vyrobia pri prvom vyžiadaní a uložia.
     */
    public function audio(int $id, int $voice, string $key): void
    {
        $dictation = $this->accessible($id);
        $voiceRow = null;
        foreach (App::isAdmin() ? db()->all('SELECT * FROM voices') : Dictations::voices($dictation) as $candidate) {
            if ((int) $candidate['id'] === $voice) {
                $voiceRow = $candidate;
            }
        }
        $text = Audio::clipTexts($dictation)[$key] ?? null;
        if (!$voiceRow || $text === null) {
            Http::jsonResponse(['error' => 'Táto nahrávka neexistuje.'], 404);
        }

        $file = Audio::existing($voice, $text);
        if (!$file) {
            $userId = (int) App::$user['id'];
            if ($dictation['source'] === 'catalog' && !App::isAdmin()) {
                Http::jsonResponse(['error' => 'Nahrávka sa ešte pripravuje.'], 404);
            }
            if (!RateLimiter::allow('tts-user:' . $userId, 400, 3600)) {
                Http::jsonResponse(['error' => 'Priveľa požiadaviek na hlas. Skús to o chvíľu.'], 429);
            }
            try {
                $purpose = $dictation['source'] === 'catalog' ? 'catalog' : 'user';
                $file = Audio::ensure($voiceRow, $text, $purpose, $userId, $dictation['id']);
            } catch (TtsException $error) {
                error_log("TTS failed for dictation {$id}: {$error->getMessage()} {$error->detail}");
                Http::jsonResponse(['error' => $error->getMessage()], 502);
            }
        }
        Audio::serve($file);
    }
}
