<?php

namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Db;
use App\Core\Http;
use App\Core\View;
use App\Domain\Taxonomy;
use App\Domain\TextTools;
use App\Services\Audio;
use App\Services\Dictations;
use App\Services\Jobs;
use App\Services\Usage;

/**
 * Výroba katalógu v štyroch krokoch:
 * 1. nové texty (dávka podľa zadania) → 2. kontrola textov → 3. hlas pre vybrané a zverejnenie → 4. zverejnený katalóg.
 */
final class PipelineController
{
    private const MAX_BATCH = 100;
    private const LENGTHS = ['short' => 0.7, 'normal' => 1.0, 'long' => 1.3];

    /* ---------- 1. Nové texty ---------- */

    public function texts(): void
    {
        $measured = Usage::measuredTextCost();
        View::show('admin/texts', [
            'title' => 'Nové texty',
            'batch' => Http::query('davka'),
            'openJobs' => Jobs::openCount(),
            // Cena jedného textu pre odhad vo formulári: skutočný priemer, alebo výpočet podľa dĺžky.
            'costPerText' => array_map(
                fn ($words) => $measured ?? Usage::estimateTextCost($words),
                Taxonomy::DEFAULT_WORDS,
            ),
            'measured' => $measured !== null,
            'maxBatch' => self::MAX_BATCH,
        ], 'admin');
    }

    public function startTexts(): void
    {
        $grades = array_values(array_filter(array_map('intval', Http::list('grades')), [Taxonomy::class, 'isGrade']));
        $topics = array_values(array_intersect(Taxonomy::TOPICS, Http::list('topics')));
        foreach (preg_split('/[,\n]+/u', (string) Http::input('custom_topics', '')) as $custom) {
            $custom = mb_substr(TextTools::normalizeSpaces($custom), 0, 80);
            if ($custom !== '') {
                $topics[] = $custom;
            }
        }
        $focusIds = array_values(array_intersect(array_keys(Taxonomy::FOCUS), Http::list('focus')));
        $perCombination = min(10, max(1, Http::int('count', 1)));
        $length = Http::str('length', 10);
        $customWords = Http::int('words');

        if (!$grades || !$topics || !$focusIds) {
            Http::flash('Vyberte aspoň jeden ročník, jednu tému a jeden jav.', 'error');
            Http::redirect('/admin/texty');
        }

        // Pre každý ročník a jav, ktorý sa v ňom preberá, vznikne zadaný počet diktátov; témy sa striedajú.
        $specs = [];
        $topicIndex = 0;
        foreach ($grades as $grade) {
            foreach ($focusIds as $focusId) {
                if (!in_array($grade, Taxonomy::FOCUS[$focusId]['grades'], true)) {
                    continue;
                }
                for ($i = 0; $i < $perCombination; $i++) {
                    $words = $length === 'custom' && $customWords >= Taxonomy::WORDS_MIN
                        ? min((int) config('limits.generate_words_max'), $customWords)
                        : (int) (round(Taxonomy::DEFAULT_WORDS[$grade] * (self::LENGTHS[$length] ?? 1.0) / 5) * 5);
                    $specs[] = ['grade' => $grade, 'topic' => $topics[$topicIndex++ % count($topics)], 'focus' => [$focusId], 'words' => $words];
                }
            }
        }
        if (!$specs) {
            Http::flash('Vybrané javy sa vo vybraných ročníkoch nepreberajú. Zmeňte výber.', 'error');
            Http::redirect('/admin/texty');
        }
        if (count($specs) > self::MAX_BATCH) {
            Http::flash('Dávka by mala ' . count($specs) . ' diktátov, najviac je ' . self::MAX_BATCH . '. Zúžte výber.', 'error');
            Http::redirect('/admin/texty');
        }
        $batch = Jobs::enqueueTexts($specs, (int) App::$user['id']);
        Http::redirect('/admin/texty?davka=' . $batch);
    }

