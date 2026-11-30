<?php

namespace App\Services;

use App\Core\App;
use App\Core\Db;
use App\Domain\Taxonomy;
use App\Domain\TextTools;

/** Diktáty: ukladanie, vyhľadávanie v katalógu a práva na prístup. */
final class Dictations
{
    public const PAGE_SIZE = 20;

    /** Riadok z databázy s rozbalenými vetami a zvýraznenými slovami. */
    public static function hydrate(?array $row): ?array
    {
        if (!$row) {
            return null;
        }
        $row['sentences'] = json_decode($row['sentences'], true) ?: [];
        $row['focus_words'] = json_decode($row['focus_words'], true) ?: [];
        foreach (['id', 'grade', 'words', 'chars', 'is_free'] as $column) {
            $row[$column] = (int) $row[$column];
        }
        return $row;
    }

    public static function find(int $id): ?array
    {
        return self::hydrate(db()->one('SELECT * FROM dictations WHERE id = ?', [$id]));
    }

    /** Stĺpce odvodené z textu: počet slov, znakov a text na vyhľadávanie. */
    private static function derived(string $title, string $topic, string $focusLabel, array $sentences): array
    {
        $text = TextTools::fullText($sentences);
        return [
            'words' => TextTools::countWords($text),
            'chars' => mb_strlen($text),
            'search_text' => mb_strtolower("{$title} {$topic} {$focusLabel} {$text}"),
        ];
    }

    /**
     * @param array{source: string, status: string, kind?: string, owner_user_id?: ?int, title: string, grade: int,
     *              topic?: string, focus?: list<string>, sentences: array, focus_words?: array, paid_by?: ?string} $data
     */
    public static function create(array $data): int
    {
        $focus = $data['focus'] ?? [];
        $focusLabel = Taxonomy::focusLabel($focus);
        $topic = $data['topic'] ?? '';
        $id = db()->insert('dictations', [
            'source' => $data['source'],
            'status' => $data['status'],
            'owner_user_id' => $data['owner_user_id'] ?? null,
            'kind' => $data['kind'] ?? 'ai',
            'title' => $data['title'],
            'grade' => $data['grade'],
            'topic' => $topic,
            'focus_label' => $focusLabel,
            'sentences' => json_encode($data['sentences'], JSON_UNESCAPED_UNICODE),
            'focus_words' => json_encode($data['focus_words'] ?? [], JSON_UNESCAPED_UNICODE),
            'paid_by' => $data['paid_by'] ?? null,
            'created_by' => App::$user['id'] ?? null,
            'created_at' => now(),
        ] + self::derived($data['title'], $topic, $focusLabel, $data['sentences']));
        foreach ($focus as $focusId) {
            db()->run('INSERT IGNORE INTO dictation_focus (dictation_id, focus_id) VALUES (?, ?)', [$id, $focusId]);
        }
        return $id;
    }

    /** Uloží nový názov a text (po vymyslení modelom alebo po úprave správcom). */
    public static function saveText(int $id, string $title, array $sentences, array $focusWords, array $extra = []): void
    {
        $row = db()->one('SELECT topic, focus_label FROM dictations WHERE id = ?', [$id]);
        db()->update('dictations', [
            'title' => $title,
            'sentences' => json_encode($sentences, JSON_UNESCAPED_UNICODE),
            'focus_words' => json_encode(array_values($focusWords), JSON_UNESCAPED_UNICODE),
        ] + self::derived($title, $row['topic'], $row['focus_label'], $sentences) + $extra, 'id = ?', [$id]);
    }

    /**
     * Môže používateľ diktát počúvať? Správca všetko, vlastník svoje, z katalógu podľa balíčka.
     */
    public static function canAccess(array $user, array $dictation): bool
    {
        if ($user['role'] === 'admin') {
            return true;
        }
        if ($dictation['source'] === 'user') {
            return (int) $dictation['owner_user_id'] === (int) $user['id'] && $dictation['status'] === 'private';
        }
        if ($dictation['status'] !== 'published') {
            return false;
        }
        return $dictation['is_free'] === 1
            || Entitlements::hasUnlimitedCatalog((int) $user['id'])
            || Entitlements::isUnlocked((int) $user['id'], $dictation['id']);
    }

