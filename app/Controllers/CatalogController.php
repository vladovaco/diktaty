<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\View;
use App\Services\Dictations;
use App\Services\Entitlements;

/** Katalóg s vyhľadávaním, detail diktátu a história písania. */
final class CatalogController
{
    public function index(): void
    {
        $userId = (int) App::$user['id'];
        $filters = [
            'q' => mb_substr(Http::query('q'), 0, 80),
            'grade' => (int) Http::query('rocnik'),
            'focus' => Http::query('jav'),
            'topic' => Http::query('tema'),
            'length' => Http::query('dlzka'),
        ];
        View::show('catalog/index', [
            'title' => 'Katalóg',
            'filters' => $filters,
            'result' => Dictations::searchCatalog($filters, max(1, (int) Http::query('strana', '1')), $userId),
            'topics' => Dictations::catalogTopics(),
            'state' => Entitlements::state($userId),
            'scripts' => ['site.js'],
        ]);
    }

    public function show(int $id): void
    {
        $user = App::$user;
        $dictation = Dictations::find($id);
        $isOwn = $dictation && $dictation['source'] === 'user' && (int) $dictation['owner_user_id'] === (int) $user['id'];
        $isCatalog = $dictation && $dictation['source'] === 'catalog' && ($dictation['status'] === 'published' || App::isAdmin());
        if (!$isOwn && !$isCatalog) {
            Http::fail(404, 'Tento diktát sa nenašiel.');
        }
        if ($isOwn && $dictation['status'] !== 'private') {
            Http::redirect('/na-mieru');
        }
        $userId = (int) $user['id'];
        View::show('catalog/show', [
            'title' => $dictation['title'],
            'dictation' => $dictation,
            'voices' => Dictations::voices($dictation),
            'preferredVoice' => (int) ($user['preferred_voice_id'] ?? 0),
            'children' => db()->all('SELECT * FROM children WHERE user_id = ? ORDER BY name', [$userId]),
            'attempts' => db()->all(
                'SELECT a.*, c.name AS child_name FROM attempts a LEFT JOIN children c ON c.id = a.child_id
                 WHERE a.user_id = ? AND a.dictation_id = ? AND a.finished_at IS NOT NULL ORDER BY a.started_at DESC LIMIT 10',
                [$userId, $id],
            ),
            'access' => Dictations::canAccess($user, $dictation),
            'state' => Entitlements::state($userId),
        ]);
    }

    public function history(): void
    {
        $userId = (int) App::$user['id'];
        $childId = (int) Http::query('dieta');
        $params = [$userId];
        $childFilter = '';
        if ($childId) {
            $childFilter = ' AND a.child_id = ?';
            $params[] = $childId;
        }
        View::show('catalog/history', [
            'title' => 'História',
            'children' => db()->all('SELECT * FROM children WHERE user_id = ? ORDER BY name', [$userId]),
            'childId' => $childId,
            'attempts' => db()->all(
                "SELECT a.*, d.title, d.grade, d.words, d.source, c.name AS child_name
                 FROM attempts a JOIN dictations d ON d.id = a.dictation_id LEFT JOIN children c ON c.id = a.child_id
                 WHERE a.user_id = ?{$childFilter} ORDER BY a.started_at DESC LIMIT 100",
                $params,
            ),
            'own' => db()->all(
                "SELECT id, title, grade, words, kind, created_at FROM dictations
                 WHERE owner_user_id = ? AND source = 'user' AND status = 'private' ORDER BY created_at DESC LIMIT 50",
                [$userId],
            ),
        ]);
    }
}
