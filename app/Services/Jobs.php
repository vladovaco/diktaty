<?php

namespace App\Services;

use App\Domain\Taxonomy;

/**
 * Fronta úloh pre výrobu katalógu. Na zdieľanom hostingu nebežia procesy na pozadí,
 * preto úlohy po kúskoch poháňa otvorená stránka administrácie (alebo cron cez bin/worker.php).
 */
final class Jobs
{
    private const LOCK_SECONDS = 180;       // po tomto čase sa úloha považuje za opustenú
    private const MAX_ATTEMPTS = 3;

    private static function newBatch(): string
    {
        return bin2hex(random_bytes(6));
    }

    /** @param list<array{grade: int, topic: string, focus: list<string>, words: int}> $specs */
    public static function enqueueTexts(array $specs, int $adminId): string
    {
        $batch = self::newBatch();
        foreach ($specs as $spec) {
            db()->insert('jobs', [
                'batch' => $batch,
                'type' => 'text',
                'payload' => json_encode($spec, JSON_UNESCAPED_UNICODE),
                'created_by' => $adminId,
                'created_at' => now(),
            ]);
        }
        return $batch;
    }

    /** Jedna úloha na diktát: nahrá všetky jeho chýbajúce časti vybraným hlasom. */
    public static function enqueueAudio(array $dictationIds, int $voiceId, int $adminId): string
    {
        $batch = self::newBatch();
        foreach ($dictationIds as $dictationId) {
            $dictation = Dictations::find((int) $dictationId);
            if (!$dictation || $dictation['source'] !== 'catalog') {
                continue;
            }
            $state = Audio::refreshStatus($dictation, $voiceId);
            if ($state['status'] === 'ready') {
                continue;
            }
            db()->insert('jobs', [
                'batch' => $batch,
                'type' => 'audio',
                'payload' => json_encode(['voice_id' => $voiceId]),
                'dictation_id' => $dictation['id'],
                'done_units' => $state['done'],
                'total_units' => $state['total'],
                'created_by' => $adminId,
                'created_at' => now(),
            ]);
        }
        return $batch;
    }

    /** Vezme si najstaršiu čakajúcu (alebo opustenú) úlohu. Jeden príkaz, takže ju nedostanú dvaja naraz. */
    private static function claim(): ?array
    {
        $token = bin2hex(random_bytes(8));
        db()->run(
            "UPDATE jobs SET status = 'running', locked_at = ?, lock_token = ?, attempts = attempts + 1
             WHERE status = 'queued' OR (status = 'running' AND locked_at < ?)
             ORDER BY id LIMIT 1",
            [now(), $token, now(-self::LOCK_SECONDS)],
        );
        return db()->one('SELECT * FROM jobs WHERE lock_token = ?', [$token]);
    }

    /**
     * Spracuje jednu úlohu alebo jej časť (najviac $budget sekúnd práce na hlase).
     * Vráti false, ak nie je čo robiť.
     */
    public static function runNext(float $budget = 15.0): bool
    {
        $job = self::claim();
        if (!$job) {
            return false;
        }
        try {
            $job['type'] === 'text' ? self::runText($job) : self::runAudio($job, $budget);
        } catch (\Throwable $error) {
            $detail = $error instanceof GeneratorException || $error instanceof TtsException ? $error->detail : '';
            error_log("Job {$job['id']} failed: {$error->getMessage()} {$detail}");
            // Dočasné chyby (vyťaženie služby) sa skúsia znova, kým sa nevyčerpajú pokusy.
            $retry = (int) $job['attempts'] < self::MAX_ATTEMPTS;
            db()->update('jobs', [
                'status' => $retry ? 'queued' : 'failed',
                'error' => mb_substr(trim($error->getMessage() . ' ' . $detail), 0, 255),
                'lock_token' => null,
                'finished_at' => $retry ? null : now(),
            ], 'id = ?', [(int) $job['id']]);
        }
        return true;
    }

    private static function finish(int $jobId, array $fields = []): void
    {
        db()->update('jobs', $fields + ['status' => 'done', 'error' => '', 'lock_token' => null, 'finished_at' => now()], 'id = ?', [$jobId]);
    }

