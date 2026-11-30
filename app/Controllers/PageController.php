<?php

namespace App\Controllers;

use App\Core\App;
use App\Core\Http;
use App\Core\View;
use App\Services\Entitlements;

/** Verejné stránky: úvod, cenník a právne texty. */
final class PageController
{
    public function home(): void
    {
        if (App::$user) {
            Http::redirect('/katalog');
        }
        View::show('pages/home', [
            'title' => config('app.name'),
            'catalogCount' => (int) db()->value("SELECT COUNT(*) FROM dictations WHERE source = 'catalog' AND status = 'published'"),
            'plans' => config('plans'),
        ], 'site');
    }

    public function pricing(): void
    {
        View::show('pages/pricing', [
            'title' => 'Cenník',
            'plans' => config('plans'),
            'packs' => config('packs'),
            'state' => App::$user ? Entitlements::state((int) App::$user['id']) : null,
        ], App::$user ? 'app' : 'site');
    }

    public function terms(): void
    {
        $this->legal('legal/terms', 'Obchodné podmienky');
    }

    public function privacy(): void
    {
        $this->legal('legal/privacy', 'Ochrana osobných údajov');
    }

    private function legal(string $template, string $title): void
    {
        $body = View::render($template, [
            'c' => config('company'),
            'app' => config('app'),
            'limits' => config('limits'),
            'plans' => config('plans'),
        ]);
        View::show('pages/legal', ['title' => $title, 'body' => $body], 'site');
    }
}
