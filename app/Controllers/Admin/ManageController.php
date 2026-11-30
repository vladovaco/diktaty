<?php

namespace App\Controllers\Admin;

use App\Core\App;
use App\Core\Http;
use App\Core\View;
use App\Services\Audio;
use App\Services\Tts;
use App\Services\TtsException;
use App\Services\Usage;

/** Správa: prehľad, hlasy, hlásenia chýb, používatelia a náklady. */
final class ManageController
{
    private const SAMPLE = 'Dobrý deň. Dnes si napíšeme diktát.';

    /** Počty pre ponuku administrácie. */
    public static function navCounts(): array
    {
        $byStatus = [];
        foreach (db()->all("SELECT status, COUNT(*) AS n FROM dictations WHERE source = 'catalog' GROUP BY status") as $row) {
            $byStatus[$row['status']] = (int) $row['n'];
        }
        return [
            'draft' => $byStatus['draft'] ?? 0,
            'approved' => $byStatus['approved'] ?? 0,
            'published' => $byStatus['published'] ?? 0,
            'reports' => (int) db()->value("SELECT COUNT(*) FROM reports WHERE status = 'new'"),
        ];
    }

    public function dashboard(): void
    {
        $monthStart = date('Y-m-01 00:00:00');
        View::show('admin/dashboard', [
            'title' => 'Prehľad',
            'counts' => self::navCounts(),
            'users' => (int) db()->value('SELECT COUNT(*) FROM users'),
            'newUsers' => (int) db()->value('SELECT COUNT(*) FROM users WHERE created_at >= ?', [$monthStart]),
            'subscribers' => db()->all("SELECT plan, COUNT(*) AS n FROM subscriptions WHERE status IN ('active', 'trialing', 'past_due') GROUP BY plan"),
            'attempts' => (int) db()->value('SELECT COUNT(*) FROM attempts WHERE started_at >= ?', [$monthStart]),
            'generated' => (int) db()->value("SELECT COUNT(*) FROM dictations WHERE source = 'user' AND status = 'private' AND created_at >= ?", [$monthStart]),
            'costMonth' => (float) db()->value('SELECT COALESCE(SUM(cost_usd), 0) FROM api_usage WHERE created_at >= ?', [$monthStart]),
            'voices' => (int) db()->value('SELECT COUNT(*) FROM voices WHERE is_active = 1'),
            'configured' => [
                'Kľúč Claude (texty)' => config('anthropic.driver') === 'fake' ? 'ukážkový režim' : (config('anthropic.api_key') !== '' ? 'ok' : 'chýba'),
                'Kľúč ElevenLabs (hlas)' => config('elevenlabs.driver') === 'fake' ? 'ukážkový režim' : (config('elevenlabs.api_key') !== '' ? 'ok' : 'chýba'),
                'Stripe (platby)' => config('stripe.secret_key') !== '' && config('stripe.webhook_secret') !== '' ? 'ok' : 'chýba',
                'E-maily' => config('mail.driver') === 'log' ? 'len do súboru' : (config('mail.host') !== '' ? 'ok' : 'chýba'),
            ],
        ], 'admin');
    }

    /* ---------- Hlasy ---------- */

    public function voices(): void
    {
        $account = [];
        $models = [];
        $error = '';
        try {
            $account = Tts::listVoices();
            $models = Tts::listModels();
        } catch (TtsException $e) {
            $error = $e->getMessage() . ' ' . $e->detail;
        }
        View::show('admin/voices', [
            'title' => 'Hlasy',
            'voices' => db()->all(
                'SELECT v.*, (SELECT COUNT(*) FROM dictation_audio a WHERE a.voice_id = v.id AND a.status = \'ready\') AS dictations
                 FROM voices v ORDER BY v.is_default DESC, v.name',
            ),
            'account' => $account,
            'models' => $models,
            'defaultModel' => config('elevenlabs.default_model'),
            'error' => $error,
        ], 'admin');
    }

    public function addVoice(): void
    {
        $elevenId = Http::str('eleven_voice_id', 64);
        $name = Http::str('name', 60);
        $model = Http::str('model', 60) ?: (string) config('elevenlabs.default_model');
        if ($elevenId === '' || $name === '') {
            Http::flash('Vyberte hlas a zadajte názov, pod akým ho uvidia používatelia.', 'error');
            Http::redirect('/admin/hlasy');
        }
        $first = !db()->value('SELECT 1 FROM voices LIMIT 1');
        db()->run(
            'INSERT INTO voices (eleven_voice_id, name, model, is_active, is_default, created_at) VALUES (?, ?, ?, 1, ?, ?)
             ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1',
            [$elevenId, $name, $model, $first ? 1 : 0, now()],
        );
        Http::flash('Hlas je pridaný. Vypočujte si ukážku.');
        Http::redirect('/admin/hlasy');
    }

    public function updateVoice(int $id): void
    {
        $action = Http::str('action', 20);
        if ($action === 'default') {
            db()->run('UPDATE voices SET is_default = (id = ?)', [$id]);
        } elseif ($action === 'toggle') {
            db()->run('UPDATE voices SET is_active = 1 - is_active WHERE id = ?', [$id]);
        } elseif ($action === 'rename' && ($name = Http::str('name', 60)) !== '') {
            db()->update('voices', ['name' => $name], 'id = ?', [$id]);
        }
        Http::redirect('/admin/hlasy');
    }