    private static function runText(array $job): void
    {
        $spec = json_decode($job['payload'], true);
        $result = Generator::generate($spec + [
            'avoid_titles' => db()->column(
                "SELECT title FROM dictations WHERE source = 'catalog' AND grade = ? AND topic = ? ORDER BY id DESC LIMIT 15",
                [(int) $spec['grade'], (string) $spec['topic']],
            ),
        ]);
        $dictationId = Dictations::create([
            'source' => 'catalog',
            'status' => 'draft',
            'title' => $result['title'],
            'grade' => (int) $spec['grade'],
            'topic' => (string) $spec['topic'],
            'focus' => $spec['focus'],
            'sentences' => $result['sentences'],
            'focus_words' => $result['focus_words'],
        ]);
        Usage::recordClaude('catalog', (int) $job['created_by'], $dictationId, $result['input_tokens'], $result['output_tokens']);
        self::finish((int) $job['id'], ['dictation_id' => $dictationId, 'done_units' => 1]);
    }

    private static function runAudio(array $job, float $budget): void
    {
        $voiceId = (int) json_decode($job['payload'], true)['voice_id'];
        $voice = db()->one('SELECT * FROM voices WHERE id = ?', [$voiceId]);
        $dictation = Dictations::find((int) $job['dictation_id']);
        if (!$voice || !$dictation) {
            throw new \RuntimeException('Diktát alebo hlas už neexistuje.');
        }

        $started = microtime(true);
        foreach (Audio::clipTexts($dictation) as $text) {
            if (Audio::existing($voiceId, $text)) {
                continue;
            }
            if (microtime(true) - $started > $budget) {
                // Čas vypršal: úloha sa vráti do fronty a pokračuje ďalším volaním.
                $state = Audio::refreshStatus($dictation, $voiceId);
                db()->update('jobs', ['status' => 'queued', 'done_units' => $state['done'], 'lock_token' => null, 'attempts' => 0], 'id = ?', [(int) $job['id']]);
                return;
            }
            try {
                Audio::ensure($voice, $text, 'catalog', (int) $job['created_by'], $dictation['id']);
            } catch (TtsException $error) {
                Audio::refreshStatus($dictation, $voiceId, $error->getMessage());
                throw $error;
            }
        }
        $state = Audio::refreshStatus($dictation, $voiceId);
        self::finish((int) $job['id'], ['done_units' => $state['done'], 'total_units' => $state['total']]);
    }

    /** Stav úloh pre priebežné zobrazenie: celá dávka, alebo všetko nedokončené a nedávno dokončené. */
    public static function status(?string $batch): array
    {
        $rows = $batch
            ? db()->all('SELECT j.*, d.title FROM jobs j LEFT JOIN dictations d ON d.id = j.dictation_id WHERE j.batch = ? ORDER BY j.id', [$batch])
            : db()->all(
                "SELECT j.*, d.title FROM jobs j LEFT JOIN dictations d ON d.id = j.dictation_id
                 WHERE j.status IN ('queued', 'running') OR j.finished_at > ? ORDER BY j.id DESC LIMIT 200",
                [now(-1800)],
            );
        $jobs = array_map(function ($row) {
            $payload = json_decode($row['payload'], true) ?: [];
            $label = $row['type'] === 'text'
                ? sprintf('%d. ročník · %s · %s', $payload['grade'] ?? 0, $payload['topic'] ?? '', mb_strtolower(Taxonomy::focusLabel($payload['focus'] ?? [])))
                : (string) $row['title'];
            return [
                'id' => (int) $row['id'],
                'type' => $row['type'],
                'status' => $row['status'],
                'label' => $label,
                'title' => (string) ($row['title'] ?? ''),
                'dictationId' => $row['dictation_id'] ? (int) $row['dictation_id'] : null,
                'done' => (int) $row['done_units'],
                'total' => (int) $row['total_units'],
                'error' => $row['error'],
            ];
        }, $rows);
        $open = count(array_filter($jobs, fn ($job) => in_array($job['status'], ['queued', 'running'], true)));
        return ['jobs' => $jobs, 'open' => $open];
    }

    public static function openCount(): int
    {
        return (int) db()->value("SELECT COUNT(*) FROM jobs WHERE status IN ('queued', 'running')");
    }
}