    /* ---------- 2. Kontrola textov ---------- */

    public function review(): void
    {
        $rows = db()->all("SELECT * FROM dictations WHERE source = 'catalog' AND status = 'draft' ORDER BY grade, id DESC LIMIT 60");
        View::show('admin/review', [
            'title' => 'Kontrola textov',
            'drafts' => array_map([Dictations::class, 'hydrate'], $rows),
            'total' => (int) db()->value("SELECT COUNT(*) FROM dictations WHERE source = 'catalog' AND status = 'draft'"),
        ], 'admin');
    }

    /* ---------- 3. Hlas a zverejnenie ---------- */

    public function audio(): void
    {
        $voices = db()->all('SELECT * FROM voices WHERE is_active = 1 ORDER BY is_default DESC, name');
        $rows = db()->all("SELECT * FROM dictations WHERE source = 'catalog' AND status = 'approved' ORDER BY grade, id LIMIT 300");
        View::show('admin/audio', [
            'title' => 'Hlas a zverejnenie',
            'voices' => $voices,
            'items' => $this->withAudio($rows),
            'batch' => Http::query('davka'),
            'openJobs' => Jobs::openCount(),
            'rates' => config('costs.tts_per_1k_chars'),
        ], 'admin');
    }

    public function startAudio(): void
    {
        $ids = array_map('intval', Http::list('ids'));
        $voice = db()->one('SELECT * FROM voices WHERE id = ? AND is_active = 1', [Http::int('voice_id')]);
        $back = Http::str('back', 40) === 'katalog' ? '/admin/katalog' : '/admin/hlas';
        if (!$ids || !$voice) {
            Http::flash('Vyberte diktáty a hlas.', 'error');
            Http::redirect($back);
        }
        $batch = Jobs::enqueueAudio($ids, (int) $voice['id'], (int) App::$user['id']);
        Http::redirect('/admin/hlas?davka=' . $batch);
    }

    /* ---------- 4. Zverejnený katalóg ---------- */