    /** Hlasy, ktorými sa dá diktát prehrať: pri katalógu hotové, pri vlastných všetky aktívne. */
    public static function voices(array $dictation): array
    {
        if ($dictation['source'] === 'user') {
            return db()->all('SELECT * FROM voices WHERE is_active = 1 ORDER BY is_default DESC, name');
        }
        return db()->all(
            "SELECT v.* FROM voices v JOIN dictation_audio a ON a.voice_id = v.id
             WHERE a.dictation_id = ? AND a.status = 'ready' AND v.is_active = 1 ORDER BY v.is_default DESC, v.name",
            [$dictation['id']],
        );
    }

    /** Hlas pre toto prehratie: vyžiadaný, inak obľúbený používateľa, inak prvý dostupný. */
    public static function pickVoice(array $dictation, array $user, int $requested = 0): ?array
    {
        $voices = self::voices($dictation);
        foreach ([$requested, (int) ($user['preferred_voice_id'] ?? 0)] as $wanted) {
            foreach ($voices as $voice) {
                if ($wanted && (int) $voice['id'] === $wanted) {
                    return $voice;
                }
            }
        }
        return $voices[0] ?? null;
    }

    /**
     * Vyhľadávanie v zverejnenom katalógu.
     * @param array{q?: string, grade?: int, focus?: string, topic?: string, length?: string} $filters
     * @return array{items: list<array>, total: int, pages: int}
     */
    public static function searchCatalog(array $filters, int $page, int $userId): array
    {
        $where = [
            "d.source = 'catalog'",
            "d.status = 'published'",
            // Len diktáty, ktoré sa dajú hneď prehrať aspoň jedným zapnutým hlasom.
            "EXISTS (SELECT 1 FROM dictation_audio a JOIN voices v ON v.id = a.voice_id
                     WHERE a.dictation_id = d.id AND a.status = 'ready' AND v.is_active = 1)",
        ];
        $params = [];

        foreach (array_slice(preg_split('/\s+/u', mb_strtolower(trim($filters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY), 0, 6) as $term) {
            $where[] = 'd.search_text LIKE ?';
            $params[] = '%' . addcslashes($term, '%_\\') . '%';
        }
        if (!empty($filters['grade'])) {
            $where[] = 'd.grade = ?';
            $params[] = (int) $filters['grade'];
        }
        if (!empty($filters['topic'])) {
            $where[] = 'd.topic = ?';
            $params[] = $filters['topic'];
        }
        if (!empty($filters['focus']) && isset(Taxonomy::FOCUS[$filters['focus']])) {
            $ids = Taxonomy::focusFilterIds($filters['focus']);
            $where[] = 'EXISTS (SELECT 1 FROM dictation_focus f WHERE f.dictation_id = d.id AND f.focus_id IN (' . Db::placeholders($ids) . '))';
            array_push($params, ...$ids);
        }
        $ranges = ['short' => [0, 30], 'medium' => [31, 60], 'long' => [61, 9999]];
        if (isset($ranges[$filters['length'] ?? ''])) {
            $where[] = 'd.words BETWEEN ? AND ?';
            array_push($params, ...$ranges[$filters['length']]);
        }

        $condition = implode(' AND ', $where);
        $total = (int) db()->value("SELECT COUNT(*) FROM dictations d WHERE {$condition}", $params);
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);

        $items = db()->all(
            "SELECT d.id, d.title, d.grade, d.topic, d.focus_label, d.words, d.is_free,
                    (SELECT COUNT(*) FROM attempts a WHERE a.dictation_id = d.id AND a.user_id = ? AND a.finished_at IS NOT NULL) AS times_written
             FROM dictations d WHERE {$condition}
             ORDER BY d.published_at DESC, d.id DESC LIMIT ? OFFSET ?",
            [$userId, ...$params, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE],
        );
        return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** Témy, ktoré sa v zverejnenom katalógu naozaj vyskytujú (pre filter). */
    public static function catalogTopics(): array
    {
        return db()->column("SELECT DISTINCT topic FROM dictations WHERE source = 'catalog' AND status = 'published' AND topic <> '' ORDER BY topic");
    }

    public static function delete(int $id): void
    {
        db()->run('DELETE FROM dictations WHERE id = ?', [$id]);
    }
}