    /** Krátka ukážka hlasu (vyrobí sa raz a uloží). */
    public function voiceSample(int $id): void
    {
        $voice = db()->one('SELECT * FROM voices WHERE id = ?', [$id]);
        if (!$voice) {
            Http::jsonResponse(['error' => 'Hlas sa nenašiel.'], 404);
        }
        try {
            Audio::serve(Audio::ensure($voice, self::SAMPLE, 'catalog', (int) App::$user['id']));
        } catch (TtsException $error) {
            Http::jsonResponse(['error' => trim($error->getMessage() . ' ' . $error->detail)], 502);
        }
    }

    /* ---------- Hlásenia chýb ---------- */

    public function reports(): void
    {
        $status = in_array(Http::query('stav'), ['resolved', 'rejected'], true) ? Http::query('stav') : 'new';
        View::show('admin/reports', [
            'title' => 'Hlásenia chýb',
            'status' => $status,
            'reports' => db()->all(
                'SELECT r.*, u.email, d.title AS dictation_title, d.sentences, v.name AS voice_name
                 FROM reports r LEFT JOIN users u ON u.id = r.user_id LEFT JOIN dictations d ON d.id = r.dictation_id
                 LEFT JOIN voices v ON v.id = r.voice_id
                 WHERE r.status = ? ORDER BY r.created_at DESC LIMIT 200',
                [$status],
            ),
        ], 'admin');
    }

    public function updateReport(int $id): void
    {
        $status = Http::str('status', 10);
        if (in_array($status, ['new', 'resolved', 'rejected'], true)) {
            db()->update('reports', [
                'status' => $status,
                'admin_note' => Http::str('admin_note', 2000),
                'resolved_at' => $status === 'new' ? null : now(),
            ], 'id = ?', [$id]);
        }
        Http::redirect('/admin/hlasenia');
    }

    /* ---------- Používatelia ---------- */

    public function users(): void
    {
        $q = Http::query('q');
        $params = [];
        $where = '';
        if ($q !== '') {
            $where = 'WHERE u.email LIKE ?';
            $params[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        View::show('admin/users', [
            'title' => 'Používatelia',
            'q' => $q,
            'users' => db()->all(
                "SELECT u.id, u.email, u.role, u.created_at, u.last_login_at,
                        (SELECT s.plan FROM subscriptions s WHERE s.user_id = u.id AND s.status IN ('active', 'trialing', 'past_due') ORDER BY s.id DESC LIMIT 1) AS plan,
                        (SELECT COUNT(*) FROM devices d WHERE d.user_id = u.id) AS devices,
                        (SELECT COUNT(*) FROM children c WHERE c.user_id = u.id) AS children,
                        (SELECT COUNT(*) FROM attempts a WHERE a.user_id = u.id) AS attempts,
                        (SELECT COUNT(*) FROM dictations g WHERE g.owner_user_id = u.id AND g.status = 'private') AS generated,
                        (SELECT COALESCE(SUM(delta), 0) FROM credits k WHERE k.user_id = u.id) AS credits
                 FROM users u {$where} ORDER BY u.created_at DESC LIMIT 200",
                $params,
            ),
            'total' => (int) db()->value('SELECT COUNT(*) FROM users'),
            'generatedByUsers' => db()->all(
                "SELECT d.id, d.title, d.grade, d.words, d.created_at, u.email FROM dictations d JOIN users u ON u.id = d.owner_user_id
                 WHERE d.source = 'user' AND d.status = 'private' AND d.kind = 'ai' ORDER BY d.created_at DESC LIMIT 30",
            ),
        ], 'admin');
    }

    public function grantCredits(int $id): void
    {
        $amount = max(-100, min(100, Http::int('amount')));
        if ($amount !== 0 && db()->value('SELECT 1 FROM users WHERE id = ?', [$id])) {
            db()->insert('credits', ['user_id' => $id, 'delta' => $amount, 'reason' => 'admin', 'ref' => 'admin-' . bin2hex(random_bytes(4)), 'created_at' => now()]);
            Http::flash('Kredity sú upravené.');
        }
        Http::redirect('/admin/pouzivatelia');
    }

    /* ---------- Náklady ---------- */

    public function costs(): void
    {
        $months = db()->all(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, service, purpose,
                    COUNT(*) AS calls, SUM(input_tokens) AS input_tokens, SUM(output_tokens) AS output_tokens,
                    SUM(chars) AS chars, SUM(cost_usd) AS cost
             FROM api_usage GROUP BY month, service, purpose ORDER BY month DESC, service, purpose LIMIT 60",
        );
        // Skutočná cena jedného diktátu: priemer textu a hlasu na diktát, zvlášť katalóg a na mieru.
        $perDictation = db()->all(
            "SELECT purpose, COUNT(DISTINCT dictation_id) AS dictations,
                    SUM(CASE WHEN service = 'claude' THEN cost_usd ELSE 0 END) AS text_cost,
                    SUM(CASE WHEN service = 'tts' THEN cost_usd ELSE 0 END) AS voice_cost,
                    SUM(input_tokens) AS input_tokens, SUM(output_tokens) AS output_tokens, SUM(chars) AS chars
             FROM api_usage WHERE dictation_id IS NOT NULL GROUP BY purpose",
        );
        View::show('admin/costs', [
            'title' => 'Náklady',
            'months' => $months,
            'perDictation' => $perDictation,
            'costs' => config('costs'),
            'plans' => config('plans'),
            'estimate' => [
                'text' => Usage::estimateTextCost(55),
                'voice' => Usage::ttsCost((int) round(55 * (float) config('costs.est_chars_per_word') * 2), (string) config('elevenlabs.default_model')),
            ],
        ], 'admin');
    }
}