    public function catalog(): void
    {
        $status = Http::query('stav') === 'archived' ? 'archived' : 'published';
        $where = ["source = 'catalog'", 'status = ?'];
        $params = [$status];
        if (($q = mb_strtolower(Http::query('q'))) !== '') {
            $where[] = 'search_text LIKE ?';
            $params[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($grade = (int) Http::query('rocnik')) {
            $where[] = 'grade = ?';
            $params[] = $grade;
        }
        $rows = db()->all('SELECT * FROM dictations WHERE ' . implode(' AND ', $where) . ' ORDER BY grade, title LIMIT 400', $params);
        View::show('admin/catalog', [
            'title' => 'Zverejnený katalóg',
            'status' => $status,
            'q' => Http::query('q'),
            'grade' => $grade,
            'items' => $this->withAudio($rows),
            'voices' => db()->all('SELECT * FROM voices WHERE is_active = 1 ORDER BY is_default DESC, name'),
            'byGrade' => db()->all("SELECT grade, COUNT(*) AS n FROM dictations WHERE source = 'catalog' AND status = 'published' GROUP BY grade ORDER BY grade"),
        ], 'admin');
    }

    /* ---------- Úprava jedného diktátu ---------- */

    private function catalogDictation(int $id): array
    {
        $dictation = Dictations::find($id);
        if (!$dictation) {
            Http::fail(404, 'Diktát sa nenašiel.');
        }
        return $dictation;
    }

    public function edit(int $id): void
    {
        $dictation = $this->catalogDictation($id);
        $voices = db()->all('SELECT * FROM voices ORDER BY is_default DESC, name');
        $audio = [];
        foreach (db()->all('SELECT * FROM dictation_audio WHERE dictation_id = ?', [$id]) as $row) {
            $audio[(int) $row['voice_id']] = $row;
        }
        View::show('admin/edit', [
            'title' => $dictation['title'] ?: 'Diktát',
            'dictation' => $dictation,
            'focusIds' => db()->column('SELECT focus_id FROM dictation_focus WHERE dictation_id = ?', [$id]),
            'voices' => $voices,
            'audio' => $audio,
            'clips' => Audio::clipTexts($dictation),
            'reports' => db()->all("SELECT * FROM reports WHERE dictation_id = ? ORDER BY created_at DESC LIMIT 20", [$id]),
            'owner' => $dictation['owner_user_id'] ? db()->value('SELECT email FROM users WHERE id = ?', [(int) $dictation['owner_user_id']]) : null,
        ], 'admin');
    }

    public function save(int $id): void
    {
        $dictation = $this->catalogDictation($id);
        $title = mb_substr(TextTools::normalizeSpaces(Http::str('title', 120)), 0, 120);
        $lines = array_filter(array_map([TextTools::class, 'normalizeSpaces'], preg_split('/\R/u', (string) Http::input('text', ''))));
        if ($title === '' || !$lines) {
            Http::flash('Názov aj text musia byť vyplnené.', 'error');
            Http::redirect("/admin/diktat/{$id}");
        }

        // Vety, ktoré sa nezmenili, si nechajú pôvodné delenie na časti; zmenené sa rozdelia nanovo.
        $oldChunks = array_column($dictation['sentences'], 'chunks', 'text');
        $chunkWords = Taxonomy::CHUNK_WORDS[$dictation['grade']];
        $sentences = [];
        foreach ($lines as $line) {
            foreach (TextTools::splitSentences($line) as $text) {
                $sentences[] = ['text' => $text, 'chunks' => $oldChunks[$text] ?? TextTools::chunkSentence($text, $chunkWords)];
            }
        }
        $focusWords = array_filter(array_map([TextTools::class, 'normalizeSpaces'], preg_split('/[,\n]+/u', (string) Http::input('focus_words', ''))));
        Dictations::saveText($id, $title, $sentences, $focusWords, ['is_free' => Http::input('is_free') ? 1 : 0]);

        // Zmenený text znamená nové nahrávky: stav hlasov sa prepočíta.
        $updated = Dictations::find($id);
        $ready = 0;
        foreach (db()->column('SELECT voice_id FROM dictation_audio WHERE dictation_id = ?', [$id]) as $voiceId) {
            $ready += Audio::refreshStatus($updated, (int) $voiceId)['status'] === 'ready' ? 1 : 0;
        }
        if ($updated['status'] === 'published' && $ready === 0) {
            db()->update('dictations', ['status' => 'approved'], 'id = ?', [$id]);
            Http::flash('Uložené. Text sa zmenil, preto je diktát stiahnutý z katalógu, kým sa nedohrá hlas (krok 3).');
            Http::redirect("/admin/diktat/{$id}");
        }
        Http::flash('Uložené.');
        Http::redirect("/admin/diktat/{$id}");
    }

    /* ---------- Hromadné akcie ---------- */

    public function bulk(): void
    {
        $ids = array_values(array_unique(array_map('intval', Http::list('ids'))));
        $action = Http::str('action', 20);
        // Tlačidlo pri jednom diktáte posiela "akcia:id" a má prednosť pred hromadným výberom.
        if (preg_match('/^(\w+):(\d+)$/', Http::str('single', 40), $single)) {
            [$action, $ids] = [$single[1], [(int) $single[2]]];
        }
        $back = '/admin/' . (in_array(Http::str('back', 20), ['kontrola', 'hlas', 'katalog', 'texty'], true) ? Http::str('back', 20) : 'kontrola');
        if (!$ids) {
            Http::flash('Nie je vybraný žiadny diktát.', 'error');
            Http::redirect($back);
        }
        $in = Db::placeholders($ids);
        $done = 0;

        switch ($action) {
            case 'approve':
                $done = db()->run("UPDATE dictations SET status = 'approved' WHERE id IN ({$in}) AND source = 'catalog' AND status = 'draft'", $ids)->rowCount();
                $message = "Schválené: {$done}. Pokračujte krokom 3 – hlas.";
                break;
            case 'to_draft':
                $done = db()->run("UPDATE dictations SET status = 'draft' WHERE id IN ({$in}) AND source = 'catalog' AND status = 'approved'", $ids)->rowCount();
                $message = "Vrátené na kontrolu: {$done}.";
                break;
            case 'publish':
                // Zverejniť sa dá len diktát, ktorý má aspoň jeden kompletne nahraný hlas.
                $done = db()->run(
                    "UPDATE dictations d SET d.status = 'published', d.published_at = COALESCE(d.published_at, ?)
                     WHERE d.id IN ({$in}) AND d.source = 'catalog' AND d.status IN ('approved', 'archived')
                       AND EXISTS (SELECT 1 FROM dictation_audio a JOIN voices v ON v.id = a.voice_id
                                   WHERE a.dictation_id = d.id AND a.status = 'ready' AND v.is_active = 1)",
                    [now(), ...$ids],
                )->rowCount();
                $skipped = count($ids) - $done;
                $message = "Zverejnené: {$done}." . ($skipped ? " Bez hotového hlasu zostalo: {$skipped}." : '');
                break;
            case 'archive':
                $done = db()->run("UPDATE dictations SET status = 'archived' WHERE id IN ({$in}) AND source = 'catalog' AND status = 'published'", $ids)->rowCount();
                $message = "Stiahnuté z katalógu: {$done}.";
                break;
            case 'free':
            case 'unfree':
                $done = db()->run('UPDATE dictations SET is_free = ? WHERE id IN (' . $in . ") AND source = 'catalog'", [$action === 'free' ? 1 : 0, ...$ids])->rowCount();
                $message = $action === 'free' ? "Označené ako ukážka zadarmo: {$done}." : "Zrušená ukážka zadarmo: {$done}.";
                break;
            case 'delete':
                $done = db()->run("DELETE FROM dictations WHERE id IN ({$in}) AND source = 'catalog' AND status IN ('draft', 'approved', 'archived')", $ids)->rowCount();
                $message = "Zmazané: {$done}.";
                break;
            case 'promote':
                // Diktát na mieru od používateľa sa skopíruje do katalógu ako návrh na kontrolu.
                foreach ($ids as $id) {
                    $source = Dictations::find($id);
                    if ($source && $source['source'] === 'user' && $source['status'] === 'private') {
                        Dictations::create([
                            'source' => 'catalog', 'status' => 'draft', 'title' => $source['title'], 'grade' => $source['grade'],
                            'topic' => $source['topic'], 'focus' => db()->column('SELECT focus_id FROM dictation_focus WHERE dictation_id = ?', [$id]),
                            'sentences' => $source['sentences'], 'focus_words' => $source['focus_words'],
                        ]);
                        $done++;
                    }
                }
                $message = "Skopírované do návrhov katalógu: {$done}.";
                break;
            default:
                $message = 'Neznáma akcia.';
        }
        Http::flash($message, $done > 0 ? 'info' : 'error');
        Http::redirect($back);
    }

    /** Doplní k diktátom stav hlasov a počet znakov, ktoré treba nahrať. */
    private function withAudio(array $rows): array
    {
        if (!$rows) {
            return [];
        }
        $ids = array_column($rows, 'id');
        $audio = [];
        foreach (db()->all('SELECT * FROM dictation_audio WHERE dictation_id IN (' . Db::placeholders($ids) . ')', $ids) as $row) {
            $audio[(int) $row['dictation_id']][(int) $row['voice_id']] = $row;
        }
        return array_map(function ($row) use ($audio) {
            $dictation = Dictations::hydrate($row);
            $dictation['audio'] = $audio[$dictation['id']] ?? [];
            $dictation['clip_chars'] = array_sum(array_map('mb_strlen', Audio::clipTexts($dictation)));
            return $dictation;
        }, $rows);
    }
}
