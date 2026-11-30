<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\View;
use App\Domain\Taxonomy;
use App\Services\Auth;
use App\Services\Billing;
use App\Services\Entitlements;

/** Účet: balíček, deti, zariadenia, hlas, export a vymazanie údajov. */
final class AccountController
{
    private function userId(): int
    {
        return (int) App::$user['id'];
    }

    public function index(): void
    {
        $userId = $this->userId();
        View::show('account/index', [
            'title' => 'Účet',
            'user' => App::$user,
            'state' => Entitlements::state($userId),
            'children' => db()->all('SELECT * FROM children WHERE user_id = ? ORDER BY name', [$userId]),
            'devices' => Auth::devices($userId),
            'voices' => db()->all('SELECT id, name FROM voices WHERE is_active = 1 ORDER BY is_default DESC, name'),
            'limits' => config('limits'),
            'scripts' => ['site.js'],
        ]);
    }

    public function addChild(): void
    {
        $name = Http::str('name', 40);
        $grade = Http::int('grade');
        $count = (int) db()->value('SELECT COUNT(*) FROM children WHERE user_id = ?', [$this->userId()]);
        if ($name === '' || !Taxonomy::isGrade($grade)) {
            Http::flash('Zadajte meno alebo prezývku a ročník.', 'error');
        } elseif ($count >= (int) config('limits.children')) {
            Http::flash('Viac detských profilov sa pridať nedá.', 'error');
        } else {
            db()->insert('children', ['user_id' => $this->userId(), 'name' => $name, 'grade' => $grade, 'created_at' => now()]);
        }
        Http::redirect('/ucet#deti');
    }

    public function deleteChild(int $id): void
    {
        db()->run('DELETE FROM children WHERE id = ? AND user_id = ?', [$id, $this->userId()]);
        Http::redirect('/ucet#deti');
    }

    public function revokeDevice(int $id): void
    {
        if ($id === (int) App::$user['device_id']) {
            Auth::signOut();
            Http::redirect('/');
        }
        db()->run('DELETE FROM devices WHERE id = ? AND user_id = ?', [$id, $this->userId()]);
        Http::flash('Zariadenie je odhlásené.');
        Http::redirect('/ucet#zariadenia');
    }

    public function renameDevice(int $id): void
    {
        $name = Http::str('name', 80);
        if ($name !== '') {
            db()->update('devices', ['name' => $name], 'id = ? AND user_id = ?', [$id, $this->userId()]);
        }
        Http::redirect('/ucet#zariadenia');
    }

    public function setVoice(): void
    {
        $voiceId = Http::int('voice');
        $valid = $voiceId && db()->value('SELECT 1 FROM voices WHERE id = ? AND is_active = 1', [$voiceId]);
        db()->update('users', ['preferred_voice_id' => $valid ? $voiceId : null], 'id = ?', [$this->userId()]);
        Http::flash('Hlas je uložený.');
        Http::redirect('/ucet#hlas');
    }

    /** Stiahnutie všetkých údajov o účte (právo na prístup a prenosnosť). */
    public function export(): void
    {
        $userId = $this->userId();
        $user = App::$user;
        $data = [
            'exportovane' => now(),
            'ucet' => ['email' => $user['email'], 'registrovany' => $user['created_at'], 'podmienky_prijate' => $user['terms_accepted_at']],
            'deti' => db()->all('SELECT name, grade, created_at FROM children WHERE user_id = ?', [$userId]),
            'zariadenia' => db()->all('SELECT name, user_agent, ip, created_at, last_seen_at FROM devices WHERE user_id = ?', [$userId]),
            'predplatne' => db()->all('SELECT plan, billing_interval, status, current_period_end, created_at FROM subscriptions WHERE user_id = ?', [$userId]),
            'kredity' => db()->all('SELECT delta, reason, created_at FROM credits WHERE user_id = ?', [$userId]),
            'pisane_diktaty' => db()->all(
                'SELECT d.title, c.name AS dieta, a.started_at, a.finished_at, a.errors
                 FROM attempts a JOIN dictations d ON d.id = a.dictation_id LEFT JOIN children c ON c.id = a.child_id WHERE a.user_id = ?',
                [$userId],
            ),
            'diktaty_na_mieru' => array_map(
                fn ($row) => ['nazov' => $row['title'], 'rocnik' => $row['grade'], 'tema' => $row['topic'], 'vytvoreny' => $row['created_at'],
                    'text' => implode(' ', array_column(json_decode($row['sentences'], true) ?: [], 'text'))],
                db()->all("SELECT title, grade, topic, created_at, sentences FROM dictations WHERE owner_user_id = ? AND source = 'user'", [$userId]),
            ),
            'hlasenia' => db()->all('SELECT category, message, status, created_at FROM reports WHERE user_id = ?', [$userId]),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="diktaty-moje-udaje.json"');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function deleteAccount(): void
    {
        if (Auth::normalizeEmail(Http::str('email', 190)) !== App::$user['email']) {
            Http::flash('Na potvrdenie zadajte presne e-mail účtu.', 'error');
            Http::redirect('/ucet#zmazat');
        }
        Billing::cancelSubscriptions($this->userId());
        // Hlásenia zostávajú bez väzby na používateľa; všetko ostatné sa maže kaskádou.
        db()->run('DELETE FROM users WHERE id = ?', [$this->userId()]);
        Http::clearCookie('dk_device');
        Http::flash('Účet a všetky údaje sú vymazané.');
        Http::redirect('/');
    }
}
